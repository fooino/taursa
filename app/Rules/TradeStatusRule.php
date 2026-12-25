<?php

namespace App\Rules;

use App\Enums\TradeStatus;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Closure;

final class TradeStatusRule implements DataAwareRule, ValidationRule
{
    /**
     * @var array<string, mixed>
     */
    private array $data = [];

    public function __construct(
        private readonly bool $requiresExit,
        private readonly string $exitedLots,
    ) {}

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
        $status = TradeStatus::tryFrom((string) $value);

        if ($status === null) {
            return;
        }

        if (
            $status->isUnfilled() &&
            !isZero($this->exitedLots)
        ) {

            $fail('A trade with exits can not be marked unfilled.');

            return;
        }

        if ($status !== TradeStatus::Closed) {
            return;
        }

        $lotSize = $this->data['lot_size'] ?? null;

        if (!is_numeric($lotSize)) {
            return;
        }

        if ($this->requiresExit) {

            $exitLots = ($this->data['exit_lots'] ?? null) === null ? (string) $lotSize : (string) $this->data['exit_lots'];

            if (
                !is_numeric($exitLots) ||
                !equal($exitLots, (string) $lotSize)
            ) {

                $fail('A trade created as closed must exit the full lot size.');
            }

            return;
        }

        if (!equal($this->exitedLots, (string) $lotSize)) {

            $fail('A closed trade must be fully exited.');
        }
    }
}
