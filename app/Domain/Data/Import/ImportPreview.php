<?php

namespace App\Domain\Data\Import;

/**
 * Safe, display-oriented summary of a statement before committing it.
 */
final readonly class ImportPreview
{
    /**
     * @param  list<string>  $warnings
     * @param  list<string>  $unresolvedSymbols
     */
    public function __construct(
        public StatementHeader $header,
        public int $positionCount,
        public int $orderCount,
        public int $importablePositions,
        public int $importableOrders,
        public int $duplicateCount,
        public array $unresolvedSymbols,
        public array $warnings,
        public string|null $firstOpenedAtUtc,
        public string|null $lastClosedAtUtc,
        public int $accountId,
        public float $statementUtcOffset,
        public bool $includeCancelledOrders,
    ) {}

    /**
     * Flatten the preview for Livewire's public state.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'account_holder'           => $this->header->accountHolder,
            'account_number'           => $this->header->accountNumber,
            'company'                  => $this->header->company,
            'currency'                 => $this->header->currency,
            'server'                   => $this->header->server,
            'account_type'             => $this->header->accountType,
            'generated_at_local'       => $this->header->generatedAtLocal,
            'position_count'           => $this->positionCount,
            'order_count'              => $this->orderCount,
            'importable_positions'     => $this->importablePositions,
            'importable_orders'        => $this->importableOrders,
            'duplicate_count'          => $this->duplicateCount,
            'unresolved_symbols'       => $this->unresolvedSymbols,
            'warnings'                 => $this->warnings,
            'first_opened_at_utc'      => $this->firstOpenedAtUtc === null ? null : $this->firstOpenedAtUtc . ' UTC',
            'last_closed_at_utc'       => $this->lastClosedAtUtc === null ? null : $this->lastClosedAtUtc . ' UTC',
            'account_id'               => $this->accountId,
            'statement_utc_offset'     => $this->statementUtcOffset,
            'include_cancelled_orders' => $this->includeCancelledOrders,
        ];
    }
}
