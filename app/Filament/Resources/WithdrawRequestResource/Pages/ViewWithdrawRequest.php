<?php

namespace App\Filament\Resources\WithdrawRequestResource\Pages;

use App\Filament\Resources\WithdrawRequestResource;
use App\Models\Wallet;
use App\Models\WithdrawMethod;
use App\Notifications\WithdrawRequestApprovedNotification;
use App\Notifications\WithdrawRequestRejectedNotification;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;
use Filament\Infolists\Infolist;
use Filament\Infolists\Components;
use Illuminate\Support\Facades\DB;

class ViewWithdrawRequest extends ViewRecord
{
    protected static string $resource = WithdrawRequestResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('approve')
                ->label(__('filament.approve_withdraw_request'))
                ->icon('heroicon-o-check-circle')
                ->color('success')
                ->requiresConfirmation()
                ->modalHeading(__('filament.approve_withdraw_request'))
                ->modalDescription(__('filament.approve_withdraw_confirmation'))
                ->action(function () {
                    DB::beginTransaction();

                    try {
                        $this->record->load('user');

                        // Get the withdraw method to check commission
                        $withdrawMethod = WithdrawMethod::where('name', $this->record->pay_method)->first();

                        if (!$withdrawMethod) {
                            \Filament\Notifications\Notification::make()
                                ->title(__('filament.error'))
                                ->body(__('filament.withdraw_approval_failed'))
                                ->danger()
                                ->send();

                            DB::rollBack();
                            return;
                        }

                        // Get the user's wallet
                        $wallet = Wallet::where('user_id', $this->record->user_id)
                            ->lockForUpdate()
                            ->first();

                        if (!$wallet) {
                            \Filament\Notifications\Notification::make()
                                ->title(__('filament.error'))
                                ->body(__('filament.withdraw_approval_failed'))
                                ->danger()
                                ->send();

                            DB::rollBack();
                            return;
                        }

                        // Calculate commission based on payment method
                        $amount = $this->record->amount;
                        $commission = 0;

                        if ($withdrawMethod->commission_percent && $withdrawMethod->commission_percent > 0) {
                            $commissionRate = $withdrawMethod->commission_percent / 100;
                            $commission = $amount * $commissionRate;
                        }

                        $totalDeduct = $amount + $commission;

                        // Check if wallet has sufficient balance
                        if ($wallet->amount < $totalDeduct) {
                            \Filament\Notifications\Notification::make()
                                ->title(__('filament.error'))
                                ->body(__('api.you_dont_have_sufficient_balance'))
                                ->danger()
                                ->send();

                            DB::rollBack();
                            return;
                        }

                        // Deduct the total amount (amount + commission) from wallet
                        $wallet->decrement('amount', $totalDeduct);

                        // Update the withdraw request with commission info
                        $this->record->status = 'completed';
                        $this->record->commission = $commission;
                        $this->record->total_deduct = $totalDeduct;
                        $this->record->save();

                        // Send notification to user
                        $this->record->user->notify(new WithdrawRequestApprovedNotification($this->record));

                        DB::commit();

                        \Filament\Notifications\Notification::make()
                            ->title(__('filament.withdraw_approved'))
                            ->body(__('filament.withdraw_approved_message', [
                                'username' => $this->record->user->username,
                                'amount' => number_format($this->record->amount, 2)
                            ]) . ' | ' . __('filament.commission') . ': $' . number_format($commission, 2))
                            ->success()
                            ->send();

                        return redirect()->route('filament.admin.resources.withdraw-requests.index');
                    } catch (\Exception $e) {
                        DB::rollBack();

                        \Filament\Notifications\Notification::make()
                            ->title(__('filament.error'))
                            ->body(__('filament.withdraw_approval_failed') . ': ' . $e->getMessage())
                            ->danger()
                            ->send();
                    }
                })
                ->visible(fn () => $this->record->status === 'pending'),

