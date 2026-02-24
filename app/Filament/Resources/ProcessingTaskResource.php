<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProcessingTaskResource\Pages;
use App\Filament\Resources\ProcessingTaskResource\RelationManagers;
use App\Models\AgeRange;
use App\Models\Country;
use App\Models\ProcessingTask;
use App\Models\Social;
use App\Models\Task;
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

class ProcessingTaskResource extends Resource
{
    protected static ?string $model = Task::class;

    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document';
    public static function getNavigationGroup(): ?string
    {
        return __('filament.tasks');
    }
    public static function getNavigationSort(): int
    {
        return 2;
    }
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('correctSubmissions')->where('status', '=','in progress');
    }

    public static function getModelLabel(): string
    {
        return __('filament.processing_task');
    }
    public static function getNavigationLabel(): string
    {
        return __('filament.Processing_Tasks');
    }

    public static function getPluralModelLabel(): string
    {
        return __('filament.Processing_Tasks');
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

        // Eager load the 'taskAnswers' relationship
        $record->load(['taskAnswers','correctSubmissions']);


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
                    ->formatStateUsing(fn ($state) => __('filament.'.$state)),

                Tables\Columns\TextColumn::make('total_number')
                    ->label(__('filament.total_number'))
                    ->formatStateUsing(function ($record) {
                        $correctCount = $record->correctSubmissions->count();
                        $total = $record->total_number ?? 0;

                        return "{$correctCount} / {$total}";
                    }),

                Tables\Columns\TextColumn::make('created_at')->label(__('filament.created_at')),
                Tables\Columns\TextColumn::make('updated_at')->label(__('filament.updated_at')),

            ])
            ->filters([
                //
            ])
            ->actions([
//                Tables\Actions\EditAction::make(),
                Tables\Actions\ViewAction::make()
                    ->url(fn ($record) => ProcessingTaskResource::getUrl('view', ['record' => $record])),
                Tables\Actions\DeleteAction::make()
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
            'index' => Pages\ListProcessingTasks::route('/'),
            'view' => Pages\ViewProcessingTask::route('/{record}'),
//            'create' => Pages\CreateProcessingTask::route('/create'),
//            'edit' => Pages\EditProcessingTask::route('/{record}/edit'),
        ];
    }
}
