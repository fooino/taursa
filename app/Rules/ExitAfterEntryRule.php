<?php

namespace App\Rules;

use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Closure;

final class ExitAfterEntryRule implements DataAwareRule, ValidationRule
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
        $openedAt = $this->data['opened_at'] ?? null;

        if (
            !$this->requiresExit ||
            $value === null ||
            $openedAt === null
        ) {
            return;
        }

        if ($value < $openedAt) {

            $fail('The exit time can not be before the entry time.');
        }
    }
}
