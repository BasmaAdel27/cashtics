<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SocialMediaResource\Pages;
use App\Filament\Resources\SocialMediaResource\RelationManagers;
use App\Models\Social;
use App\Models\SocialMedia;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Validation\Rule;

class SocialMediaResource extends Resource
{
    protected static ?string $model = Social::class;

    protected static ?string $navigationIcon = 'heroicon-o-globe-alt';


    public static function getNavigationGroup(): ?string
    {
        return __('filament.settings');
    }
    public static function getNavigationSort(): int
    {
        return 1;
    }
    public static function getModelLabel(): string
    {
        return __('filament.socialMedia');
    }
    public static function getNavigationLabel(): string
    {
        return __('filament.SocialMedias');
    }

    public static function getPluralModelLabel(): string
    {
        return __('filament.SocialMedias');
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
                Forms\Components\SpatieMediaLibraryFileUpload::make('icon')
                    ->label(__('filament.icon'))
                    ->collection('icons')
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
                Tables\Columns\ImageColumn::make('icon')
                    ->label(__('filament.icon'))
                    ->getStateUsing(function ($record) {
                        return $record->hasMedia('icons')
                            ? $record->getFirstMediaUrl('icons')
                            : asset('storage/default.png');
                    })
                    ->url(function ($record) {
                        return $record->hasMedia('icons')
                            ? $record->getFirstMediaUrl('icons')
                            : asset('storage/default.png');
                    }, shouldOpenInNewTab: true) ,// 👈 opens image in new tab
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
                Tables\Columns\TextColumn::make('created_at')->label(__('filament.created_at')),
                Tables\Columns\TextColumn::make('updated_at')->label(__('filament.updated_at')),
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\ViewAction::make()
                    ->url(fn ($record) => SocialMediaResource::getUrl('view', ['record' => $record])),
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
            'index' => Pages\ListSocialMedia::route('/'),
            'create' => Pages\CreateSocialMedia::route('/create'),
            'edit' => Pages\EditSocialMedia::route('/{record}/edit'),
            'view' => Pages\ViewSocialMedia::route('/{record}'),
        ];
    }
}
