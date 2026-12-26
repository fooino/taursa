<?php

namespace App\Rules;

use App\Models\Trade;
use Illuminate\Contracts\Validation\ValidationRule;
use Closure;

final class ExitLotsWithinRemainingRule implements ValidationRule
{
    public function __construct(private readonly Trade $trade) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null) {
            return;
        }

        $remaining = subtract($this->trade->lot_size, $this->trade->exited_lots);

        if (!lessThanOrEqual((string) $value, $remaining)) {
            $fail('The exit lot can not exceed the remaining position.');
        }
    }
}
