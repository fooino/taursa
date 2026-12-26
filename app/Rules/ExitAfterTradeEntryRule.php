<?php

namespace App\Rules;

use App\Models\Trade;
use Illuminate\Contracts\Validation\ValidationRule;
use Closure;

final class ExitAfterTradeEntryRule implements ValidationRule
{
    public function __construct(private readonly Trade $trade) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (
            $value === null ||
            $this->trade->opened_at === null
        ) {
            return;
        }

        if ($value < $this->trade->opened_at) {
            $fail('The exit time can not be before the entry time.');
        }
    }
}
