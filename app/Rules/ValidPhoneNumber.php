<?php

namespace App\Rules;

use App\Services\PhoneNumberService;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ValidPhoneNumber implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || app(PhoneNumberService::class)->normalize($value) === null) {
            $fail('Enter a valid Tanzanian mobile number starting with 06 or 07.');
        }
    }
}
