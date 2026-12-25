<x-layouts.app :title="'Edit '.$site->name">
    @include('sites._billing')

    <div class="absolute h-0 w-0 overflow-hidden" aria-hidden="true">{!! $iconSprite /* the website icons (resources/sites/partials/icons.php), for the icon picker */ !!}</div>
    @php
        $builder['sampleFields'] = $sampleFields;
        $builder['hasUnpublished'] = $hasUnpublishedChanges;
        $builder['tab'] = $errors->address->any() || $errors->publish->any() || $errors->domain->any() || $errors->google->any() || session('tab') === 'publish' ? 'publish' : 'page';
    @endphp
    <script type="application/json" id="builder-config">@json($builder)</script>

    {{-- What the live preview posts (kept in step by the editor; nothing is saved from here) --}}
    <form id="builder-form" class="hidden" aria-hidden="true"
          @if (Gate::allows('update', $site)) data-live-preview="site-preview" data-live-preview-url="{{ route('sites.preview.live', $site) }}" @endif>
        @csrf
        @method('PUT')
        <input type="hidden" name="name">
        <input type="hidden" name="page">
    </form>

    <div x-data="siteBuilder" x-cloak>
        <x-ui.page-header :title="$site->name">
            <x-slot name="actions">
                <span class="text-sm text-gray-500" x-show="dirty">Unsaved changes</span>
                <span class="text-sm text-gray-500" x-show="!dirty && hasUnpublished && {{ $site->isPublished() ? 'true' : 'false' }}">Saved · not published yet</span>
                <x-form.secondary-button href="{{ route('sites.design', $site) }}">Change design</x-form.secondary-button>
                @if ($site->isPublished())
                    <x-form.secondary-button href="{{ $site->publicUrl() }}" target="_blank" rel="noopener">View website</x-form.secondary-button>
                @endif
                <x-form.primary-button type="button" loading="saving" disabled-when="!dirty || !cfg.canEdit" @click="save()">Save</x-form.primary-button>
            </x-slot>
        </x-ui.page-header>
        <div class="-mt-4 mb-4 flex flex-wrap items-center gap-2 text-sm text-gray-500">
            <x-billing.status :subscription="$site->subscription" />
            @if ($site->isPublished())
                <span>Live at <a href="{{ $site->publicUrl() }}" target="_blank" rel="noopener" class="font-semibold text-indigo-600 hover:text-indigo-800">{{ preg_replace('#^https?://#', '', $site->publicUrl()) }}</a></span>
            @else
                <span>Not published yet</span>
            @endif
        </div>

        <div class="grid gap-6 lg:grid-cols-[minmax(0,28rem)_minmax(0,1fr)]" x-data="{ device: 'desktop' }">
            {{-- Left: the editor --}}
            <div class="space-y-4">
                <div class="flex rounded-lg bg-white p-1 shadow-sm" role="tablist">
                    @foreach (['page' => 'Sections', 'look' => 'Look', 'business' => 'Business', 'publish' => 'Publish'] as $key => $label)
                        <button type="button" role="tab" @click="tab = '{{ $key }}'" :aria-selected="tab === '{{ $key }}'"
                                :class="tab === '{{ $key }}' ? 'bg-indigo-600 text-white' : 'text-gray-600 hover:text-indigo-700'"
                                class="flex-1 rounded-md px-2 py-2 text-xs font-semibold uppercase tracking-widest">{{ $label }}</button>
                    @endforeach
                </div>

                {{-- Sections --}}
                <div x-show="tab === 'page'" class="space-y-3">
                    <p x-show="sampleFields.length" class="rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900">
                        This design starts with a sample business's text. Replace it with your own, and change the contact details under <button type="button" class="font-semibold underline" @click="tab = 'business'">Business</button>.
                    </p>
                    <p class="text-xs text-gray-500">Click a section here or in the preview to change it. Drag or use the arrows to move it.</p>

                    <template x-for="(s, i) in doc.sections" :key="s.id">
                        <section :id="'section-' + s.id" class="rounded-xl border bg-white shadow-sm"
                                 :class="[selected === s.id ? 'border-indigo-500 ring-1 ring-indigo-500' : 'border-gray-100', sectionErrors(i) ? 'border-red-400' : '']"
                                 draggable="true" @dragstart="dragStart(i)" @dragover.prevent @drop.prevent="drop(i)">
                            <div class="flex items-center gap-2 px-3 py-2">
                                <span class="cursor-grab select-none text-gray-400" title="Drag to move" aria-hidden="true">&#8942;&#8942;</span>
                                <button type="button" class="flex min-w-0 flex-1 items-center gap-2 py-1 text-left" @click="select(s.id)" :aria-expanded="selected === s.id">
                                    <svg class="h-5 w-5 shrink-0 text-indigo-600" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><use :href="'#i-' + type(s).icon"></use></svg>
                                    <span class="min-w-0">
                                        <span class="block text-xs font-semibold uppercase tracking-widest text-slate-700" x-text="type(s).label"></span>
                                        <span class="block truncate text-sm text-gray-500" x-text="summary(s)"></span>
                                    </span>
                                    <span x-show="s.hidden" class="ml-auto inline-flex rounded-full border border-gray-200 bg-gray-100 px-2 py-0.5 text-[10px] font-semibold uppercase text-gray-600">Hidden</span>
                                </button>
                                <div class="flex shrink-0 items-center text-gray-500">
                                    <button type="button" @click="move(i, -1)" :disabled="i === 0" class="rounded p-1 hover:bg-gray-100 hover:text-indigo-700 disabled:opacity-30" aria-label="Move up" title="Move up">&uarr;</button>
                                    <button type="button" @click="move(i, 1)" :disabled="i === doc.sections.length - 1" class="rounded p-1 hover:bg-gray-100 hover:text-indigo-700 disabled:opacity-30" aria-label="Move down" title="Move down">&darr;</button>
                                </div>
                            </div>

                            <div x-show="selected === s.id" class="space-y-5 border-t border-gray-100 p-4">
                                {{-- Layout --}}
                                <div>
                                    <x-form.input-label value="Layout" />
                                    <div class="mt-2 flex flex-wrap gap-2">
                                        <template x-for="[value, label] in Object.entries(type(s).variants)" :key="value">
                                            <button type="button" @click="s.variant = value" x-text="label" :aria-pressed="s.variant === value"
                                                    :class="s.variant === value ? 'border-indigo-600 bg-indigo-50 text-indigo-700' : 'border-gray-200 bg-white text-gray-600 hover:border-indigo-300'"
                                                    class="rounded-md border px-2.5 py-1.5 text-xs font-semibold uppercase"></button>
                                        </template>
                                    </div>
                                </div>
                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div>
                                        <x-form.input-label value="Background" />
                                        <div class="mt-2 flex flex-wrap gap-2">
                                            <template x-for="[value, label] in Object.entries(cfg.library.backgrounds)" :key="value">
                                                <button type="button" @click="s.bg = value" :aria-label="label" :title="label" :aria-pressed="s.bg === value"
                                                        :class="s.bg === value ? 'ring-2 ring-indigo-600 ring-offset-2' : ''"
                                                        :style="{ background: { plain: '#ffffff', soft: '#f1f4f8', primary: colour('primary'), dark: '#111827', accent: colour('accent') }[value] }"
                                                        class="h-8 w-8 rounded-full border border-gray-300"></button>
                                            </template>
                                        </div>
                                    </div>
                                    <div>
                                        <x-form.input-label value="Text position" />
                                        <div class="mt-2 flex gap-2">
                                            <template x-for="[value, label] in Object.entries(cfg.library.aligns)" :key="value">
                                                <button type="button" @click="s.align = value" x-text="label" :aria-pressed="s.align === value"
                                                        :class="s.align === value ? 'border-indigo-600 bg-indigo-50 text-indigo-700' : 'border-gray-200 bg-white text-gray-600'"
                                                        class="rounded-md border px-2.5 py-1.5 text-xs font-semibold uppercase"></button>
                                            </template>
                                        </div>
                                    </div>
                                </div>
                                <div>
                                    <x-form.input-label ::for="'menu-' + s.id" value="Name in the menu" />
                                    <x-form.text-input ::id="'menu-' + s.id" x-model="s.menu" maxlength="30" placeholder="Leave empty to keep it out of the menu" />
                                </div>

                                <hr class="border-gray-100">
                                @include('sites.builder.fields', ['fields' => 'type(s).fields', 'obj' => 's.props', 'prefix' => "'page.sections.' + i + '.props'"])
                                <p x-show="s.type === 'contact'" class="text-xs text-gray-500">Phone numbers, email, addresses and opening hours come from <button type="button" class="font-semibold text-indigo-600" @click="tab = 'business'">Business</button>.</p>

                                <div class="flex flex-wrap gap-2 border-t border-gray-100 pt-4">
                                    <x-form.secondary-button size="sm" @click="s.hidden = !s.hidden"><span x-text="s.hidden ? 'Show on website' : 'Hide from website'"></span></x-form.secondary-button>
                                    <x-form.secondary-button size="sm" @click="duplicate(i)">Duplicate</x-form.secondary-button>
                                    <x-form.secondary-button size="sm" class="!text-rose-600" @click="askRemove(i)">Delete</x-form.secondary-button>
                                </div>
                            </div>
                        </section>
                    </template>

                    <button type="button" @click="$dispatch('open-add-section')" :disabled="doc.sections.length >= cfg.library.maxSections"
                            class="w-full rounded-xl border-2 border-dashed border-indigo-200 bg-white py-4 text-xs font-semibold uppercase tracking-widest text-indigo-600 hover:border-indigo-400 disabled:opacity-50">
                        + Add section
                    </button>
                </div>

                {{-- Look --}}
                <div x-show="tab === 'look'" x-cloak class="space-y-4">
                    <x-ui.card title="Style" subtitle="Changes the whole website: headings, buttons, boxes and spacing.">
                        <div class="grid grid-cols-2 gap-2 sm:grid-cols-3">
                            <template x-for="[value, label] in Object.entries(cfg.library.theme.style)" :key="value">
                                <button type="button" @click="doc.theme.style = value" :aria-pressed="doc.theme.style === value"
                                        :class="doc.theme.style === value ? 'border-indigo-600 bg-indigo-50 text-indigo-700' : 'border-gray-200 text-gray-700 hover:border-indigo-300'"
                                        class="rounded-lg border px-3 py-3 text-xs font-semibold uppercase" x-text="label"></button>
                            </template>
                        </div>
                    </x-ui.card>
                    <x-ui.card title="Colours" subtitle="Text colour on buttons is picked for you so it stays easy to read.">
                        <div class="grid grid-cols-2 gap-4">
                            @foreach (['primary' => 'Main colour', 'accent' => 'Highlight colour'] as $key => $label)
                                <label class="space-y-1">
                                    <span class="block text-sm font-medium uppercase text-gray-700">{{ $label }}</span>
                                    <input type="color" :value="colour('{{ $key }}')" @input="setColour('{{ $key }}', $event.target.value)" class="h-12 w-full cursor-pointer rounded-md border border-gray-300">
                                    <span class="font-mono text-xs text-gray-500" x-text="colour('{{ $key }}')"></span>
                                </label>
                            @endforeach
                        </div>
                        <button type="button" class="mt-3 text-xs font-semibold uppercase text-indigo-600" x-show="doc.theme.primary || doc.theme.accent" @click="resetColours()">Use the design's colours</button>
                    </x-ui.card>
                    <x-ui.card title="Header, corners and fonts">
                        <div class="space-y-4">
                            @foreach (['header' => 'Header', 'corners' => 'Corners'] as $key => $label)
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
                            @endforeach
                            <div>
                                <x-form.input-label for="theme-font" value="Fonts" />
                                <select id="theme-font" x-model="doc.theme.font" class="mt-1 h-[38px] w-full rounded-md border-gray-300 px-3 py-1.5 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                    <template x-for="[value, label] in Object.entries(cfg.library.theme.font)" :key="value"><option :value="value" x-text="label" :selected="doc.theme.font === value"></option></template>
                                </select>
                            </div>
                        </div>
                    </x-ui.card>
                </div>

                {{-- Business details --}}
                <div x-show="tab === 'business'" x-cloak class="space-y-4">
                    <x-ui.card title="Business details" subtitle="Used across the website: header, contact section, buttons and Google.">
                        <div class="space-y-5">
                            <div class="space-y-1">
                                <x-form.input-label for="site-name" value="Business name" />
                                <x-form.text-input id="site-name" x-model="name" required maxlength="100" />
                                <p class="text-sm text-red-600" x-show="error('name')" x-text="error('name')"></p>
                            </div>
                            @include('sites.builder.fields', ['fields' => 'cfg.library.settings', 'obj' => 'doc.settings', 'prefix' => "'page.settings'"])
                        </div>
                    </x-ui.card>
                </div>

                {{-- Address and publish (server forms) --}}
                <div x-show="tab === 'publish'" x-cloak class="space-y-4">
                    <p x-show="dirty" class="rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900">You have unsaved changes. Save first, then publish.</p>
                    @include('sites.builder.publish')
                </div>
            </div>

            {{-- Right: live preview; it follows the editor as they work (not saved until they press Save) --}}
            <div class="lg:sticky lg:top-4 lg:h-[calc(100vh-2rem)]" x-data="{ updating: false }" @live-preview.window="updating = $event.detail.busy">
                <div class="mb-2 flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-widest text-gray-500">
                        Preview <span x-show="updating" x-cloak class="normal-case tracking-normal text-indigo-600">· updating…</span>
                    </span>
                    <div class="flex gap-1">
                        <button type="button" @click="device = 'desktop'" :class="device === 'desktop' ? 'bg-indigo-600 text-white' : 'bg-white text-gray-600'" class="rounded-md px-2 py-1 text-xs font-semibold uppercase">Computer</button>
                        <button type="button" @click="device = 'phone'" :class="device === 'phone' ? 'bg-indigo-600 text-white' : 'bg-white text-gray-600'" class="rounded-md px-2 py-1 text-xs font-semibold uppercase">Phone</button>
                    </div>
                </div>
                <div class="flex h-[70vh] justify-center overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm lg:h-[calc(100%-2rem)]">
                    <iframe id="site-preview" src="{{ route('sites.preview', $site) }}?v={{ $site->updated_at?->timestamp }}" title="Preview of {{ $site->name }}"
                            :class="device === 'phone' ? 'w-[390px] border-x border-gray-200' : 'w-full'" class="h-full" sandbox="allow-same-origin allow-popups"></iframe>
                </div>
            </div>
        </div>

        @include('sites.builder.dialogs')
    </div>
</x-layouts.app>
