<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

final class LotSizeCoversExitsRule implements ValidationRule
{
    public function __construct(private readonly string $exitedLots) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_numeric($value) && greaterThan($this->exitedLots, (string) $value)) {
            $fail('Lot size can not be smaller than the already exited lots.');
        }
    }
}
