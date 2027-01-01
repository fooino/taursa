@props(['standards'])

<section class="border border-line bg-surface">
    <div class="border-b border-line px-5 py-4">
        <p class="text-[12px] font-semibold uppercase tracking-[0.16em] text-brand">Performance health</p>
        <h2 class="mt-1 text-base font-semibold tracking-[-0.02em] text-ink">Your key metrics against common trading standards</h2>
    </div>

    <div class="grid gap-x-8 gap-y-6 p-5 md:grid-cols-2 xl:grid-cols-3">
        @foreach ($standards as $assessment)
            <div class="space-y-2">
                <div class="flex items-center justify-between gap-3">
                    <div class="flex items-center gap-1.5">
                        <p class="text-[12px] font-semibold uppercase tracking-[0.12em] text-muted">{{ $assessment->standard->label }}</p>
                        <x-ui.popover :title="$assessment->standard->title" :formula="$assessment->standard->formula" />
                    </div>
                    <x-ui.badge :variant="$assessment->health->badge()">{{ $assessment->health->label() }}</x-ui.badge>
                </div>

                <div class="flex items-baseline justify-between gap-3">
                    <p class="tabular text-lg font-semibold tracking-[-0.02em] {{ $assessment->health->color() }}">{{ $assessment->value }}</p>
                    <p class="text-[11px] text-muted">{{ $assessment->standard->target }}</p>
                </div>

                <p class="min-h-8 text-[11px] leading-4 text-muted">{{ $assessment->hint }}</p>

                <div class="grid grid-cols-5 gap-1">
                    @foreach ($assessment->standard->bands as $band)
                        <div class="space-y-1">
                            <div class="h-1.5 rounded-full bg-current {{ $band->health->color() }} {{ $band->health === $assessment->health ? 'opacity-100' : 'opacity-15' }}"></div>
                            <div class="text-center text-[10px] leading-3 {{ $band->health === $assessment->health ? $band->health->color().' font-semibold' : 'text-muted' }}">
                                <div>{{ $band->health->label() }}</div>
                                <div class="opacity-75">{{ $band->range }}</div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>
</section>
