@props(['site'])
{{-- What visitors get right now. --}}
@if (! $site->isPublished())
    Not published
@elseif ($site->canBeLive())
    <a href="{{ $site->publicUrl() }}" target="_blank" rel="noopener" class="font-semibold text-indigo-600 hover:text-indigo-900">Live</a>
@elseif ($site->subscription?->isWaitingToStart())
    Off until the free month starts
@else
    Paused until paid
@endif
