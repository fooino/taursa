<?php

namespace App\Livewire\Trades;

use App\Actions\Tags\SaveTagAction;
use App\Actions\Trades\CreateTradeAction;
use App\Actions\Trades\StoreTradeAttachmentsAction;
use App\Actions\Trades\UpdateTradeAction;
use App\Domain\Data\TagData;
use App\Domain\Data\TradeData;
use App\Domain\Data\TradeExitInput;
use App\Domain\Exceptions\InvalidTradeException;
use App\Domain\Services\TradePlanningService;
use App\Enums\Direction;
use App\Enums\OrderType;
use App\Enums\TradeEmotionPhase;
use App\Enums\TradeStatus;
use App\Models\Account;
use App\Models\Emotion;
use App\Models\Symbol;
use App\Models\Tag;
use App\Models\Trade;
use App\Models\TradeExit;
use App\Rules\ExitAfterEntryRule;
use App\Rules\ExitLotsMatchesPositionRule;
use App\Rules\LotSizeCoversExitsRule;
use App\Rules\StopLossPlacementRule;
use App\Rules\SymbolContractSizeRule;
use App\Rules\TakeProfitPlacementRule;
use App\Rules\TradeStatusRule;
use App\Support\Accounts\SelectedAccount;
use App\Support\Numbers;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;
use Throwable;

final class Form extends Component
{
    use WithFileUploads;

    private const array RISK_PERCENT_OPTIONS = ['0.25', '0.3', '0.5', '0.75', '1'];

    private const string LOT_STEP = '0.01';

    #[Locked]
    public int|null $tradeId = null;

    #[Locked]
    public bool $lotSizeManual = false;

    public int|null $account_id = null;

    public int|null $symbol_id = null;

    public string $direction = 'buy';

    public string $order_type = 'market';

    public string $status = 'open';

    public string|null $opened_at = null;

    public string|null $lot_size = '0.01';

    public string $risk_percent = '0.25';

    public string|null $entry_price = null;

    public string|null $initial_stop_loss = null;

    public string|null $initial_take_profit = null;

    public string|null $commission = '0';

    public string|null $swap = '0';

    public string|null $conversion_rate = '1';

    public string|null $mae_price = null;

    public string|null $mfe_price = null;

    public string|null $notes = null;

    public string $tag_search = '';

    public array $tag_ids = [];

    public array $emotion_ids_before = [];

    public array $emotion_ids_after = [];

    public array $screenshots = [];

    public string|null $exit_at = null;

    public string|null $exit_price = null;

    public string|null $exit_lots = null;

    public string|null $exit_note = null;

    /**
     * Recalculate the suggested lot size when the risk percent changes.
     */
    public function updatedRiskPercent(): void
    {
        $this->lotSizeManual = false;
        $this->calculateDefaultLotSize();
    }

    /**
     * Recalculate the suggested lot size when the entry changes.
     */
    public function updatedEntryPrice(): void
    {
        $this->calculateDefaultLotSize();
    }

    /**
     * Recalculate the suggested lot size when the stop changes.
     */
    public function updatedInitialStopLoss(): void
    {
        $this->calculateDefaultLotSize();
    }

    /**
     * Recalculate the suggested lot size when the conversion rate changes.
     */
    public function updatedConversionRate(): void
    {
        $this->calculateDefaultLotSize();
    }

    /**
     * Recalculate the suggested lot size when the account changes.
     */
    public function updatedAccountId(): void
    {
        $this->calculateDefaultLotSize();
    }

    /**
     * Recalculate the suggested lot size when the symbol changes.
     */
    public function updatedSymbolId(): void
    {
        $this->calculateDefaultLotSize();
    }

    /**
     * Stop Suggesting a lot size after the user edits it manually.
     */
    public function updatedLotSize(): void
    {
        if ($this->tradeId === null) {
            $this->lotSizeManual = true;
        }
    }

