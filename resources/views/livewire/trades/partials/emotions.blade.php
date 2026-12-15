<div x-data="{ emojiPicker: false }">
    <div class="mb-2 flex items-center justify-between gap-2">
        <p class="text-[12px] font-semibold uppercase tracking-[0.14em] text-muted">{{ $phase->label() }}</p>
        <div class="flex items-center gap-2">
            <span class="text-[12px] text-muted">{{ count($ids) }} selected</span>
            <button
                type="button"
                @click="emojiPicker = !emojiPicker"
                class="cursor-pointer border border-line bg-canvas px-2 py-1 text-[12px] text-muted transition-colors hover:border-brand/50 hover:text-brand"
                aria-label="Open emoji picker for {{ $phase->label() }}"
                title="Open emoji picker"
            >
                😀
            </button>
        </div>
    </div>

    <div class="flex flex-wrap gap-1.5">
        @foreach ($emotions as $emotion)
            @php($selected = in_array($emotion['id'], $ids, true))
            <button
                type="button"
                wire:click="toggleEmotion('{{ $phase->value }}', {{ $emotion['id'] }})"
                class="inline-flex w-32 cursor-pointer items-center gap-1.5 border px-2 py-1 text-[12px] transition-colors {{ $selected ? 'bg-raised text-ink' : 'border-line bg-canvas text-muted hover:border-line-strong hover:text-ink' }}"
                style="{{ $selected && $emotion['color'] ? 'border-color:'.$emotion['color'] : '' }}"
            >
                @if ($emotion['emoji'])
                    <span class="text-[14px] leading-none">{{ $emotion['emoji'] }}</span>
                @else
                    <span class="size-1.5 shrink-0" style="background: {{ $emotion['color'] ?? '#8c8c96' }}"></span>
                @endif
                <span class="truncate">{{ ucfirst($emotion['name']) }}</span>
            </button>
        @endforeach
    </div>

    <div x-show="emojiPicker" x-cloak class="mt-2 border border-line bg-canvas p-2">
        <emoji-picker
            class="dark"
            wire:ignore
            x-on:emoji-click="emojiPicker = false; $wire.toggleEmotionByEmoji($event.detail.unicode, '{{ $phase->value }}')"
        ></emoji-picker>
    </div>
</div>
