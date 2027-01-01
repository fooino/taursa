<?php

namespace Tests\Unit\Models;

use App\Models\Tag;
use App\Models\Trade;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('Tag model', function (): void {

    it('serializes the factory attributes and label', function (): void {

        $tag = Tag::factory()->create([
            'name'  => 'Breakout',
            'color' => '#ffd60a',
        ]);

        expect($tag->name)->toBe('Breakout')
            ->and($tag->color)->toBe('#ffd60a')
            ->and($tag->label())->toBe('Breakout');
    });

    it('falls back to the default color when the stored color is missing', function (): void {

        $tag = Tag::factory()->create(['color' => null]);

        expect($tag->color)->toBe(Tag::DEFAULT_COLOR);
    });

    it('belongs to many trades', function (): void {

        $tag = Tag::factory()->create();
        $trade = Trade::factory()->create();

        $tag->trades()->attach($trade->id);

        expect($tag->trades()->pluck('id')->all())->toBe([$trade->id]);
    });

    it('filters tags by name with the search scope', function (): void {

        $breakout = Tag::factory()->create(['name' => 'Breakout']);
        Tag::factory()->create(['name' => 'Reversal']);

        expect(Tag::query()->search(' break ')->pluck('id')->all())->toBe([$breakout->id])
            ->and(Tag::query()->search('   ')->count())->toBe(2);
    });

    it('filters tags by exact name with the forName scope', function (): void {

        $breakout = Tag::factory()->create(['name' => 'Breakout']);
        Tag::factory()->create(['name' => 'Breakout Retest']);

        expect(Tag::query()->forName('Breakout')->pluck('id')->all())->toBe([$breakout->id])
            ->and(Tag::query()->forName(null)->count())->toBe(2);
    });

    it('filters tags by ids with the forIds scope', function (): void {

        $first = Tag::factory()->create();
        $second = Tag::factory()->create();
        Tag::factory()->create();

        expect(Tag::query()->forIds([$first->id, $second->id])->orderBy('id')->pluck('id')->all())
            ->toBe([$first->id, $second->id])
            ->and(Tag::query()->forIds($first->id)->pluck('id')->all())->toBe([$first->id])
            ->and(Tag::query()->forIds(null)->count())->toBe(3)
            ->and(Tag::query()->forIds([])->count())->toBe(3);
    });

    it('soft deletes and restores', function (): void {

        $tag = Tag::factory()->create();

        $tag->delete();

        expect(Tag::query()->find($tag->id))->toBeNull()
            ->and(Tag::withTrashed()->findOrFail($tag->id)->trashed())->toBeTrue();

        Tag::withTrashed()->findOrFail($tag->id)->restore();

        expect(Tag::query()->find($tag->id))->not->toBeNull();
    });
});
