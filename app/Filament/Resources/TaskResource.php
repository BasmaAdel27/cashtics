<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TaskResource\Pages;
use App\Filament\Resources\TaskResource\RelationManagers;
use App\Models\AgeRange;
use App\Models\Country;
use App\Models\Social;
use App\Models\Task;
use App\Models\Wallet;
use App\Models\WithdrawRequest;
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

class TaskResource extends Resource
{
    protected static ?string $model = Task::class;

    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document';
    public static function getNavigationGroup(): ?string
    {
        return __('filament.tasks');
    }

    public static function getNavigationSort(): int
    {
        return 1;
    }
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('status', 'pending');
    }

    public static function getModelLabel(): string
    {
        return __('filament.pending_task');
    }
    public static function getNavigationLabel(): string
    {
        return __('filament.Pending_Tasks');
    }

    public static function getPluralModelLabel(): string
    {
        return __('filament.Pending_Tasks');
    }
    public static function canViewAny(): bool
    {
        return auth()->user()?->can('tasks-read');
    }

    public static function canView(Model $record): bool
    {
        return auth()->user()?->can('tasks-read');
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can('tasks-create');
    }

    public static function canDelete(Model $record): bool
    {
        return auth()->user()?->can('tasks-delete');
    }

    public static function canUpdate(Model $record): bool
    {
        return auth()->user()?->can('tasks-update');
    }


    public static function form(Form $form): Form
    {
        $record = $form->getRecord();

        // Eager load necessary relationships
        if ($record && $record->exists) {
            $record->load(['taskAnswers', 'user', 'serviceName', 'country', 'ageRange', 'social']);
        }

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
                Select::make('country_id')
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

                Select::make('ageRange_id')
                    ->label(__('filament.ageRange'))
                    ->options(function() {
                        return AgeRange::where('status',true)->get()->mapWithKeys(function($age) {
                            $min_age = $age->min_age;
                            $max_age = $age->max_age;
                            $range = __('filament.from') . $min_age . __('filament.to') . $max_age;
                            return [$age->id => $range];
                        });
                    })
                    ->searchable()
                    ->reactive()
                    ->required(),

                Forms\Components\TextInput::make('total_amount')
                    ->label(__('filament.total_amount'))
                    ->numeric()
                    ->minValue(0)
                    ->step(0.01)
                    ->required(),

                Forms\Components\TextInput::make('total_number')
                    ->label(__('filament.total_number'))
                    ->numeric()
                    ->minValue(0)
                    ->integer()
                    ->required(),

                Forms\Components\Textarea::make('task_details')
                    ->label(__('filament.details'))
                ->string()
                ->required(),

                Forms\Components\TextInput::make('task_link')
                    ->label(__('filament.link'))
                    ->required()
                    ->url()
                    ->suffixAction(
                        Forms\Components\Actions\Action::make('copy')
                            ->icon('heroicon-o-clipboard')
                            ->action(function ($component) {
                                $state = $component->getState();

                                $component->getLivewire()->js(<<<JS
                    navigator.clipboard.writeText('{$state}').then(() => {
                        new FilamentNotification()
                            .title('Copied!')
                            .success()
                            .send();
                    });
                JS);
                            })
                    )
                    ->suffixIcon('heroicon-o-link'),

        Forms\Components\TextInput::make('question')
                    ->label(__('filament.question'))
                    ->visible(fn ($record) => $record->serviceName->type === 'video'),

                Repeater::make('taskAnswers')
                    ->relationship()
                    ->label(__('filament.answers'))
                    ->reactive()
                    ->schema([
                        TextInput::make('answer')
                            ->label(__('filament.answer'))
                           ->helperText(fn ($get) => $get('correct') ? '✅'. __('filament.correct_answer') : '❌' . __('filament.wrong_answer'))
                            ->reactive(),

                    ])
                    ->visible(fn ($record) => $record->serviceName->type === 'video')
                    ->columnSpanFull()
                    ->collapsible(),
            ]);



    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')->label('#')->sortable(),
                Tables\Columns\TextColumn::make('user.username')->label(__('filament.username'))->searchable(),
                Tables\Columns\TextColumn::make('ServiceName.type')
                    ->label(__('filament.type'))
                    ->formatStateUsing(fn ($state, $record) => __('filament.' . ($record->serviceName->type ?? '')))
                    ->searchable(),
                Tables\Columns\TextColumn::make('amount_per_person')->label(__('filament.amount_per_person')),
                Tables\Columns\TextColumn::make('status')
                    ->label(__('filament.status'))
                    ->searchable()
                    ->formatStateUsing(fn ($state) => __('filament.' . $state)),
                Tables\Columns\TextColumn::make('created_at')->label(__('filament.created_at')),

            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\ViewAction::make()
                        ->url(fn (Task $record): string => TaskResource::getUrl('view', ['record' => $record])),
                    Tables\Actions\Action::make('accept')
                    ->label(__('filament.accept'))
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->action(function (Task $record) {
                        $record->update(['status' => 'in progress']);
                    }),

                Tables\Actions\Action::make('cancel')
                    ->label(__('filament.cancel'))
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->action(function (Task $record) {
                        $record->update(['status' => 'canceled']);
                        $wallet = Wallet::firstOrCreate(['user_id' => $record->user_id], ['amount' => 0]);
                        $wallet->increment('amount', $record->total_amount);

                        // Create a refund transaction record
                        WithdrawRequest::create([
                            'user_id' => $record->user_id,
                            'type' => 'refund',
                            'status' => 'completed',
                            'amount' => $record->total_amount,
                            'pay_method' => 'wallet',
                            'source_type' => '\App\Models\Task',
                            'source_id' => $record->id,
                        ]);
                    }),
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
            'index' => Pages\ListTasks::route('/'),
            'view' => Pages\ViewTask::route('/{record}'),
//            'create' => Pages\CreateTask::route('/create'),
//            'edit' => Pages\EditTask::route('/{record}/edit'),
        ];
    }
}
