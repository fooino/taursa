<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Schema;

describe('Timezone storage', function (): void {

    it('timezone is never persisted on the user or trade tables', function (): void {
        expect(Schema::hasColumn('users', 'timezone'))->toBeFalse()
            ->and(Schema::hasColumn('trades', 'timezone'))->toBeFalse();
    });
});
