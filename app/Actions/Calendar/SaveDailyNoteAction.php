<?php

namespace App\Actions\Calendar;

use App\Domain\Data\DailyNoteData;
use App\Models\DailyNote;
use Illuminate\Support\Facades\DB;

final readonly class SaveDailyNoteAction
{
    public function execute(DailyNoteData $data): DailyNote
    {
        return DB::transaction(function () use ($data): DailyNote {
            return DailyNote::query()->updateOrCreate(
                attributes: ['note_date' => $data->date->toDateString()],
                values: [
                    'pre_session_notes'  => $data->preSessionNotes,
                    'post_session_notes' => $data->postSessionNotes,
                    'market_notes'       => $data->marketNotes,
                ],
            );
        });
    }
}
