<?php

namespace App\Filament\Resources;

use App\Filament\Resources\WithdrawMethodResource\Pages;
use App\Filament\Resources\WithdrawMethodResource\RelationManagers;
use App\Models\WithdrawMethod;
use Filament\Forms;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Collection;

class WithdrawMethodResource extends Resource
{
    protected static ?string $model = WithdrawMethod::class;

    protected static ?string $navigationIcon = 'heroicon-o-credit-card';
    public static function getNavigationSort(): int
    {
        return 5;
    }

    public static function getModelLabel(): string
    {
        return __('filament.withdraw_method');
    }
    public static function getNavigationLabel(): string
    {
        return __('filament.Withdraw_Methods');
    }

    public static function getPluralModelLabel(): string
    {
        return __('filament.Withdraw_Methods');
    }
    public static function canViewAny(): bool
    {
        return auth()->user()?->can('withdraw_methods-read');
    }

    public static function canView(Model $record): bool
    {
        return auth()->user()?->can('withdraw_methods-read');
    }


    public static function canUpdate(Model $record): bool
    {
        return auth()->user()?->can('withdraw_methods-update');
    }


    public static function form(Form $form): Form
    {
        return $form->schema([
            TextInput::make('name')
                ->label(__('filament.name'))
                ->required()
                ->disabled()
                ->reactive(),

            TextInput::make('min_limit')
                ->numeric()
                ->label(__('filament.min_limit')),


            TextInput::make('commission_percent')
                ->numeric()
                ->label(__('filament.commission_percent')),
            Forms\Components\Select::make('is_active')
                ->label(__('filament.is_active'))
                ->options([
                    true => __('filament.active'),
                    false => __('filament.inactive'),
                ])
                ->default(false)
                ->required(),

            Repeater::make('network_address')
                ->label(__('filament.network_address'))
                ->schema([
                    TextInput::make('value')
                        ->label(__('filament.address'))
                        ->required(),
                ])
                ->default([]) // Safe fallback
                ->dehydrated() // Important: Saves to DB
                ->columns(1)
                ->visible(fn ($record) => $record->name === 'Binance USDT'),


            Repeater::make('currency_type')
                ->label(__('filament.currency_type'))
                ->schema([
                    TextInput::make('value')->label('Currency')->required(),
                ])
                ->default([])
                ->dehydrated()
                ->columns(1)
                 ->visible(fn ($record) => $record->name === 'Binance USDT'),


            Forms\Components\SpatieMediaLibraryFileUpload::make('withdraw_icon')
                ->label(__('filament.icon'))
                ->collection('withdraw_icon')
                ->image()
                ->imagePreviewHeight('100')
                ->required(),
        ]);
    }
    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->searchable(),
                Tables\Columns\TextColumn::make('min_limit')
                    ->label(__('filament.min_limit')),
                Tables\Columns\TextColumn::make('commission_percent')
                    ->label(__('filament.commission_percent')),
                Tables\Columns\ToggleColumn::make('is_active')
                    ->label(__('filament.is_active'))
                    ->onColor('success')
                    ->offColor('danger')
                    ->updateStateUsing(function ($record, $state) {
                        $record->is_active = $state;
                        $record->save();
                    }),
                Tables\Columns\TextColumn::make('created_at')->label(__('filament.created_at'))->dateTime(),
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\ViewAction::make()
                    ->url(fn ($record) => WithdrawMethodResource::getUrl('view', ['record' => $record])),
                Tables\Actions\EditAction::make(),

            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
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
            'index' => Pages\ListWithdrawMethods::route('/'),
//            'create' => Pages\CreateWithdrawMethod::route('/create'),
            'edit' => Pages\EditWithdrawMethod::route('/{record}/edit'),
            'view' => Pages\ViewWithdrawMethod::route('/{record}'),
        ];
    }
}
