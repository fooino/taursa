<div class="space-y-6">
    <x-ui.page-header
        title="Activity log"
        eyebrow="Data"
        description="Every create, update, delete and restore recorded by the app. Entries older than 30 days are pruned automatically."
    />

    <section class="border border-line bg-surface">
        <div class="grid gap-3 p-4 md:grid-cols-2 xl:grid-cols-12">
            <select wire:model.live="event" class="h-10 rounded-[4px] border border-line bg-canvas px-3 text-[12px] text-ink focus:border-brand/60 focus:outline-none xl:col-span-3">
                <option value="">All events</option>
                @foreach ($eventOptions as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>

            <select wire:model.live="subjectType" class="h-10 rounded-[4px] border border-line bg-canvas px-3 text-[12px] text-ink focus:border-brand/60 focus:outline-none xl:col-span-3">
                <option value="">All models</option>
                @foreach ($subjectOptions as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>

            <div class="flex items-center gap-2 xl:col-span-5">
                <input type="date" wire:model.live="from" class="h-10 min-w-0 flex-1 rounded-[4px] border border-line bg-canvas px-2 text-[11px] text-muted focus:border-brand/60 focus:outline-none" aria-label="From date" />
                <span class="text-muted">→</span>
                <input type="date" wire:model.live="to" class="h-10 min-w-0 flex-1 rounded-[4px] border border-line bg-canvas px-2 text-[11px] text-muted focus:border-brand/60 focus:outline-none" aria-label="To date" />
            </div>

            <div class="flex items-center justify-end xl:col-span-1">
                @if ($hasFilters)
                    <button type="button" wire:click="clearFilters" class="text-[10px] font-semibold uppercase tracking-[0.12em] text-brand hover:text-brand-bright">Clear</button>
                @endif
            </div>
        </div>
    </section>

    @if ($activities->isEmpty())
        <div class="border border-line bg-surface p-8">
            <x-ui.empty-state
                icon="clock"
                title="No activity found"
                description="{{ $hasFilters ? 'No entries match these filters.' : 'Changes to accounts, trades, symbols and the rest of the library will appear here.' }}"
            />
        </div>
    @else
        <section class="border border-line bg-surface">
            <div class="relative divide-y divide-line before:absolute before:bottom-0 before:left-[34px] before:top-0 before:w-px before:bg-line">
                @foreach ($activities as $activity)
                    <article class="relative flex gap-4 px-5 py-4">
                        <span class="mt-0.5 flex size-7 shrink-0 items-center justify-center border border-line bg-canvas text-muted">
                            <x-ui.icon :name="$activity->event_icon" class="size-3.5" />
                        </span>

                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <x-ui.badge :variant="$activity->event_variant">{{ $activity->event_label }}</x-ui.badge>
                                <span class="text-[11px] text-muted">{{ $activity->subject_title }}</span>
                                <span class="ml-auto whitespace-nowrap text-[10px] text-muted">
                                    <x-ui.time :value="$activity->created_at" />
                                </span>
                            </div>

                            <p class="mt-1 text-[10px] text-muted">{{ $activity->causer_label }}</p>

                            @if ($activity->display_changes !== [])
                                <dl class="mt-2 grid gap-x-6 gap-y-1 text-[10px] sm:grid-cols-2">
                                    @foreach ($activity->display_changes as $change)
                                        <div class="flex min-w-0 items-baseline gap-1.5">
                                            <dt class="shrink-0 text-muted">{{ $change['label'] }}</dt>
                                            <dd class="truncate text-ink">
                                                @if ($change['has_old'])
                                                    <span class="text-muted">{{ $change['old'] }}</span>
                                                    <span class="text-muted">→</span>
                                                @endif
                                                {{ $change['new'] }}
                                            </dd>
                                        </div>
                                    @endforeach
                                </dl>
                            @endif

                            @if ($activity->change_set !== [])
                                <details class="mt-2">
                                    <summary class="cursor-pointer text-[10px] text-muted hover:text-ink">Raw changes</summary>
                                    <pre class="mt-2 overflow-x-auto border border-line bg-canvas p-3 text-[10px] leading-5 text-muted">{!! $activity->change_set_pretty !!}</pre>
                                </details>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
        </section>

        <div class="flex items-center justify-between gap-3">
            <p class="text-[10px] uppercase tracking-[0.12em] text-muted">
                Page {{ $activities->currentPage() }} of {{ $activities->lastPage() }}
            </p>
            <div class="flex gap-2">
                <x-ui.button
                    size="sm"
                    variant="secondary"
                    wire:click="previousPage"
                    :disabled="$activities->onFirstPage()"
                    icon="chevron-left"
                >
                    Previous
                </x-ui.button>
                <x-ui.button
                    size="sm"
                    variant="secondary"
                    wire:click="nextPage"
                    :disabled="! $activities->hasMorePages()"
                >
                    Next
                </x-ui.button>
            </div>
        </div>
    @endif
</div>
