<div class="space-y-6">
    {{-- User Information --}}
    <div class="rounded-lg border border-gray-300 dark:border-gray-700 p-4">
        <h3 class="text-lg font-semibold mb-3">{{ __('filament.user_information') }}</h3>
        <dl class="grid grid-cols-2 gap-4">
            <div>
                <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('filament.username') }}</dt>
                <dd class="text-sm text-gray-900 dark:text-gray-100">{{ $record->user->username ?? 'N/A' }}</dd>
            </div>
            <div>
                <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('filament.email') }}</dt>
                <dd class="text-sm text-gray-900 dark:text-gray-100">{{ $record->user->email ?? 'N/A' }}</dd>
            </div>
            <div>
                <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('filament.phone') }}</dt>
                <dd class="text-sm text-gray-900 dark:text-gray-100">{{ $record->user->phone ?? 'N/A' }}</dd>
            </div>
        </dl>
    </div>

    {{-- Payment Details --}}
    <div class="rounded-lg border border-gray-300 dark:border-gray-700 p-4">
        <h3 class="text-lg font-semibold mb-3">{{ __('filament.payment_details') }}</h3>
        <dl class="grid grid-cols-2 gap-4">
            <div>
                <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('filament.pay_method') }}</dt>
                <dd class="text-sm text-gray-900 dark:text-gray-100">{{ $record->pay_method }}</dd>
            </div>
            <div>
                <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('filament.status') }}</dt>
                <dd class="text-sm">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                        @if($record->status === 'pending') bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-200
                        @elseif($record->status === 'completed') bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200
                        @else bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200
                        @endif">
                        {{ __('filament.' . $record->status) }}
                    </span>
                </dd>
            </div>
            <div>
                <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('filament.amount') }}</dt>
                <dd class="text-sm text-gray-900 dark:text-gray-100">${{ number_format($record->amount, 2) }}</dd>
            </div>
            @if($record->commission > 0)
            <div>
                <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('filament.commission') }}</dt>
                <dd class="text-sm text-gray-900 dark:text-gray-100">${{ number_format($record->commission, 2) }}</dd>
            </div>
            @endif
            @if($record->total_deduct)
            <div>
                <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('filament.total_deduct') }}</dt>
                <dd class="text-sm text-gray-900 dark:text-gray-100">${{ number_format($record->total_deduct, 2) }}</dd>
            </div>
            @endif
        </dl>
    </div>

    {{-- Payment Method Details --}}
    <div class="rounded-lg border border-gray-300 dark:border-gray-700 p-4">
        <h3 class="text-lg font-semibold mb-3">{{ __('filament.payment_method_details') }}</h3>

        @if($record->pay_method === 'Binance_USDT' || $record->pay_method === 'Binance USDT')
            <dl class="grid grid-cols-1 gap-4">
                <div>
                    <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('filament.network_address') }}</dt>
                    <dd class="text-sm text-gray-900 dark:text-gray-100">{{ $record->network_address ?? 'N/A' }}</dd>
                </div>
                <div>
                    <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('filament.currency_type') }}</dt>
                    <dd class="text-sm text-gray-900 dark:text-gray-100">{{ $record->currency_type ?? 'N/A' }}</dd>
                </div>
                <div>
                    <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('filament.wallet_address') }}</dt>
                    <dd class="text-sm text-gray-900 dark:text-gray-100 break-all font-mono bg-gray-100 dark:bg-gray-800 p-2 rounded">{{ $record->wallet_address ?? 'N/A' }}</dd>
                </div>
            </dl>

        @elseif($record->pay_method === 'SpaceRemit_Wallet' || $record->pay_method === 'SpaceRemit Wallet')
            <dl class="grid grid-cols-1 gap-4">
                <div>
                    <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('filament.spaceremit_email') }}</dt>
                    <dd class="text-sm text-gray-900 dark:text-gray-100">
                        <a href="mailto:{{ $record->spaceremit_email }}" class="text-primary-600 hover:text-primary-500 underline">
                            {{ $record->spaceremit_email ?? 'N/A' }}
                        </a>
                    </dd>
                </div>
            </dl>

        @elseif($record->pay_method === 'Paypal')
            <dl class="grid grid-cols-1 gap-4">
                <div>
                    <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('filament.paypal_email') }}</dt>
                    <dd class="text-sm text-gray-900 dark:text-gray-100">
                        <a href="mailto:{{ $record->paypal_email }}" class="text-primary-600 hover:text-primary-500 underline">
                            {{ $record->paypal_email ?? 'N/A' }}
                        </a>
                    </dd>
                </div>
            </dl>

        @elseif($record->pay_method === 'Western_Union' || $record->pay_method === 'Western Union')
            <dl class="grid grid-cols-2 gap-4">
                <div>
                    <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('filament.name') }}</dt>
                    <dd class="text-sm text-gray-900 dark:text-gray-100">{{ $record->name ?? 'N/A' }}</dd>
                </div>
                <div>
                    <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('filament.id_number') }}</dt>
                    <dd class="text-sm text-gray-900 dark:text-gray-100">{{ $record->id_number ?? 'N/A' }}</dd>
                </div>
                <div class="col-span-2">
                    <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('filament.country') }}</dt>
                    <dd class="text-sm text-gray-900 dark:text-gray-100">{{ $record->country->name ?? 'N/A' }}</dd>
                </div>
            </dl>

        @else
            <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('filament.no_payment_details') }}</p>
        @endif
    </div>

    {{-- Timestamps --}}
    <div class="rounded-lg border border-gray-300 dark:border-gray-700 p-4">
        <h3 class="text-lg font-semibold mb-3">{{ __('filament.timestamps') }}</h3>
        <dl class="grid grid-cols-2 gap-4">
            <div>
                <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('filament.created_at') }}</dt>
                <dd class="text-sm text-gray-900 dark:text-gray-100">{{ $record->created_at?->format('Y-m-d H:i:s') }}</dd>
            </div>
        </dl>
    </div>
</div>
