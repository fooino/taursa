<?php

namespace App\Actions\Trades;

use App\Models\TradeAttachment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

final readonly class DeleteTradeAttachmentAction
{
    /**
     * Delete a screenshot from storage and from the trade.
     */
    public function execute(TradeAttachment $attachment): void
    {
        Storage::disk(name: $attachment->disk)->delete(paths: $attachment->path);

        DB::transaction(function () use ($attachment): void {
            $attachment->delete();
        });
    }
}
