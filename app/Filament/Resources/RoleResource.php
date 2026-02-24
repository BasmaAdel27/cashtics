<?php

namespace App\Filament\Resources;

use App\Filament\Resources\RoleResource\Pages;
use App\Filament\Resources\RoleResource\RelationManagers;
use App\Models\Role;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\Auth;

class RoleResource extends Resource
{
    protected static ?string $model = Role::class;

    protected static ?string $navigationIcon = 'heroicon-o-key';


    public static function getNavigationSort(): int
    {
        return 1;
    }

    public static function getNavigationGroup(): ?string
    {
        return __('filament.management');
    }

    public static function getModelLabel(): string
    {
        return __('filament.Role'); // Translate "Role"
    }
    public static function getNavigationLabel(): string
    {
        return __('filament.Roles');
    }

    public static function getPluralModelLabel(): string
    {
        return __('filament.Roles');
    }

    public static function canAccess(): bool
    {
        return Auth::user()?->hasAnyPermission([
            'roles-read','roles-create','roles-update','roles-delete'
        ]);
    }
    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('name')
                    ->required()
                    ->unique(
                        table: Role::class,  // Ensure it checks uniqueness within the roles table
                        column: 'name',
                        ignoreRecord: true  // Ignores the current role when updating
                    )
                    ->maxLength(255)
                     ->label(__('filament.name')),

                Forms\Components\Select::make('permissions')
                    ->multiple()
                    ->relationship('permissions', 'name')
                    ->preload()
                    ->searchable()
                    ->label(__('filament.permissions')),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label(__('filament.name'))
            ->sortable()->searchable()
            ->badge(),
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\EditAction::make()
            ->visible(fn (Role $record) => $record->name !== 'superadmin'), // Hide for Super Admin

                Tables\Actions\DeleteAction::make()
                    ->visible(fn (Role $record) => $record->name !== 'superadmin'), // Hide for Super Admin

                Tables\Actions\ViewAction::make()
                    ->url(fn ($record) => RoleResource::getUrl('view', ['record' => $record]))
                    ->label(__('filament.Show_Permissions'))

            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make(),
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
            'index' => Pages\ListRoles::route('/'),
            'create' => Pages\CreateRole::route('/create'),
            'edit' => Pages\EditRole::route('/{record}/edit'),
            'view' => Pages\ViewRole::route('/{record}'),
        ];
    }
}
