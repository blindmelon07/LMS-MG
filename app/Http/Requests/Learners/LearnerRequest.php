<?php

namespace App\Http\Requests\Learners;

use App\Enums\LearnerStatus;
use App\Enums\Sex;
use App\Models\Learner;
use App\Models\Section;
use App\Rules\PhilippineMobileNumber;
use App\Support\PhMobileNumber;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class LearnerRequest extends FormRequest
{
    /**
     * Creating requires an adviser or administrator; updating requires access to the learner.
     */
    public function authorize(): bool
    {
        /** @var Learner|null $learner */
        $learner = $this->route('learner');

        return $learner === null
            ? $this->user()->can('create', Learner::class)
            : $this->user()->can('update', $learner);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Learner|null $learner */
        $learner = $this->route('learner');

        return [
            'lrn' => ['required', 'digits:12', Rule::unique(Learner::class)->ignore($learner?->id)],
            'last_name' => ['required', 'string', 'max:100'],
            'first_name' => ['required', 'string', 'max:100'],
            'middle_name' => ['nullable', 'string', 'max:100'],
            'extension_name' => ['nullable', 'string', 'max:10'],
            'sex' => ['required', Rule::enum(Sex::class)],
            'birthdate' => ['nullable', 'date', 'before:today'],
            'address' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::enum(LearnerStatus::class)],
            'section_id' => [$learner === null ? 'required' : 'nullable', 'exists:sections,id'],
            'guardians' => ['array', 'max:3'],
            'guardians.*.id' => ['nullable', 'integer'],
            'guardians.*.name' => ['required', 'string', 'max:150'],
            'guardians.*.relationship' => ['required', 'string', 'max:50'],
            'guardians.*.mobile_number' => ['nullable', 'string', new PhilippineMobileNumber],
            'guardians.*.sms_consent' => ['boolean'],
            'guardians.*.is_verified' => ['boolean'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $sectionId = $this->input('section_id');

                if ($sectionId === null || $validator->errors()->has('section_id')) {
                    return;
                }

                $section = Section::query()->find($sectionId);

                if ($section !== null && $this->user()->cannot('enrollIn', [Learner::class, $section])) {
                    $validator->errors()->add('section_id', __('You can only enroll learners in your advisory section.'));
                }
            },
        ];
    }

    protected function prepareForValidation(): void
    {
        $guardians = $this->input('guardians', []);

        if (! is_array($guardians)) {
            return;
        }

        $guardians = collect($guardians)
            ->map(function (mixed $guardian): mixed {
                if (! is_array($guardian)) {
                    return $guardian;
                }

                if (PhMobileNumber::isValid($guardian['mobile_number'] ?? null)) {
                    $guardian['mobile_number'] = PhMobileNumber::normalize($guardian['mobile_number']);
                }

                return $guardian;
            })
            ->all();

        $this->merge(['guardians' => $guardians]);
    }
}
