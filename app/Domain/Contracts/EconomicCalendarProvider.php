<?php

namespace App\Domain\Contracts;

use App\Domain\Data\EconomicEventData;

interface EconomicCalendarProvider
{
    /**
     * Fetch high and medium-impact events inside a UTC date range.
     *
     * @return list<EconomicEventData>
     */
    public function fetch(string $from, string $to): array;
}
