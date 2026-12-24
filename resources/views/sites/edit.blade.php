<x-layouts.app :title="'Design '.$site->name">
    @include('sites._billing')

    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">{{ $site->name }}</h1>
            <div class="mt-1 flex flex-wrap items-center gap-2 text-sm text-gray-500">
                <x-billing.status :subscription="$site->subscription" />
                @if ($site->isPublished())
                    <span>Live at <a href="{{ $site->publicUrl() }}" target="_blank" rel="noopener" class="font-semibold text-indigo-600 hover:text-indigo-800">{{ preg_replace('#^https?://#', '', $site->publicUrl()) }}</a></span>
                    @if ($site->hasUnpublishedChanges())<span class="text-amber-700">· changes not published yet</span>@endif
                @else
                    <span>Not published yet</span>
                @endif
            </div>
        </div>
        <div class="flex flex-wrap gap-2">
            <x-form.secondary-button href="{{ route('sites.design', $site) }}">Change design</x-form.secondary-button>
            @if ($site->isPublished())
                <x-form.secondary-button href="{{ $site->publicUrl() }}" target="_blank" rel="noopener">View website</x-form.secondary-button>
            @endif
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-[minmax(0,26rem)_minmax(0,1fr)]" x-data="{ tab: @js($errors->address->any() || $errors->publish->any() || $errors->domain->any() || $errors->google->any() || session('tab') === 'publish' ? 'publish' : 'content'), device: 'desktop' }">
        {{-- Left: the forms --}}
        <div class="space-y-4">
            <div class="flex rounded-lg bg-white p-1 shadow-sm" role="tablist">
                @foreach (['content' => 'Text', 'look' => 'Colours', 'publish' => 'Address & publish'] as $key => $label)
                    <button type="button" role="tab" @click="tab = '{{ $key }}'" :aria-selected="tab === '{{ $key }}'"
                            :class="tab === '{{ $key }}' ? 'bg-indigo-600 text-white' : 'text-gray-600 hover:text-indigo-700'"
                            class="flex-1 rounded-md px-3 py-2 text-xs font-semibold uppercase tracking-widest">{{ $label }}</button>
                @endforeach
            </div>

            <x-form.form method="PUT" action="{{ route('sites.content.update', $site) }}" :autofocus="false" :preserve-textarea-enter="true" x-show="tab !== 'publish'" class="space-y-4"
                         :data-live-preview="$site->isUsable() ? 'site-preview' : null" :data-live-preview-url="$site->isUsable() ? route('sites.preview.live', $site) : null">
                <div x-show="tab === 'content'" class="space-y-4">
                    @if ($sampleFields !== [])
                        <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                            This design starts with a sample business's text. Replace it with your own, especially your contact details.
                        </div>
                    @endif
                    <x-ui.card>
                        <x-form.input-label for="name" value="Business name" />
                        <x-form.text-input id="name" name="name" :value="old('name', $site->name)" required maxlength="100" />
                        <x-form.input-error :messages="$errors->get('name')" class="mt-2" />
                    </x-ui.card>

                    @foreach (\App\Services\Sites\EditorFields::groupsFor($template) as $group => $keys)
                        <details class="group rounded-xl border border-gray-100 bg-white shadow-sm" @if($loop->first) open @endif>
                            <summary class="cursor-pointer select-none px-4 py-3 font-semibold text-slate-800">{{ $group }}</summary>
                            <div class="space-y-5 border-t border-gray-100 p-4">
                                @foreach ($keys as $key)
                                    @include('sites.fields.field', ['key' => $key, 'field' => $template->fields()[$key], 'value' => old('content.'.$key, $content[$key] ?? null)])
                                @endforeach
                            </div>
                        </details>
                    @endforeach
                </div>

                <div x-show="tab === 'look'" x-cloak>
                    <x-ui.card title="Colours" subtitle="Text colour on buttons is picked for you so it stays easy to read.">
                        <div class="grid grid-cols-2 gap-4" x-data="{ primary: @js(old('theme.primary', $theme['primary'] ?? '#1f4e79')), accent: @js(old('theme.accent', $theme['accent'] ?? '#f4a261')) }">
                            <label class="space-y-1">
                                <span class="block text-sm font-medium text-gray-700">Main colour</span>
                                <input type="color" name="theme[primary]" x-model="primary" class="h-12 w-full cursor-pointer rounded-md border border-gray-300">
                                <span class="font-mono text-xs text-gray-500" x-text="primary"></span>
                            </label>
                            <label class="space-y-1">
                                <span class="block text-sm font-medium text-gray-700">Highlight colour</span>
                                <input type="color" name="theme[accent]" x-model="accent" class="h-12 w-full cursor-pointer rounded-md border border-gray-300">
                                <span class="font-mono text-xs text-gray-500" x-text="accent"></span>
                            </label>
                        </div>
                        <x-form.input-error :messages="array_merge($errors->get('theme.primary'), $errors->get('theme.accent'))" class="mt-2" />
                    </x-ui.card>
                </div>

                <div class="sticky bottom-0 -mx-1 flex items-center justify-between gap-3 rounded-xl bg-white/95 p-3 shadow-lg ring-1 ring-gray-100 backdrop-blur">
                    <span class="text-xs text-gray-500">Saving does not change your live website until you publish.</span>
                    <x-form.primary-button loading="loading" :disabled="! $site->isUsable()">Save</x-form.primary-button>
                </div>
            </x-form.form>

            <div x-show="tab === 'publish'" x-cloak class="space-y-4">
                <x-ui.card title="Website address" subtitle="This is the link you share with customers.">
                    <x-form.form method="PUT" action="{{ route('sites.address.update', $site) }}" :autofocus="false" class="space-y-3">
                        <div class="flex items-stretch overflow-hidden rounded-md border border-gray-300 shadow-sm focus-within:border-indigo-500 focus-within:ring-1 focus-within:ring-indigo-500">
                            <input id="subdomain" name="subdomain" value="{{ old('subdomain', $site->subdomain ?? \App\Rules\Subdomain::suggest($site->name)) }}" required maxlength="40"
                                   pattern="[a-z0-9]+(-[a-z0-9]+)*" autocomplete="off" spellcheck="false" aria-describedby="subdomain-help"
                                   class="min-w-0 flex-1 border-0 text-sm lowercase focus:ring-0">
                            <span class="flex items-center bg-gray-50 px-3 text-sm text-gray-500">.{{ $publicDomain }}</span>
                        </div>
                        <p id="subdomain-help" class="text-xs text-gray-500">3 to 40 lower-case letters or numbers; hyphens between words.</p>
                        <x-form.input-error :messages="$errors->address->get('subdomain')" />
                        <div class="flex justify-end">
                            <x-form.primary-button loading="loading" :disabled="! $site->isUsable()">{{ $site->subdomain ? 'Change address' : 'Use this address' }}</x-form.primary-button>
                        </div>
                    </x-form.form>
                </x-ui.card>

                <x-ui.card title="Publish" :subtitle="$site->isPublished() ? 'Last published '.$site->published_at->format('d/m/Y H:i').'.' : 'Your website is not visible to visitors yet.'">
                    <x-form.form method="POST" action="{{ route('sites.publish', $site) }}" :autofocus="false" class="space-y-3">
                        @if ($sampleFields !== [])
                            <label class="flex items-start gap-2 text-sm text-amber-900">
                                <input type="checkbox" name="confirm_sample" value="1" class="mt-0.5 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                                <span>Some contact details ({{ collect($sampleFields)->map(fn ($f) => strtolower(\App\Services\Sites\EditorFields::label($f)[0]))->join(', ') }}) are still the sample ones. Tick this only if they really are yours.</span>
                            </label>
                        @endif
                        <x-form.input-error :messages="$errors->publish->all()" />
                        <x-form.primary-button loading="loading" class="w-full" :disabled="! $site->isUsable() || ! $site->subdomain">
                            {{ $site->isPublished() ? 'Publish changes' : 'Publish my website' }}
                        </x-form.primary-button>
                        @unless ($site->subdomain)<p class="text-xs text-gray-500">Choose the address above first.</p>@endunless
                    </x-form.form>
                    @if ($site->isPublished())
                        <x-form.form method="DELETE" action="{{ route('sites.unpublish', $site) }}" :autofocus="false" class="mt-3">
                            <x-form.secondary-button type="submit" size="sm">Take offline</x-form.secondary-button>
                        </x-form.form>
                    @endif
                </x-ui.card>

                @include('sites._domain')
            </div>
        </div>

        {{-- Right: live preview; it follows the form as they type (not saved until they press Save) --}}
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
</x-layouts.app>
