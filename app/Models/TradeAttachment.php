<?php

namespace App\Models;

use App\Models\Concerns\HasActivityLog;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use DateTimeImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Throwable;

#[Guarded('id')]
final class TradeAttachment extends Model
{
    use HasActivityLog,
        HasFactory;

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */
    public function trade(): BelongsTo
    {
        return $this->belongsTo(related: Trade::class);
    }

    /*
    |--------------------------------------------------------------------------
    | Accessors, Mutators & Casts
    |--------------------------------------------------------------------------
    */
    protected function casts(): array
    {
        return [
            'size'       => 'integer',
            'sort_order' => 'integer',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */

    /*
    |--------------------------------------------------------------------------
    | Custom Functions
    |--------------------------------------------------------------------------
    */
    public function label(): string
    {
        return $this->original_name;
    }

    public function url(): string
    {
        return route('attachments.show', $this);
    }

    public function temporaryUrl(int $minutes = 30): string|null
    {
        try {
            return Storage::disk(name: $this->disk)
                ->temporaryUrl(path: $this->path, expiration: new DateTimeImmutable(datetime: '+' . $minutes . ' minutes'));
        } catch (Throwable) {
            return null;
        }
    }
}
