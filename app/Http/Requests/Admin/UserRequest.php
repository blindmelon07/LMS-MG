<?php

namespace App\Http\Requests\Admin;

use App\Enums\Role;
use App\Models\User;
use App\Rules\PhilippineMobileNumber;
use App\Support\PhMobileNumber;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UserRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var User|null $user */
        $user = $this->route('user');

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'string', 'email', 'max:255', Rule::unique(User::class)->ignore($user?->id)],
            'mobile_number' => ['required', 'string', new PhilippineMobileNumber],
            'role' => ['required', Rule::enum(Role::class)],
        ];
    }

    protected function prepareForValidation(): void
    {
        if (PhMobileNumber::isValid($this->input('mobile_number'))) {
            $this->merge(['mobile_number' => PhMobileNumber::normalize($this->input('mobile_number'))]);
        }
    }
}
