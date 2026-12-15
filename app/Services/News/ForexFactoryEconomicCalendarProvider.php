<?php

namespace App\Services\News;

use App\Domain\Contracts\EconomicCalendarProvider;
use App\Domain\Data\EconomicEventData;
use App\Domain\Exceptions\EconomicCalendarUnavailableException;
use App\Enums\EconomicEventImpact;
use App\Enums\EconomicEventSource;
use Illuminate\Support\Facades\Http;
use Throwable;

final readonly class ForexFactoryEconomicCalendarProvider implements EconomicCalendarProvider
{
    /**
     * Fetch the free Forex Factory weekly JSON feed.
     */
    public function fetch(string $from, string $to): array
    {
        try {
            $response = Http::timeout(15)
                ->acceptJson()
                ->get((string) config('news.drivers.forexfactory.url'))
                ->throw();
        } catch (Throwable $exception) {
            throw new EconomicCalendarUnavailableException(
                message: 'The free Forex Factory calendar feed is unavailable right now.',
                previous: $exception,
            );
        }

        $payload = $response->json();

        if (!is_array($payload)) {
            throw new EconomicCalendarUnavailableException(message: 'The economic calendar feed returned an unexpected payload.');
        }

        $events = [];

        foreach ($payload as $row) {
            if (!is_array($row)) {
                continue;
            }

            $impact = EconomicEventImpact::tryFrom(strtolower(trim((string) ($row['impact'] ?? ''))));

            if (!in_array($impact, [EconomicEventImpact::High, EconomicEventImpact::Medium], true)) {
                continue;
            }

            try {
                $rawDate = trim((string) ($row['date'] ?? ''));
                $timestamp = strtotime($rawDate);

                if ($timestamp === false) {
                    continue;
                }

                $scheduledAt = gmdate(STANDARD_DATE_TIME_FORMAT, $timestamp);
            } catch (Throwable) {
                continue;
            }

            if ($scheduledAt < $from || $scheduledAt > $to) {
                continue;
            }

            $title = trim((string) ($row['title'] ?? ''));
            $currency = strtoupper(trim((string) ($row['country'] ?? '')));

            if ($title === '' || $currency === '') {
                continue;
            }

            $events[] = new EconomicEventData(
                source: EconomicEventSource::ForexFactory,
                externalId: sha1($scheduledAt . '|' . $currency . '|' . $title),
                title: $title,
                currency: $currency,
                scheduledAt: $scheduledAt,
                impact: $impact,
                actual: $this->stringValue($row['actual'] ?? null),
                forecast: $this->stringValue($row['forecast'] ?? null),
                previous: $this->stringValue($row['previous'] ?? null),
                unit: $this->stringValue($row['unit'] ?? null),
                raw: $row,
            );
        }

        return $events;
    }

    private function stringValue(mixed $value): string|null
    {
        if ($value === null) {
            return null;
        }

        $string = trim((string) $value);

        return $string === '' ? null : $string;
    }
}
