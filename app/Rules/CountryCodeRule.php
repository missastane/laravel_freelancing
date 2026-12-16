<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class CountryCodeRule implements ValidationRule
{
    public function validate(
        string $attribute,
        mixed $value,
        Closure $fail
    ): void {
        if (!preg_match('/^[A-Z]{2}$/', $value)) {
            $fail('validation.custom.country_code')->translate();
        }
    }
}