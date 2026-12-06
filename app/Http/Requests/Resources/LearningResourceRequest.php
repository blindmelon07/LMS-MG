<?php

namespace App\Http\Requests\Resources;

use App\Enums\ResourceType;
use App\Models\LearningResource;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class LearningResourceRequest extends FormRequest
{
    public function authorize(): bool
    {
        $resource = $this->learningResource();

        return $resource === null
            ? $this->user()->can('create', LearningResource::class)
            : $this->user()->can('update', $resource);
    }

    /**
     * A resource is either an uploaded file or an http(s) link. When editing,
     * leaving both empty keeps the current file or link.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:2000'],
            'type' => ['required', Rule::enum(ResourceType::class)],
            'learning_area_id' => ['required', 'integer', 'exists:learning_areas,id'],
            'grade_level_id' => ['required', 'integer', 'exists:grade_levels,id'],
            'quarter' => ['nullable', 'integer', 'between:1,4'],
            'competency_ids' => ['array'],
            'competency_ids.*' => [
                'integer',
                'distinct',
                Rule::exists('competencies', 'id')->where(fn (Builder $query) => $query
                    ->where('learning_area_id', $this->integer('learning_area_id'))
                    ->where('grade_level_id', $this->integer('grade_level_id'))),
            ],
            'file' => [
                'nullable',
                'file',
                'mimes:'.implode(',', LearningResource::ALLOWED_EXTENSIONS),
                'max:'.LearningResource::MAX_FILE_KILOBYTES,
            ],
            'url' => ['nullable', 'url:http,https', 'max:2048'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'competency_ids.*.exists' => __('Each competency must belong to the selected learning area and grade level.'),
            'file.mimes' => __('Upload a PDF, Word, PowerPoint, Excel, JPG or PNG file.'),
            'file.max' => __('The file may not be larger than :max kilobytes.'),
            'url.url' => __('Enter a link that starts with http:// or https://.'),
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $hasFile = $this->hasFile('file');
                $hasUrl = $this->filled('url');

                if ($hasFile && $hasUrl) {
                    $validator->errors()->add('url', __('Provide either a file or a link, not both.'));
                }

                if (! $hasFile && ! $hasUrl && $this->learningResource() === null) {
                    $validator->errors()->add('file', __('Upload a file or enter a link.'));
                }
            },
        ];
    }

    public function learningResource(): ?LearningResource
    {
        $resource = $this->route('learning_resource');

        return $resource instanceof LearningResource ? $resource : null;
    }
}
