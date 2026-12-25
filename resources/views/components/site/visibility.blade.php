@props(['site'])
{{-- What visitors get right now. --}}
@if (! $site->isPublished())
    Not published
@elseif ($site->isUsable())
    <a href="{{ $site->publicUrl() }}" target="_blank" rel="noopener" class="font-semibold text-indigo-600 hover:text-indigo-900">Live</a>
@else
    Paused until paid
@endif
