<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Activity as SpatieActivity;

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
        return $this->subject_type === null ? 'Record' : Str::headline(value: class_basename(class: $this->subject_type));
    }

    public function getSubjectLabelAttribute(): string|null
    {
        return $this->subject?->label() ?? ($this->subject_id !== null ? '#' . $this->subject_id : null);
    }

    public function getSubjectTitleAttribute(): string
    {
        return trim($this->subject_type_label . ' ' . nullIfBlank(value: $this->subject_label, fallback: ''));
    }

    public function getEventLabelAttribute(): string
    {
        return Str::headline(value: $this->event ?? 'updated');
    }

    public function getEventVariantAttribute(): string
    {
        return match ($this->event) {
            'created'  => 'positive',
            'updated'  => 'info',
            'deleted'  => 'negative',
            'restored' => 'warning',
            'login'    => 'positive',
            'logout'   => 'warning',
            default    => 'neutral',
        };
    }

    public function getEventIconAttribute(): string
    {
        return match ($this->event) {
            'created'  => 'plus',
            'deleted'  => 'trash',
            'restored' => 'rotate-ccw',
            'login'    => 'shield',
            'logout'   => 'log-out',
            default    => 'pencil',
        };
    }

    public function getCauserLabelAttribute(): string
    {
        return $this->causer?->label() ?? 'System';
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
                'label'   => Str::headline(value: $field),
                'old'     => $this->formatValue(value: $old[$field] ?? null),
                'new'     => $this->formatValue(value: $value),
                'has_old' => array_key_exists(key: $field, array: $old),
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
    public function forSubjectType(Builder $query, string|null $subjectType = null): void
    {
        if (filled($subjectType)) {

            $query->where(column: $this->qualifyColumn(column: 'subject_type'), value: $subjectType);
        }
    }

    #[Scope]
    public function forEvent(Builder $query, string|null $event = null): void
    {
        if (filled($event)) {

            $query->where(column: $this->qualifyColumn(column: 'event'), value: $event);
        }
    }

    #[Scope]
    public function fromDate(Builder $query, string|null $date = null): void
    {
        if (filled($date)) {

            $query->where(column: $this->qualifyColumn(column: 'created_at'), operator: '>=', value: $date . ' 00:00:00');
        }
    }

    #[Scope]
    public function toDate(Builder $query, string|null $date = null): void
    {
        if (filled($date)) {

            $query->where(column: $this->qualifyColumn(column: 'created_at'), operator: '<=', value: $date . ' 23:59:59');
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
