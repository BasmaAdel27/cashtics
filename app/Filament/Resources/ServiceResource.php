<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ServiceResource\Pages;
use App\Filament\Resources\ServiceResource\RelationManagers;
use App\Models\Service;
use App\Models\Social;
use Filament\Forms;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\App;

class ServiceResource extends Resource
{
    protected static ?string $model = Service::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';
    public static function getNavigationGroup(): ?string
    {
        return __('filament.celebrities_services');
    }
    public static function getNavigationSort(): int
    {
        return 1;
    }
    public static function getModelLabel(): string
    {
        return __('filament.service');
    }
    public static function getNavigationLabel(): string
    {
        return __('filament.Services');
    }

    public static function getPluralModelLabel(): string
    {
        return __('filament.Services');
    }
    public static function canViewAny(): bool
    {
        return auth()->user()?->can('services-read');
    }

    public static function canView(Model $record): bool
    {
        return auth()->user()?->can('services-read');
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can('services-create');
    }

    public static function canDelete(Model $record): bool
    {
        return auth()->user()?->can('services-delete')
            && !$record->specialOrders()->where('status', 'pending')->exists();
    }

    public static function canUpdate(Model $record): bool
    {
        return auth()->user()?->can('services-update');
    }
    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Select::make('social_id')
                    ->label(__('filament.platform'))
                    ->options(function() {
                        $locale = App::getLocale();
                        return Social::where('status',true)->get()->mapWithKeys(function($social) use ($locale) {
                            $name = $social->name;
                            $localizedName = $name[$locale] ?? $name ;
                            return [$social->id => $localizedName];
                        });
                    })
                    ->searchable()
                    ->reactive()
                    ->required(),
                Select::make('service_name_id')
                    ->label(__('filament.service_name'))
                    ->options(fn(callable $get) =>
                    \App\Models\ServiceName::where('social_id', $get('social_id'))->pluck('name', 'id')->toArray()
                    )
                    ->searchable()
                    ->reactive()
                    ->required(),
                Forms\Components\TextInput::make('price')
                    ->label(__('filament.price'))
                    ->numeric()
                    ->minValue(0)
                    ->step(0.01)
                    ->required(),
                TextInput::make('provider_account')
                    ->label(__('filament.provider_account'))
                    ->url()
                    ->required(),
                Forms\Components\Textarea::make('service_details')
                    ->label(__('filament.service_details'))
                    ->string()
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')->label('#')->sortable(),
                Tables\Columns\TextColumn::make('celebrity.username')->label(__('filament.username'))->searchable(),
                Tables\Columns\TextColumn::make('social.name')->label(__('filament.platform'))->searchable(),
                Tables\Columns\TextColumn::make('serviceName.name')->label(__('filament.service_name'))->searchable(),
                Tables\Columns\TextColumn::make('serviceName.type')
                    ->label(__('filament.type'))
                    ->searchable(),
                Tables\Columns\TextColumn::make('provider_account')
                    ->label(__('filament.provider_account'))
                    ->url(fn ($record) => $record->provider_account)
                    ->openUrlInNewTab(),

                Tables\Columns\TextColumn::make('price')
                    ->label(__('filament.price')),
                Tables\Columns\TextColumn::make('created_at')->label(__('filament.created_at')),
                Tables\Columns\TextColumn::make('updated_at')->label(__('filament.updated_at')),
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\ViewAction::make()
                    ->url(fn ($record) => ServiceResource::getUrl('view', ['record' => $record])),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([

                    Tables\Actions\DeleteBulkAction::make()
                        ->before(function (\Illuminate\Support\Collection $records) {
                            return $records->filter(function ($record) {
                                return !$record->specialOrders()->where('status', 'pending')->exists();
                            });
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
            'index' => Pages\ListServices::route('/'),
//            'create' => Pages\CreateService::route('/create'),
            'edit' => Pages\EditService::route('/{record}/edit'),
            'view' => Pages\ViewService::route('/{record}'),
        ];
    }
}