    /**
     * Load the form, either blank or from an existing trade.
     */
    public function mount(Trade|null $trade = null): void
    {
        if ($trade !== null) {

            $this->tradeId = $trade->id;
            $this->account_id = $trade->account_id;
            $this->symbol_id = $trade->symbol_id;

            $this->direction = $trade->direction->value;
            $this->order_type = $trade->order_type->value;
            $this->status = $trade->status->value;

            $this->opened_at = $trade->opened_at === null ? null : utcToLocal(value: $trade->opened_at);

            $this->lot_size = $trade->lot_size;
            $this->entry_price = $trade->entry_price;

            $this->initial_stop_loss = $trade->initial_stop_loss;
            $this->initial_take_profit = nullIfBlankOrZero(value: $trade->initial_take_profit);

            $this->conversion_rate = $trade->conversion_rate;
            $this->commission = $trade->commission;
            $this->swap = $trade->swap;

            $this->mae_price = nullIfBlankOrZero(value: $trade->mae_price);
            $this->mfe_price = nullIfBlankOrZero(value: $trade->mfe_price);

            $this->notes = nullIfBlank(value: $trade->notes);

            $this->tag_ids = $trade->tags()->pluck('tags.id')->map(static fn($id): int => (int) $id)->all();

            $trade->load(relations: 'emotions');

            $this->emotion_ids_before = $trade->emotions
                ->filter(static fn(Emotion $emotion): bool => $emotion->phase() === TradeEmotionPhase::Before)
                ->pluck('id')
                ->map(static fn($id): int => (int) $id)
                ->values()
                ->all();

            $this->emotion_ids_after = $trade->emotions
                ->filter(static fn(Emotion $emotion): bool => $emotion->phase() === TradeEmotionPhase::After)
                ->pluck('id')
                ->map(static fn($id): int => (int) $id)
                ->values()
                ->all();

            return;
        }

        $this->account_id = app(SelectedAccount::class)->id() ?? $this->accounts->first()?->id ?? null;
        $this->symbol_id = $this->symbols->first()?->id ?? null;
    }

