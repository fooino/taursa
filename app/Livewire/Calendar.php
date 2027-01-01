<?php

namespace App\Livewire;

use App\Actions\Calendar\SaveDailyNoteAction;
use App\Domain\Data\DailyNoteData;
use App\Enums\TradeStatus;
use App\Models\DailyNote;
use App\Models\Trade;
use App\Support\Accounts\SelectedAccount;
use App\Support\Timezone\TimezoneContext;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Throwable;

#[Title('Calendar')]
final class Calendar extends Component
{
    #[Url(as: 'month', except: '')]
    public string $month = '';

    public string|null $selectedDate = null;

    public string|null $preSessionNotes = null;

    public string|null $postSessionNotes = null;

    public string|null $marketNotes = null;

    /**
     * Start on the current local month.
     */
    public function mount(): void
    {
        if (!$this->isValidMonth(month: $this->month)) {
            $this->month = $this->nowLocal()->format('Y-m');
        }
    }

    /**
     * Move to the previous month.
     */
    public function previousMonth(): void
    {
        $this->month = $this->monthStart()->modify('-1 month')->format('Y-m');
        $this->closeDay();
    }

    /**
     * Move to the next month.
     */
    public function nextMonth(): void
    {
        $this->month = $this->monthStart()->modify('+1 month')->format('Y-m');
        $this->closeDay();
    }

    /**
     * Return to the current month and select today.
     */
    public function goToToday(): void
    {
        $today = $this->nowLocal();

        $this->month = $today->format('Y-m');
        $this->selectDay(date: $today->format('Y-m-d'));
    }

    /**
     * Open the daily-notes panel for a local date.
     */
    public function selectDay(string $date): void
    {
        $selected = DateTimeImmutable::createFromFormat(
            format: '!Y-m-d',
            datetime: $date,
            timezone: $this->timezone(),
        );

        if (!$selected instanceof DateTimeImmutable || $selected->format('Y-m-d') !== $date) {
            return;
        }

        $this->selectedDate = $date;
        $note = DailyNote::query()->where(column: (new DailyNote)->qualifyColumn(column: 'note_date'), value: $date)->first();

        $this->preSessionNotes = $note?->pre_session_notes;
        $this->postSessionNotes = $note?->post_session_notes;
        $this->marketNotes = $note?->market_notes;
    }

    /**
     * Close the day panel without saving.
     */
    public function closeDay(): void
    {
        $this->selectedDate = null;
        $this->preSessionNotes = null;
        $this->postSessionNotes = null;
        $this->marketNotes = null;
        $this->resetValidation();
    }

    /**
     * Save the daily notes for the selected day.
     */
    public function saveNotes(): void
    {
        if ($this->selectedDate === null) {
            return;
        }

        $validated = $this->doValidation();

        app(SaveDailyNoteAction::class)->execute(data: new DailyNoteData(
            date: $validated['selectedDate'],
            preSessionNotes: $validated['preSessionNotes'],
            postSessionNotes: $validated['postSessionNotes'],
            marketNotes: $validated['marketNotes'],
        ));

        $this->dispatch('notify', message: 'Daily notes saved.', variant: 'success');
    }

    /**
     * @return array<string, mixed>
     */
    private function doValidation(): array
    {
        $this->selectedDate = prepareInput(value: $this->selectedDate);
        $this->preSessionNotes = prepareInput(value: $this->preSessionNotes);
        $this->postSessionNotes = prepareInput(value: $this->postSessionNotes);
        $this->marketNotes = prepareInput(value: $this->marketNotes);

        return $this->validate([
            'selectedDate' => [
                'required',
                'date_format:Y-m-d',
            ],
            'preSessionNotes' => [
                'nullable',
                'string',
                'max:20000',
            ],
            'postSessionNotes' => [
                'nullable',
                'string',
                'max:20000',
            ],
            'marketNotes' => [
                'nullable',
                'string',
                'max:20000',
            ],
        ]);
    }

