{{-- One look choice as a row of buttons: $key is a theme key from PageSchema::themeOptions(), $label its name. --}}
<div>
    <x-form.input-label :value="$label" />
    <div class="mt-2 flex flex-wrap gap-2">
        <template x-for="[value, label] in Object.entries(cfg.library.theme.{{ $key }})" :key="value">
            <button type="button" @click="doc.theme.{{ $key }} = value" x-text="label" :aria-pressed="doc.theme.{{ $key }} === value"
                    :class="doc.theme.{{ $key }} === value ? 'border-indigo-600 bg-indigo-50 text-indigo-700' : 'border-gray-200 bg-white text-gray-600'"
                    class="rounded-md border px-2.5 py-1.5 text-xs font-semibold uppercase"></button>
        </template>
    </div>
</div>
