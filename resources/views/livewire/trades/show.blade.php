<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('trades.index') }}" wire:navigate class="inline-flex items-center gap-2 text-[12px] font-semibold uppercase tracking-[0.14em] text-muted transition-colors hover:text-ink">
            <x-ui.icon name="chevron-left" class="size-3.5" />
            All trades
        </a>

        <div class="flex items-center gap-2">
            <x-ui.button :href="route('trades.edit', $trade)" variant="secondary" size="sm" icon="pencil">Edit plan</x-ui.button>

            <button
                type="button"
                wire:click="requestDelete"
                title="Delete trade"
                class="inline-flex h-8 cursor-pointer items-center gap-2 border border-transparent px-2 text-[12px] font-semibold text-muted transition-colors hover:text-negative"
            >
                <x-ui.icon name="trash" class="size-3.5" />
                Delete
            </button>
        </div>
    </div>

    @if (session('status'))
        <x-ui.alert variant="success">{{ session('status') }}</x-ui.alert>
    @endif

    <header class="flex flex-col gap-5 border border-line bg-surface p-5 sm:p-6 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <div class="mb-3 flex flex-wrap items-center gap-2">
                <x-ui.badge :variant="$trade->direction->badge()">{{ $trade->direction->label() }}</x-ui.badge>

                <x-ui.badge :variant="$trade->status->badge()">{{ $trade->status->label() }}</x-ui.badge>
                
                <x-ui.badge :variant="$trade->order_type->badge()">{{ $trade->order_type->label() }}</x-ui.badge>
                
                <span class="text-[12px] uppercase tracking-[0.14em] text-muted">{{ $trade->account->label() }}</span>
            </div>
            <h1 class="text-[32px] font-semibold leading-none tracking-[-0.05em] text-ink sm:text-[42px]">{{ $trade->symbol->name }}</h1>
            <p class="mt-2 text-sm text-muted">{{ $trade->symbol->display_name ?: $trade->symbol->type->label() }} · {{ $trade->lot_size_prettified }} lots</p>
        </div>

        <div class="grid grid-cols-2 gap-x-8 gap-y-3 sm:grid-cols-5 lg:text-right">
            <div>
                <p class="text-[12px] font-semibold uppercase tracking-[0.14em] text-muted">Net P&amp;L</p>
                <p class="tabular mt-1 text-2xl font-semibold {{ $trade->net_pnl_info['tone'] }}">{{ $trade->net_pnl_info['label'] }}</p>
                <p class="text-[12px] text-muted">{{ $trade->account->currency }}</p>
            </div>
            <div>
                <p class="text-[12px] font-semibold uppercase tracking-[0.14em] text-muted">R multiple</p>
                <p class="tabular mt-1 text-2xl font-semibold {{ $trade->r_multiple_info['tone'] }}">
                    {{ $trade->r_multiple_info['label'] }}
                </p>
            </div>
            <div>
                <p class="text-[12px] font-semibold uppercase tracking-[0.14em] text-muted">Risk</p>
                <p class="tabular mt-1 text-2xl font-semibold text-ink">{{ $trade->risk_percent_prettified }}</p>
                <p class="text-[12px] text-muted">{{ $trade->risk_amount_prettified ?? '—' }} {{ $trade->account->currency }}</p>
            </div>
            <div>
                <p class="text-[12px] font-semibold uppercase tracking-[0.14em] text-muted">P&amp;L %</p>
                <p class="tabular mt-1 text-2xl font-semibold {{ $trade->pnl_percent_info['tone'] }}">
                    {{ $trade->pnl_percent_info['label'] }}
                </p>
                <p class="text-[12px] text-muted">on entry balance</p>
            </div>
            <div>
                <p class="text-[12px] font-semibold uppercase tracking-[0.14em] text-muted">Held</p>
                <p class="mt-1 text-2xl font-semibold text-ink">{{ $holdDuration ?? '—' }}</p>
                <p class="text-[12px] text-muted">{{ $trade->status->isOpen() ? 'Still open' : 'Entry to exit' }}</p>
            </div>
        </div>
    </header>


    <div class="grid gap-5 xl:grid-cols-[minmax(0,1fr)_360px]">
        <div class="space-y-5">
            <x-ui.card title="Notes" description="Why you entered, what you saw, what happened.">
                @if ($trade->notes)
                    <p class="whitespace-pre-line text-[12px] leading-6 text-muted">{{ $trade->notes }}</p>
                @else
                    <p class="text-[12px] text-muted">No notes yet. <a href="{{ route('trades.edit', $trade) }}" class="text-brand underline decoration-brand/40 underline-offset-2">Add the story.</a></p>
                @endif
            </x-ui.card>

            <x-ui.card title="Position plan" description="The original plan is preserved even after the stop or target moves.">
                <dl class="grid gap-x-8 sm:grid-cols-2">
                    @foreach ([
                        ['Entry', $trade->entry_price_prettified],
                        ['Planned R:R', $trade->planned_rr_prettified === null ? '—' : $trade->planned_rr_prettified.'R'],
                        ['Initial stop', $trade->initial_stop_loss_prettified ?? '—'],
                        ['Current stop', $trade->current_stop_loss_prettified ?? '—'],
                        ['Initial target', $trade->initial_take_profit_prettified ?? '—'],
                        ['Current target', $trade->current_take_profit_prettified ?? '—'],
                        ['Entry time', null],
                        ['Exit time', null],
                        ['Risk-free at', null],
                    ] as [$label, $value])
                        <div class="flex items-center justify-between gap-4 border-b border-line py-3 text-[12px]">
                            <dt class="text-muted">{{ $label }}</dt>
                            <dd class="tabular text-right font-medium text-ink">
                                @if ($label === 'Entry time')
                                    <x-ui.time :value="$trade->opened_at" />
                                @elseif ($label === 'Exit time')
                                    <x-ui.time :value="$trade->closed_at" />
                                @elseif ($label === 'Risk-free at')
                                    <x-ui.time :value="$trade->became_risk_free_at" />
                                @else
                                    {{ $value }}
                                @endif
                            </dd>
                        </div>
                    @endforeach
                </dl>
            </x-ui.card>

            <x-ui.card title="Result" description="What the market actually paid, including costs.">
                <dl class="grid gap-x-8 sm:grid-cols-2">
                    @foreach (array_map(static fn (array $row): array => array_pad($row, 3, 'text-ink'), [
                        ['Gross P&L', $trade->gross_pnl_prettified ?? '—'],
                        ['R multiple', $trade->r_multiple_info['label'], $trade->r_multiple_info['tone']],
                        ['Net result', $trade->net_pnl_info['label'], $trade->net_pnl_info['tone']],
                        ['P&L %', $trade->pnl_percent_info['label'], $trade->pnl_percent_info['tone']],
                        ['Average exit', $trade->average_exit_price_prettified ?? '—'],
                        ['Exited lots', $trade->exited_lots_prettified],
                        ['Commission', $trade->commission_prettified],
                        ['Swap', $trade->swap_prettified],
                        ['MAE', ($trade->mae_price_prettified ?? '—').($maeR === null ? '' : '(' .numberFormat($maeR) . 'R)')],
                        ['MFE', ($trade->mfe_price_prettified ?? '—').($mfeR === null ? '' : '(' .numberFormat($mfeR) . 'R)')],
                    ]) as [$label, $value, $class])
                        <div class="flex items-center justify-between gap-4 border-b border-line py-3 text-[12px]">
                            <dt class="text-muted">{{ $label }}</dt>
                            <dd class="tabular text-right font-medium {{ $class }}">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>
            </x-ui.card>

            <x-ui.card title="Timeline" description="The plan, every management decision and every exit.">
                <ol class="relative space-y-0 border-l border-line pl-6">
                    @forelse ($timeline as $event)
                        @php
                            $eventIcon = match ($event->type) {
                                'entry'         => 'target',
                                'exit'          => 'arrow-down-right',
                                'risk_free'     => 'shield',
                                'order_closed'  => 'x',
                                default         => 'pencil',
                            };

                            $isExit = $event->type === 'exit';
                            $isRiskFree = $event->type === 'risk_free' || $event->type === 'order_closed';
                        @endphp
                        
                        <li class="relative pb-6 last:pb-0">
                            <span class="absolute -left-[31px] flex size-5 items-center justify-center border {{ $isRiskFree ? 'border-positive/50 bg-positive/10 text-positive' : ($isExit ? 'border-brand/40 bg-brand/10 text-brand' : 'border-line bg-surface text-muted') }}">
                                <x-ui.icon :name="$eventIcon" class="size-3" />
                            </span>
                            <div class="flex flex-wrap items-baseline justify-between gap-2">
                                <p class="text-[12px] font-semibold text-ink">{{ $event->title }}</p>
                                <x-ui.time :value="$event->occurredAt" />
                            </div>
                            @if ($event->detail)
                                <p class="mt-1 text-[12px] text-muted">{{ $event->detail }}</p>
                            @endif
                            @if ($event->price)
                                <p class="tabular mt-1 text-[12px] text-muted">Price {{ numberFormat($event->price) }}</p>
                            @endif
                            @if ($event->note)
                                <p class="mt-2 border-l border-line pl-3 text-[12px] leading-5 text-muted">{{ $event->note }}</p>
                            @endif
                        </li>
                    @empty
                        <li class="text-[12px] text-muted">No events yet.</li>
                    @endforelse
                </ol>
            </x-ui.card>
        </div>

        <aside class="space-y-5">
            @if ($trade->isOpen())
                <section class="border border-brand/30 bg-brand/5">
                    <div class="border-b border-brand/20 px-5 py-4">
                        <p class="text-[12px] font-semibold uppercase tracking-[0.18em] text-brand">Live management</p>
                        <p class="mt-1 text-[12px] text-muted">{{ numberFormat($trade->remainingLots()) }} lots remain</p>
                    </div>

                    <div class="p-4">
                            <div class="grid grid-cols-2 gap-2">
                                <x-ui.button size="sm" variant="secondary" wire:click="openAction('reduce')" icon="arrow-down-right">Reduce</x-ui.button>
                                <x-ui.button size="sm" variant="secondary" wire:click="openAction('close')" icon="target">Close</x-ui.button>
                                <x-ui.button size="sm" variant="secondary" wire:click="openAction('stop')" icon="shield">Move stop</x-ui.button>
                                <x-ui.button size="sm" variant="secondary" wire:click="openAction('target')" icon="target">Move target</x-ui.button>
                            </div>

                            @unless ($trade->became_risk_free_at)
                                <button type="button" wire:click="prepareRiskFree" class="cursor-pointer mt-3 flex w-full items-center justify-center gap-2 border border-positive/30 bg-positive/5 px-3 py-2 text-[12px] font-semibold text-positive transition-colors hover:bg-positive/10">
                                    <x-ui.icon name="shield" class="size-3.5" />
                                    Make position risk-free
                                </button>
                            @endunless

                    </div>
                </section>
            @endif

            <x-ui.card title="Emotions" description="Structured state before entry and after close.">
                @php
                    $emotionGroups = [
                        \App\Enums\TradeEmotionPhase::Before->label() => $trade->emotions->filter(static fn ($emotion): bool => $emotion->phase() === \App\Enums\TradeEmotionPhase::Before),
                        \App\Enums\TradeEmotionPhase::After->label()  => $trade->emotions->filter(static fn ($emotion): bool => $emotion->phase() === \App\Enums\TradeEmotionPhase::After),
                    ];
                @endphp

                <div class="space-y-4">
                    @foreach ($emotionGroups as $label => $group)
                        <div>
                            <p class="text-[12px] font-semibold uppercase tracking-[0.14em] text-muted">{{ $label }}</p>
                            <div class="mt-2 flex flex-wrap gap-1.5">
                                @forelse ($group as $emotion)
                                    <span class="inline-flex items-center gap-1.5 border border-line bg-canvas px-2 py-1 text-[12px] text-muted">
                                        @if ($emotion->emoji)
                                            <span class="text-[14px] leading-none">{{ $emotion->emoji }}</span>
                                        @else
                                            <span class="size-1.5" style="background: {{ $emotion->color ?? '#8c8c96' }}"></span>
                                        @endif
                                        {{ ucfirst($emotion->name) }}
                                    </span>
                                @empty
                                    <span class="text-[12px] text-muted">Not recorded.</span>
                                @endforelse
                            </div>
                        </div>
                    @endforeach
                </div>
            </x-ui.card>

            <x-ui.card title="Tags" description="The qualitative labels attached to this decision.">
                <div class="flex flex-wrap gap-1.5">
                    @forelse ($trade->tags as $tag)
                        <a href="{{ route('tags.index') }}" wire:navigate class="border px-2 py-1 text-[12px]" style="color: {{ $tag->color }}; border-color: color-mix(in srgb, {{ $tag->color }} 40%, transparent); background-color: color-mix(in srgb, {{ $tag->color }} 8%, transparent);">{{ $tag->name }}</a>
                    @empty
                        <p class="text-[12px] text-muted">No tags yet.</p>
                    @endforelse
                </div>
            </x-ui.card>

            <livewire:trades.attachments :trade="$trade" />
        </aside>
    </div>

    @if ($showDeleteModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <button type="button" class="absolute inset-0 cursor-pointer bg-black/75 backdrop-blur-sm" wire:click="cancelDelete" aria-label="Cancel"></button>
            <div class="relative w-full max-w-md border border-line bg-surface p-6 shadow-2xl">
                <div class="flex size-10 items-center justify-center border border-negative/30 bg-negative/10 text-negative">
                    <x-ui.icon name="trash" class="size-5" />
                </div>
                <h2 class="mt-4 text-lg font-semibold tracking-[-0.02em] text-ink">Delete this trade?</h2>
                <p class="mt-2 text-[12px] leading-5 text-muted">The trade will be soft-deleted and can be recovered from the database.</p>
                <div class="mt-6 flex justify-end gap-2">
                    <x-ui.button type="button" variant="ghost" wire:click="cancelDelete">Cancel</x-ui.button>
                    <button type="button" wire:click="deleteTrade" class="inline-flex h-10 cursor-pointer items-center gap-2 border border-negative bg-negative px-4 text-[12px] font-bold uppercase tracking-[0.1em] text-white transition-colors hover:bg-negative/80">
                        Delete trade
                    </button>
                </div>
            </div>
        </div>
    @endif
    @if ($activeAction !== null)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <button type="button" class="absolute inset-0 cursor-pointer bg-black/75 backdrop-blur-sm" wire:click="cancelAction" aria-label="Cancel"></button>
            <div class="relative w-full max-w-md space-y-4 border border-line bg-surface p-6 shadow-2xl">
                <div class="flex items-center justify-between">
                    <h2 class="text-lg font-semibold tracking-[-0.02em] text-ink">
                        {{ match ($activeAction) { 'reduce' => 'Reduce position', 'close' => 'Close position', 'stop' => 'Move stop loss', 'target' => 'Move take profit' } }}
                    </h2>
                    <button type="button" wire:click="cancelAction" class="p-1 text-muted hover:text-ink" aria-label="Cancel" title="Cancel">
                        <x-ui.icon name="x" class="size-4" />
                    </button>
                </div>

                <form wire:submit="{{ in_array($activeAction, ['reduce', 'close'], true) ? 'recordExit' : ($activeAction === 'stop' ? 'moveStop' : 'moveTarget') }}" class="space-y-4">
                    @if (in_array($activeAction, ['reduce', 'close'], true))

                        <x-ui.input name="exit_price" label="Exit price" wire:model="exit_price" inputmode="decimal" placeholder="0.00" required />
                    
                        <x-ui.input
                            name="exit_lots"
                            label="Lots"
                            wire:model="exit_lots"
                            inputmode="decimal"
                            :required="$activeAction === 'reduce'"
                            :readonly="$activeAction === 'close'"
                        />

                        <x-ui.datetime name="exit_at" label="Exit time" model="exit_at" :value="$exit_at" required />
                        
                        <x-ui.input name="exit_note" label="Note" wire:model="exit_note" placeholder="Optional" optional />
                    @else
                        <x-ui.input name="level_price" label="New price" wire:model="level_price" inputmode="decimal" placeholder="0.00" required />
                        <x-ui.datetime name="level_at" label="Changed at" model="level_at" :value="$level_at" required />
                        <x-ui.input name="level_note" label="Note" wire:model="level_note" placeholder="Why the change?" optional />
                    @endif

                    @error('exit_price') <p class="text-[12px] text-negative">{{ $message }}</p> @enderror
                    @error('level_price') <p class="text-[12px] text-negative">{{ $message }}</p> @enderror

                    <x-ui.button type="submit" class="w-full" size="sm">
                        {{ match ($activeAction) { 'reduce' => 'Record partial exit', 'close' => 'Close position', 'stop' => 'Move stop', 'target' => 'Move target' } }}
                    </x-ui.button>
                </form>
            </div>
        </div>
    @endif
</div>
