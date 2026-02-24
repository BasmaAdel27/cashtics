<?php

namespace App\Filament\Resources;

use App\Filament\Resources\UserResource\Pages;
use App\Filament\Resources\UserResource\RelationManagers;
use App\Models\Country;
use App\Models\User;
use Carbon\Carbon;
use Filament\Forms;
use Filament\Forms\Components\Repeater;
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
use Ysfkaya\FilamentPhoneInput\Forms\PhoneInput;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $navigationIcon ='heroicon-o-users';
    public static function getNavigationSort(): int
    {
        return 3;
    }




    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withSum('socialLinks as followers_number', 'followers_numbers')
            ->where('type', 'user')
            ->where('is_popular', false)
            ->whereDoesntHave('roles', fn($q) => $q->where('name', 'superadmin'));
    }

    public static function getModelLabel(): string
    {
        return __('filament.user');
    }
    public static function getNavigationLabel(): string
    {
        return __('filament.Users');
    }

    public static function getPluralModelLabel(): string
    {
        return __('filament.Users');
    }
    public static function canViewAny(): bool
    {
        return auth()->user()?->can('users-read');
    }

    public static function canView(Model $record): bool
    {
        return auth()->user()?->can('users-read');
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can('users-create');
    }

    public static function canDelete(Model $record): bool
    {
        return auth()->user()?->can('users-delete');
    }

    public static function canUpdate(Model $record): bool
    {
        return auth()->user()?->can('users-update');
    }


    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                TextInput::make('f_name')
                    ->label(__('filament.f_name'))
                    ->required()
                    ->maxLength(255),


                TextInput::make('l_name')
                    ->label(__('filament.l_name'))
                    ->required()
                    ->maxLength(255),

                TextInput::make('username')
                    ->label(__('filament.username'))
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->maxLength(255),

                PhoneInput::make('phone')
                    ->label(__('filament.phone'))
                    ->unique(ignoreRecord: true)
                    ->required(),

                TextInput::make('email')
                    ->label(__('filament.email'))
                    ->email()
                    ->unique(ignoreRecord: true)
                    ->required(),

                Forms\Components\DatePicker::make('birth_of_date')
                    ->label(__('filament.birth_of_date'))
                    ->required()  // Make the field required
                    ->placeholder('Select a birth date')
                    ->minDate(now()->subYears(100))
                    ->maxDate(now()),

                Select::make('gender')
                    ->label(__('filament.gender'))
                    ->options([
                        'male' => __('filament.male'),
                        'female' => __('filament.female'),
                    ])
                    ->required(),

                Forms\Components\Textarea::make('bio')
                    ->label(__('filament.bio'))
                    ->string()
                    ->nullable(),

                Select::make('country_id')
                    ->label(__('filament.country'))
                    ->options(function() {
                        $locale = App::getLocale();
                        return Country::whereHas('cities')->where('status',true)->get()->mapWithKeys(function($country) use ($locale) {
                            $name = $country->name;
                            $localizedName = $name[$locale] ?? $name ;
                            return [$country->id => $localizedName];
                        });
                    })
                    ->searchable()
                    ->reactive()
                    ->required(),

                Select::make('city_id')
                    ->label(__('filament.city'))
                    ->options(fn(callable $get) =>
                    \App\Models\City::where('country_id', $get('country_id'))->where('status',true)->pluck('name', 'id')->toArray()
                    )
                    ->searchable()
                    ->required(),

                Repeater::make('socialLinks')
                    ->relationship()
                    ->label(__('filament.Social_Media'))
                    ->reactive()
                    ->afterStateUpdated(function (callable $set, callable $get) {
                        // Force refresh of the entire repeater when any item changes
                        $set('socialLinks', $get('socialLinks'));
                    })
                    ->schema([
                        Select::make('social_name')
                            ->label(__('filament.platform'))
                            ->required()
                            ->reactive()
                            ->options(function (callable $get, callable $set, $state) {
                                $allPlatforms = [
                                    'instagram' => __('filament.instagram'),
                                    'tiktok' => __('filament.tikTok'),
                                    'snapchat' => __('filament.snapchat'),
                                    'youtube' => __('filament.youTube'),
                                    'facebook' => __('filament.facebook'),
                                    'twitter' => __('filament.twitter'),
                                ];

                                $used = collect($get('../../socialLinks') ?? [])
                                    ->pluck('social_name')
                                    ->filter()
                                    ->toArray();

                                // If current state exists, keep it in the list so it doesn't disappear
                                if ($state) {
                                    $used = array_filter($used, fn ($platform) => $platform !== $state);
                                }

                                return collect($allPlatforms)
                                    ->reject(fn ($label, $key) => in_array($key, $used))
                                    ->toArray();
                            }),

                        TextInput::make('social_link')
                            ->label(__('filament.profile_link'))
                            ->url()
                            ->required(),

                        TextInput::make('followers_numbers')
                            ->label(__('filament.followers'))
                            ->numeric()
                            ->minValue(0)
                            ->required(),


        ])

                    ->createItemButtonLabel(__('filament.add_another_SocialAccount'))
                    ->columnSpanFull()
                    ->collapsible(),

                TextInput::make('wallet_amount')
                    ->label(__('filament.wallet'))
                    ->numeric()
                    ->minValue(0)
                    ->required()
                    ->afterStateHydrated(function ($set, $record) {
                        $amount = number_format($record?->wallet?->amount ?? 0, 2, '.', '');
                        $set('wallet_amount', $amount);
                    })
                    ->dehydrateStateUsing(fn ($state) => round((float) $state, 2)),




        TextInput::make('password')
                    ->label(__('filament.password'))
                    ->required(fn($context) => $context === 'create')
                    ->dehydrated(fn($state) => filled($state))
                    ->afterStateHydrated(fn($set) => $set('password', ''))
                    ->password()
                    ->revealable()
                    ->confirmed(),

                TextInput::make('password_confirmation')
                    ->label(__('filament.password_confirmation'))
                    ->password()
                    ->revealable()
                    ->dehydrated(false),
            ]);
    }
    public static function table(Tables\Table $table): Tables\Table
    {
        return $table->columns([
            Tables\Columns\TextColumn::make('id')
                ->label('#')
                ->sortable(),
            Tables\Columns\TextColumn::make('username')
                ->label(__('filament.username'))
                ->searchable()
                ->sortable(),
            Tables\Columns\TextColumn::make('email')
                ->label(__('filament.email'))
                ->searchable()
                ->sortable(),
            Tables\Columns\TextColumn::make('phone')
                ->label(__('filament.phone'))
                ->searchable(),
            Tables\Columns\TextColumn::make('wallet.amount')
                ->label(__('filament.wallet'))
                ->sortable()
                ->formatStateUsing(fn ($state) => '$' . number_format((float) $state, 2)),
            Tables\Columns\BadgeColumn::make('blocked_type')
                ->label(__('filament.status'))
                ->getStateUsing(function ($record) {
                    if (!$record->is_blocked) {
                        return __('filament.active');
                    }
                    if ($record->blocked_type === 'permanent') {
                        return __('filament.permanent');
                    }
                    if ($record->blocked_type === 'temporary') {
                        $daysLeft = 0;
                        if ($record->blocked_until) {
                            $daysLeft = Carbon::now()->startOfDay()
                                ->diffInDays(Carbon::parse($record->blocked_until)->startOfDay(), false);
                            $daysLeft = max(0, (int) $daysLeft);
                        } elseif ($record->blocked_days) {
                            $daysLeft = (int) $record->blocked_days;
                        }
                        return __('filament.temporary') . " ({$daysLeft}d)";
                    }
                    return __('filament.unknown');
                })
                ->colors([
                    'success' => fn($state) => $state === __('filament.active'),
                    'danger' => fn($state) => $state === __('filament.permanent'),
                    'warning' => fn($state) => str_contains($state, __('filament.temporary')),
                ])
                ->sortable(),
            Tables\Columns\TextColumn::make('created_at')
                ->label(__('filament.created_at'))
                ->date()
                ->sortable()
                ->toggleable(),
        ])
            ->filters([

            ])
            ->actions([
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\ViewAction::make()
                        ->url(fn (User $record): string => UserResource::getUrl('view', ['record' => $record])),
                    Tables\Actions\EditAction::make(),
                    Tables\Actions\Action::make('markFamous')
                        ->label(__('filament.famous'))
                        ->icon('heroicon-o-star')
                        ->color('warning')
                        ->visible(fn ($record) => !$record->is_popular)
                        ->action(function ($record) {
                            $record->update([
                                'is_popular' => true,
                                'type' => 'celebrity',
                            ]);
                        })
                        ->requiresConfirmation()
                        ->modalHeading(__('filament.confirm_user_is_famous?')),
                    Tables\Actions\DeleteAction::make(),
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
            'index' => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/create'),
            'edit' => Pages\EditUser::route('/{record}/edit'),
            'view' => Pages\ViewUser::route('/{record}'),
        ];
    }
}
