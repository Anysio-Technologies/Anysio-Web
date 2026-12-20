<x-layouts.app title="Add a website">
    <div class="mx-auto max-w-xl">
        <x-ui.card :title="$first ? 'Create your website' : 'Add another website'"
                   subtitle="Enter the package code from your Anysio offer. Each website has its own plan; the first month of your first website is free.">
            <x-form.form method="POST" action="{{ route('websites.store') }}" class="space-y-5">
                <div>
                    <x-form.input-label for="name" value="Business name" />
                    <x-form.text-input id="name" name="name" :value="old('name')" required maxlength="100" autocomplete="organization" />
                    <x-form.input-error :messages="$errors->get('name')" class="mt-2" />
                </div>
                <div>
                    <x-form.input-label for="code" value="Package code" />
                    <x-form.text-input id="code" name="code" :value="old('code', $code)" required maxlength="100" class="uppercase" autocomplete="off" />
                    <x-form.input-error :messages="$errors->get('code')" class="mt-2" />
                </div>
                <div class="flex justify-end">
                    <x-form.primary-button loading="loading">Continue</x-form.primary-button>
                </div>
            </x-form.form>
        </x-ui.card>
    </div>
</x-layouts.app>
