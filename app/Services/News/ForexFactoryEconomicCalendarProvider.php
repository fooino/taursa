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
        return $this->eventsFromPayload(
            payload: $this->requestPayload(),
            from: $from,
            to: $to,
        );
    }

    /**
     * Download and decode the weekly feed.
     *
     * @return array<int, mixed>
     */
    private function requestPayload(): array
    {
        try {

            $response = Http::timeout(seconds: 15)
                ->acceptJson()
                ->get((string) config('news.drivers.forexfactory.url'))
                ->throw();

            //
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

        return $payload;
    }

    /**
     * Map feed rows to normalized events inside the requested range.
     *
     * @param  array<int, mixed>  $payload
     * @return list<EconomicEventData>
     */
    private function eventsFromPayload(array $payload, string $from, string $to): array
    {
        $events = [];

        foreach ($payload as $row) {

            if (!is_array($row)) {
                continue;
            }

            $row = prepareInput(value: $row);

            if (!is_array($row)) {
                continue;
            }

            $impact = EconomicEventImpact::tryFrom(value: strtolower((string) ($row['impact'] ?? '')));

            if (!in_array(needle: $impact, haystack: [EconomicEventImpact::High, EconomicEventImpact::Medium], strict: true)) {

                continue;
            }

            $rawDate = (string) ($row['date'] ?? '');
            $timestamp = strtotime($rawDate);

            if ($timestamp === false) {
                continue;
            }

            $scheduledAt = date(STANDARD_DATE_TIME_FORMAT, $timestamp);

            if ($scheduledAt < $from || $scheduledAt > $to) {
                continue;
            }

            $title = (string) ($row['title'] ?? '');
            $currency = strtoupper((string) ($row['country'] ?? ''));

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
