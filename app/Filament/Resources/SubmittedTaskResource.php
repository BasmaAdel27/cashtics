<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SubmittedTaskResource\Pages;
use App\Filament\Resources\SubmittedTaskResource\RelationManagers;
use App\Models\AgeRange;
use App\Models\Country;
use App\Models\Flag;
use App\Models\Setting;
use App\Models\Social;
use App\Models\SubmissionTask;
use App\Models\Task;
use App\Models\Wallet;
use App\Models\WithdrawRequest;
use Filament\Forms;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Actions\Action;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class SubmittedTaskResource extends Resource
{
    protected static ?string $model = SubmissionTask::class;

    protected static ?string $navigationIcon = 'heroicon-o-inbox-stack';

    public static function getNavigationGroup(): ?string
    {
        return __('filament.Submitted_requests_task');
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
        return __('filament.submitted_request_task_pending');
    }
    public static function getNavigationLabel(): string
    {
        return __('filament.Submitted_requests_task_pending');
    }

    public static function getPluralModelLabel(): string
    {
        return __('filament.Submitted_requests_task_pending');
    }
    public static function canViewAny(): bool
    {
        return auth()->user()?->can('submission_tasks-read');
    }

    public static function canView(Model $record): bool
    {
        return auth()->user()?->can('submission_tasks-read');
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can('submission_tasks-create');
    }

    public static function canDelete(Model $record): bool
    {
        return auth()->user()?->can('submission_tasks-delete');
    }

    public static function canUpdate(Model $record): bool
    {
        return auth()->user()?->can('submission_tasks-update');
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make('Task Details')
                    ->description(__('filament.task_details'))
                    ->schema([
                        TextInput::make('task_user_username')
                            ->label(__('filament.username'))
                            ->disabled()
                            ->afterStateHydrated(function ($state, $record, $component) {
                                $component->state($record->task->user->username ?? null); // Set the state with custom logic
                            }),



                        TextInput::make('task_social_name')
                            ->label(__('filament.platform'))
                            ->disabled()
                            ->afterStateHydrated(function ($state, $record, $component) {
                                $component->state($record->task->social->name ?? null); // Set the state with custom logic
                            }),

                        TextInput::make('task_ServiceName_name')
                            ->label(__('filament.service_name'))
                            ->disabled()
                            ->afterStateHydrated(function ($state, $record, $component) {
                                $component->state($record->task->ServiceName->name ?? null); // Set the state with custom logic
                            }),

                        TextInput::make('task_country_name')
                            ->label(__('filament.country'))
                            ->disabled()
                            ->afterStateHydrated(function ($state, $record, $component) {
                                $component->state($record->task->country->name ?? null); // Set the state with custom logic
                            }),

                        TextInput::make('task_ageRange_name')
                            ->label(__('filament.ageRange'))
                            ->disabled()
                            ->afterStateHydrated(function ($state, $record, $component) {
                                $component->state(__('filament.from') . $record->task->ageRange->min_age . __('filament.to') . $record->task->ageRange->max_age?? null);
                            }),
                        TextInput::make('task_total_amount')
                            ->label(__('filament.total_amount'))
                            ->disabled()
                            ->afterStateHydrated(function ($state, $record, $component) {
                                $component->state($record->task->total_amount ?? null); // Set the state with custom logic
                            }),
//
                        TextInput::make('task_total_number')
                            ->label(__('filament.total_number'))
                            ->disabled()
                            ->afterStateHydrated(function ($state, $record, $component) {
                                $component->state($record->task->total_number ?? null); // Set the state with custom logic
                            }),
                        TextInput::make('task_amount_per_person')
                            ->label(__('filament.amount_per_person'))
                            ->disabled()
                            ->afterStateHydrated(function ($state, $record, $component) {
                                $component->state($record->task->amount_per_person ?? null); // Set the state with custom logic
                            }),
//
                        Forms\Components\Textarea::make('task_task_details')
                            ->label(__('filament.details'))
                            ->disabled()
                            ->afterStateHydrated(function ($state, $record, $component) {
                                $component->state($record->task->task_details ?? null); // Set the state with custom logic
                            }),
                        Forms\Components\Placeholder::make('task_task_link')
                            ->label(__('filament.link'))
                            ->content(function ($record) {
                                $link = optional($record->task)->task_link;

                                return $link
                                    ? new HtmlString('<a href="' . e($link) . '" target="_blank" class="text-primary-500 underline">🔗 ' . e($link) . '</a>')
                                    : '-';
                            }),
                        Forms\Components\SpatieMediaLibraryFileUpload::make('submittedTask_img')
                            ->label(__('filament.image'))
                            ->collection('submittedTask_img')
                            ->downloadable()
                            ->previewable()
                            ->visible(fn ($record) =>
                                optional($record->task?->serviceName)->type === 'other'
                            ),
                        Forms\Components\TextInput::make('task.question')
                            ->label(__('filament.question'))
                            ->afterStateHydrated(function ($state, $record, $component) {
                                $component->state($record->task->question);
                            })
                            ->visible(fn ($record) =>
                                optional($record->task->ServiceName)->type === 'video'
                            ),

                        Forms\Components\TextInput::make('answer_id')
                            ->label(__('filament.answer'))
                            ->afterStateHydrated(function ($state, $record, $component) {
                                $component->state($record->taskAnswer?->answer ?? "-");
                            })
                            ->visible(fn ($record) =>
                                optional($record->task->ServiceName)->type === 'video'
                            ),

                        Forms\Components\TextInput::make('correct_answer')
                            ->label(__('filament.the_correct_answer'))
                            ->afterStateHydrated(function ($state, $record, $component) {
                                $component->state($record->correctAnswer->answer);
                            })
                            ->visible(fn ($record) =>
                                optional($record->task->ServiceName)->type === 'video'
                            ),

                        Forms\Components\Placeholder::make('flag')
                            ->label(__('filament.flag'))
                            ->content(fn ($record) =>
                            $record->flag ? '🚩' : '❌'
                            )->extraAttributes(['class' => 'text-lg']) // Optional
                            ->visible(fn ($record) => isset($record->flag)),

                        Textarea::make('reason_flag')
                            ->label(__('filament.reason_flag'))
                            ->disabled()
                            ->visible(fn ($record) => $record->flag === 1),

                        TextInput::make('created_at')
                            ->label(__('filament.created_at'))
                            ->disabled()
                            ->afterStateHydrated(function ($state, $record, $component) {
                                if ($record?->created_at) {
                                    $formatted = \Carbon\Carbon::parse($record->created_at)->format('Y-m-d H:i');
                                    $component->state($formatted);
                                }
                            }),

                        TextInput::make('updated_at')
                            ->label(__('filament.updated_at'))
                            ->disabled()
                            ->afterStateHydrated(function ($state, $record, $component) {
                                if ($record?->updated_at) {
                                    $formatted = \Carbon\Carbon::parse($record->updated_at)->format('Y-m-d H:i');
                                    $component->state($formatted);
                                }
                            }),
                    ]),

                            ]);

    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('user.username')
                    ->label(__('filament.name'))
                    ->sortable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('user.country.name')
                    ->label(__('filament.name'))
                    ->sortable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('task.ServiceName.name')
                    ->label(__('filament.service_name'))
                    ->sortable()
                    ->searchable(),
                Tables\Columns\ImageColumn::make('image')
                    ->label(__('filament.image'))
                    ->getStateUsing(function ($record) {
                        return $record->hasMedia('submittedTask_img')
                            ? $record->getFirstMediaUrl('submittedTask_img')
                            : '-';
                    })
                    ->url(function ($record) {
                        return $record->hasMedia('submittedTask_img')
                            ? $record->getFirstMediaUrl('submittedTask_img')
                            : asset('storage/default.png');
                    }, shouldOpenInNewTab: true) ,// 👈 opens image in new tab


                Tables\Columns\TextColumn::make('taskAnswer.answer')
                    ->label(__('filament.answer'))
                    ->getStateUsing(function ($record) {
                        return optional($record->taskAnswer)?->answer ?? 'No answer';
                    }),

                Tables\Columns\TextColumn::make('correct_Answer')
                    ->label(__('filament.the_correct_answer'))
                    ->getStateUsing(function ($record) {
                        return optional($record->correctAnswer)?->answer ?? 'No answer';
                    }),


