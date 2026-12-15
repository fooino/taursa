<?php

namespace Tests\Feature\News;

use App\Actions\News\SyncEconomicEventsAction;
use App\Enums\EconomicEventImpact;
use App\Models\Account;
use App\Models\EconomicEvent;
use App\Models\Symbol;
use App\Models\Trade;
use App\Models\User;
use App\Services\News\ForexFactoryEconomicCalendarProvider;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

function forexFactoryPayload(): array
{
    return [
        [
            'title'    => 'US CPI',
            'country'  => 'USD',
            'date'     => date('Y-m-d', strtotime('monday this week')) . 'T12:30:00-05:00',
            'impact'   => 'High',
            'actual'   => '3.1%',
            'forecast' => '3.0%',
            'previous' => '2.9%',
        ],
        [
            'title'    => 'UK GDP',
            'country'  => 'GBP',
            'date'     => date('Y-m-d', strtotime('tuesday this week')) . 'T07:00:00-05:00',
            'impact'   => 'Medium',
            'actual'   => '0.2%',
            'forecast' => '0.1%',
            'previous' => '0.0%',
        ],
        [
            'title'   => 'Low impact event',
            'country' => 'EUR',
            'date'    => date('Y-m-d', strtotime('wednesday this week')) . 'T09:00:00-05:00',
            'impact'  => 'Low',
        ],
    ];
}

describe('News providers', function (): void {

    it('the free forex factory driver keeps high and medium impact events and normalizes utc', function (): void {
        config(['news.driver' => 'forexfactory']);
        Http::fake([
            'nfs.faireconomy.media/*' => Http::response(forexFactoryPayload()),
        ]);

        $events = app(ForexFactoryEconomicCalendarProvider::class)->fetch(
            from: utcAddDays(nowUtc(), -7),
            to: utcAddDays(nowUtc(), 7),
        );

        expect($events)->toHaveCount(2)
            ->and($events[0]->title)->toBe('US CPI')
            ->and($events[0]->currency)->toBe('USD')
            ->and($events[0]->impact)->toBe(EconomicEventImpact::High)
            ->and($events[0]->scheduledAt)->toBeString()
            ->and($events[1]->title)->toBe('UK GDP')
            ->and($events[1]->impact)->toBe(EconomicEventImpact::Medium);
    });

    it('the sync action upserts high and medium impact events idempotently', function (): void {
        config(['news.driver' => 'forexfactory']);
        Cache::flush();
        Http::fake([
            'nfs.faireconomy.media/*' => Http::response(forexFactoryPayload()),
        ]);

        $sync = app(SyncEconomicEventsAction::class);
        $count = $sync->execute(force: true);

        expect($count)->toBe(2)
            ->and(EconomicEvent::query()->count())->toBe(2)
            ->and($sync->lastSyncedAt())->not->toBeNull();

        $second = $sync->execute(force: true);

        expect($second)->toBe(2)
            ->and(EconomicEvent::query()->count())->toBe(2);
    });

    it('the timeline page renders saved high impact events', function (): void {
        $user = User::factory()->create();
        $account = Account::factory()->create();
        $symbol = Symbol::factory()->gold()->create();

        Trade::factory()->closedWin()->create([
            'account_id' => $account->id,
            'symbol_id'  => $symbol->id,
            'opened_at'  => '2026-12-07 08:00:00',
            'closed_at'  => '2026-12-07 10:00:00',
        ]);

        EconomicEvent::query()->create([
            'source'       => 'forexfactory',
            'external_id'  => 'test-event',
            'title'        => 'US Non-Farm Payrolls',
            'currency'     => 'USD',
            'impact'       => 'high',
            'scheduled_at' => '2026-12-07 13:30:00',
            'actual'       => '200K',
            'forecast'     => '180K',
        ]);

        EconomicEvent::query()->create([
            'source'       => 'forexfactory',
            'external_id'  => 'test-event-medium',
            'title'        => 'UK GDP',
            'currency'     => 'GBP',
            'impact'       => 'medium',
            'scheduled_at' => '2026-12-07 07:00:00',
        ]);

        $this->actingAs($user)
            ->get('/analytics/timeline?date=2026-12-07')
            ->assertOk()
            ->assertSee('Market timeline')
            ->assertSee('US Non-Farm Payrolls')
            ->assertSee('UK GDP')
            ->assertSee('XAUUSD');
    });
});
