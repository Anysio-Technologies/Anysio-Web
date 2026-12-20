<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ isset($title) ? $title.' · ' : '' }}Anysio Web</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased bg-gray-100 text-slate-800">
    <div class="flex min-h-screen flex-col items-center justify-center px-4">
        <div class="mb-6 flex items-center gap-2 text-xl font-bold text-indigo-700">
            <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-600 text-white">A</span>
            Anysio Web
        </div>
        <div class="w-full max-w-md rounded-2xl bg-white p-8 shadow-sm">
            {{ $slot }}
        </div>
    </div>
</body>
</html>
