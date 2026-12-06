<?php

namespace App\Rules;

use App\Support\PhMobileNumber;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

class PhilippineMobileNumber implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! PhMobileNumber::isValid($value)) {
            $fail('The :attribute must be a valid Philippine mobile number (e.g. 09171234567).');
        }
    }
}
