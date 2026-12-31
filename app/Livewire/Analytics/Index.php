<?php

namespace App\Livewire\Analytics;

use App\Domain\Data\ReportFilter;
use App\Models\Symbol;
use App\Models\Tag;
use App\Services\Analytics\AnalyticsService;
use App\Support\Accounts\SelectedAccount;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Title('Analytics')]
final class Index extends Component
{
    #[Url(as: 'symbol', except: null)]
    public string|null $symbol = null;

    #[Url(as: 'tag', except: null)]
    public string|null $tag = null;

    #[Url(as: 'from', except: null)]
    public string|null $from = null;

    #[Url(as: 'to', except: null)]
    public string|null $to = null;

    #[Url(as: 'tab', except: 'overview')]
    public string $tab = 'overview';

    #[Url(as: 'baseline', except: null)]
    public int|null $baselineDays = null;

    private const array TABS = ['overview', 'performance', 'behavior', 'timing', 'advanced'];

    private const array BASELINE_OPTIONS = [7, 14, 30, 90];

    /**
     * Reset every report filter.
     */
    public function clearFilters(): void
    {
        $this->reset(['symbol', 'tag', 'from', 'to']);
    }

    /**
     * Render the performance report.
     */
    public function render(): View
    {
        $validated = $this->doValidation();
        $selectedAccount = app(SelectedAccount::class)->account();

        $fromUtc = $validated['from'] === null ? null : localDayStartUtc(date: $validated['from']);
        $toUtc = $validated['to'] === null ? null : utcAddDays(value: localDayStartUtc(date: $validated['to']), days: 1);

        $filter = new ReportFilter(
            accountId: $selectedAccount->id,
            symbolId: $validated['symbol'],
            tagId: $validated['tag'],
            fromUtc: $fromUtc,
            toUtc: $toUtc,
        );

        $summary = app(AnalyticsService::class)->summary(filter: $filter);

        return view(
            view: 'livewire.analytics.index',
            data: [
                'summary'         => $summary,
                'reportFilter'    => $filter,
                'tabs'            => array_combine(self::TABS, array_map(static fn(string $tab): string => ucfirst($tab), self::TABS)),
                'baselineOptions' => self::BASELINE_OPTIONS,
                'selectedAccount' => $selectedAccount,
                'symbols'         => Symbol::query()->orderedByPriority()->get(['id', 'name']),
                'tags'            => Tag::query()->orderBy(column: 'name')->get(['id', 'name']),
                'hasFilters'      => count(array_filter([$this->symbol, $this->tag, $this->from, $this->to])) > 0,
            ]
        )
            ->title('Analytics');
    }

    /**
     * Normalize blank filter values before use.
     */
    private function normalizeInputs(): void
    {
        $this->symbol = prepareInput(value: $this->symbol);
        $this->tag = prepareInput(value: $this->tag);
        $this->from = prepareInput(value: $this->from);
        $this->to = prepareInput(value: $this->to);
        $this->baselineDays = prepareInput(value: $this->baselineDays);
    }

    /**
     * @return array<string, mixed>
     */
    private function doValidation(): array
    {
        $this->normalizeInputs();

        return $this->validate(
            rules: [
                'symbol' => [
                    'nullable',
                    'integer',
                    Rule::exists(table: 'symbols', column: 'id'),
                ],
                'tag' => [
                    'nullable',
                    'integer',
                    Rule::exists(table: 'tags', column: 'id'),
                ],
                'from' => [
                    'nullable',
                    'date',
                ],
                'to' => [
                    'nullable',
                    'date',
                ],
                'tab' => [
                    'required',
                    'string',
                    Rule::in(values: self::TABS),
                ],
                'baselineDays' => [
                    'nullable',
                    'integer',
                    Rule::in(values: self::BASELINE_OPTIONS),
                ],
            ]
        );
    }
}
