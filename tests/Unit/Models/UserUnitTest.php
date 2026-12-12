<?php

namespace Tests\Unit\Models;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

describe('User model', function (): void {

    it('serializes the factory attributes and label', function (): void {

        $user = User::factory()->create([
            'name'  => 'Jane Trader',
            'email' => 'jane@example.com',
        ]);

        expect($user->name)->toBe('Jane Trader')
            ->and($user->email)->toBe('jane@example.com')
            ->and($user->label())->toBe('Jane Trader');
    });

    it('casts the verification timestamp and hashes the password', function (): void {

        $user = User::factory()->create(['password' => 'secret-password']);

        expect($user->email_verified_at)->toBeInstanceOf(CarbonImmutable::class)
            ->and($user->password)->not->toBe('secret-password')
            ->and(Hash::check('secret-password', $user->password))->toBeTrue();
    });

    it('hides the password and remember token when serialized', function (): void {

        $user = User::factory()->create();

        $array = $user->toArray();

        expect($array)->not->toHaveKey('password')
            ->and($array)->not->toHaveKey('remember_token');
    });

    it('returns the initials of the name', function (): void {

        $user = User::factory()->create(['name' => 'Jane Trader']);

        expect($user->initials())->toBe('JT');
    });
});
