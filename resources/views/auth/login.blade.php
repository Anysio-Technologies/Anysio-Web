<x-layouts.guest title="Sign in">
    <h1 class="text-xl font-bold">Build and manage your business website</h1>
    <p class="mt-2 text-sm text-gray-500">Use your Anysio account. The first month is free.</p>
    <a href="{{ route('hub.redirect') }}" class="mt-6 inline-flex w-full justify-center rounded-md bg-indigo-600 px-4 py-3 text-xs font-semibold uppercase tracking-widest text-white hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
        Sign in with Anysio
    </a>
    <p class="mt-6 text-center text-sm text-gray-500">
        New to Anysio? <a href="{{ $signupUrl }}" class="font-semibold text-indigo-600 hover:text-indigo-800">Create an Anysio account</a>
    </p>
</x-layouts.guest>
