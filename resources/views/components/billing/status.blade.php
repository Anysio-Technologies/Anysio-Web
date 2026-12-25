@props(['subscription'])
{{-- Where a website stands: free month, paid, or waiting for payment. --}}
@php
    $badge = match (true) {
        ! $subscription => ['No plan', 'bg-gray-100 text-gray-700 border-gray-200'],
        $subscription->isOnTrial() && ! $subscription->end_date => ['Free month not started', 'bg-blue-100 text-blue-800 border-blue-200'],
        $subscription->isOnTrial() => ['Free month · until '.$subscription->end_date?->format('d/m/Y'), 'bg-blue-100 text-blue-800 border-blue-200'],
        $subscription->grantsAccess() => ['Paid'.($subscription->end_date ? ' · until '.$subscription->end_date->format('d/m/Y') : ''), 'bg-emerald-100 text-emerald-800 border-emerald-200'],
        default => ['Payment needed', 'bg-amber-100 text-amber-800 border-amber-200'],
    };
@endphp
<span {{ $attributes->merge(['class' => "inline-flex shrink-0 items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold uppercase {$badge[1]}"]) }}>{{ $badge[0] }}</span>
