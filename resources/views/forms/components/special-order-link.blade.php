@php
    $link = $record->specialOrder->link ?? null;
@endphp

@if ($link)
    <a href="{{ $link }}" target="_blank" class="text-primary-500 underline">
        🔗 {{ $link }}
    </a>
@else
    <span class="text-gray-400">-</span>
@endif