    /**
     * Save the trade plan and, on creation, its optional full exit.
     */
    public function save(): void
    {
        $validated = $this->doValidation();
        $exit = null;

        if ($this->requiresExit()) {

            $exit = new TradeExitInput(
                exitedAt: $validated['exit_at'],
                price: $validated['exit_price'],
                lotSize: $validated['exit_lots'] === null ? $validated['lot_size'] : $validated['exit_lots'],
                note: $validated['exit_note'],
            );
        }

        $data = new TradeData(
            accountId: (int) $this->account_id,
            symbolId: (int) $this->symbol_id,
            direction: Direction::from($validated['direction']),
            orderType: OrderType::from($validated['order_type']),
            status: TradeStatus::from($validated['status']),
            openedAt: $validated['opened_at'],
            lotSize: $validated['lot_size'],
            entryPrice: $validated['entry_price'],
            initialStopLoss: $validated['initial_stop_loss'],
            initialTakeProfit: $validated['initial_take_profit'],
            conversionRate: $validated['conversion_rate'],
            commission: $validated['commission'],
            swap: $validated['swap'],
            maePrice: $validated['mae_price'],
            mfePrice: $validated['mfe_price'],
            notes: $validated['notes'],
            tagIds: array_values(array_map(static fn($id): int => (int) $id, $this->tag_ids)),
            emotionIdsBefore: array_values(array_map(static fn($id): int => (int) $id, $this->emotion_ids_before)),
            emotionIdsAfter: array_values(array_map(static fn($id): int => (int) $id, $this->emotion_ids_after)),
        );

        try {
            if ($this->tradeId !== null) {

                $trade = Trade::query()->findOrFail($this->tradeId);

                $trade = app(UpdateTradeAction::class)->execute(trade: $trade, data: $data);

                //
            } else {

                $trade = app(CreateTradeAction::class)->execute(data: $data, exit: $exit);
            }

            //
        } catch (InvalidTradeException $exception) {

            $this->addError(name: 'form', message: $exception->getMessage());

            return;

            //
        } catch (ModelNotFoundException) {

            $this->addError(name: 'form', message: 'The selected account or symbol no longer exists.');

            return;

            //
        }

        if ($this->screenshots !== []) {
            try {
                app(StoreTradeAttachmentsAction::class)->execute(trade: $trade, files: array_values($this->screenshots));
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        session()->flash('status', $this->tradeId === null ? 'Trade logged.' : 'Trade updated.');

        $this->redirectRoute(name: 'trades.show', parameters: ['trade' => $trade], navigate: true);
    }

    /**
     * Add the typed tag to the selection, creating it when it does not exist.
     */
    public function addTagFromSearch(): void
    {
        $name = (string) prepareInput(value: $this->tag_search);

        if ($name === '') {
            return;
        }

        $name = Str::limit($name, 225, '');

        $tag = Tag::query()->forName(name: $name)->first() ?? app(SaveTagAction::class)->execute(data: new TagData(name: $name));

        if (!in_array($tag->id, $this->tag_ids, true)) {
            $this->tag_ids[] = $tag->id;
        }

        $this->tag_search = '';
    }

    /**
     * Toggle an existing tag in the selection.
     */
    public function toggleTag(int $tagId): void
    {
        if (in_array($tagId, $this->tag_ids, true)) {

            $this->tag_ids = array_values(array_filter(
                array: $this->tag_ids,
                callback: static fn(int $id): bool => $id !== $tagId,
            ));

            return;
        }

        $this->tag_ids[] = $tagId;
    }

    /**
     * Toggle an emotion chosen from the emoji picker.
     */
    public function toggleEmotionByEmoji(string $emoji, string $phase): void
    {
        $normalizedEmoji = str_replace(search: "\u{FE0F}", replace: '', subject: $emoji);

        $emotion = Emotion::query()
            ->active()
            ->get()
            ->first(static fn(Emotion $candidate): bool => str_replace(
                search: "\u{FE0F}",
                replace: '',
                subject: (string) $candidate->emoji,
            ) === $normalizedEmoji);

        if ($emotion === null) {
            $this->dispatch(event: 'notify', message: 'That emoji is not in your emotion library.', variant: 'warning');

            return;
        }

        $this->toggleEmotion(phase: $phase, emotionId: $emotion->id);
    }

    /**
     * Toggle an emotion for the before or after phase.
     */
    public function toggleEmotion(string $phase, int $emotionId): void
    {
        $property = TradeEmotionPhase::tryFrom($phase) === TradeEmotionPhase::After ? 'emotion_ids_after' : 'emotion_ids_before';

        if (in_array($emotionId, $this->{$property}, true)) {

            $this->{$property} = array_values(array_filter(
                array: $this->{$property},
                callback: static fn(int $id): bool => $id !== $emotionId,
            ));

            return;
        }

        $this->{$property}[] = $emotionId;
    }

    /**
     * Remove a tag from the current selection.
     */
    public function removeTag(int $tagId): void
    {
        $this->tag_ids = array_values(array_filter(
            array: $this->tag_ids,
            callback: static fn(int $id): bool => $id !== $tagId,
        ));
    }

    /**
     * Remove a not-yet-saved screenshot from the queue.
     */
    public function removeScreenshot(int $index): void
    {
        unset($this->screenshots[$index]);
        $this->screenshots = array_values($this->screenshots);
    }

    /**
     * Show tags matching the current search.
     *
     * @return Collection<int, Tag>
     */
    #[Computed]
    public function tagSuggestions(): Collection
    {
        return Tag::query()
            ->search(search: prepareInput(value: $this->tag_search))
            ->orderBy(column: 'name')
            ->limit(8)
            ->get();
    }

    /**
     * Accounts available to the form.
     */
    #[Computed]
    public function accounts(): Collection
    {
        return Account::query()
            ->with(relations: 'company')
            ->orderedByPriority()
            ->get();
    }

    /**
     * Active symbols available to the form.
     */
    #[Computed]
    public function symbols(): Collection
    {
        return Symbol::query()
            ->with(relations: 'companies')
            ->active()
            ->orderedByPriority()
            ->get();
    }

    /**
     * Active emotion vocabulary.
     */
    #[Computed]
    public function emotions(): Collection
    {
        return Emotion::query()
            ->active()
            ->get();
    }

    /**
     * Selected tags in display order.
     *
     * @return Collection<int, Tag>
     */
    #[Computed]
    public function selectedTags(): Collection
    {
        if ($this->tag_ids === []) {
            return new Collection();
        }

        return Tag::query()
            ->forIds(ids: $this->tag_ids)
            ->orderBy(column: 'name')
            ->get();
    }

    /**
     * Render the trade form with live risk preview.
     */
    public function render(): View
    {
        $account = $this->accounts->firstWhere('id', $this->account_id);
        $symbol = $this->symbols->firstWhere('id', $this->symbol_id);
        $contractSize = $account === null || $symbol === null ? null : $symbol->companies->firstWhere('id', $account->company_id)?->pivot->contract_size ?? null;

        $preview = $this->preview(accountBalance: $account?->balance ?? null, contractSize: $contractSize);

        return view(
            view: 'livewire.trades.form',
            data: [
                'accounts'           => $this->accounts,
                'symbols'            => $this->symbols,
                'account'            => $account,
                'symbol'             => $symbol,
                'contractSize'       => $contractSize === null ? null : numberFormat(number: $contractSize),
                'orderTypes'         => OrderType::cases(),
                'tradeStatuses'      => TradeStatus::cases(),
                'riskPercentOptions' => self::RISK_PERCENT_OPTIONS,
                'emotions'           => $this->emotions,
                'emotionPhases'      => [
                    TradeEmotionPhase::Before->value => ['phase' => TradeEmotionPhase::Before, 'ids' => $this->emotion_ids_before],
                    TradeEmotionPhase::After->value  => ['phase' => TradeEmotionPhase::After, 'ids' => $this->emotion_ids_after],
                ],
                'riskAmount'         => $preview['risk_amount'],
                'riskPercent'        => $preview['risk_percent'],
                'plannedRr'          => $preview['planned_rr'],
                'conversionRequired' => $account !== null && $symbol !== null && $account->currency !== $symbol->quote_currency,
            ]
        )
            ->title($this->tradeId === null ? 'New trade' : 'Edit trade');
    }

    /**
     * @return array<string, mixed>
     */
    private function doValidation(): array
    {
        $this->normalizeInputs();

        $requiresExit = $this->requiresExit();
        $exitedLots = $this->exitedLots();

        return $this->validate(
            rules: [
                'account_id' => [
                    'required',
                    'integer',
                    Rule::exists(table: 'accounts', column: 'id'),
                ],
                'symbol_id' => [
                    'required',
                    'integer',
                    Rule::exists(table: 'symbols', column: 'id'),
                    new SymbolContractSizeRule(),
                ],
                'direction' => [
                    'required',
                    Rule::enum(type: Direction::class),
                ],
                'order_type' => [
                    'required',
                    Rule::enum(type: OrderType::class),
                ],
                'status' => [
                    'required',
                    Rule::enum(type: TradeStatus::class),
                    new TradeStatusRule(requiresExit: $requiresExit, exitedLots: $exitedLots),
                ],
                'opened_at' => [
                    'required',
                    'date_format:Y-m-d H:i:s',
                ],
                'lot_size' => [
                    'required',
                    'numeric',
                    Numbers::amountRule(),
                    'gt:0',
                    new LotSizeCoversExitsRule(exitedLots: $exitedLots),
                ],
                'entry_price' => [
                    'required',
                    'numeric',
                    Numbers::amountRule(),
                    'gt:0',
                ],
                'initial_stop_loss' => [
                    'required',
                    'numeric',
                    Numbers::amountRule(),
                    'gt:0',
                    new StopLossPlacementRule(),
                ],
                'initial_take_profit' => [
                    'nullable',
                    'numeric',
                    Numbers::amountRule(),
                    'gt:0',
                    new TakeProfitPlacementRule(),
                ],
                'conversion_rate' => [
                    'required',
                    'numeric',
                    Numbers::amountRule(),
                    'gt:0',
                ],
                'commission' => [
                    'required',
                    'numeric',
                    Numbers::amountRule(),
                    'min:0',
                ],
                'swap' => [
                    'required',
                    'numeric',
                    Numbers::amountRule(),
                ],
                'mae_price' => [
                    'nullable',
                    'numeric',
                    Numbers::amountRule(),
                    'gt:0',
                ],
                'mfe_price' => [
                    'nullable',
                    'numeric',
                    Numbers::amountRule(),
                    'gt:0',
                ],
                'notes' => [
                    'nullable',
                    'string',
                    'max:2000',
                ],
                'tag_ids' => [
                    'array',
                ],
                'tag_ids.*' => [
                    'integer',
                    Rule::exists(table: 'tags', column: 'id'),
                ],
                'emotion_ids_before' => [
                    'array',
                ],
                'emotion_ids_before.*' => [
                    'integer',
                    Rule::exists(table: 'emotions', column: 'id'),
                ],
                'emotion_ids_after' => [
                    'array',
                ],
                'emotion_ids_after.*' => [
                    'integer',
                    Rule::exists(table: 'emotions', column: 'id'),
                ],
                'screenshots' => [
                    'array',
                    'max:8',
                ],
                'screenshots.*' => [
                    'image',
                    'mimes:jpg,jpeg,png,webp',
                    'max:10240',
                ],
                'exit_at' => [
                    Rule::requiredIf($requiresExit),
                    'nullable',
                    'date_format:Y-m-d H:i:s',
                    new ExitAfterEntryRule(requiresExit: $requiresExit),
                ],
                'exit_price' => [
                    Rule::requiredIf($requiresExit),
                    'nullable',
                    'numeric',
                    Numbers::amountRule(),
                    'gt:0',
                ],
                'exit_lots' => [
                    'nullable',
                    'numeric',
                    Numbers::amountRule(),
                    'gt:0',
                    new ExitLotsMatchesPositionRule(requiresExit: $requiresExit),
                ],
                'exit_note' => [
                    'nullable',
                    'string',
                    'max:1000',
                ],
            ],
            messages: [
                'opened_at.required'    => 'Enter a valid entry date and time.',
                'opened_at.date_format' => 'Enter a valid entry date and time.',
                'exit_at.required'      => 'Enter a valid exit date and time.',
                'exit_at.date_format'   => 'Enter a valid exit date and time.',
            ]
        );
    }

    /**
     * Suggest a lot size that risks 0.25% of the account balance once the
     * entry and stop levels are both known.
     */
    private function calculateDefaultLotSize(): void
    {
        if (
            $this->tradeId !== null ||
            $this->lotSizeManual
        ) {
            return;
        }

        $account = $this->accounts->firstWhere('id', $this->account_id);
        $symbol = $this->symbols->firstWhere('id', $this->symbol_id);

        if (
            $account === null ||
            $symbol === null
        ) {
            return;
        }

        $contractSize = $symbol->companies->firstWhere('id', $account->company_id)?->pivot->contract_size ?? null;

        $entry = nullIfBlankOrZero(value: sanitizeNumber(value: $this->entry_price));
        $stop = nullIfBlankOrZero(value: sanitizeNumber(value: $this->initial_stop_loss));
        $conversion = nullIfBlankOrZero(value: sanitizeNumber(value: $this->conversion_rate));

        if (
            !is_numeric($contractSize) ||
            !is_numeric($entry) ||
            !is_numeric($stop) ||
            !is_numeric($conversion)
        ) {
            return;
        }

        $distance = greaterThan($entry, $stop) ? subtract($entry, $stop) : subtract($stop, $entry);

        if (
            lessThanOrEqual($distance, 0) ||
            !in_array(needle: $this->risk_percent, haystack: self::RISK_PERCENT_OPTIONS, strict: true)
        ) {
            return;
        }

        $riskPercent = $this->risk_percent;

        $riskAmount = divide(multiply($account->balance, $riskPercent), 100);
        $riskPerLot = multiply($distance, $contractSize, $conversion);

        if (lessThanOrEqual($riskPerLot, 0)) {
            return;
        }

        $lots = divide(roundDown(multiply(divide($riskAmount, $riskPerLot), 100)), 100);

        $this->lot_size = lessThan($lots, self::LOT_STEP) ? self::LOT_STEP : $lots;
    }

    /**
     * @return array{risk_amount: string|null, risk_percent: string|null, planned_rr: string|null}
     */
    private function preview(int|float|string|null $accountBalance, int|float|string|null $contractSize): array
    {
        $empty = [
            'risk_amount'  => null,
            'risk_percent' => null,
            'planned_rr'   => null,
        ];

        $accountBalance = nullIfBlankOrZero(value: sanitizeNumber(value: $accountBalance));
        $contractSize = nullIfBlankOrZero(value: sanitizeNumber(value: $contractSize));

        $lotSize = nullIfBlankOrZero(value: sanitizeNumber(value: $this->lot_size));
        $entryPrice = nullIfBlankOrZero(value: sanitizeNumber(value: $this->entry_price));

        $initialStopLoss = nullIfBlankOrZero(value: sanitizeNumber(value: $this->initial_stop_loss));
        $initialTakeProfit = nullIfBlankOrZero(value: sanitizeNumber(value: $this->initial_take_profit));
        $conversionRate = nullIfBlankOrZero(value: sanitizeNumber(value: $this->conversion_rate));

        if (
            $accountBalance === null ||
            $contractSize === null ||
            $lotSize === null ||
            $entryPrice === null ||
            $initialStopLoss === null ||
            $conversionRate === null
        ) {
            return $empty;
        }

        try {
            $metrics = app(TradePlanningService::class)->calculate(
                accountBalance: $accountBalance,
                contractSize: $contractSize,
                conversionRate: $conversionRate,
                lotSize: $lotSize,
                entryPrice: $entryPrice,
                initialStopLoss: $initialStopLoss,
                initialTakeProfit: $initialTakeProfit,
            );
        } catch (Throwable) {
            return $empty;
        }

        return [
            'risk_amount'  => $this->format($metrics->risk?->riskAmount),
            'risk_percent' => $this->format($metrics->risk?->riskPercent),
            'planned_rr'   => $this->format($metrics->plannedRewardRisk),
        ];
    }

    /**
     * Whether the form is creating a closed trade that needs its first exit.
     */
    private function requiresExit(): bool
    {
        return $this->tradeId === null && $this->status === TradeStatus::Closed->value;
    }

    /**
     * Sum the already recorded exit lots of the edited trade.
     */
    private function exitedLots(): string
    {
        if ($this->tradeId === null) {
            return '0';
        }

        $total = TradeExit::query()
            ->where(column: 'trade_id', value: $this->tradeId)
            ->sum(column: 'lot_size');

        return $total === null ? '0' : (string) $total;
    }

    /**
     * Normalize blank form values before validation.
     */
    private function normalizeInputs(): void
    {
        $sequence = static fn(mixed $value): mixed => $value === null ? null : sanitizeNumber(value: $value);
        $numeric = ['pipe' => $sequence];
        $nullOnZero = ['nullOnZero' => true, 'pipe' => $sequence];

        $this->lot_size = prepareInput(value: $this->lot_size, config: $nullOnZero);
        $this->entry_price = prepareInput(value: $this->entry_price, config: $nullOnZero);

        $this->initial_stop_loss = prepareInput(value: $this->initial_stop_loss, config: $nullOnZero);
        $this->initial_take_profit = prepareInput(value: $this->initial_take_profit, config: $nullOnZero);

        $this->commission = prepareInput(value: $this->commission, config: $numeric);
        $this->swap = prepareInput(value: $this->swap, config: $numeric);
        $this->conversion_rate = prepareInput(value: $this->conversion_rate, config: $nullOnZero);

        $this->mae_price = prepareInput(value: $this->mae_price, config: $nullOnZero);
        $this->mfe_price = prepareInput(value: $this->mfe_price, config: $nullOnZero);

        $this->exit_price = prepareInput(value: $this->exit_price, config: $nullOnZero);
        $this->exit_lots = prepareInput(value: $this->exit_lots, config: $nullOnZero);

        $this->direction = prepareInput(value: $this->direction);
        $this->order_type = prepareInput(value: $this->order_type);
        $this->status = prepareInput(value: $this->status);

        $this->opened_at = localToUtc(value: prepareInput(value: $this->opened_at));
        $this->exit_at = localToUtc(value: prepareInput(value: $this->exit_at));

        $this->notes = prepareInput(value: $this->notes);
        $this->exit_note = prepareInput(value: $this->exit_note);
    }

    /**
     * Format a numeric string with two decimals for the live preview.
     */
    private function format(string|null $value): string|null
    {
        return $value === null ? null : numberFormat($value);
    }
}
