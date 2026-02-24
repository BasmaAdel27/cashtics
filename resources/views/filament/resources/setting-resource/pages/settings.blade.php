<x-filament::page>
    <form wire:submit.prevent="submit">
        {{ $this->form }}

        {{-- Logo preview --}}
        @php
            $logoUrl = \App\Models\Setting::first()?->getFirstMediaUrl('logo');
        @endphp

        @if ($logoUrl)
            <div class="mt-4">
                <label class="block text-sm font-medium text-gray-700">{{ __('filament.Current_Logo:') }}</label>
                <img src="{{ $logoUrl }}" alt="Site Logo" class="h-10 rounded shadow border mt-1">
            </div>
        @endif

        <x-filament::button type="submit" class="mt-6">
            {{ __('filament.save') }}
        </x-filament::button>
    </form>
</x-filament::page>