//
                Tables\Columns\TextColumn::make('flag')
                    ->label(__('filament.flag'))
                    ->formatStateUsing(function ($state) {
                        if ($state) {
                            return '<span class="text-yellow-500">🚩</span>';
                        } else {
                            return '<span class="text-gray-500">❌</span>';
                        }
                    })
                    ->html(),

                Tables\Columns\TextColumn::make('status')
                    ->label(__('filament.status'))
                    ->searchable()
                    ->formatStateUsing(fn ($state) => __('filament.'.$state)),


                Tables\Columns\TextColumn::make('created_at')->label(__('filament.created_at')),
                Tables\Columns\TextColumn::make('updated_at')->label(__('filament.updated_at')),
            ])
            ->filters([

                Tables\Filters\SelectFilter::make('task_id')
                    ->label(__('filament.task_name'))
                    ->options(
                        Task::with('ServiceName') // Eager load relationship
                        ->get()
                            ->pluck('ServiceName.name', 'id')
                    )
                    ->query(function (\Illuminate\Database\Eloquent\Builder $query, array $data): \Illuminate\Database\Eloquent\Builder {
                        return $query->when(
                            $data['value'] ?? null,
                            fn ($query, $value) => $query->where('task_id', $value)
                        );
                    })

            ])
            ->actions([
//                Tables\Actions\EditAction::make(),
                Action::make('approve')
                ->label(__('filament.approve'))
                    ->color('success')
                    ->icon('heroicon-o-check')
                    ->action(function ($record) {
                        $record->update(['status' => 'completed']);
                        $user_id = $record->user->id;
                        $earn_commission = optional(Setting::first())->earn_commission ?? 0;
                        $total_price=round($record->task->amount_per_person - (($earn_commission /100) * $record->task->amount_per_person),2);
                        $submission_counts = SubmissionTask::where('task_id', $record->task->id)->where('status', 'completed')->count();
                        $wallet = Wallet::firstOrCreate(
                            ['user_id' => $user_id],
                            ['amount' => 0]
                        );

                        $wallet->increment('amount', $total_price);

                        if ($submission_counts == $record->task->total_number) {
                            $record->task->update(['status' => 'completed']);
                        }
                        $transaction = WithdrawRequest::where('source_id',$record->task->id)->where('user_id',$record->user_id)->first();
                        $transaction->status='completed';
                        $transaction->save();



                    }),

                Action::make('reject') // Button for "Reject"
                ->label(__('filament.reject'))
                    ->color('danger') // Red color for "Reject"
                    ->icon('heroicon-o-x-mark')
                    ->action(function ($record) {
                        $record->update(['status' => 'canceled']);
                        $user_id=$record->user->id;
                        $transaction = WithdrawRequest::where('source_id',$record->task->id)->where('user_id',$record->user_id)->first();
                        $transaction->status='canceled';
                        $transaction->save();




                    }),
                Tables\Actions\ViewAction::make(),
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
            'index' => Pages\ListSubmittedTasks::route('/'),
//            'create' => Pages\CreateSubmittedTask::route('/create'),
//            'edit' => Pages\EditSubmittedTask::route('/{record}/edit'),
            'view' => Pages\ViewSubmittedTask::route('/{record}')
        ];
    }
}
