<?php

namespace App\Actions\Trades;

use App\Models\Trade;
use Illuminate\Support\Facades\DB;

final readonly class DeleteTradeAction
{
    /**
     * Soft-delete a trade so an accidental deletion remains recoverable.
     */
    public function execute(Trade $trade): void
    {
        DB::transaction(function () use ($trade): void {
            $trade->delete();
        });
    }
}
