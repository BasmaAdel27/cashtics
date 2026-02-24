<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AgeRangeResource\Pages;
use App\Filament\Resources\AgeRangeResource\RelationManagers;
use App\Models\AgeRange;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class AgeRangeResource extends Resource
{
    protected static ?string $model = AgeRange::class;

    protected static ?string $navigationIcon = 'heroicon-o-users';
    public static function getNavigationGroup(): ?string
    {
        return __('filament.settings');
    }
    public static function getNavigationSort(): int
    {
        return 3;
    }
    public static function getModelLabel(): string
    {
        return __('filament.age_range');
    }
    public static function getNavigationLabel(): string
    {
        return __('filament.AgeRanges');
    }

    public static function getPluralModelLabel(): string
    {
        return __('filament.AgeRanges');
    }
    public static function canViewAny(): bool
    {
        return auth()->user()?->can('age_ranges-read');
    }

    public static function canView(Model $record): bool
    {
        return auth()->user()?->can('age_ranges-read');
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can('age_ranges-create');
    }

    public static function canDelete(Model $record): bool
    {
        return auth()->user()?->can('age_ranges-delete');
    }

    public static function canUpdate(Model $record): bool
    {
        return auth()->user()?->can('age_ranges-update');
    }

    public static function form(Forms\Form $form): Forms\Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('min_age')
                    ->label(__('filament.min_age'))
                    ->required()
                    ->numeric()
                    ->minValue(0),
                Forms\Components\TextInput::make('max_age')
                    ->label(__('filament.max_age'))
                    ->required()
                    ->numeric()
                    ->minValue(0),
                Forms\Components\TextInput::make('order')
                    ->label(__('filament.order'))
                    ->required()
                    ->numeric()
                    ->minValue(1),
                Forms\Components\Select::make('status')
                ->label(__('filament.status'))
                ->options([
                    true=>__('filament.Active'),
                    false=>__('filament.InActive'),
                ])
            ]);
    }

    public static function table(Tables\Table $table): Tables\Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('min_age')->label(__('filament.min_age')),
                Tables\Columns\TextColumn::make('max_age')->label(__('filament.max_age')),
                Tables\Columns\TextColumn::make('order')->label(__('filament.order')),
                Tables\Columns\TextColumn::make('created_at')->label(__('filament.created_at'))->dateTime(),
                Tables\Columns\ToggleColumn::make('status')
                    ->label(__('filament.status'))
                    ->onColor('success')
                    ->offColor('danger')
                    ->updateStateUsing(function ($record, $state) {
                        $record->status = $state;
                        $record->save();
                    }),
            ])
            ->actions([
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
            'index' => Pages\ListAgeRanges::route('/'),
            'create' => Pages\CreateAgeRange::route('/create'),
            'edit' => Pages\EditAgeRange::route('/{record}/edit'),
        ];
    }
}
