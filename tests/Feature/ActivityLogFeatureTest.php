<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\User;
use Spatie\Activitylog\Models\Activity;

describe('Activity log', function (): void {

    it('records create update delete and restore activity for models', function (): void {
        $account = Account::factory()->create(['name' => 'First name']);
        $account->update(['name' => 'Second name']);
        $account->delete();
        $account->restore();

        $events = Activity::query()
            ->where('subject_type', Account::class)
            ->where('subject_id', $account->id)
            ->pluck('event')
            ->all();

        expect($events)->toContain('created', 'updated', 'deleted', 'restored');
    });

    it('renders the activity log page', function (): void {
        $account = Account::factory()->create(['name' => 'Logged account']);
        $account->update(['name' => 'Updated account']);

        $this->actingAs(User::factory()->create())
            ->get('/logs')
            ->assertOk()
            ->assertSee('Activity log')
            ->assertSee('Updated account');
    });


    it('renders the jalali date filters for the tehran timezone', function (): void {
        $this->actingAs(User::factory()->create())
            ->withHeader('X-Timezone', 'Asia/Tehran')
            ->get('/logs')
            ->assertOk()
            ->assertSee('data-jalali-date', false);
    });
});
