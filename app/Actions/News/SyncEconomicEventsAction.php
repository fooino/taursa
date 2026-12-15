<?php

namespace App\Actions\News;

use App\Models\EconomicEvent;
use App\Services\News\EconomicCalendarManager;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

final readonly class SyncEconomicEventsAction
{
    private const string LAST_SYNC_CACHE_KEY = 'economic-calendar:last-sync';

    public function __construct(private EconomicCalendarManager $calendarManager) {}

    /**
     * Fetch and upsert high and medium-impact events, at most once per configured TTL.
     */
    public function execute(bool $force = false): int
    {
        $ttlMinutes = max(1, (int) config('news.sync_ttl_minutes', 30));

        $lastSync = Cache::get(key: self::LAST_SYNC_CACHE_KEY, default: null);

        if (
            $force === false &&
            is_string($lastSync) &&
            strtotime($lastSync) > strtotime(nowUtc()) - ($ttlMinutes * 60)
        ) {
            return 0;
        }

        $lock = Cache::lock(name: 'economic-calendar:sync', seconds: 60);

        if (!$lock->get()) {
            return 0;
        }

        try {

            $from = date(STANDARD_DATE_TIME_FORMAT, strtotime('monday this week'));
            $to = date(STANDARD_DATE_TIME_FORMAT, strtotime('sunday this week 23:59:59'));

            $events = $this->calendarManager->fetch(from: $from, to: $to);

            DB::transaction(function () use ($events): void {

                foreach ($events as $event) {

                    EconomicEvent::query()->updateOrCreate(
                        attributes: [
                            'source'      => $event->source->value,
                            'external_id' => $event->externalId,
                        ],
                        values: [
                            'title'        => $event->title,
                            'currency'     => $event->currency,
                            'impact'       => $event->impact->value,
                            'scheduled_at' => $event->scheduledAt,
                            'actual'       => $event->actual,
                            'forecast'     => $event->forecast,
                            'previous'     => $event->previous,
                            'unit'         => $event->unit,
                            'raw'          => $event->raw,
                        ],
                    );
                }
            });

            Cache::put(
                key: self::LAST_SYNC_CACHE_KEY,
                value: nowUtc(),
                ttl: 172800,
            );

            return count($events);

            // 
        } finally {
            $lock->release();
        }
    }

    /**
     * Return when the calendar was last refreshed.
     */
    public function lastSyncedAt(): string|null
    {
        $value = Cache::get(self::LAST_SYNC_CACHE_KEY);

        if (!is_string($value)) {
            return null;
        }

        return $value;
    }
}
