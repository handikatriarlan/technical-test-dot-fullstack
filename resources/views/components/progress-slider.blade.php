@props([
    'name' => 'progress',
    'id' => 'progress',
    'value' => 0,
    'label' => 'Completion progress',
    'hint' => null,
    'disabled' => false,
])

@php
    $initialValue = max(0, min(100, (int) $value));
    $milestones = [0, 25, 50, 75, 100];
@endphp

<div
    x-data="{
        progress: {{ $initialValue }},
        targetId: @js($id),
        targetName: @js($name),
        set(val) {
            const clamped = Math.max(0, Math.min(100, Number(val) || 0));
            this.progress = clamped;
            if (this.$refs.range) {
                this.$refs.range.value = clamped;
                this.$refs.range.dispatchEvent(new Event('input', { bubbles: true }));
                this.$refs.range.dispatchEvent(new Event('change', { bubbles: true }));
            }
        },
        handleExternal(detail) {
            if (!detail) return;
            if (detail.id === this.targetId || detail.name === this.targetName) {
                this.progress = Math.max(0, Math.min(100, Number(detail.value) || 0));
            }
        }
    }"
    @set-progress.window="handleExternal($event.detail)"
    {{ $attributes->merge(['class' => 'space-y-3']) }}
>
    <div class="flex items-center justify-between gap-3">
        <label for="{{ $id }}" class="text-sm font-medium text-[#141413]">
            {{ $label }}
        </label>
        <output
            for="{{ $id }}"
            :class="Number(progress) === 100
                ? 'border-[#BBF7D0] bg-[#DCFCE7] text-[#166534]'
                : 'border-[#F6D3C7] bg-[#FDF1EC] text-[#BA4827]'"
            class="inline-flex min-w-[3.5rem] items-center justify-center rounded-md border px-2 py-0.5 font-tabular text-xs font-semibold transition-colors duration-200"
            x-text="`${progress}%`"
        >
            {{ $initialValue }}%
        </output>
    </div>

    <div class="relative flex h-6 items-center">
        <div class="h-2 w-full overflow-hidden rounded-full border border-[#E6E3DC] bg-[#EFECE5]" aria-hidden="true">
            <div
                class="h-full rounded-full {{ $initialValue === 100 ? 'bg-[#16A34A]' : 'bg-[#D95D39]' }}"
                style="width: {{ $initialValue }}%"
                :class="Number(progress) === 100 ? 'bg-[#16A34A]' : 'bg-[#D95D39]'"
                :style="`width: ${progress}%`"
            ></div>
        </div>

        <input
            x-ref="range"
            type="range"
            id="{{ $id }}"
            name="{{ $name }}"
            min="0"
            max="100"
            step="1"
            value="{{ $initialValue }}"
            x-model.number="progress"
            @disabled($disabled)
            aria-valuemin="0"
            aria-valuemax="100"
            :aria-valuenow="progress"
            class="studio-range absolute inset-0 h-6 w-full bg-transparent border-0"
            style="background: transparent; border: 0;"
        >
    </div>

    <div class="flex flex-wrap items-center gap-1.5" role="group" aria-label="Quick progress presets">
        @foreach ($milestones as $milestone)
            <button
                type="button"
                @disabled($disabled)
                @click="set({{ $milestone }})"
                :aria-pressed="(Number(progress) === {{ $milestone }}).toString()"
                :class="Number(progress) === {{ $milestone }}
                    ? 'border-[#141413] bg-[#141413] text-[#F6F5F1]'
                    : 'border-[#E6E3DC] bg-white text-[#57544D] hover:border-[#C9C4B8] hover:text-[#141413]'"
                class="inline-flex min-h-10 sm:min-h-8 min-w-12 items-center justify-center rounded-md border px-2.5 font-tabular text-xs font-medium transition-colors duration-150 disabled:opacity-50"
            >
                {{ $milestone }}%
            </button>
        @endforeach
    </div>

    @if ($hint)
        <p class="text-xs text-[#57544D]">{{ $hint }}</p>
    @endif
</div>
