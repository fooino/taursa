<?php

namespace App\Services\News;

use App\Domain\Contracts\EconomicCalendarProvider;
use App\Domain\Data\EconomicEventData;
use App\Domain\Exceptions\EconomicCalendarUnavailableException;

final readonly class EconomicCalendarManager
{
    /**
     * Resolve the configured calendar driver.
     */
    public function driver(string|null $name = null): EconomicCalendarProvider
    {
        $name ??= (string) config('news.driver');

        return match ($name) {
            'forexfactory' => app(ForexFactoryEconomicCalendarProvider::class),
            default        => throw new EconomicCalendarUnavailableException(message: sprintf('Unknown economic calendar driver [%s].', $name)),
        };
    }

    /**
     * Fetch high and medium-impact events from the active driver.
     *
     * @return list<EconomicEventData>
     */
    public function fetch(string $from, string $to): array
    {
        return $this->driver()->fetch(from: $from, to: $to);
    }
}
