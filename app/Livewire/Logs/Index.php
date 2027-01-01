<?php

namespace App\Livewire\Logs;

use App\Models\ActivityLog;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Activity log')]
final class Index extends Component
{
    use WithPagination;

    #[Url(as: 'event', except: '')]
    public string $event = '';

    #[Url(as: 'subject', except: '')]
    public string $subjectType = '';

    #[Url(as: 'from', except: '')]
    public string $from = '';

    #[Url(as: 'to', except: '')]
    public string $to = '';

    public function updated(string $property): void
    {
        if (in_array($property, ['event', 'subjectType', 'from', 'to'], true)) {
            $this->resetPage();
        }
    }

    public function clearFilters(): void
    {
        $this->reset('event', 'subjectType', 'from', 'to');
        $this->resetPage();
    }

    public function render(): View
    {
        $activities = ActivityLog::query()
            ->with(relations: ['causer', 'subject'])
            ->forEvent(event: $this->event)
            ->forSubjectType(subjectType: $this->subjectType)
            ->fromDate(date: $this->from)
            ->toDate(date: $this->to)
            ->latest()
            ->paginate(perPage: 30);

        return view(
            view: 'livewire.logs.index',
            data: [
                'activities'   => $activities,
                'eventOptions' => ActivityLog::query()
                    ->whereNotNull(columns: 'event')
                    ->select('event')
                    ->distinct()
                    ->orderBy(column: 'event')
                    ->pluck('event')
                    ->mapWithKeys(static fn(string $event): array => [$event => Str::headline(value: $event)])
                    ->all(),
                'subjectOptions' => ActivityLog::query()
                    ->whereNotNull(columns: 'subject_type')
                    ->select('subject_type')
                    ->distinct()
                    ->orderBy(column: 'subject_type')
                    ->pluck('subject_type')
                    ->mapWithKeys(static fn(string $type): array => [$type => Str::headline(class_basename($type))])
                    ->all(),
                'hasFilters' => $this->event !== '' || $this->subjectType !== '' || $this->from !== '' || $this->to !== '',
            ]
        )
            ->title('Activity log');
    }
}
