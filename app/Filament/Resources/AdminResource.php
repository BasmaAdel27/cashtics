<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AdminResource\Pages;
use App\Filament\Resources\AdminResource\RelationManagers;
use App\Models\Admin;
use App\Models\Country;
use App\Models\Role;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Ysfkaya\FilamentPhoneInput\Forms\PhoneInput;

class AdminResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $navigationIcon = 'heroicon-o-user-group';
    public static function getEloquentQuery(): Builder
    {
        // Exclude superadmin users from the admins listing to prevent accidental edits/deletes
        return parent::getEloquentQuery()
            ->where('type', 'admin')
            ->whereDoesntHave('roles', fn($q) => $q->where('name', 'superadmin'));
    }

    public static function getNavigationGroup(): ?string
    {
        return __('filament.management');
    }

    public static function getModelLabel(): string
    {
        return __('filament.admin');
    }
    public static function getNavigationLabel(): string
    {
        return __('filament.Admins');
    }

    public static function getPluralModelLabel(): string
    {
        return __('filament.Admins');
    }
    public static function getNavigationSort(): int
    {
        return 2;
    }
    public static function canViewAny(): bool
    {
        return auth()->user()?->can('users-read');
    }

    public static function canView(Model $record): bool
    {
        $auth = Auth::user();
        if ($record->hasRole('superadmin')) {
            return $auth?->hasRole('superadmin');
        }

        return $auth?->can('users-read');
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can('users-create');
    }

    public static function canDelete(Model $record): bool
    {
        $auth = Auth::user();
        // protect the superadmin record from deletion unless the actor is superadmin
        if ($record->hasRole('superadmin')) {
            return $auth?->hasRole('superadmin');
        }

        return $auth?->can('users-delete');
    }

    public static function canUpdate(Model $record): bool
    {
        $auth = Auth::user();
        if ($record->hasRole('superadmin')) {
            return $auth?->hasRole('superadmin');
        }

        return $auth?->can('users-update');
    }





    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('f_name')
                    ->label(__('filament.f_name'))
                    ->required()
                    ->maxLength(255),

                Forms\Components\TextInput::make('l_name')
                    ->label(__('filament.l_name'))
                    ->required()
                    ->maxLength(255),

                Forms\Components\TextInput::make('username')
                    ->label(__('filament.username'))
                    ->required()
                    ->maxLength(255),

                PhoneInput::make('phone')
                    ->label(__('filament.phone'))
                    ->required(),

                Forms\Components\TextInput::make('email')
                    ->label(__('filament.email'))
                    ->email()
                    ->unique(ignoreRecord: true)
                    ->required(),

                Forms\Components\DatePicker::make('birth_of_date')
                    ->label(__('filament.birth_of_date'))
                    ->required()
                    ->placeholder('Select a birth date')
                    ->minDate(now()->subYears(100))
                    ->maxDate(now()),

                Forms\Components\Select::make('gender')
                    ->label(__('filament.gender'))
                    ->options([
                        'male' => __('filament.male'),
                        'female' => __('filament.female'),
                    ])
                    ->required(),

                Forms\Components\Select::make('country_id')
                    ->label(__('filament.country'))
                    ->options(function() {
                        $locale = App::getLocale();
                        return Country::all()->mapWithKeys(function($country) use ($locale) {
                            $name = $country->name;
                            $localizedName = $name[$locale] ?? $name ;
                            return [$country->id => $localizedName];
                        });
                    })
                    ->searchable()
                    ->reactive()
                    ->required(),

                Forms\Components\Select::make('city_id')
                    ->label(__('filament.city'))
                    ->options(fn(callable $get) =>
                    \App\Models\City::where('country_id', $get('country_id'))->pluck('name', 'id')->toArray()
                    )
                    ->searchable()
                    ->required(),

                Forms\Components\Select::make('roles')
                    ->label(__('filament.Roles'))
                    ->multiple()
                    ->relationship('roles', 'name')
                    ->options(function() {
                        return Role::wherenotIn('name',['superadmin','celebrity'])->pluck('name', 'id')->toArray();
                    })
                    ->preload()
                    ->required(),
                Forms\Components\TextInput::make('password')
                    ->label(__('filament.password'))
                    ->required(fn($context) => $context === 'create')
                    ->dehydrated(fn($state) => filled($state))
                    ->afterStateHydrated(fn($set) => $set('password', ''))
                    ->password()
                    ->revealable()
                    ->confirmed(),

                Forms\Components\TextInput::make('password_confirmation')
                    ->label(__('filament.password_confirmation'))
                    ->password()
                    ->revealable()
                    ->dehydrated(false),
            ]);
    }
    public static function table(Table $table): Table
    {
        return $table->columns([
            Tables\Columns\TextColumn::make('#')->sortable(),
            Tables\Columns\TextColumn::make('username')->label(__('filament.username'))->searchable(),
            Tables\Columns\TextColumn::make('email')->label(__('filament.email'))->sortable()->searchable(),

            Tables\Columns\BadgeColumn::make('roles.name')->label(__('filament.Roles')),
            Tables\Columns\TextColumn::make('gender')
                ->label(__('filament.gender'))
                ->sortable()
                ->colors([
                    'male' => 'blue',
                    'female' => 'pink',
                ]),

            Tables\Columns\TextColumn::make('country.name')->label(__('filament.country'))->sortable(),
            Tables\Columns\TextColumn::make('city.name')->label(__('filament.city'))->sortable(),
            Tables\Columns\TextColumn::make('created_at')->label(__('filament.created_at'))->dateTime(),
        ])
            ->filters([
                // You can add filters here
            ])
            ->actions([
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\ViewAction::make()
                        ->url(fn ($record) => AdminResource::getUrl('view', ['record' => $record])),
                    Tables\Actions\EditAction::make()
                        ->visible(function (User $record) {
                            $auth = Auth::user();
                            return $auth->hasRole('superadmin') || !$record->hasRole('superadmin');
                        }),
                    Tables\Actions\DeleteAction::make()
                        ->visible(function (User $record) {
                            $auth = Auth::user();
                            return $auth->hasRole('superadmin') || !$record->hasRole('superadmin');
                        }),
                ]),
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
            'index' => Pages\ListAdmins::route('/'),
            'create' => Pages\CreateAdmin::route('/create'),
            'edit' => Pages\EditAdmin::route('/{record}/edit'),
            'view' => Pages\ViewAdmin::route('/{record}'),
        ];
    }
}
