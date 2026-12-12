<?php

namespace App\Domain\Data;

use App\Enums\AccountTransactionType;
use Carbon\CarbonImmutable;

final readonly class AccountTransactionData
{
    public function __construct(
        public AccountTransactionType $type,
        public string $amount,
        public CarbonImmutable $occurredAt,
        public string|null $note = null,
    ) {}
}
