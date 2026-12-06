<?php

namespace App\Http\Requests\Assessments;

use App\Enums\AssessmentType;
use App\Models\Assessment;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class AssessmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $assessment = $this->assessment();

        return $assessment === null
            ? $this->user()->can('create', Assessment::class)
            : $this->user()->can('update', $assessment);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'section_id' => ['required', 'integer', 'exists:sections,id'],
            'learning_area_id' => ['required', 'integer', 'exists:learning_areas,id'],
            'quarter' => ['required', 'integer', 'between:1,4'],
            'type' => ['required', Rule::enum(AssessmentType::class)],
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            'scheduled_on' => ['nullable', 'date'],
            'total_items' => ['required', 'integer', 'between:1,200'],
            'records_item_responses' => ['boolean'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                if ($this->user()->cannot('createFor', [Assessment::class, $this->integer('section_id'), $this->integer('learning_area_id')])) {
                    $validator->errors()->add('section_id', __('You are not assigned to teach this learning area in this section.'));
                }

                $assessment = $this->assessment();

                if ($assessment === null || ! $assessment->results()->exists()) {
                    return;
                }

                foreach (['section_id', 'learning_area_id', 'total_items', 'records_item_responses'] as $field) {
                    if ($this->input($field) != $assessment->getAttribute($field)) {
                        $validator->errors()->add($field, __('This cannot be changed after scores have been recorded.'));
                    }
                }
            },
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['records_item_responses' => $this->boolean('records_item_responses')]);
    }

    private function assessment(): ?Assessment
    {
        $assessment = $this->route('assessment');

        return $assessment instanceof Assessment ? $assessment : null;
    }
}
