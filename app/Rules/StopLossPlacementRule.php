<?php

namespace App\Rules;

use App\Enums\Direction;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Closure;

final class StopLossPlacementRule implements DataAwareRule, ValidationRule
{
    /**
     * @var array<string, mixed>
     */
    private array $data = [];

    /**
     * @param  array<string, mixed>  $data
     */
    public function setData(array $data): static
    {
        $this->data = $data;

        return $this;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $direction = Direction::tryFrom((string) ($this->data['direction'] ?? ''));

        $entryPrice = $this->data['entry_price'] ?? null;

        if (
            $direction === null ||
            !is_numeric($value) ||
            !is_numeric($entryPrice) ||
            lessThanOrEqual($value, 0) ||
            lessThanOrEqual($entryPrice, 0)
        ) {
            return;
        }

        if (equal($value, $entryPrice)) {

            $fail('Stop loss must differ from entry price.');

            return;
        }

        if (
            $direction === Direction::Buy &&
            greaterThanOrEqual($value, $entryPrice)
        ) {

            $fail('For a buy, the stop loss must be below entry.');

            return;
        }

        if (
            $direction === Direction::Sell &&
            lessThanOrEqual($value, $entryPrice)
        ) {

            $fail('For a sell, the stop loss must be above entry.');
        }
    }
}
