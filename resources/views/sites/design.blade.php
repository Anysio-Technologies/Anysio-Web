<x-layouts.app title="Choose a design">
    @include('sites._billing')
    <x-ui.page-header :title="$site->template ? 'Change the design of '.$site->name : 'Choose a design for '.$site->name"
        subtitle="Every design works on phones and computers. You can change your text, colours and design at any time." />

    <div x-data="{ category: 'all' }">
        <div class="mb-5 flex flex-wrap gap-2" role="tablist">
            <button type="button" @click="category = 'all'" :class="category === 'all' ? 'bg-indigo-600 text-white' : 'bg-white text-gray-700'" class="rounded-full border border-gray-200 px-3 py-1 text-xs font-semibold uppercase">All</button>
            @foreach ($categories as $key => $label)
                <button type="button" @click="category = '{{ $key }}'" :class="category === '{{ $key }}' ? 'bg-indigo-600 text-white' : 'bg-white text-gray-700'" class="rounded-full border border-gray-200 px-3 py-1 text-xs font-semibold uppercase">{{ $label }}</button>
            @endforeach
        </div>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
            @foreach ($templates as $template)
                <article x-show="category === 'all' || category === '{{ $template->category() }}'" class="overflow-hidden rounded-xl border border-gray-100 bg-white shadow-sm">
                    <img src="/site-assets/{{ $template->slug() }}/img/hero.svg" alt="" class="aspect-[4/3] w-full object-cover" loading="lazy">
                    <div class="p-4">
                        <h2 class="font-semibold">{{ $template->businessType() }}</h2>
                        <p class="text-sm text-gray-500">Sample: {{ $template->name() }}</p>
                        <div class="mt-4 flex gap-2">
                            <x-form.secondary-button size="sm" href="{{ route('demo', $template->slug()) }}" target="_blank" rel="noopener">Preview</x-form.secondary-button>
                            <x-form.form method="PUT" action="{{ route('sites.design.update', $site) }}" :autofocus="false">
                                <input type="hidden" name="template" value="{{ $template->slug() }}">
                                <x-form.primary-button size="sm" :disabled="! $site->isUsable() || $site->template === $template->slug()">
                                    {{ $site->template === $template->slug() ? 'In use' : 'Use this design' }}
                                </x-form.primary-button>
                            </x-form.form>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</x-layouts.app>
