<?php

namespace Tests\Unit\Models;

use App\Models\EconomicEvent;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('Economic event model', function (): void {

    it('serializes the factory attributes, casts and label', function (): void {

        $event = EconomicEvent::factory()->create([
            'source'       => 'forexfactory',
            'external_id'  => 'event-1',
            'title'        => 'Non-Farm Payrolls',
            'currency'     => 'USD',
            'impact'       => 'high',
            'scheduled_at' => '2026-12-12 13:30:00',
            'actual'       => '250K',
            'forecast'     => '200K',
            'previous'     => '180K',
            'unit'         => 'K',
            'raw'          => ['url' => 'https://example.test/event-1'],
        ]);

        expect($event->source)->toBe('forexfactory')
            ->and($event->external_id)->toBe('event-1')
            ->and($event->title)->toBe('Non-Farm Payrolls')
            ->and($event->currency)->toBe('USD')
            ->and($event->impact)->toBe('high')
            ->and($event->scheduled_at)->toBeInstanceOf(CarbonImmutable::class)
            ->and($event->scheduled_at->format('Y-m-d H:i:s'))->toBe('2026-12-12 13:30:00')
            ->and($event->actual)->toBe('250K')
            ->and($event->forecast)->toBe('200K')
            ->and($event->previous)->toBe('180K')
            ->and($event->unit)->toBe('K')
            ->and($event->raw)->toBe(['url' => 'https://example.test/event-1'])
            ->and($event->label())->toBe('Non-Farm Payrolls');
    });

    it('filters events between two utc timestamps', function (): void {

        EconomicEvent::factory()->create(['scheduled_at' => '2026-12-12 10:00:00']);
        $inside = EconomicEvent::factory()->create(['scheduled_at' => '2026-12-12 12:00:00']);
        EconomicEvent::factory()->create(['scheduled_at' => '2026-12-12 14:00:00']);

        $from = CarbonImmutable::parse('2026-12-12 11:00:00');
        $to = CarbonImmutable::parse('2026-12-12 13:00:00');

        expect(EconomicEvent::query()->betweenUtc($from, $to)->pluck('id')->all())->toBe([$inside->id]);
    });
});
