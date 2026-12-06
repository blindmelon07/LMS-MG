<?php

namespace App\Http\Requests\Admin;

use App\Enums\Role;
use App\Models\Section;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SectionRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Section|null $section */
        $section = $this->route('section');

        return [
            'school_year_id' => ['required', 'exists:school_years,id'],
            'grade_level_id' => ['required', 'exists:grade_levels,id'],
            'name' => [
                'required', 'string', 'max:100',
                Rule::unique(Section::class)
                    ->where('school_year_id', $this->input('school_year_id'))
                    ->where('grade_level_id', $this->input('grade_level_id'))
                    ->ignore($section?->id),
            ],
            'adviser_id' => [
                'nullable',
                Rule::exists(User::class, 'id')->where('role', Role::Teacher->value),
                Rule::unique(Section::class, 'adviser_id')
                    ->where('school_year_id', $this->input('school_year_id'))
                    ->ignore($section?->id),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.unique' => __('This grade level already has a section with that name.'),
            'adviser_id.unique' => __('This teacher is already an adviser of another section this school year.'),
        ];
    }
}
