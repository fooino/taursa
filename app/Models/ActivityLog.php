<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Activity as SpatieActivity;
use Throwable;

final class ActivityLog extends SpatieActivity
{
    use HasFactory;

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    /*
    |--------------------------------------------------------------------------
    | Accessors, Mutators & Casts
    |--------------------------------------------------------------------------
    */
    public function getSubjectTypeLabelAttribute(): string
    {
        return $this->subject_type === null
            ? 'Record'
            : Str::headline(class_basename($this->subject_type));
    }

    public function getSubjectLabelAttribute(): string|null
    {
        $subject = $this->subject;

        return $subject?->name
            ?? $subject?->display_name
            ?? ($this->subject_id !== null ? '#' . $this->subject_id : null);
    }

    public function getSubjectTitleAttribute(): string
    {
        return $this->subject_type_label
            . ($this->subject_label !== null ? ' · ' . $this->subject_label : '');
    }

    public function getEventLabelAttribute(): string
    {
        return Str::headline($this->event ?? 'updated');
    }

    public function getEventVariantAttribute(): string
    {
        return match ($this->event) {
            'created'  => 'positive',
            'updated'  => 'info',
            'deleted'  => 'negative',
            'restored' => 'warning',
            default    => 'neutral',
        };
    }

    public function getEventIconAttribute(): string
    {
        return match ($this->event) {
            'created'  => 'plus',
            'deleted'  => 'trash',
            'restored' => 'rotate-ccw',
            default    => 'pencil',
        };
    }

    public function getCauserLabelAttribute(): string
    {
        return $this->causer?->name ?? 'System';
    }

    /**
     * @return array<string, mixed>
     */
    public function getChangeSetAttribute(): array
    {
        return ($this->attribute_changes ?? $this->properties)?->toArray() ?? [];
    }

    /**
     * @return array<string, mixed>
     */
    public function getOldValuesAttribute(): array
    {
        return $this->change_set['old'] ?? [];
    }

    /**
     * @return array<string, mixed>
     */
    public function getNewValuesAttribute(): array
    {
        return $this->change_set['attributes'] ?? [];
    }

    /**
     * @return list<array{field: string, label: string, old: string, new: string, has_old: bool}>
     */
    public function getDisplayChangesAttribute(): array
    {
        $old = $this->old_values;
        $new = $this->new_values;
        $changes = [];

        foreach (array_slice($new, 0, 8, true) as $field => $value) {
            $changes[] = [
                'field'   => $field,
                'label'   => Str::headline($field),
                'old'     => $this->formatValue($old[$field] ?? null),
                'new'     => $this->formatValue($value),
                'has_old' => array_key_exists($field, $old),
            ];
        }

        return $changes;
    }

    public function getChangeSetPrettyAttribute(): string
    {
        return jsonEncodePretty($this->change_set);
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */
    #[Scope]
    public function forSubjectType(Builder $query, string|null $subjectType): void
    {
        if ($subjectType !== null && $subjectType !== '') {
            $query->where(column: $query->qualifyColumn('subject_type'), value: $subjectType);
        }
    }

    #[Scope]
    public function forEvent(Builder $query, string|null $event): void
    {
        if ($event !== null && $event !== '') {
            $query->where(column: $query->qualifyColumn('event'), value: $event);
        }
    }

    #[Scope]
    public function fromDate(Builder $query, string|null $date): void
    {
        if ($date === null || $date === '') {
            return;
        }

        try {
            $from = CarbonImmutable::parse($date)->startOfDay();

            $query->where(column: $query->qualifyColumn('created_at'), operator: '>=', value: $from);
        } catch (Throwable) {
            //
        }
    }

    #[Scope]
    public function toDate(Builder $query, string|null $date): void
    {
        if ($date === null || $date === '') {
            return;
        }

        try {
            $to = CarbonImmutable::parse($date)->endOfDay();

            $query->where(column: $query->qualifyColumn('created_at'), operator: '<=', value: $to);
        } catch (Throwable) {
            //
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Custom Functions
    |--------------------------------------------------------------------------
    */
    public function label(): string
    {
        return $this->subject_title;
    }

    private function formatValue(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '—';
        }

        if (is_array($value)) {
            return html_entity_decode(jsonEncodePretty($value));
        }

        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        return (string) $value;
    }
}
