{{--
    The form for a set of fields (ContentSchema format), drawn in the browser from the editor's library.
    $fields: JS expression for the field definitions; $obj: JS expression for the object holding the values;
    $prefix: JS expression for the server error key prefix (e.g. 'page.sections.2.props').
--}}
<template x-for="[key, field] in Object.entries({{ $fields }})" :key="key">
    <div class="space-y-1" x-data="{ get o() { return {{ $obj }} }, get path() { return {{ $prefix }} + '.' + key } }">
        <template x-if="field.type !== 'toggle'">
            <x-form.input-label ::for="'f-' + path"><span x-text="field.label"></span></x-form.input-label>
        </template>

        {{-- Text --}}
        <template x-if="['text', 'url', 'email'].includes(field.type)">
            <x-form.text-input ::id="'f-' + path" ::type="field.type === 'text' ? 'text' : field.type" x-model="o[key]" ::maxlength="field.max ?? 300"
                               ::placeholder="field.type === 'url' ? 'https://' : ''" />
        </template>
        <template x-if="['textarea', 'richtext'].includes(field.type)">
            <x-form.textarea ::id="'f-' + path" ::rows="field.type === 'richtext' ? 7 : 3" x-model="o[key]" ::maxlength="field.max ?? 300"></x-form.textarea>
        </template>

        {{-- Yes / no --}}
        <template x-if="field.type === 'toggle'">
            <label class="flex items-center gap-2 text-sm font-medium uppercase text-gray-700">
                <x-form.checkbox x-model="o[key]" /> <span x-text="field.label"></span>
            </label>
        </template>

        {{-- One of a few options --}}
        <template x-if="field.type === 'select'">
            <select :id="'f-' + path" x-model="o[key]" class="h-[38px] w-full rounded-md border-gray-300 px-3 py-1.5 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                <template x-for="[value, label] in Object.entries(field.options)" :key="value"><option :value="value" x-text="label" :selected="o[key] === value"></option></template>
            </select>
        </template>

        {{-- Icon: icons only, the name is for screen readers --}}
        <template x-if="field.type === 'icon'">
            <button type="button" @click="openIcons(o, key)" class="inline-flex h-11 w-11 items-center justify-center rounded-md border border-gray-300 bg-white text-slate-700 shadow-sm hover:border-indigo-500"
                    :aria-label="'Choose icon' + (o[key] ? ' (' + o[key] + ')' : '')" :title="o[key] || 'Choose icon'">
                <svg x-show="o[key]" class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><use :href="'#i-' + o[key]"></use></svg>
                <span x-show="!o[key]" class="text-lg text-gray-400">+</span>
            </button>
        </template>

        {{-- Picture --}}
        <template x-if="field.type === 'image'">
            <div class="flex items-center gap-3">
                <button type="button" @click="openPicker(o, key)" class="flex h-20 w-28 shrink-0 items-center justify-center overflow-hidden rounded-md border border-dashed border-gray-300 bg-gray-50 hover:border-indigo-500" :aria-label="o[key] ? 'Change picture' : 'Add a picture'">
                    <img x-show="pictureUrl(o[key])" :src="pictureUrl(o[key])" alt="" class="h-full w-full" :class="key === 'logo' ? 'object-contain p-1' : 'object-cover'">
                    <span x-show="!pictureUrl(o[key])" class="text-xs font-semibold uppercase text-gray-500">Add</span>
                </button>
                <div class="flex flex-col gap-2">
                    <x-form.secondary-button size="sm" @click="openPicker(o, key)">Choose picture</x-form.secondary-button>
                    <button type="button" x-show="o[key]" @click="o[key] = ''" class="text-left text-xs font-semibold uppercase text-rose-600 hover:text-rose-800">Remove</button>
                </div>
            </div>
        </template>

        {{-- Button: words + where it goes --}}
        <template x-if="field.type === 'action'">
            <div class="grid gap-2 sm:grid-cols-2" x-data="{ get a() { return ensureAction(o, key) } }">
                <x-form.text-input x-model="a.label" maxlength="40" placeholder="Words on the button" ::aria-label="field.label + ': words'" />
                <select :value="actionKind(a)" @change="setActionKind(a, $event.target.value)" :aria-label="field.label + ': goes to'"
                        class="h-[38px] w-full rounded-md border-gray-300 px-3 py-1.5 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <template x-for="t in actionTargets()" :key="t.value"><option :value="t.value" x-text="t.label" :selected="actionKind(a) === t.value"></option></template>
                </select>
                <template x-if="actionKind(a) === 'link'">
                    <x-form.text-input type="url" x-model="a.to" maxlength="300" placeholder="https://" class="sm:col-span-2" ::aria-label="field.label + ': web link'" />
                </template>
                <p class="text-xs text-red-600 sm:col-span-2" x-show="error(path + '.to') || error(path + '.label')" x-text="error(path + '.to') || error(path + '.label')"></p>
            </div>
        </template>

        {{-- List of rows --}}
        <template x-if="field.type === 'list'">
            <div class="space-y-2">
                <template x-for="(row, i) in rows(o, key)" :key="i">
                    <div class="flex items-start gap-2 rounded-lg border border-gray-200 bg-gray-50 p-2">
                        <div class="flex flex-1 flex-wrap items-start gap-2">
                            <template x-if="typeof field.item === 'string'">
                                <x-form.text-input ::type="field.item === 'email' ? 'email' : 'text'" x-model="o[key][i]" maxlength="200" ::aria-label="field.label" class="min-w-0 flex-1" />
                            </template>
                            <template x-if="typeof field.item === 'object'">
                                <div class="contents"><template x-for="[sub, subType] in Object.entries(field.item)" :key="sub">
                                    <div :class="['icon', 'boolean', 'image'].includes(subType) ? '' : 'min-w-[8rem] flex-1'">
                                        <template x-if="subType === 'icon'">
                                            <button type="button" @click="openIcons(row, sub)" class="inline-flex h-[38px] w-[38px] items-center justify-center rounded-md border border-gray-300 bg-white hover:border-indigo-500" :aria-label="'Choose icon' + (row[sub] ? ' (' + row[sub] + ')' : '')" :title="row[sub] || 'Choose icon'">
                                                <svg x-show="row[sub]" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><use :href="'#i-' + row[sub]"></use></svg>
                                                <span x-show="!row[sub]" class="text-gray-400">+</span>
                                            </button>
                                        </template>
                                        <template x-if="subType === 'image'">
                                            <button type="button" @click="openPicker(row, sub)" class="flex h-[38px] w-[52px] items-center justify-center overflow-hidden rounded-md border border-dashed border-gray-300 bg-white hover:border-indigo-500" :aria-label="row[sub] ? 'Change picture' : 'Add a picture'">
                                                <img x-show="pictureUrl(row[sub])" :src="pictureUrl(row[sub])" alt="" class="h-full w-full object-cover">
                                                <svg x-show="!pictureUrl(row[sub])" class="h-4 w-4 text-gray-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="m21 15-5-5L5 21"/></svg>
                                            </button>
                                        </template>
                                        <template x-if="subType === 'boolean'">
                                            <label class="inline-flex h-[38px] items-center gap-2 text-xs font-medium uppercase text-gray-700"><x-form.checkbox x-model="row[sub]" /> <span x-text="itemLabel(sub)"></span></label>
                                        </template>
                                        <template x-if="subType === 'textarea'">
                                            <x-form.textarea rows="2" x-model="row[sub]" maxlength="600" ::placeholder="itemLabel(sub)" ::aria-label="itemLabel(sub)"></x-form.textarea>
                                        </template>
                                        <template x-if="['text', 'phone', 'email'].includes(subType)">
                                            <x-form.text-input ::type="subType === 'phone' ? 'tel' : (subType === 'email' ? 'email' : 'text')" x-model="row[sub]" maxlength="200" ::placeholder="itemLabel(sub)" ::aria-label="itemLabel(sub)" />
                                        </template>
                                    </div>
                                </template></div>
                            </template>
                            <p class="w-full text-xs text-red-600" x-show="Object.keys(errors).some(k => k.startsWith(path + '.' + i))"
                               x-text="Object.entries(errors).find(([k]) => k.startsWith(path + '.' + i))?.[1]?.[0]"></p>
                        </div>
                        <div class="flex shrink-0 flex-col">
                            <button type="button" @click="moveRow(o[key], i, -1)" :disabled="i === 0" class="rounded px-1 text-gray-500 hover:text-indigo-700 disabled:opacity-30" aria-label="Move up">&uarr;</button>
                            <button type="button" @click="moveRow(o[key], i, 1)" :disabled="i === o[key].length - 1" class="rounded px-1 text-gray-500 hover:text-indigo-700 disabled:opacity-30" aria-label="Move down">&darr;</button>
                            <button type="button" @click="o[key].splice(i, 1)" class="rounded px-1 text-rose-500 hover:text-rose-700" aria-label="Remove">&times;</button>
                        </div>
                    </div>
                </template>
                <button type="button" x-show="rows(o, key).length < (field.max_items ?? 10)" @click="addRow(o, key, field)"
                        class="text-xs font-semibold uppercase tracking-widest text-indigo-600 hover:text-indigo-800">+ Add</button>
            </div>
        </template>

        <p class="text-xs text-gray-500" x-show="field.help" x-text="field.help"></p>
        <template x-if="!['action', 'list'].includes(field.type)">
            <p class="text-sm text-red-600" x-show="error(path)" x-text="error(path)"></p>
        </template>
        <template x-if="field.type === 'list'">
            <p class="text-sm text-red-600" x-show="error(path)" x-text="error(path)"></p>
        </template>
    </div>
</template>
