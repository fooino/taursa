<?php

namespace App\Domain\Data;

final readonly class DailyNoteData
{
    public function __construct(
        public string $date,
        public string|null $preSessionNotes = null,
        public string|null $postSessionNotes = null,
        public string|null $marketNotes = null,
    ) {}
}
