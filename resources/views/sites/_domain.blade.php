{{-- Own domain (mybusiness.com) and Google Search Console, under "Address & publish". --}}
@php $domain = $site->domain; @endphp
<x-ui.card title="Your own domain" subtitle="Optional. Use a domain you own, like mybusiness.com, instead of the {{ $publicDomain }} address.">
    @if (! $domain)
        <x-form.form method="PUT" action="{{ route('sites.domain.store', $site) }}" :autofocus="false" class="space-y-3">
            <x-form.input-label for="host" value="Domain" />
            <x-form.text-input id="host" name="host" :value="old('host')" placeholder="www.mybusiness.com" maxlength="253" autocomplete="off" spellcheck="false" />
            <x-form.input-error :messages="$errors->domain->get('host')" />
            <div class="flex justify-end">
                <x-form.primary-button loading="loading" :disabled="! Gate::allows('update', $site)">Connect domain</x-form.primary-button>
            </div>
        </x-form.form>
    @else
        <div class="flex items-center justify-between gap-3">
            <span class="font-mono text-sm font-semibold">{{ $domain->host }}</span>
            @if ($domain->isReady())
                <span class="inline-flex items-center rounded-full border border-emerald-200 bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold uppercase text-emerald-800">Connected</span>
            @elseif ($domain->isVerified())
                <span class="inline-flex items-center rounded-full border border-indigo-200 bg-indigo-50 px-2.5 py-0.5 text-xs font-semibold uppercase text-indigo-800">Setting up</span>
            @else
                <span class="inline-flex items-center rounded-full border border-amber-200 bg-amber-100 px-2.5 py-0.5 text-xs font-semibold uppercase text-amber-800">Waiting for DNS</span>
            @endif
        </div>

        @unless ($domain->isReady())
            @if ($domain->isVerified())
                <p class="mt-4 text-sm text-gray-600">The domain is yours. We connect it by itself once it points to us, which can take a few hours. Until then your website stays at {{ preg_replace('#^https?://#', '', (string) $site->subdomainUrl()) }}. Keep these records:</p>
            @else
                <p class="mt-4 text-sm text-gray-600">Add these records where you bought the domain (its DNS settings), then press <strong>Check DNS</strong>.</p>
            @endif
            @php
                $records = array_filter([
                    ['TXT', $domain->txtName(), $domain->txtValue()],
                    ['CNAME', 'www.'.$domain->apex(), $dns['cname_target']],
                    $dns['server_ip'] ? ['A', $domain->apex(), $dns['server_ip']] : null,
                ]);
            @endphp
            <dl class="mt-3 space-y-2">
                @foreach ($records as [$type, $name, $value])
                    <div class="rounded-lg border border-gray-200 bg-gray-50 p-3 text-xs">
                        <dt class="font-semibold uppercase tracking-widest text-gray-500">{{ $type }} record</dt>
                        <dd class="mt-1 grid grid-cols-[4rem_1fr] gap-x-2 gap-y-1 font-mono">
                            <span class="text-gray-500">Name</span><span class="select-all break-all">{{ $name }}</span>
                            <span class="text-gray-500">Value</span><span class="select-all break-all">{{ $value }}</span>
                        </dd>
                    </div>
                @endforeach
            </dl>
            <p class="mt-2 text-xs text-gray-500">The TXT record proves the domain is yours. DNS changes can take a few hours.@if ($domain->last_checked_at) Last checked {{ $domain->last_checked_at->format('d/m/Y H:i') }}.@endif</p>
        @else
            <p class="mt-3 text-sm text-gray-600">Visitors can open <a href="{{ $domain->url() }}" target="_blank" rel="noopener" class="font-semibold text-indigo-600">{{ $domain->host }}</a>. {{ preg_replace('#^https?://#', '', (string) $site->subdomainUrl()) }} sends them there, so Google lists one address.</p>
        @endunless
        <x-form.input-error :messages="$errors->domain->get('host')" class="mt-2" />

        <div class="mt-4 flex flex-wrap justify-end gap-2">
            <x-form.form method="DELETE" action="{{ route('sites.domain.destroy', $site) }}" :autofocus="false">
                <x-form.secondary-button type="submit" size="sm">Remove</x-form.secondary-button>
            </x-form.form>
            @unless ($domain->isVerified())
                <x-form.form method="POST" action="{{ route('sites.domain.verify', $site) }}" :autofocus="false">
                    <x-form.primary-button size="sm" loading="loading" :disabled="! Gate::allows('update', $site)">Check DNS</x-form.primary-button>
                </x-form.form>
            @endunless
        </div>
    @endif
</x-ui.card>

<x-ui.card title="Google search" subtitle="Published websites can be found on Google. Each one has a sitemap and tells Google its main address.">
    <ul class="mb-4 list-disc space-y-1 pl-5 text-sm text-gray-600">
        <li>Fill in <strong>Title on Google</strong> and <strong>Description on Google</strong> under Business.</li>
        <li>Optional, to see your searches and ask Google to visit sooner: add your address in
            <a href="https://search.google.com/search-console" target="_blank" rel="noopener" class="font-semibold text-indigo-600">Google Search Console</a>,
            choose <em>HTML tag</em>, and paste it here.@if ($site->publicUrl()) Then submit {{ $site->publicUrl() }}/sitemap.xml.@endif</li>
    </ul>
    <x-form.form method="PUT" action="{{ route('sites.google.update', $site) }}" :autofocus="false" class="space-y-3">
        <x-form.input-label for="google_verification" value="Search Console code" />
        <x-form.text-input id="google_verification" name="google_verification" :value="old('google_verification', $site->google_verification)" maxlength="300" autocomplete="off" spellcheck="false" placeholder="Paste the HTML tag, or only its code" />
        <x-form.input-error :messages="$errors->google->get('google_verification')" />
        <div class="flex justify-end">
            <x-form.primary-button size="sm" loading="loading" :disabled="! Gate::allows('update', $site)">Save</x-form.primary-button>
        </div>
    </x-form.form>
</x-ui.card>
