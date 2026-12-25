<x-layouts.app title="Choose a design">
    @include('sites._billing')
    <x-ui.page-header :title="$site->template ? 'Change the design of '.$site->name : 'Choose a design for '.$site->name"
        subtitle="Each design is a starting point: its own look and sections. After choosing, you can move, add or remove sections, change every layout, your colours and pictures. Changing design later keeps your text and pictures." />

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
                        <p class="mt-2 flex flex-wrap gap-1">
                            <span class="inline-flex items-center rounded-full border border-indigo-200 bg-indigo-50 px-2.5 py-0.5 text-xs font-semibold uppercase text-indigo-700">{{ $styles[$template->design()['style'] ?? 'classic'] ?? 'Classic' }}</span>
                            <span class="inline-flex items-center rounded-full border border-slate-200 bg-slate-100 px-2.5 py-0.5 text-xs font-semibold uppercase text-slate-700">{{ count($template->design()['sections'] ?? []) }} sections</span>
                        </p>
                        <div class="mt-4 flex gap-2">
                            <x-form.secondary-button size="sm" href="{{ route('demo', $template->slug()) }}" target="_blank" rel="noopener">Preview</x-form.secondary-button>
                            <x-form.form method="PUT" action="{{ route('sites.design.update', $site) }}" :autofocus="false">
                                <input type="hidden" name="template" value="{{ $template->slug() }}">
                                <x-form.primary-button size="sm" :disabled="! Gate::allows('update', $site) || $site->template === $template->slug()">
                                    {{ $site->template === $template->slug() ? 'In use' : ($site->template ? 'Use this look' : 'Use this design') }}
                                </x-form.primary-button>
                            </x-form.form>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</x-layouts.app>
