<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CelebrityResource\Pages;
use App\Filament\Resources\CelebrityResource\RelationManagers;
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
use Illuminate\Support\Facades\Auth;
use Ysfkaya\FilamentPhoneInput\Forms\PhoneInput;

class CelebrityResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $navigationIcon = 'heroicon-s-star';
    public static function getNavigationSort(): int
    {
        return 4;
    }
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withSum('socialLinks as followers_number', 'followers_numbers')
            ->where('type', 'celebrity')
            ->where('is_popular', true)
            ->whereDoesntHave('roles', fn($q) => $q->where('name', 'superadmin'));
    }

    public static function getModelLabel(): string
    {
        return __('filament.celebrity');
    }
    public static function getNavigationLabel(): string
    {
        return __('filament.Celebrities');
    }

    public static function getPluralModelLabel(): string
    {
        return __('filament.Celebrities');
    }
    public static function canViewAny(): bool
    {
        return Auth::user()?->can('users-read');
    }

    public static function canView(Model $record): bool
    {
        return Auth::user()?->can('users-read');
    }

    public static function canCreate(): bool
    {
        return Auth::user()?->can('users-create');
    }

    public static function canDelete(Model $record): bool
    {
        return Auth::user()?->can('users-delete');
    }

    public static function canUpdate(Model $record): bool
    {
        return Auth::user()?->can('users-update');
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
                    ->nullable(),

                Select::make('country_id')
                    ->label(__('filament.Country'))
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
                    ->label(__('filament.City'))
                    ->options(fn(callable $get) =>
                    \App\Models\City::where('country_id', $get('country_id'))->where('status',true)->pluck('name', 'id')->toArray()
                    )
                    ->searchable()
                    ->required(),

//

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

    public static function table(Table $table): Table
    {
        return $table->columns([
            Tables\Columns\TextColumn::make('id')->label('#')->sortable(),
            Tables\Columns\TextColumn::make('followers_number')
                ->label(__('filament.followers_numbers'))
                ->formatStateUsing(fn ($state) => $state ? number_format((float) $state, 0) : '0')
                ->sortable(),
            Tables\Columns\TextColumn::make('username')->label(__('filament.username'))->searchable(),
            Tables\Columns\TextColumn::make('email')->label(__('filament.email'))->sortable()->searchable(),
            Tables\Columns\TextColumn::make('gender')
                ->label(__('filament.gender'))
                ->sortable()
                ->formatStateUsing(fn ($state) =>
                __("filament.$state")
                ),
            Tables\Columns\TextColumn::make('country.name')->label(__('filament.Country'))->sortable(),
            Tables\Columns\TextColumn::make('city.name')->label(__('filament.City'))->sortable(),
            Tables\Columns\TextColumn::make('wallet.amount')
                ->label(__('filament.wallet'))
                ->sortable()
                ->formatStateUsing(fn ($state) => number_format((float) $state, 2, '.', '')),
            Tables\Columns\BadgeColumn::make('blocked_type')
                ->label(__('filament.blocked_type'))
                ->getStateUsing(function ($record) {
                    $user = $record;

                    // Not blocked
                    if (!$user->is_blocked) {
                        return __('filament.inactive');
                    }

                    // Permanently blocked
                    if ($user->blocked_type === 'permanent') {
                        return __('filament.permanent');
                    }

                    // Temporarily blocked
                    if ($user->blocked_type === 'temporary') {
                        $daysLeft = 0;

                        if ($user->blocked_until) {
                            $daysLeft = Carbon::now()->startOfDay() // ignore hours/minutes
                            ->diffInDays(Carbon::parse($user->blocked_until)->startOfDay(), false);

                            $daysLeft = max(0, (int) $daysLeft); // force integer, no decimals
                        } elseif ($user->blocked_days) {
                            $daysLeft = (int) $user->blocked_days;
                        }

                        return __('filament.temporary') . " ({$daysLeft} " . __('filament.days') . ")";
                    }

                    return __('filament.unknown'); // fallback
                })
                ->colors([
                    'success' => fn($state) => $state === __('filament.inactive'),          // green
                    'danger' => fn($state) => $state === __('filament.permanent'),          // red
                    'warning' => fn($state) => str_contains($state, __('filament.temporary')), // yellow
                ])
                ->sortable(),
            Tables\Columns\TextColumn::make('created_at')->label(__('filament.created_at'))->dateTime(),
        ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\ViewAction::make()
                        ->url(fn ($record) => CelebrityResource::getUrl('view', ['record' => $record])),
                    Tables\Actions\EditAction::make(),
                    Tables\Actions\Action::make('markUser')
                        ->label(__('filament.user'))
                        ->icon('heroicon-s-star')
                        ->color('warning')
                        ->visible(fn ($record) => $record->is_popular)
                        ->action(function ($record) {
                            $record->update([
                                'is_popular' => false,
                                'type' => 'user',
                            ]);
                        })
                        ->requiresConfirmation()
                        ->modalHeading(__('filament.confirm_famous_is_user?')),
                    Tables\Actions\DeleteAction::make(),
                ]),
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
            'index' => Pages\ListCelebrities::route('/'),
            'create' => Pages\CreateCelebrity::route('/create'),
            'edit' => Pages\EditCelebrity::route('/{record}/edit'),
            'view' => Pages\ViewCelebrity::route('/{record}'),
        ];
    }
}
