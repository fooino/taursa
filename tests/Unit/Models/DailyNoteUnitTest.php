<?php

namespace Tests\Unit\Models;

use App\Models\DailyNote;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('Daily note model', function (): void {

    it('serializes the factory attributes, casts and label', function (): void {

        $note = DailyNote::factory()->create([
            'note_date'          => '2026-12-01',
            'pre_session_notes'  => 'Review the economic calendar.',
            'post_session_notes' => 'Followed the plan.',
            'market_notes'       => 'Low volatility.',
        ]);

        expect($note->note_date)->toBeInstanceOf(CarbonImmutable::class)
            ->and($note->note_date->format('Y-m-d'))->toBe('2026-12-01')
            ->and($note->pre_session_notes)->toBe('Review the economic calendar.')
            ->and($note->post_session_notes)->toBe('Followed the plan.')
            ->and($note->market_notes)->toBe('Low volatility.')
            ->and($note->label())->toBe('2026-12-01');
    });

    it('creates a valid note with the default factory state', function (): void {

        $note = DailyNote::factory()->create();

        expect($note->exists)->toBeTrue()
            ->and($note->note_date)->toBeInstanceOf(CarbonImmutable::class)
            ->and($note->label())->toBe($note->note_date->format('Y-m-d'));
    });

    it('falls back to a default label when there is no note date', function (): void {

        $note = DailyNote::factory()->make(['note_date' => null]);

        expect($note->label())->toBe('Daily note');
    });
});
