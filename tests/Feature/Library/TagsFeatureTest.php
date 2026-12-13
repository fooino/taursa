<?php

namespace Tests\Feature\Library;

use App\Livewire\Tags\Index as TagsIndex;
use App\Models\Tag;
use App\Models\User;
use Livewire\Livewire;

describe('Tag CRUD', function (): void {

    it('tags page renders for the authenticated user', function (): void {
        $this->actingAs(User::factory()->create())
            ->get('/tags')
            ->assertOk()
            ->assertSee('Tags')
            ->assertSee('Add tag');
    });

    it('a tag can be created, renamed and deleted', function (): void {
        Livewire::test(TagsIndex::class)
            ->call('create')
            ->set('name', 'early entry')
            ->call('save')
            ->assertHasNoErrors();

        $tag = Tag::query()->firstOrFail();

        Livewire::test(TagsIndex::class)
            ->call('edit', $tag->id)
            ->set('name', 'Early entry')
            ->call('save')
            ->assertHasNoErrors();

        expect($tag->fresh()->name)->toBe('Early entry');

        Livewire::test(TagsIndex::class)
            ->call('requestDelete', $tag->id)
            ->call('deleteTag');

        expect(Tag::query()->count())->toBe(0);
    });
});
