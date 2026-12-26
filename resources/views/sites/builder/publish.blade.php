{{-- Address, publish and own domain: ordinary forms that post to the server (Publish tab of the editor). --}}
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
                            <x-form.primary-button loading="loading" :disabled="! Gate::allows('update', $site)">{{ $site->subdomain ? 'Change address' : 'Use this address' }}</x-form.primary-button>
                        </div>
                    </x-form.form>
                </x-ui.card>

                <x-ui.card title="Publish" :subtitle="$site->isPublished() ? 'Last published '.$site->published_at->format('d/m/Y H:i').'.' : 'Your website is not visible to visitors yet.'">
                    <x-form.form method="POST" action="{{ route('sites.publish', $site) }}" :autofocus="false" class="space-y-3">
                        @if ($sampleFields !== [])
                            <label class="flex items-start gap-2 text-sm text-amber-900">
                                <input type="checkbox" name="confirm_sample" value="1" class="mt-0.5 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                                <span>Some contact details ({{ collect($sampleFields)->map(fn ($f) => \App\Services\Sites\SamplePolicy::LABELS[$f] ?? $f)->join(', ') }}) are still the sample ones. Tick this only if they really are yours.</span>
                            </label>
                        @endif
                        <x-form.input-error :messages="$errors->publish->all()" />
                        <x-form.primary-button loading="loading" class="w-full" :disabled="! Gate::allows('publish', $site) || ! $site->subdomain">
                            {{ $site->isPublished() ? 'Publish changes' : 'Publish my website' }}
                        </x-form.primary-button>
                        @if ($site->subscription?->isWaitingToStart())<p class="text-xs text-gray-500">The free month has not started yet. You can publish once Anysio starts it.</p>@endif
                        @unless ($site->subdomain)<p class="text-xs text-gray-500">Choose the address above first.</p>@endunless
                    </x-form.form>
                    @if ($errors->publish->has('free_month') && Gate::allows('pay', $site))
                        <x-form.form method="POST" action="{{ route('sites.pay-early', $site) }}" :autofocus="false" class="mt-3">
                            <x-form.secondary-button type="submit" class="w-full">Pay now</x-form.secondary-button>
                        </x-form.form>
                    @endif
                    @if ($site->isPublished())
                        <x-form.form method="DELETE" action="{{ route('sites.unpublish', $site) }}" :autofocus="false" class="mt-3">
                            <x-form.secondary-button type="submit" size="sm">Take offline</x-form.secondary-button>
                        </x-form.form>
                    @endif
                </x-ui.card>

                @include('sites._domain')
