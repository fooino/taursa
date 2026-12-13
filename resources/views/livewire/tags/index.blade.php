<div class="space-y-8">
    <x-ui.page-header
        title="Tags"
        eyebrow="Library"
        description="Tags are your trading vocabulary: setups, mistakes, emotions, execution quality. They turn qualitative notes into measurable groups."
    >
        <x-slot:actions>
            <x-ui.button wire:click="create" icon="plus">Add tag</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <section class="border border-line bg-surface">
        <div class="flex items-center justify-between border-b border-line px-5 py-4">
            <div>
                <p class="text-[12px] font-semibold uppercase tracking-[0.16em] text-brand">Vocabulary</p>
                <h2 class="mt-1 text-base font-semibold tracking-[-0.02em] text-ink">{{ $tags->count() }} tags</h2>
            </div>
        </div>

        @if ($tags->isEmpty())
            <div class="p-6">
                <x-ui.empty-state
                    icon="tag"
                    title="No tags yet"
                    description="Create tags like “A+ setup”, “early entry”, “moved stop” or “revenge trade”."
                >
                    <x-slot:action>
                        <x-ui.button wire:click="create" icon="plus">Add your first tag</x-ui.button>
                    </x-slot:action>
                </x-ui.empty-state>
            </div>
        @else
            <div class="divide-y divide-line">
                @foreach ($tags as $tag)
                    <div wire:key="tag-{{ $tag->id }}" class="flex items-center gap-3 px-5 py-3.5">
                        <span class="flex size-7 items-center justify-center border" style="color: {{ $tag->color }}; border-color: color-mix(in srgb, {{ $tag->color }} 40%, transparent); background-color: color-mix(in srgb, {{ $tag->color }} 12%, transparent);">
                            <x-ui.icon name="tag" class="size-3.5" />
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm" style="color: {{ $tag->color }}">{{ $tag->name }}</p>
                            <p class="mt-0.5 text-[12px] uppercase tracking-[0.1em] text-muted">{{ numberFormat($tag->trades_count) }} {{ Illuminate\Support\Str::plural('trade', $tag->trades_count) }}</p>
                        </div>
                        <button type="button" wire:click="edit({{ $tag->id }})" class="cursor-pointer p-2 text-muted hover:text-ink" aria-label="Edit tag" title="Edit tag">
                            <x-ui.icon name="pencil" class="size-4" />
                        </button>
                        <button type="button" wire:click="requestDelete({{ $tag->id }})" class="cursor-pointer p-2 text-muted hover:text-negative" aria-label="Delete tag" title="Delete tag">
                            <x-ui.icon name="trash" class="size-4" />
                        </button>
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    @if ($showForm)
        <div class="fixed inset-0 z-50 flex items-end justify-center sm:items-center">
            <button type="button" class="absolute inset-0 cursor-default bg-black/75 backdrop-blur-sm" wire:click="cancel" aria-label="Close form"></button>

            <form wire:submit="save" class="relative w-full max-w-lg border border-line bg-surface p-6 shadow-2xl sm:p-7">
                <div class="mb-6 flex items-start justify-between gap-4 border-b border-line pb-5">
                    <div>
                        <p class="text-[12px] font-semibold uppercase tracking-[0.18em] text-brand">{{ $editingId ? 'Edit tag' : 'New tag' }}</p>
                        <h2 class="mt-1 text-xl font-semibold tracking-[-0.03em] text-ink">Trading vocabulary</h2>
                    </div>
                    <button type="button" wire:click="cancel" class="cursor-pointer p-2 text-muted hover:text-ink" aria-label="Close" title="Close">
                        <x-ui.icon name="x" class="size-5" />
                    </button>
                </div>

                <div class="space-y-4">
                    <x-ui.input name="name" label="Name" wire:model="name" placeholder="e.g. early entry" hint="Short label used across trades." required />

                    <div class="space-y-1.5" x-data="{ color: @entangle('color') }">
                        <span class="text-[12px] font-semibold uppercase tracking-[0.14em] text-muted">Color<span class="ml-1 text-negative">*</span></span>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($colors as $value => $label)
                                <button
                                    type="button"
                                    x-on:click="color = '{{ $value }}'"
                                    class="flex size-9 cursor-pointer items-center justify-center border-2 transition-transform hover:scale-105"
                                    :class="color === '{{ $value }}' ? 'border-white' : 'border-transparent'"
                                    style="background-color: {{ $value }};"
                                    aria-label="{{ $label }}"
                                    title="{{ $label }}"
                                >
                                    <span x-show="color === '{{ $value }}'" x-cloak>
                                        <x-ui.icon name="check" class="size-4 text-canvas" />
                                    </span>
                                </button>
                            @endforeach
                        </div>
                        @error('color')
                            <p class="text-[12px] leading-4 text-negative">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="mt-7 flex items-center justify-end gap-2 border-t border-line pt-5">
                    <x-ui.button type="button" variant="ghost" wire:click="cancel">Cancel</x-ui.button>
                    <x-ui.button type="submit" icon="check">{{ $editingId ? 'Save changes' : 'Create tag' }}</x-ui.button>
                </div>
            </form>
        </div>
    @endif

    @if ($deletingId)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <button type="button" class="absolute inset-0 cursor-default bg-black/75 backdrop-blur-sm" wire:click="cancelDelete" aria-label="Cancel"></button>
            <div class="relative w-full max-w-md border border-line bg-surface p-6 shadow-2xl">
                <div class="flex size-10 items-center justify-center border border-negative/30 bg-negative/10 text-negative">
                    <x-ui.icon name="trash" class="size-5" />
                </div>
                <h2 class="mt-4 text-lg font-semibold tracking-[-0.02em] text-ink">Delete “{{ $deletingName }}”?</h2>
                <p class="mt-2 text-[12px] leading-5 text-muted">This tag will be removed from every trade. The action can not be undone.</p>
                <div class="mt-6 flex justify-end gap-2">
                    <x-ui.button type="button" variant="ghost" wire:click="cancelDelete">Cancel</x-ui.button>
                    <button type="button" wire:click="deleteTag" class="inline-flex h-10 cursor-pointer items-center gap-2 border border-negative bg-negative px-4 text-[12px] font-bold uppercase tracking-[0.1em] text-white transition-colors hover:bg-negative/80">
                        Delete tag
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
