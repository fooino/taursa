<?php

namespace App\Domain\Data;

use App\Enums\AccountTransactionType;

final readonly class AccountTransactionData
{
    public function __construct(
        public AccountTransactionType $type,
        public string $amount,
        public string $occurredAt,
        public string|null $note = null,
    ) {}
}
