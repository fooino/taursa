<?php

namespace Tests\Unit\Models;

use App\Models\ActivityLog;
use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Date;

uses(RefreshDatabase::class);

describe('Activity log model', function (): void {

    it('serializes the factory attributes and accessors', function (): void {

        $activity = ActivityLog::factory()->create([
            'event'       => 'created',
            'description' => 'Account was created',
        ]);

        expect($activity->event)->toBe('created')
            ->and($activity->description)->toBe('Account was created')
            ->and($activity->event_label)->toBe('Created')
            ->and($activity->event_variant)->toBe('positive')
            ->and($activity->event_icon)->toBe('plus')
            ->and($activity->subject_type_label)->toBe('Record')
            ->and($activity->subject_label)->toBeNull()
            ->and($activity->subject_title)->toBe('Record')
            ->and($activity->causer_label)->toBe('System')
            ->and($activity->label())->toBe('Record');
    });

    it('formats change sets, old values and new values', function (): void {

        $activity = ActivityLog::factory()->create([
            'attribute_changes' => [
                'old'        => ['name' => 'Old name'],
                'attributes' => ['name' => 'New name', 'note' => null],
            ],
        ]);

        expect($activity->change_set)->toBe([
            'old'        => ['name' => 'Old name'],
            'attributes' => ['name' => 'New name', 'note' => null],
        ])
            ->and($activity->old_values)->toBe(['name' => 'Old name'])
            ->and($activity->new_values)->toBe(['name' => 'New name', 'note' => null])
            ->and($activity->display_changes)->toBe([
                [
                    'field'   => 'name',
                    'label'   => 'Name',
                    'old'     => 'Old name',
                    'new'     => 'New name',
                    'has_old' => true,
                ],
                [
                    'field'   => 'note',
                    'label'   => 'Note',
                    'old'     => '—',
                    'new'     => '—',
                    'has_old' => false,
                ],
            ])
            ->and($activity->change_set_pretty)->toBe(jsonEncodePretty($activity->change_set));
    });

    it('belongs to a subject and a causer', function (): void {

        $company = Company::factory()->create(['name' => 'Combat Capital Markets Ltd']);
        $user = User::factory()->create(['name' => 'Jane Trader']);

        $activity = ActivityLog::factory()->create([
            'subject_type' => Company::class,
            'subject_id'   => $company->id,
            'causer_type'  => User::class,
            'causer_id'    => $user->id,
            'event'        => 'updated',
        ]);

        expect($activity->subject->is($company))->toBeTrue()
            ->and($activity->causer->is($user))->toBeTrue()
            ->and($activity->subject_type_label)->toBe('Company')
            ->and($activity->subject_label)->toBe('Combat Capital Markets Ltd')
            ->and($activity->subject_title)->toBe('Company · Combat Capital Markets Ltd')
            ->and($activity->causer_label)->toBe('Jane Trader')
            ->and($activity->label())->toBe('Company · Combat Capital Markets Ltd');
    });

    it('filters by event and subject type with scopes', function (): void {

        $imported = ActivityLog::factory()->create([
            'event'        => 'imported',
            'subject_type' => 'App\Models\DailyNote',
            'subject_id'   => 1,
        ]);

        $exported = ActivityLog::factory()->create([
            'event'        => 'exported',
            'subject_type' => 'App\Models\Company',
            'subject_id'   => 1,
        ]);

        expect(ActivityLog::query()->forEvent('imported')->pluck('id')->all())->toBe([$imported->id])
            ->and(ActivityLog::query()->forEvent(null)->count())->toBe(2)
            ->and(ActivityLog::query()->forSubjectType('App\Models\DailyNote')->pluck('id')->all())->toBe([$imported->id])
            ->and(ActivityLog::query()->forSubjectType('')->count())->toBe(2)
            ->and(ActivityLog::query()->forSubjectType('App\Models\Company')->pluck('id')->all())->toBe([$exported->id]);
    });

    it('filters by created date with fromDate and toDate scopes', function (): void {

        $activity = ActivityLog::factory()->create([
            'created_at' => '2030-06-15 12:00:00',
        ]);

        expect(ActivityLog::query()->fromDate('2030-06-10')->pluck('id')->all())->toBe([$activity->id])
            ->and(ActivityLog::query()->toDate('2030-06-20')->pluck('id')->all())->toBe([$activity->id])
            ->and(ActivityLog::query()->fromDate('2030-06-16')->count())->toBe(0)
            ->and(ActivityLog::query()->toDate('2030-06-14')->count())->toBe(0)
            ->and(ActivityLog::query()->fromDate(null)->count())->toBe(1)
            ->and(ActivityLog::query()->toDate('')->count())->toBe(1)
            ->and($activity->created_at->isSameDay(Date::parse('2030-06-15')))->toBeTrue();
    });
});
