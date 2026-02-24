<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CityResource\Pages;
use App\Filament\Resources\CityResource\RelationManagers;
use App\Models\City;
use App\Models\Country;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Validation\Rule;

class CityResource extends Resource
{
    protected static ?string $model = City::class;

    protected static ?string $navigationIcon = 'heroicon-o-building-office';

    public static function getNavigationGroup(): ?string
    {
        return __('filament.countries_cities');
    }

    public static function getNavigationSort(): int
    {
        return 2;
    }
    public static function getModelLabel(): string
    {
        return __('filament.city');
    }
    public static function getNavigationLabel(): string
    {
        return __('filament.Cities');
    }

    public static function getPluralModelLabel(): string
    {
        return __('filament.Cities');
    }
    public static function canViewAny(): bool
    {
        return auth()->user()?->can('cities-read');
    }

    public static function canView(Model $record): bool
    {
        return auth()->user()?->can('cities-read');
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can('cities-create');
    }

    public static function canDelete(Model $record): bool
    {
        return auth()->user()?->can('cities-delete');
    }

    public static function canUpdate(Model $record): bool
    {
        return auth()->user()?->can('cities-update');
    }


    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('name.en')
                ->label(__('filament.city.name_en'))
                ->rule(function ($livewire) {
                    return Rule::unique('cities', 'name->en')
                        ->ignore($livewire->record?->id);
                })
                ->required(),
            Forms\Components\TextInput::make('name.ar')
                ->label(__('filament.city.name_ar'))
                ->rule(function ($livewire) {
                    return Rule::unique('cities', 'name->ar')
                        ->ignore($livewire->record?->id);
                })
                ->required(),

            Forms\Components\Select::make('country_id')
                ->label(__('filament.Country'))
                ->options(Country::all()->pluck('name', 'id'))
                ->required(),

            Forms\Components\Select::make('status')
                ->label(__('filament.status'))
                ->options([
                    true => __('filament.active'),
                    false => __('filament.inactive'),
                ])
                ->default(false)
                ->required()

        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
         ->columns([
               Tables\Columns\TextColumn::make('name')
                   ->label(__('filament.city_name'))
                   ->sortable()
                   ->searchable(),

               Tables\Columns\TextColumn::make('country.name')
                   ->label(__('filament.country_name'))
                   ->sortable()
                   ->searchable(),
             Tables\Columns\ToggleColumn::make('status')
                 ->label(__('filament.status'))
                 ->onColor('success')
                 ->offColor('danger')
                 ->updateStateUsing(function ($record, $state) {
                     $record->status = $state;
                     $record->save();
                 }),
           ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),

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
            'index' => Pages\ListCities::route('/'),
            'create' => Pages\CreateCity::route('/create'),
            'edit' => Pages\EditCity::route('/{record}/edit'),
        ];
    }
}
