<?php

namespace App\Livewire\Trades;

use App\Enums\Direction;
use App\Enums\OrderType;
use App\Enums\TradeStatus;
use App\Support\Accounts\SelectedAccount;
use App\Models\Symbol;
use App\Queries\Trades\TradeIndexQuery;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Trades')]
final class Index extends Component
{
    use WithPagination;

    #[Url(as: 'q', except: null)]
    public string|null $search = null;

    #[Url(as: 'symbol', except: null)]
    public string|null $symbol = null;

    #[Url(as: 'state', except: 'all')]
    public string|null $status = 'all';

    #[Url(as: 'side', except: 'all')]
    public string|null $direction = 'all';

    #[Url(as: 'type', except: 'all')]
    public string|null $orderType = 'all';

    #[Url(as: 'from', except: null)]
    public string|null $from = null;

    #[Url(as: 'to', except: null)]
    public string|null $to = null;

    #[Url(as: 'sort', except: 'opened_at')]
    public string $sortBy = 'opened_at';

    #[Url(as: 'dir', except: 'desc')]
    public string $sortDir = 'desc';

    public int $perPage = 20;

    private const array FILTERS_COLUMNS = ['search', 'symbol', 'status', 'direction', 'orderType', 'from', 'to', 'perPage'];

    private const array SORT_COLUMNS = ['opened_at', 'lot_size', 'entry_price', 'net_pnl', 'r_multiple'];

    public function sort(string $column, string $dir): void
    {
        $this->sortBy = $column;
        $this->sortDir = $dir === 'asc' ? 'asc' : 'desc';

        $this->resetPage();
    }

    /**
     * Reset pagination whenever a filter changes.
     */
    public function updated(string $property): void
    {
        if (in_array(needle: $property, haystack: self::FILTERS_COLUMNS, strict: true)) {

            $this->resetPage();
        }
    }

    /**
     * Clear every filter.
     */
    public function clearFilters(): void
    {
        $this->reset(self::FILTERS_COLUMNS);
        $this->resetPage();
    }

    /**
     * Render the filterable trade list.
     */
    public function render(): View
    {
        $validated = $this->doValidation();

        $fromUtc = $validated['from'] === null ? null : localDayStartUtc(date: $validated['from']);
        $toUtc = $validated['to'] === null ? null : utcAddDays(value: localDayStartUtc(date: $validated['to']), days: 1);

        $trades = app(TradeIndexQuery::class)->paginate(
            accountId: app(SelectedAccount::class)->id(),
            symbolId: $validated['symbol'],
            status: $validated['status'],
            direction: $validated['direction'],
            orderType: $validated['orderType'],
            search: $validated['search'],
            fromUtc: $fromUtc,
            toUtc: $toUtc,
            perPage: $validated['perPage'],
            sortBy: $validated['sortBy'],
            sortDir: $validated['sortDir'],
        );

        return view(
            view: 'livewire.trades.index',
            data: [
                'trades'     => $trades,
                'symbols'    => Symbol::query()->orderedByPriority()->get(['id', 'name']),
                'statuses'   => TradeStatus::cases(),
                'directions' => Direction::cases(),
                'orderTypes' => OrderType::cases(),
                'hasFilters' => count(array_filter([$this->search, $this->symbol, $this->status !== 'all' ? $this->status : null, $this->direction !== 'all' ? $this->direction : null, $this->orderType !== 'all' ? $this->orderType : null, $this->from, $this->to])) > 0,
            ]
        )
            ->title('Trades');
    }

    /**
     * Normalize blank filter values before use.
     */
    private function normalizeInputs(): void
    {
        $this->search = prepareInput(value: $this->search);
        $this->symbol = prepareInput(value: $this->symbol);

        $this->status = prepareInput(value: $this->status);
        $this->direction = prepareInput(value: $this->direction);
        $this->orderType = prepareInput(value: $this->orderType);
        $this->status = $this->status === 'all' ? null : $this->status;
        $this->direction = $this->direction === 'all' ? null : $this->direction;
        $this->orderType = $this->orderType === 'all' ? null : $this->orderType;

        $this->from = prepareInput(value: $this->from);
        $this->to = prepareInput(value: $this->to);
    }

    private function doValidation(): array
    {
        $this->normalizeInputs();

        return $this->validate(
            rules: [
                'search' => [
                    'nullable',
                    'string',
                    'max:255'
                ],
                'symbol' => [
                    'nullable'
                ],
                'status' => [
                    'nullable',
                    Rule::enum(type: TradeStatus::class),
                ],
                'direction' => [
                    'nullable',
                    Rule::enum(type: Direction::class)
                ],
                'orderType' => [
                    'nullable',
                    Rule::enum(type: OrderType::class)
                ],
                'from' => [
                    'nullable',
                    'date'
                ],
                'to' => [
                    'nullable',
                    'date'
                ],
                'perPage' => [
                    'required',
                    'integer',
                    'min:1'
                ],
                'sortBy' => [
                    'required',
                    'string',
                    Rule::in(values: self::SORT_COLUMNS)
                ],
                'sortDir' => [
                    'required',
                    'in:asc,desc'
                ],
            ]
        );
    }
}
