<?php

namespace App\Domain\Data;

use Carbon\CarbonImmutable;

final readonly class DailyNoteData
{
    public function __construct(
        public CarbonImmutable $date,
        public string|null $preSessionNotes = null,
        public string|null $postSessionNotes = null,
        public string|null $marketNotes = null,
    ) {}
}
