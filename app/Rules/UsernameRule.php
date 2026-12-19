<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class UsernameRule implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (
            !is_string($value) ||
            !preg_match(RegexPatterns::USERNAME, $value)
        ) {
            $fail(__('validation.custom.username_only', [
                'attribute' => $attribute,
            ]));
        }
    }
}