<?php

namespace App\Rules;

use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Closure;

final class ExitLotsMatchesPositionRule implements DataAwareRule, ValidationRule
{
    /**
     * @var array<string, mixed>
     */
    private array $data = [];

    public function __construct(private readonly bool $requiresExit) {}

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
        $lotSize = $this->data['lot_size'] ?? null;

        if (
            !$this->requiresExit ||
            $value === null ||
            !is_numeric($value) ||
            !is_numeric($lotSize)
        ) {
            return;
        }

        if (!equal((string) $value, (string) $lotSize)) {

            $fail('A trade created as closed must exit the full lot size.');
        }
    }
}
