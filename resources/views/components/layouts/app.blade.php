<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ isset($title) ? $title.' · ' : '' }}Anysio Web</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased bg-gray-100 text-slate-800">
    <nav class="bg-white border-b border-gray-100">
        <div class="mx-auto flex h-16 items-center justify-between px-4 sm:px-6 lg:px-8">
            <div class="flex items-center gap-8">
                <a href="{{ route('home', ['all' => 1]) }}" class="flex items-center gap-2 font-bold text-indigo-700">
                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-600 text-sm text-white">A</span>
                    Anysio Web
                </a>
                <div class="hidden gap-6 text-sm font-medium sm:flex">
                    <a href="{{ route('home', ['all' => 1]) }}" class="text-gray-600 hover:text-indigo-700">My websites</a>
                    <a href="{{ route('websites.create') }}" class="text-gray-600 hover:text-indigo-700">Add website</a>
                </div>
            </div>
            <x-dropdown align="right" width="48">
                <x-slot name="trigger">
                    <button class="inline-flex items-center gap-2 rounded-md px-3 py-2 text-sm font-medium text-gray-600 hover:text-gray-800">
                        {{ auth()->user()->name }}
                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd"/></svg>
                    </button>
                </x-slot>
                <x-slot name="content">
                    <x-dropdown-link :href="config('hub.url').'/account'">My Anysio account</x-dropdown-link>
                    <x-dropdown-link :href="config('hub.url').'/dashboard'">Billing and other products</x-dropdown-link>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <x-dropdown-link :href="route('logout')" onclick="event.preventDefault(); this.closest('form').submit();">Sign out</x-dropdown-link>
                    </form>
                </x-slot>
            </x-dropdown>
        </div>
    </nav>

    @if (session('status') || session('error'))
        <div class="mx-auto mt-4 px-4 sm:px-6 lg:px-8" role="status">
            <div @class(['rounded-lg border px-4 py-3 text-sm',
                'border-emerald-200 bg-emerald-50 text-emerald-800' => session('status'),
                'border-rose-200 bg-rose-50 text-rose-800' => session('error')])>
                {{ session('error') ?? session('status') }}
            </div>
        </div>
    @endif

    <main class="mx-auto px-4 py-6 sm:px-6 lg:px-8">
        {{ $slot }}
    </main>
</body>
</html>