            Actions\Action::make('reject')
                ->label(__('filament.reject_withdraw_request'))
                ->icon('heroicon-o-x-circle')
                ->color('danger')
                ->requiresConfirmation()
                ->modalHeading(__('filament.reject_withdraw_request'))
                ->modalDescription(__('filament.reject_withdraw_confirmation'))
                ->action(function () {
                    try {
                        $this->record->load('user');

                        // Just update status to canceled (no refund)
                        $this->record->status = 'canceled';
                        $this->record->save();

                        // Send notification to user
                        $this->record->user->notify(new WithdrawRequestRejectedNotification($this->record));

                        \Filament\Notifications\Notification::make()
                            ->title(__('filament.withdraw_rejected'))
                            ->body(__('filament.withdraw_rejected_message', [
                                'username' => $this->record->user->username,
                                'amount' => number_format($this->record->amount, 2)
                            ]))
                            ->success()
                            ->send();

                        return redirect()->route('filament.admin.resources.withdraw-requests.index');
                    } catch (\Exception $e) {
                        \Filament\Notifications\Notification::make()
                            ->title(__('filament.error'))
                            ->body(__('filament.withdraw_rejection_failed'))
                            ->danger()
                            ->send();
                    }
                })
                ->visible(fn () => $this->record->status === 'pending'),
        ];
    }

    public function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Components\Section::make(__('filament.user_information'))
                    ->schema([
                        Components\TextEntry::make('user.username')
                            ->label(__('filament.username')),
                        Components\TextEntry::make('user.email')
                            ->label(__('filament.email')),
                        Components\TextEntry::make('user.phone')
                            ->label(__('filament.phone')),
                    ])->columns(3),

                Components\Section::make(__('filament.payment_details'))
                    ->schema([
                        Components\TextEntry::make('pay_method')
                            ->label(__('filament.pay_method')),
                        Components\TextEntry::make('status')
                            ->label(__('filament.status'))
                            ->badge()
                            ->color(fn (string $state): string => match ($state) {
                                'pending' => 'warning',
                                'completed' => 'success',
                                'canceled' => 'danger',
                                default => 'gray',
                            })
                            ->formatStateUsing(fn ($state) => __('filament.'.$state)),
                        Components\TextEntry::make('amount')
                            ->label(__('filament.amount'))
                            ->money('USD'),
                        Components\TextEntry::make('commission')
                            ->label(__('filament.commission'))
                            ->money('USD')
                            ->visible(fn ($record) => $record && $record->commission > 0),
                        Components\TextEntry::make('total_deduct')
                            ->label(__('filament.total_deduct'))
                            ->money('USD')
                            ->visible(fn ($record) => $record && $record->total_deduct),
                    ])->columns(3),

                Components\Section::make(__('filament.payment_method_details'))
                    ->schema([
                        Components\TextEntry::make('network_address')
                            ->label(__('filament.network_address'))
                            ->visible(fn ($record) => in_array($record->pay_method, ['Binance_USDT', 'Binance USDT'])),
                        Components\TextEntry::make('currency_type')
                            ->label(__('filament.currency_type'))
                            ->visible(fn ($record) => in_array($record->pay_method, ['Binance_USDT', 'Binance USDT'])),
                        Components\TextEntry::make('wallet_address')
                            ->label(__('filament.wallet_address'))
                            ->copyable()
                            ->visible(fn ($record) => in_array($record->pay_method, ['Binance_USDT', 'Binance USDT'])),
                        Components\TextEntry::make('spaceremit_email')
                            ->label(__('filament.spaceremit_email'))
                            ->copyable()
                            ->visible(fn ($record) => in_array($record->pay_method, ['SpaceRemit_Wallet', 'SpaceRemit Wallet'])),
                        Components\TextEntry::make('paypal_email')
                            ->label(__('filament.paypal_email'))
                            ->copyable()
                            ->visible(fn ($record) => $record->pay_method === 'Paypal'),
                        Components\TextEntry::make('country.name')
                            ->label(__('filament.country'))
                            ->visible(fn ($record) => in_array($record->pay_method, ['Western_Union', 'Western Union'])),
                        Components\TextEntry::make('id_number')
                            ->label(__('filament.id_number'))
                            ->visible(fn ($record) => in_array($record->pay_method, ['Western_Union', 'Western Union'])),
                        Components\TextEntry::make('name')
                            ->label(__('filament.name'))
                            ->visible(fn ($record) => in_array($record->pay_method, ['Western_Union', 'Western Union'])),
                    ])->columns(2),

                Components\Section::make(__('filament.timestamps'))
                    ->schema([
                        Components\TextEntry::make('created_at')
                            ->label(__('filament.created_at'))
                            ->dateTime(),
                        Components\TextEntry::make('updated_at')
                            ->label(__('filament.updated_at'))
                            ->dateTime(),
                    ])->columns(2),
            ]);
    }
}
