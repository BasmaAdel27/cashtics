<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SocialWebsiteResource\Pages;
use App\Filament\Resources\SocialWebsiteResource\RelationManagers;
use App\Models\SocialWebsite;
use Filament\Forms;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class SocialWebsiteResource extends Resource
{
    protected static ?string $model = SocialWebsite::class;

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
        return __('filament.socialMedia');
    }
    public static function getNavigationLabel(): string
    {
        return __('filament.SocialMediasSystem');
    }

    public static function getPluralModelLabel(): string
    {
        return __('filament.SocialMediasSystem');
    }
    public static function canViewAny(): bool
    {
        return auth()->user()?->can('social_websites-read');
    }

    public static function canView(Model $record): bool
    {
        return auth()->user()?->can('social_websites-read');
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can('social_websites-create');
    }

    public static function canDelete(Model $record): bool
    {
        return auth()->user()?->can('social_websites-delete');
    }

    public static function canUpdate(Model $record): bool
    {
        return auth()->user()?->can('social_websites-update');
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([

                TextInput::make('name')
                    ->label(__('filament.name'))
                    ->string()
                    ->required(),
                TextInput::make('link')
                    ->label(__('filament.link'))
                    ->url()
                    ->required(),
                Forms\Components\SpatieMediaLibraryFileUpload::make('icon_img')
                    ->label(__('filament.icon'))
                    ->collection('icon_img')
                    ->image()
                    ->imagePreviewHeight('100')
                    ->required(),
                Forms\Components\TextInput::make('order')
                    ->label(__('filament.order'))
                    ->required()
                    ->numeric()
                    ->minValue(1),
                Forms\Components\Select::make('active')
                    ->label(__('filament.status'))
                    ->options([
                        true => __('filament.active'),
                        false => __('filament.inactive'),
                    ])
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
                Tables\Columns\TextColumn::make('link')
                    ->label(__('filament.link')),
                Tables\Columns\TextColumn::make('order')
                    ->label(__('filament.order'))
                    ->sortable(),

                Tables\Columns\ToggleColumn::make('active')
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
                Tables\Actions\ViewAction::make()
                    ->url(fn ($record) => SocialWebsiteResource::getUrl('view', ['record' => $record])),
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
            'index' => Pages\ListSocialWebsites::route('/'),
            'create' => Pages\CreateSocialWebsite::route('/create'),
            'edit' => Pages\EditSocialWebsite::route('/{record}/edit'),
            'view' => Pages\ViewSocialWebsite::route('/{record}'),
        ];
    }
}
