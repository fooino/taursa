<?php

namespace App\Actions\Imports;

use App\Domain\Data\Import\ImportResult;
use App\Services\Imports\Mt5\Mt5StatementImporter;
use Illuminate\Support\Facades\DB;

final readonly class ImportMt5StatementAction
{
    public function __construct(private Mt5StatementImporter $importer) {}

    /**
     * Commit an MT5 statement import in a single transaction.
     */
    public function execute(
        string $contents,
        int $accountId,
        string $statementTimezone,
        bool $includeCancelledOrders,
        string $originalFilename,
    ): ImportResult {
        return DB::transaction(
            callback: fn(): ImportResult => $this->importer->import(
                contents: $contents,
                accountId: $accountId,
                statementTimezone: $statementTimezone,
                includeCancelledOrders: $includeCancelledOrders,
                originalFilename: $originalFilename,
            ),
            attempts: 3,
        );
    }
}
