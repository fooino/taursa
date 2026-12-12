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
            ->assertSee('Grow your vocabulary');
    });

    it('a tag can be created, renamed and deleted', function (): void {
        Livewire::test(TagsIndex::class)
            ->set('newTagName', 'early entry')
            ->call('createTag')
            ->assertHasNoErrors();

        $tag = Tag::query()->firstOrFail();

        Livewire::test(TagsIndex::class)
            ->call('startEditing', $tag->id)
            ->set('editingName', 'Early entry')
            ->call('saveEdit')
            ->assertHasNoErrors();

        expect($tag->fresh()->name)->toBe('Early entry');

        Livewire::test(TagsIndex::class)
            ->call('requestDelete', $tag->id)
            ->call('deleteTag');

        expect(Tag::query()->count())->toBe(0);
    });
});
