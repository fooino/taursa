<?php

namespace Tests\Unit\Models;

use App\Enums\ImportStatus;
use App\Enums\TradeSource;
use App\Models\Account;
use App\Models\ImportBatch;
use App\Models\Trade;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('Import batch model', function (): void {

    it('serializes the factory attributes, casts and label', function (): void {

        $account = Account::factory()->create();

        $batch = ImportBatch::factory()->create([
            'account_id'         => $account->id,
            'source'             => TradeSource::Mt5Html,
            'original_filename'  => 'statement.html',
            'status'             => ImportStatus::Completed,
            'statement_timezone' => 'Europe/London',
            'statement_from'     => '2026-12-01 00:00:00',
            'statement_to'       => '2026-12-10 00:00:00',
            'imported_count'     => 12,
            'updated_count'      => 3,
            'skipped_count'      => 1,
            'error_message'      => null,
            'meta'               => ['rows' => 16],
        ]);

        expect($batch->account_id)->toBe($account->id)
            ->and($batch->source)->toBe(TradeSource::Mt5Html)
            ->and($batch->original_filename)->toBe('statement.html')
            ->and($batch->status)->toBe(ImportStatus::Completed)
            ->and($batch->statement_timezone)->toBe('Europe/London')
            ->and($batch->statement_from)->toBeInstanceOf(CarbonImmutable::class)
            ->and($batch->statement_from->format('Y-m-d H:i:s'))->toBe('2026-12-01 00:00:00')
            ->and($batch->statement_to)->toBeInstanceOf(CarbonImmutable::class)
            ->and($batch->statement_to->format('Y-m-d H:i:s'))->toBe('2026-12-10 00:00:00')
            ->and($batch->imported_count)->toBe(12)
            ->and($batch->updated_count)->toBe(3)
            ->and($batch->skipped_count)->toBe(1)
            ->and($batch->meta)->toBe(['rows' => 16])
            ->and($batch->label())->toBe('statement.html');
    });

    it('belongs to an account', function (): void {

        $account = Account::factory()->create();
        $batch = ImportBatch::factory()->create(['account_id' => $account->id]);

        expect($batch->account->is($account))->toBeTrue();
    });

    it('has many trades', function (): void {

        $batch = ImportBatch::factory()->create();
        $trade = Trade::factory()->create(['import_batch_id' => $batch->id]);

        expect($batch->trades()->pluck('id')->all())->toBe([$trade->id]);
    });
});
