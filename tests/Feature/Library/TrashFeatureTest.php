<?php

namespace Tests\Feature\Library;

use App\Livewire\Trash\Index as TrashIndex;
use App\Models\Account;
use App\Models\Tag;
use Livewire\Livewire;

describe('Trash', function (): void {

    it('lists and restores trashed records using their labels', function (): void {

        $account = Account::factory()->create();
        $account->delete();

        Livewire::test(TrashIndex::class)
            ->assertSee('Account: ' . $account->label())
            ->call('restore', $account->id)
            ->assertDispatched('notify');

        expect(Account::query()->find($account->id))->not->toBeNull();

        $tag = Tag::factory()->create(['name' => 'Early entry']);
        $tag->delete();

        Livewire::test(TrashIndex::class)
            ->set('type', 'tags')
            ->assertSee('Tag: Early entry')
            ->call('restore', $tag->id);

        expect(Tag::query()->find($tag->id))->not->toBeNull();
    });
});
