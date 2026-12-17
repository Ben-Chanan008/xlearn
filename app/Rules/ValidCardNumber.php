<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ValidCardNumber implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param  \Closure(string, ?string=): \Illuminate\Translation\PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        // Luhn checksum: double every second digit from the right
        $sum = 0;
        foreach (array_reverse(str_split((string) $value)) as $i => $digit) {
            $digit = (int) $digit * ($i % 2 ? 2 : 1);
            $sum += $digit > 9 ? $digit - 9 : $digit;
        }

        if ($sum % 10 !== 0) {
            $fail('The card number is not valid.');
        }
    }
}
