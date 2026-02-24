<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TransactionResource\Pages;
use App\Models\Transaction;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Actions\Action;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class TransactionResource extends Resource
{
    protected static ?string $model = Transaction::class;

    protected static ?string $navigationIcon = 'heroicon-o-currency-dollar';

    public static function getNavigationSort(): int
    {
        return 8;
    }

    public static function getModelLabel(): string
    {
        return __('filament.transaction');
    }

    public static function getNavigationLabel(): string
    {
        return __('filament.transactions');
    }

    public static function getPluralModelLabel(): string
    {
        return __('filament.transactions');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('filament.finance');
    }

    public static function canViewAny(): bool
    {
        return Auth::user()?->can('transactions-read');
    }

    public static function canView(Model $record): bool
    {
        return Auth::user()?->can('transactions-read');
    }

    public static function form(Form $form): Form
    {
        return $form->schema([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')->label(__('filament.id'))->sortable(),
                Tables\Columns\TextColumn::make('user.username')->label(__('filament.username'))->searchable(),
                Tables\Columns\TextColumn::make('type')->label(__('filament.type'))->sortable()->searchable(),
                Tables\Columns\TextColumn::make('amount')
                    ->label(__('filament.amount'))
                    ->formatStateUsing(fn ($state): string => number_format((float) $state, 2)),
                Tables\Columns\TextColumn::make('status')
                    ->label(__('filament.status'))
                    ->formatStateUsing(fn ($state) => __('filament.'.$state))
                    ->sortable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('payment_method')->label(__('filament.payment_method'))->searchable(),
                Tables\Columns\TextColumn::make('payment_intent_id')->label(__('filament.payment_intent_id'))->searchable(),
                Tables\Columns\TextColumn::make('created_at')->label(__('filament.created_at'))->dateTime()->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label(__('filament.status'))
                    ->options([
                        'pending' => __('filament.pending'),
                        'completed' => __('filament.completed'),
                        'canceled' => __('filament.canceled'),
                        'failed' => __('filament.failed'),
                    ])
                    ->attribute('status'),

                Tables\Filters\SelectFilter::make('type')
                    ->label(__('filament.type'))
                    ->options([
                        'payment' => __('filament.payment'),
                        'deposit' => __('filament.deposit'),
                        'withdrawal' => __('filament.withdrawal'),
                        'refund' => __('filament.refund'),
                        'transfer' => __('filament.transfer'),
                    ])
                    ->attribute('type'),
            ])
            ->actions([
                Tables\Actions\ViewAction::make()
                    ->url(fn ($record) => TransactionResource::getUrl('view', ['record' => $record])),
            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make(),
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTransactions::route('/'),
            'view' => Pages\ViewTransaction::route('/{record}'),
        ];
    }
}
