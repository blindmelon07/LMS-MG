<?php

namespace App\Http\Requests\Assessments;

use App\Models\Assessment;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RecordScoresRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->assessment());
    }

    /**
     * Each row is one learner: either a raw score, or the item numbers answered correctly.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $assessment = $this->assessment();
        $enrolledLearnerIds = $assessment->section->enrollments()->pluck('learner_id')->all();

        return [
            'scores' => ['required', 'array'],
            'scores.*.learner_id' => ['required', 'integer', 'distinct', Rule::in($enrolledLearnerIds)],
            'scores.*.score' => ['nullable', 'numeric', 'min:0', 'max:'.$assessment->total_items],
            'scores.*.absent' => ['boolean'],
            'scores.*.correct_items' => ['array'],
            'scores.*.correct_items.*' => ['integer', 'distinct', 'between:1,'.$assessment->total_items],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'scores.*.score.max' => __('A score cannot be higher than the number of items (:max).'),
            'scores.*.learner_id.in' => __('One of the learners is not enrolled in this section.'),
        ];
    }

    public function assessment(): Assessment
    {
        /** @var Assessment */
        return $this->route('assessment');
    }
}
