<x-layouts.guest title="Sign-in problem">
    <h1 class="text-lg font-bold">We could not open Anysio Web</h1>
    <p class="mt-3 text-sm text-gray-600">{{ $message }}</p>
    <div class="mt-6 flex flex-col gap-3">
        @if ($actionUrl)
            <a href="{{ $actionUrl }}" class="inline-flex justify-center rounded-md bg-indigo-600 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-indigo-700">{{ $actionLabel }}</a>
        @endif
        <a href="{{ route('hub.redirect') }}" class="inline-flex justify-center rounded-md border border-gray-300 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-gray-700 hover:bg-gray-50">Try again</a>
    </div>
</x-layouts.guest>
