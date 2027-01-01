<?php

namespace App\Services\Analytics;

use DateTimeImmutable;
use DateTimeZone;

final readonly class ForexSessionResolver
{
    /**
     * Session definitions by city local time.
     *
     * @var list<array{label: string, timezone: string, open: int, close: int, color: string}>
     */
    private const array SESSIONS = [
        ['label' => 'Tokyo', 'timezone' => 'Asia/Tokyo', 'open' => 9, 'close' => 18, 'color' => 'rgba(100, 210, 255, 0.065)'],
        ['label' => 'London', 'timezone' => 'Europe/London', 'open' => 8, 'close' => 17, 'color' => 'rgba(255, 107, 0, 0.065)'],
        ['label' => 'New York', 'timezone' => 'America/New_York', 'open' => 8, 'close' => 17, 'color' => 'rgba(48, 209, 88, 0.055)'],
    ];

    /**
     * Build session bands intersecting a UTC range.
     *
     * @return list<array{start: int, end: int, label: string, color: string}>
     */
    public function between(string $from, string $to): array
    {
        $fromTs = strtotime($from . ' UTC');
        $toTs = strtotime($to . ' UTC');

        if ($fromTs === false || $toTs === false) {
            return [];
        }

        $utc = new DateTimeZone('UTC');
        $cursor = (new DateTimeImmutable('@' . $fromTs))->setTimezone($utc)->modify('-1 day');
        $endCursor = (new DateTimeImmutable('@' . $toTs))->setTimezone($utc)->modify('+1 day');
        $bands = [];

        while ($cursor <= $endCursor) {
            foreach (self::SESSIONS as $session) {
                $timezone = new DateTimeZone($session['timezone']);
                $localDate = $cursor->setTimezone($timezone)->format('Y-m-d');
                $start = new DateTimeImmutable($localDate . ' ' . $session['open'] . ':00', $timezone);
                $end = new DateTimeImmutable($localDate . ' ' . $session['close'] . ':00', $timezone);
                $startTs = $start->getTimestamp();
                $endTs = $end->getTimestamp();

                if ($endTs <= $fromTs || $startTs >= $toTs) {
                    continue;
                }

                $bands[] = [
                    'start' => $startTs * 1000,
                    'end'   => $endTs * 1000,
                    'label' => $session['label'],
                    'color' => $session['color'],
                ];
            }

            $cursor = $cursor->modify('+1 day');
        }

        return $bands;
    }
}