    /**
     * Render the month calendar and its daily aggregation.
     */
    public function render(): View
    {
        $monthStart = $this->monthStart();
        $monthEnd = $monthStart->modify('last day of this month');
        $gridStart = $monthStart->modify('-' . ((int) $monthStart->format('N') - 1) . ' days');
        $gridEnd = $monthEnd->modify('+' . (7 - (int) $monthEnd->format('N')) . ' days');
        $startUtc = localToUtc($gridStart->format('Y-m-d') . ' 00:00:00');
        $endUtc = utcAddDays(localToUtc($gridEnd->format('Y-m-d') . ' 00:00:00'), 1);
        $accountId = app(SelectedAccount::class)->id();

        $openedTrades = Trade::query()
            ->with(relations: ['symbol', 'account'])
            ->whereIn(column: (new Trade)->qualifyColumn(column: 'status'), values: [TradeStatus::Open->value, TradeStatus::Closed->value])
            ->whereBetween(column: (new Trade)->qualifyColumn(column: 'opened_at'), values: [$startUtc, $endUtc])
            ->forAccount($accountId)
            ->get();

        $closedTrades = Trade::query()
            ->with(relations: ['symbol', 'account'])
            ->where(column: (new Trade)->qualifyColumn(column: 'status'), value: TradeStatus::Closed->value)
            ->whereNotNull(columns: (new Trade)->qualifyColumn(column: 'closed_at'))
            ->whereBetween(column: (new Trade)->qualifyColumn(column: 'closed_at'), values: [$startUtc, $endUtc])
            ->forAccount($accountId)
            ->get();

        $openedByDate = $openedTrades->groupBy(static function (Trade $trade): string {
            return utcToLocal($trade->opened_at, 'Y-m-d') ?? 'unknown';
        });

        $closedByDate = $closedTrades->groupBy(static function (Trade $trade): string {
            return utcToLocal($trade->closed_at, 'Y-m-d') ?? 'unknown';
        });

        $notes = DailyNote::query()
            ->whereBetween(column: (new DailyNote)->qualifyColumn(column: 'note_date'), values: [$gridStart->format('Y-m-d'), $gridEnd->format('Y-m-d')])
            ->get()
            ->keyBy(static fn(DailyNote $note): string => (string) $note->note_date);

        $days = [];
        $monthlyNet = '0';
        $monthlyR = '0';
        $monthlyPositions = 0;
        $monthlyCloses = 0;
        $greenDays = 0;
        $redDays = 0;
        $bestDay = null;
        $worstDay = null;
        $today = $this->nowLocal()->format('Y-m-d');

        for ($date = $gridStart; $date <= $gridEnd; $date = $date->modify('+1 day')) {
            $key = $date->format('Y-m-d');
            $openGroup = $openedByDate->get($key, collect());
            $closedGroup = $closedByDate->get($key, collect());
            $net = $this->sumNet(rows: $closedGroup);
            $r = $this->sumR(rows: $closedGroup);
            $isInMonth = $date->format('Y-m') === $monthStart->format('Y-m');

            if ($isInMonth) {
                $monthlyNet = sum($monthlyNet, $net);
                $monthlyR = sum($monthlyR, $r);
                $monthlyPositions += $openGroup->count();
                $monthlyCloses += $closedGroup->count();

                if (greaterThan($net, 0)) {
                    $greenDays++;

                    if ($bestDay === null || greaterThan($net, $bestDay['net'])) {
                        $bestDay = ['date' => $key, 'net' => $net];
                    }
                } elseif (lessThan($net, 0)) {
                    $redDays++;

                    if ($worstDay === null || lessThan($net, $worstDay['net'])) {
                        $worstDay = ['date' => $key, 'net' => $net];
                    }
                }
            }

            $days[] = [
                'date'      => $key,
                'day'       => (int) $date->format('j'),
                'in_month'  => $isInMonth,
                'is_today'  => $key === $today,
                'net'       => $net,
                'r'         => $r,
                'positions' => $openGroup->count(),
                'closes'    => $closedGroup->count(),
                'has_notes' => $notes->has($key),
            ];
        }

        $selectedTrades = collect();

        if ($this->selectedDate !== null) {
            try {
                $selectedStart = localToUtc($this->selectedDate . ' 00:00:00');
                $selectedEnd = utcAddDays($selectedStart, 1);

                if ($selectedStart !== null && $selectedEnd !== null) {
                    $selectedTrades = Trade::query()
                        ->with(relations: ['symbol', 'account'])
                        ->where(function ($query) use ($selectedStart, $selectedEnd): void {
                            $query->whereBetween(column: $query->qualifyColumn(column: 'opened_at'), values: [$selectedStart, $selectedEnd])
                                ->orWhereBetween(column: $query->qualifyColumn(column: 'closed_at'), values: [$selectedStart, $selectedEnd]);
                        })
                        ->forAccount($accountId)
                        ->orderBy(column: (new Trade)->qualifyColumn(column: 'opened_at'))
                        ->get();
                }
            } catch (Throwable) {
                $selectedTrades = collect();
            }
        }

        return view(view: 'livewire.calendar.index', data: [
            'days'             => $days,
            'weeks'            => array_chunk($days, 7),
            'monthLabel'       => $monthStart->format('F Y'),
            'monthlyNet'       => $monthlyNet,
            'monthlyR'         => $monthlyR,
            'monthlyPositions' => $monthlyPositions,
            'monthlyCloses'    => $monthlyCloses,
            'greenDays'        => $greenDays,
            'redDays'          => $redDays,
            'notedDays'        => $days === [] ? 0 : count(array_filter($days, static fn(array $day): bool => $day['in_month'] && $day['has_notes'])),
            'bestDay'          => $bestDay,
            'worstDay'         => $worstDay,
            'selectedTrades'   => $selectedTrades,
            'currency'         => 'USD',
        ])->title('Calendar');
    }

    /**
     * Sum net PnL of trades in a local day.
     *
     * @param  Collection<int, Trade>  $rows
     */
    private function sumNet(Collection $rows): string
    {
        return $rows->reduce(
            callback: static fn(string $carry, Trade $trade): string => sum($carry, $trade->net_pnl ?? '0'),
            initial: '0',
        );
    }

    /**
     * Sum R multiples of trades closed in a local day.
     *
     * @param  Collection<int, Trade>  $rows
     */
    private function sumR(Collection $rows): string
    {
        return $rows->reduce(
            callback: static fn(string $carry, Trade $trade): string => sum($carry, $trade->r_multiple ?? '0'),
            initial: '0',
        );
    }

    /**
     * Resolve the selected month start in the browser timezone.
     */
    private function monthStart(): DateTimeImmutable
    {
        $date = DateTimeImmutable::createFromFormat(
            format: '!Y-m-d',
            datetime: $this->month . '-01',
            timezone: $this->timezone(),
        );

        return $date instanceof DateTimeImmutable
            ? $date
            : $this->nowLocal()->modify('first day of this month');
    }

    /**
     * Determine whether a month string is valid.
     */
    private function isValidMonth(string $month): bool
    {
        return preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month) === 1;
    }

    private function nowLocal(): DateTimeImmutable
    {
        return new DateTimeImmutable(datetime: 'now', timezone: $this->timezone());
    }

    private function timezone(): DateTimeZone
    {
        return new DateTimeZone(app(TimezoneContext::class)->get());
    }
}
