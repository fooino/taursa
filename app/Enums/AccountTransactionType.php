<?php

namespace App\Enums;

enum AccountTransactionType: string
{
    case Deposit = 'deposit';
    case Withdrawal = 'withdrawal';

    public function label(): string
    {
        return match ($this) {
            self::Deposit    => 'Deposit',
            self::Withdrawal => 'Withdrawal',
        };
    }

    public function sign(): string
    {
        return $this === self::Deposit ? '+' : '-';
    }

    public function color(): string
    {
        return match ($this) {
            self::Deposit    => 'text-positive',
            self::Withdrawal => 'text-negative',
        };
    }

    public function badge(): string
    {
        return $this === self::Deposit ? 'positive' : 'negative';
    }
}
