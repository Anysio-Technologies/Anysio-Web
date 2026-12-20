{{-- One editable field of a design, built from its definition in site.json. --}}
@php
    [$label, $help] = \App\Services\Sites\EditorFields::label($key);
    $name = "content[{$key}]";
    $id = 'f-'.$key;
    $type = $field['type'];
    $max = $field['max'] ?? null;
    $errorKeys = collect($errors->getMessages())->filter(fn ($m, $k) => $k === $key || str_starts_with($k, $key.'.'))->flatten()->unique()->all();
@endphp
<div class="space-y-1">
    <input type="hidden" name="present[]" value="{{ $key }}">
    <x-form.input-label :for="$id" :value="$label" />

    @if ($type === 'list')
        @php
            $item = $field['item'];
            $rows = array_values((array) $value);
            $blank = is_array($item) ? array_map(fn ($t) => $t === 'boolean' ? false : '', $item) : '';
        @endphp
        <div x-data="{ rows: @js($rows), blank: @js($blank), max: {{ (int) ($field['max_items'] ?? 10) }} }" class="space-y-2">
            <template x-for="(row, i) in rows" :key="i">
                <div class="flex flex-wrap items-start gap-2 rounded-lg border border-gray-200 bg-gray-50 p-2">
                    @if (is_string($item))
                        <input type="{{ $item === 'email' ? 'email' : 'text' }}" :name="`{{ $name }}[${i}]`" x-model="rows[i]" maxlength="200"
                               class="h-[38px] min-w-0 flex-1 rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" aria-label="{{ $label }}">
                    @else
                        @foreach ($item as $sub => $subType)
                            @php $subLabel = \App\Services\Sites\EditorFields::ITEM_LABELS[$sub] ?? ucfirst($sub); @endphp
                            @if ($subType === 'icon')
                                <select :name="`{{ $name }}[${i}][{{ $sub }}]`" x-model="row.{{ $sub }}" aria-label="{{ $subLabel }}"
                                        class="h-[38px] w-32 rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                    <option value="">No icon</option>
                                    @foreach ($icons as $icon)<option value="{{ $icon }}">{{ $icon }}</option>@endforeach
                                </select>
                            @elseif ($subType === 'boolean')
                                <label class="inline-flex h-[38px] items-center gap-2 text-sm">
                                    <input type="checkbox" value="1" :name="`{{ $name }}[${i}][{{ $sub }}]`" x-model="row.{{ $sub }}" class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                                    {{ $subLabel }}
                                </label>
                            @else
                                <input type="{{ $subType === 'phone' ? 'tel' : 'text' }}" :name="`{{ $name }}[${i}][{{ $sub }}]`" x-model="row.{{ $sub }}"
                                       placeholder="{{ $subType === 'phone' ? '+60123456789' : $subLabel }}" aria-label="{{ $subLabel }}" maxlength="200"
                                       class="h-[38px] min-w-[8rem] flex-1 rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            @endif
                        @endforeach
                    @endif
                    <button type="button" @click="rows.splice(i, 1)" class="h-[38px] rounded-md px-2 text-sm text-rose-600 hover:bg-rose-50" aria-label="Remove">Remove</button>
                </div>
            </template>
            <button type="button" x-show="rows.length < max" @click="rows.push(JSON.parse(JSON.stringify(blank)))"
                    class="text-sm font-semibold text-indigo-600 hover:text-indigo-800">+ Add</button>
        </div>
    @elseif ($type === 'richtext')
        <x-form.textarea :id="$id" :name="$name" rows="6" :maxlength="$max">{{ \App\Services\Sites\RichText::toPlain((string) $value) }}</x-form.textarea>
    @elseif ($type === 'textarea')
        <x-form.textarea :id="$id" :name="$name" rows="3" :maxlength="$max">{{ $value }}</x-form.textarea>
    @else
        <x-form.text-input :id="$id" :name="$name" :type="$type === 'url' ? 'url' : ($type === 'email' ? 'email' : 'text')" :value="$value" :maxlength="$max" />
    @endif

    @if ($help)<p class="text-xs text-gray-500">{{ $help }}</p>@endif
    <x-form.input-error :messages="$errorKeys" />
</div>
