@php
    $isRtl = app()->getLocale() === 'ar';
@endphp

<x-filament::card class="space-y-6" :dir="$isRtl ? 'rtl' : 'ltr'">
    {{-- Order Info --}}
    <div class="space-y-4">
        <h2 class="text-lg font-semibold text-gray-800">{{ __('filament.order_info') }}</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="flex justify-between {{ $isRtl ? 'text-right' : 'text-left' }}">
                <dt class="font-medium">{{ __('filament.name') }}:</dt>
                <dd class="text-gray-700">{{ optional($record->user)->username ?? '—' }}</dd>
            </div>
            <div class="flex justify-between {{ $isRtl ? 'text-right' : 'text-left' }}">
                <dt class="font-medium">{{ __('filament.payment_method') }}:</dt>
                <dd class="text-gray-700">{{ $record->payment_method ?? '—' }}</dd>
            </div>
            <div class="flex justify-between {{ $isRtl ? 'text-right' : 'text-left' }}">
                <dt class="font-medium">{{ __('filament.total_price') }}:</dt>
                <dd class="text-gray-700">${{ $record->price ?? '0.00' }}</dd>
            </div>
            <div class="flex justify-between {{ $isRtl ? 'text-right' : 'text-left' }}">
                <dt class="font-medium">{{ __('filament.status') }}:</dt>
                <dd class="text-gray-700">{{ $record->status ?? '—' }}</dd>
            </div>
        </div>
    </div>

    {{-- Order Items --}}
    <div>
        <h2 class="text-lg font-semibold text-gray-800">{{ __('filament.order_items') }}</h2>

        @if ($record->specialOrders && $record->specialOrders->count())
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach ($record->specialOrders as $item)
                    <div class="bg-white p-4 rounded-lg shadow-md space-y-4 {{ $isRtl ? 'text-right' : 'text-left' }}">
                        <h3 class="text-lg font-semibold text-gray-900" style="color: black">{{ optional($item->service)->name ?? '—' }}</h3>
                        <p class="text-gray-600 text-sm"> {{ __('filament.socialMedia') }}: {{ optional($item->service->social)->name ?? '—' }}</p>
                        <p class="text-gray-500 text-sm">{{ __('filament.details') }}: {{ $item->details ?? '—' }}</p>
                        <p class="text-gray-500 text-sm">{{ __('filament.link') }}: {{ $item->link ?? '—' }}</p>
                        <div class="flex justify-between text-sm text-gray-600">
                            <span>{{ __('filament.service_price') }}: ${{ optional($item->service)->price ?? '0.00' }}</span>
                        </div>
                        <div class="flex justify-between text-sm text-gray-600">
                            <span>{{ __('filament.count') }}: {{ $item->count ?? '—' }}</span>
                        </div>
                        <p class="text-gray-500 text-sm">{{ __('filament.question') }}: {{ $item->question ?? '—' }}</p>
                    </div>
                @endforeach
            </div>
        @else
            <p class="text-sm text-gray-500 {{ $isRtl ? 'text-right' : 'text-left' }}">{{ __('filament.no_items_found') }}</p>
        @endif
    </div>
</x-filament::card>
