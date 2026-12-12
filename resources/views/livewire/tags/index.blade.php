<div class="space-y-8">
    <x-ui.page-header
        title="Tags"
        eyebrow="Library"
        description="Tags are your trading vocabulary: setups, mistakes, emotions, execution quality. They turn qualitative notes into measurable groups."
    />

    <div class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_340px]">
        <section class="border border-line bg-surface">
            <div class="flex items-center justify-between border-b border-line px-5 py-4">
                <div>
                    <p class="text-[12px] font-semibold uppercase tracking-[0.16em] text-brand">Vocabulary</p>
                    <h2 class="mt-1 text-base font-semibold tracking-[-0.02em] text-ink">{{ $tags->count() }} tags</h2>
                </div>
            </div>

            @if ($tags->isEmpty())
                <div class="p-5">
                    <x-ui.empty-state
                        icon="tag"
                        title="No tags yet"
                        description="Create tags like “A+ setup”, “early entry”, “moved stop” or “revenge trade”."
                    />
                </div>
            @else
                <div class="divide-y divide-line">
                    @foreach ($tags as $tag)
                        <div class="flex items-center gap-3 px-5 py-3.5">
                            @if ($editingId === $tag->id)
                                <form wire:submit="saveEdit" class="flex flex-1 items-center gap-2">
                                    <input
                                        type="text"
                                        wire:model="editingName"
                                        class="h-9 flex-1 rounded-[4px] border border-brand/60 bg-canvas px-3 text-sm text-ink focus:outline-none focus:ring-1 focus:ring-brand/30"
                                        autofocus
                                    />
                                    <x-ui.button type="submit" size="sm" icon="check">Save</x-ui.button>
                                    <x-ui.button type="button" size="sm" variant="ghost" wire:click="cancelEdit">Cancel</x-ui.button>
                                </form>
                                @error('editingName')
                                    <p class="text-[12px] text-negative">{{ $message }}</p>
                                @enderror
                            @else
                                <span class="flex size-7 items-center justify-center border border-line bg-raised text-muted">
                                    <x-ui.icon name="tag" class="size-3.5" />
                                </span>
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm text-ink">{{ $tag->name }}</p>
                                    <p class="mt-0.5 text-[12px] uppercase tracking-[0.1em] text-muted">{{ numberFormat($tag->trades_count) }} {{ Illuminate\Support\Str::plural('trade', $tag->trades_count) }}</p>
                                </div>
                                <button type="button" wire:click="startEditing({{ $tag->id }})" class="cursor-pointer p-2 text-muted hover:text-ink" aria-label="Rename tag" title="Rename tag">
                                    <x-ui.icon name="pencil" class="size-4" />
                                </button>
                                <button
                                    type="button"
                                    wire:click="requestDelete({{ $tag->id }})"
                                    class="cursor-pointer p-2 text-muted hover:text-negative"
                                    aria-label="Delete tag" title="Delete tag"
                                >
                                    <x-ui.icon name="trash" class="size-4" />
                                </button>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        <section class="border border-line bg-surface p-5">
            <p class="text-[12px] font-semibold uppercase tracking-[0.16em] text-brand">Quick add</p>
            <h2 class="mt-1 text-base font-semibold tracking-[-0.02em] text-ink">Grow your vocabulary</h2>
            <p class="mt-2 text-[12px] leading-5 text-muted">A tag becomes useful when it describes a decision you can repeat or avoid.</p>

            <form wire:submit="createTag" class="mt-5 space-y-3">
                <x-ui.input name="newTagName" label="Tag name" wire:model="newTagName" wire:dirty.class="field-dirty" placeholder="e.g. early entry" />
                <x-ui.button type="submit" class="w-full" icon="plus">Create tag</x-ui.button>
            </form>
        </section>
    </div>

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
