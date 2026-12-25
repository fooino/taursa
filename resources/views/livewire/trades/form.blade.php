<div class="space-y-6">
    @if ($errors->has('form'))
        <x-ui.alert variant="danger">{{ $errors->first('form') }}</x-ui.alert>
    @endif

    @if ($accounts->isEmpty() || $symbols->isEmpty())
        <x-ui.alert variant="warning">
            Add an account and at least one symbol before logging a trade.
        </x-ui.alert>
    @endif

    <form id="trade-form" wire:submit="save" class="grid gap-5 xl:grid-cols-[minmax(0,1fr)_360px]">
        <div class="space-y-5">
            <x-ui.card>
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-ui.select name="account_id" label="Account" wire:model.live="account_id" required>
                        <option value="">Choose account</option>
                        @foreach ($accounts as $accountOption)
                            <option value="{{ $accountOption->id }}">{{ $accountOption->label() }}</option>
                        @endforeach
                    </x-ui.select>

                    <x-ui.select name="symbol_id" label="Symbol" wire:model.live="symbol_id" required>
                        <option value="">Choose symbol</option>
                        @foreach ($symbols as $symbolOption)
                            <option value="{{ $symbolOption->id }}">{{ $symbolOption->name }} — {{ $symbolOption->label() }}</option>
                        @endforeach
                    </x-ui.select>

                    <div class="space-y-1.5">
                        <span class="text-[12px] font-semibold uppercase tracking-[0.14em] text-muted">Direction<span class="ml-1 text-negative">*</span></span>
                        <div class="grid grid-cols-2 gap-1 border border-line bg-canvas p-1">
                            <button
                                type="button"
                                wire:click="$set('direction', 'buy')"
                                class="cursor-pointer h-8 text-[12px] font-bold uppercase tracking-[0.14em] transition-colors {{ $direction === 'buy' ? 'bg-positive' : 'text-muted hover:text-ink' }}"
                            >
                                Buy / long
                            </button>
                            <button
                                type="button"
                                wire:click="$set('direction', 'sell')"
                                class="cursor-pointer h-8 text-[12px] font-bold uppercase tracking-[0.14em] transition-colors {{ $direction === 'sell' ? 'bg-negative' : 'text-muted hover:text-ink' }}"
                            >
                                Sell / short
                            </button>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <x-ui.select name="order_type" label="Order type" wire:model="order_type" required>
                            @foreach ($orderTypes as $type)
                                <option value="{{ $type->value }}">{{ $type->label() }}</option>
                            @endforeach
                        </x-ui.select>

                        <x-ui.select name="status" label="State" wire:model.live="status" required>
                            @foreach ($tradeStatuses as $tradeStatus)
                                <option value="{{ $tradeStatus->value }}">{{ $tradeStatus->label() }}</option>
                            @endforeach
                        </x-ui.select>
                    </div>

                    <x-ui.datetime name="opened_at" label="Entry time" model="opened_at" :value="$opened_at" hint="Shown in your browser timezone; stored in UTC." required />
                    <div class="flex items-end">
                        @if ($account && $symbol)
                            <div class="w-full border border-line bg-canvas px-3 py-2.5">
                                <p class="text-[12px] uppercase tracking-[0.14em] text-muted">Reference</p>
                                <p class="mt-0.5 text-[12px] text-muted">{{ $account->currency }} {{ $account->balance_prettified }} · {{ $symbol->name }} contract {{ $contractSize ?? '—' }}</p>
                            </div>
                        @endif
                    </div>
                </div>
            </x-ui.card>

            <x-ui.card>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="grid grid-cols-[minmax(0,1fr)_6.5rem] gap-2">
                        <x-ui.input
                            name="lot_size"
                            label="Lot size"
                            wire:model.live.debounce.400ms="lot_size"
                            inputmode="decimal"
                            placeholder="0.01"
                            required
                        />
                        <x-ui.select name="risk_percent" label="Risk %" wire:model.live="risk_percent">
                            @foreach ($riskPercentOptions as $riskOption)
                                <option value="{{ $riskOption }}">{{ $riskOption }}%</option>
                            @endforeach
                        </x-ui.select>
                    </div>
                    <x-ui.input
                        name="entry_price"
                        label="Entry price"
                        wire:model.live.debounce.400ms="entry_price"
                        inputmode="decimal"
                        placeholder="0.00"
                        required
                    />
                    <x-ui.input
                        name="initial_stop_loss"
                        label="Initial stop loss"
                        wire:model.live.debounce.400ms="initial_stop_loss"
                        inputmode="decimal"
                        placeholder="0.00"
                        required
                    />
                    <x-ui.input
                        name="initial_take_profit"
                        label="Initial take profit"
                        wire:model.live.debounce.400ms="initial_take_profit"
                        inputmode="decimal"
                        placeholder="Optional"
                        optional
                    />

                    <x-ui.input name="commission" label="Commission cost" wire:model="commission" inputmode="decimal" hint="Positive cost, e.g. 2.50." required />
                    <x-ui.input name="swap" label="Swap" wire:model="swap" inputmode="decimal" hint="Signed: positive credit, negative charge." required />
                    
                    @if ($conversionRequired)
                        <x-ui.input
                            name="conversion_rate"
                            label="Quote → account rate"
                            wire:model.live.debounce.400ms="conversion_rate"
                            inputmode="decimal"
                            hint="1 unit of {{ $symbol->quote_currency }} in {{ $account->currency }} currency."
                            required
                        />
                    @endif
                </div>

                <div class="mt-5 border-t border-line pt-5">
                    @include('livewire.trades.partials.emotions', [
                        'phase' => $emotionPhases['before']['phase'],
                        'ids'   => $emotionPhases['before']['ids'],
                    ])
                </div>

                @if ($status === 'closed' && $tradeId === null)
                    <div class="mt-5 border-t border-line pt-5">
                        <div class="grid gap-4 sm:grid-cols-2">
                            <x-ui.input name="exit_lots" label="Exit lots" wire:model="exit_lots" inputmode="decimal" hint="Leave empty to exit the full position." optional />
                            <x-ui.input name="exit_price" label="Exit price" wire:model="exit_price" inputmode="decimal" placeholder="0.00" required />
                            <x-ui.datetime name="exit_at" label="Exit time" model="exit_at" :value="$exit_at" required />
                            <x-ui.textarea name="exit_note" label="Exit note" wire:model="exit_note" rows="3" placeholder="What ended the trade?" optional class="sm:col-span-2" />
                        </div>
                    </div>
                @elseif ($tradeId !== null && $status === 'closed')
                    <div class="mt-5 border-t border-line pt-5 text-[12px] leading-5 text-muted">
                        Exits and management events are preserved on the
                        <a href="{{ route('trades.show', $tradeId) }}" class="text-brand underline decoration-brand/40 underline-offset-2">trade timeline</a>.
                    </div>
                @endif

                @if ($status === 'closed')
                    <div class="mt-5 border-t border-line pt-5">
                        @include('livewire.trades.partials.emotions', [
                            'phase' => $emotionPhases['after']['phase'],
                            'ids'   => $emotionPhases['after']['ids'],
                        ])
                    </div>
                @endif
            </x-ui.card>

            <x-ui.card>
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-ui.input name="mae_price" label="MAE price" wire:model="mae_price" inputmode="decimal" hint="Worst adverse price reached." optional />
                    <x-ui.input name="mfe_price" label="MFE price" wire:model="mfe_price" inputmode="decimal" hint="Best favorable price reached." optional />
                </div>

                <div class="mt-4">
                    <x-ui.textarea name="notes" label="Why did you enter? What happened?" wire:model="notes" rows="5" placeholder="Setup, context, emotion, execution quality, what happened during the trade…" />
                </div>
            </x-ui.card>

            <div class="flex items-center justify-between border-t border-line pt-5">
                <a href="{{ $tradeId ? route('trades.show', $tradeId) : route('trades.index') }}" wire:navigate class="text-[12px] font-semibold uppercase tracking-[0.14em] text-muted hover:text-ink">Cancel</a>
                <x-ui.button type="submit" icon="check">{{ $tradeId ? 'Save changes' : 'Log trade' }}</x-ui.button>
            </div>
        </div>

        <aside class="space-y-5">
            <section class="border border-brand/25 bg-brand/5">
                <div class="border-b border-brand/20 px-5 py-4">
                    <p class="text-[12px] font-semibold uppercase tracking-[0.18em] text-brand">Risk preview</p>
                </div>
                <dl class="space-y-4 p-5">
                    <div class="flex items-end justify-between gap-3 border-b border-brand/15 pb-3">
                        <dt class="text-[12px] text-muted">Risk amount</dt>
                        <dd class="tabular text-lg font-semibold text-ink">{{ $riskAmount ? $account->currency.' '.$riskAmount : '—' }}</dd>
                    </div>
                    <div class="flex items-end justify-between gap-3 border-b border-brand/15 pb-3">
                        <dt class="text-[12px] text-muted">Risk percent</dt>
                        <dd class="tabular text-lg font-semibold text-brand">{{ $riskPercent ? $riskPercent.'%' : '—' }}</dd>
                    </div>
                    <div class="flex items-end justify-between gap-3">
                        <dt class="text-[12px] text-muted">Planned R:R</dt>
                        <dd class="tabular text-lg font-semibold text-ink">{{ $plannedRr ? $plannedRr.'R' : '—' }}</dd>
                    </div>
                </dl>
                <p class="border-t border-brand/15 px-5 py-3 text-[12px] leading-4 text-muted">Risk uses the reference account balance, not the current balance.</p>
            </section>

            <x-ui.card title="Tags" description="Search or create — Enter saves a new tag.">
                <div class="flex flex-wrap gap-1.5">
                    @foreach ($this->selectedTags as $selectedTag)
                        <button type="button" wire:click="removeTag({{ $selectedTag->id }})" class="group inline-flex cursor-pointer items-center gap-1.5 border px-2 py-1 text-[12px]" style="color: {{ $selectedTag->color }}; border-color: color-mix(in srgb, {{ $selectedTag->color }} 40%, transparent); background-color: color-mix(in srgb, {{ $selectedTag->color }} 10%, transparent);">
                            {{ $selectedTag->name }}
                            <x-ui.icon name="x" class="size-3 opacity-60 group-hover:opacity-100" />
                        </button>
                    @endforeach
                </div>

                <div class="mt-3 flex gap-1">
                    <input
                        type="text"
                        wire:model.live.debounce.300ms="tag_search" wire:dirty.class="field-dirty"
                        wire:keydown.enter.prevent="addTagFromSearch"
                        placeholder="Find or create tag…"
                        class="h-9 min-w-0 flex-1 rounded-[4px] border border-line bg-canvas px-3 text-[12px] text-ink placeholder:text-muted focus:border-brand/60 focus:outline-none focus:ring-1 focus:ring-brand/20"
                    />
                    <button type="button" wire:click="addTagFromSearch" class="flex size-9 cursor-pointer items-center justify-center border border-line text-muted hover:border-brand/50 hover:text-brand" aria-label="Add tag" title="Add tag">
                        <x-ui.icon name="plus" class="size-4" />
                    </button>
                </div>

                @if (trim($tag_search) !== '')
                    <div class="mt-2 border border-line bg-canvas">
                        @forelse ($this->tagSuggestions as $suggestion)
                            <button type="button" wire:click="toggleTag({{ $suggestion->id }})" class="flex w-full cursor-pointer items-center justify-between border-b border-line px-3 py-2 text-left text-[12px] text-muted last:border-0 hover:bg-raised hover:text-ink">
                                <span class="flex items-center gap-2">
                                    <span class="inline-block size-2" style="background-color: {{ $suggestion->color }}"></span>
                                    <span>{{ $suggestion->name }}</span>
                                </span>
                                <span class="text-muted">{{ in_array($suggestion->id, $tag_ids, true) ? 'Selected' : 'Add' }}</span>
                            </button>
                        @empty
                            <p class="px-3 py-2 text-[12px] text-muted">No match. Press Enter to create “{{ $tag_search }}”.</p>
                        @endforelse
                    </div>
                @endif
            </x-ui.card>

            <x-ui.card title="Screenshots" description="Multiple chart images per position.">
                <label
                    tabindex="0"
                    @paste="
                        if (!$event.clipboardData) return;
                        const files = [];
                        for (const item of $event.clipboardData.items) {
                            if (item.kind === 'file' && item.type.startsWith('image/')) {
                                const f = item.getAsFile();
                                if (f) files.push(f);
                            }
                        }
                        if (!files.length) return;
                        const input = document.getElementById('screenshots-input');
                        if (!input) return;
                        const dt = new DataTransfer();
                        for (const f of files) dt.items.add(f);
                        input.files = dt.files;
                        input.dispatchEvent(new Event('change', { bubbles: true }));
                    "
                    class="flex cursor-pointer flex-col items-center justify-center gap-2 border border-dashed border-line bg-canvas px-4 py-6 text-center transition-colors hover:border-brand/50 focus:border-brand/50 focus:outline-none focus:ring-1 focus:ring-brand/30"
                >
                    <x-ui.icon name="camera" class="size-5 text-muted" />
                    <span class="text-[12px] text-muted">Choose chart screenshots</span>
                    <span class="text-[12px] text-muted">JPG, PNG or WEBP · max 10 MB each · 8 files</span>
                    <input type="file" wire:model="screenshots" accept="image/png,image/jpeg,image/webp" multiple class="sr-only" id="screenshots-input" />
                </label>
                </label>

                <div wire:loading wire:target="screenshots" class="mt-2 text-[12px] text-brand">Uploading…</div>

                @error('screenshots.*')
                    <p class="mt-2 text-[12px] text-negative">{{ $message }}</p>
                @enderror

                @if ($screenshots !== [])
                    <div class="mt-3 grid grid-cols-3 gap-2">
                        @foreach ($screenshots as $index => $screenshot)
                            <div class="group relative aspect-square overflow-hidden border border-line bg-canvas" wire:key="shot-{{ $index }}">
                                <img src="{{ $screenshot->temporaryUrl() }}" alt="" class="size-full object-cover" />
                                <button type="button" wire:click="removeScreenshot({{ $index }})" class="absolute right-1 top-1 flex size-5 items-center justify-center bg-black/70 text-white opacity-0 transition-opacity group-hover:opacity-100" aria-label="Remove screenshot" title="Remove screenshot">
                                    <x-ui.icon name="x" class="size-3" />
                                </button>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-ui.card>
        </aside>
    </form>
</div>
