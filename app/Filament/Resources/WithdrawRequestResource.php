<?php

namespace App\Filament\Resources;

use App\Filament\Resources\WithdrawRequestResource\Pages;
use App\Filament\Resources\WithdrawRequestResource\RelationManagers;
use App\Models\Wallet;
use App\Models\WithdrawRequest;
use Filament\Forms;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;


class WithdrawRequestResource extends Resource
{
    protected static ?string $model = WithdrawRequest::class;

    protected static ?string $navigationIcon = 'heroicon-o-arrow-right-circle';

    public static function getNavigationSort(): int
    {
        return 12;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('type', 'withdraw');
    }

    public static function getModelLabel(): string
    {
        return __('filament.withdraw_request');
    }
    public static function getNavigationLabel(): string
    {
        return __('filament.Withdraw_requests');
    }

    public static function getPluralModelLabel(): string
    {
        return __('filament.Withdraw_requests');
    }
    public static function canViewAny(): bool
    {
        return auth()->user()?->can('withdraw_requests-read');
    }

    public static function canView(Model $record): bool
    {
        return auth()->user()?->can('withdraw_requests-read');
    }


    public static function canDelete(Model $record): bool
    {
        return auth()->user()?->can('withdraw_requests-delete');
    }

    public static function form(Form $form): Form
    {
        // Eager load necessary relationships
        $record = $form->getRecord();
        if ($record && $record->exists) {
            $record->load(['user', 'country']);
        }

        return $form
            ->schema([
                Forms\Components\Section::make(__('filament.user_information'))
                    ->schema([
                        TextInput::make('user_username')
                            ->label(__('filament.username'))
                            ->afterStateHydrated(function ($state, $record, $component) {
                                $component->state($record->user->username ?? null);
                            })
                            ->disabled(),
                    ])->columns(1),

                Forms\Components\Section::make(__('filament.payment_details'))
                    ->schema([
                        TextInput::make('pay_method')
                            ->label(__('filament.pay_method'))
                            ->disabled(),

                        TextInput::make('amount')
                            ->label(__('filament.amount'))
                            ->disabled()
                            ->suffix('USD'),

                        TextInput::make('commission')
                            ->label(__('filament.commission'))
                            ->disabled()
                            ->suffix('USD')
                            ->visible(fn ($record) => $record && $record->commission > 0),

                        TextInput::make('total_deduct')
                            ->label(__('filament.total_deduct'))
                            ->disabled()
                            ->suffix('USD')
                            ->visible(fn ($record) => $record && $record->total_deduct),
                    ])->columns(2),

                Forms\Components\Section::make(__('filament.payment_method_details'))
                    ->schema([
                        TextInput::make('network_address')
                            ->label(__('filament.network_address'))
                            ->visible(fn ($record) => $record && $record->pay_method === 'Binance_USDT'),

                        TextInput::make('currency_type')
                            ->label(__('filament.currency_type'))
                            ->visible(fn ($record) => $record && $record->pay_method === 'Binance_USDT'),

                        TextInput::make('wallet_address')
                            ->label(__('filament.wallet_address'))
                            ->visible(fn ($record) => $record && $record->pay_method === 'Binance_USDT'),

                        TextInput::make('spaceremit_email')
                            ->label(__('filament.spaceremit_email'))
                            ->visible(fn ($record) => $record && $record->pay_method === 'SpaceRemit_Wallet'),

                        TextInput::make('paypal_email')
                            ->label(__('filament.paypal_email'))
                            ->visible(fn ($record) => $record && $record->pay_method === 'Paypal'),

                        TextInput::make('country.name')
                            ->label(__('filament.country_name'))
                            ->visible(fn ($record) => $record && $record->pay_method === 'Western_Union'),

                        TextInput::make('id_number')
                            ->label(__('filament.id_number'))
                            ->visible(fn ($record) => $record && $record->pay_method === 'Western_Union'),

                        TextInput::make('name')
                            ->label(__('filament.name'))
                            ->visible(fn ($record) => $record && $record->pay_method === 'Western_Union'),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('user.username')->label(__('filament.username'))->searchable(),
                Tables\Columns\TextColumn::make('pay_method')
                    ->label(__('filament.pay_method'))->searchable(),
                Tables\Columns\TextColumn::make('amount')
                    ->label(__('filament.amount'))
                    ->money('USD'),
                Tables\Columns\TextColumn::make('commission')
                    ->label(__('filament.commission'))
                    ->money('USD')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('total_deduct')
                    ->label(__('filament.total_deduct'))
                    ->money('USD')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('status')
                    ->label(__('filament.status'))
                    ->searchable()
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'pending' => 'warning',
                        'completed' => 'success',
                        'canceled' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn ($state) => __('filament.'.$state)),
                Tables\Columns\TextColumn::make('created_at')
                    ->label(__('filament.created_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label(__('filament.status'))
                    ->options([
                        'pending' => __('filament.pending'),
                        'completed' => __('filament.completed'),
                        'canceled' => __('filament.canceled'),
                    ])
                    ->attribute('status'),
                Tables\Filters\SelectFilter::make('pay_method')
                    ->label(__('filament.pay_method'))
                    ->options([
                        'Binance_USDT' => 'Binance USDT',
                        'SpaceRemit_Wallet' => 'SpaceRemit Wallet',
                        'Paypal' => 'Paypal',
                        'Western_Union' => 'Western Union',
                    ]),
            ])
            ->defaultSort('created_at', 'desc')
            ->actions([
                Tables\Actions\ViewAction::make(),

                Tables\Actions\DeleteAction::make()
                    ->visible(fn ($record) => in_array($record->status, ['canceled', 'completed']))

            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                        ->action(function ($records) {
                            $deletable = $records->filter(fn ($record) => in_array($record->status, ['canceled', 'completed']));
                            $deletable->each->delete();
                        })
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListWithdrawRequests::route('/'),
            'view' => Pages\ViewWithdrawRequest::route('/{record}'),
        ];
    }
}
