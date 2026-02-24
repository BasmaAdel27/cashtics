<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ServiceNameResource\Pages;
use App\Filament\Resources\ServiceNameResource\RelationManagers;
use App\Models\ServiceName;
use App\Models\Social;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\App;
use Illuminate\Validation\Rule;

class ServiceNameResource extends Resource
{
    protected static ?string $model = ServiceName::class;

    protected static ?string $navigationIcon = 'heroicon-o-globe-alt';


    public static function getNavigationGroup(): ?string
    {
        return __('filament.settings');
    }
   public static function getNavigationSort(): int
    {
        return 2;
    }
    public static function getModelLabel(): string
    {
        return __('filament.service_name');
    }
    public static function getNavigationLabel(): string
    {
        return __('filament.Services_names');
    }

    public static function getPluralModelLabel(): string
    {
        return __('filament.Services_names');
    }
    public static function canViewAny(): bool
    {
        return auth()->user()?->can('socials-read');
    }

    public static function canView(Model $record): bool
    {
        return auth()->user()?->can('socials-read');
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can('socials-create');
    }

    public static function canDelete(Model $record): bool
    {
        return auth()->user()?->can('socials-delete');
    }

    public static function canUpdate(Model $record): bool
    {
        return auth()->user()?->can('socials-update');
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('name.en')
                    ->label(__('filament.name_en'))
                    ->rule(function ($livewire) {
                        return Rule::unique('socials', 'name->en')
                            ->ignore($livewire->record?->id);
                    })
                    ->required(),

                Forms\Components\TextInput::make('name.ar')
                    ->label(__('filament.name_ar'))
                    ->rule(function ($livewire) {
                        return Rule::unique('socials', 'name->ar')
                            ->ignore($livewire->record?->id);
                    })
                    ->required(),

                Forms\Components\Select::make('social_id')
                ->label(__('filament.socialMedia'))
                ->options(function() {
                        $locale = App::getLocale();
                        return Social::where('status',true)->get()->mapWithKeys(function($social) use ($locale) {
                            $name = $social->name;
                            $localizedName = $name[$locale] ?? $name ;
                            return [$social->id => $localizedName];
                        });
                })->searchable()
                    ->reactive()
                    ->required(),

                Forms\Components\Select::make('type')
                    ->label(__('filament.type'))
                ->options([

                        'video'=>__('filament.video'),
                        'other'=>__('filament.other')
                    ])
                    ->required(),
                Forms\Components\SpatieMediaLibraryFileUpload::make('service_img')
                    ->label(__('filament.image'))
                    ->collection('service_img')
                    ->image()
                    ->imagePreviewHeight('100')
                    ->required(),
                Forms\Components\TextInput::make('order')
                    ->label(__('filament.order'))
                    ->required()
                    ->numeric()
                    ->minValue(1),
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
                    ->label(__('filament.name'))
                    ->sortable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('social.name')
                    ->label(__('filament.socialMedia'))
                    ->searchable(),
                Tables\Columns\TextColumn::make('type')
                    ->label(__('filament.type'))
                    ->formatStateUsing(fn ($state) =>
                        __("filament.$state")
                    )
                    ->searchable(),
                Tables\Columns\ImageColumn::make('service_img')
                    ->label(__('filament.image'))
                    ->getStateUsing(function ($record) {
                        return $record->hasMedia('service_img')
                            ? $record->getFirstMediaUrl('service_img')
                            : asset('storage/default.png');
                    })
                    ->url(function ($record) {
                        return $record->hasMedia('service_img')
                            ? $record->getFirstMediaUrl('service_img')
                            : asset('storage/default.png');
                    }, shouldOpenInNewTab: true) ,// 👈
                Tables\Columns\TextColumn::make('order')
                    ->label(__('filament.order'))
                    ->sortable(),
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
            'index' => Pages\ListServiceNames::route('/'),
            'create' => Pages\CreateServiceName::route('/create'),
            'edit' => Pages\EditServiceName::route('/{record}/edit'),
        ];
    }
}
