<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SubmissionSpecialOrderCanceledResource\Pages;
use App\Filament\Resources\SubmissionSpecialOrderCanceledResource\RelationManagers;
use App\Models\SubmissionSpecialOrder;
use App\Models\SubmissionSpecialOrderCanceled;
use Filament\Forms;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\HtmlString;

class SubmissionSpecialOrderCanceledResource extends Resource
{
    protected static ?string $model = SubmissionSpecialOrder::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('status', '=', 'canceled')->with(['specialOrder', 'specialOrder.service.serviceName',
            'specialOrder.service.social', 'specialOrder.order.user', 'specialOrder.answers',
            'user.socialLinks', 'media', 'correctAnswer']);
    }

    public static function getNavigationGroup(): ?string
    {
        return __('filament.submission_specialOrder');
    }

    public static function getNavigationSort(): int
    {
        return 3;
    }

    public static function getModelLabel(): string
    {
        return __('filament.submission_specialOrder_canceled');
    }

    public static function getNavigationLabel(): string
    {
        return __('filament.Submission_SpecialOrders_Canceled');
    }

    public static function getPluralModelLabel(): string
    {
        return __('filament.Submission_SpecialOrders_Canceled');
    }
//    public static function canViewAny(): bool
//    {
//        return auth()->user()?->can('submission_special_orders-read');
//    }
//
//    public static function canView(Model $record): bool
//    {
//        return auth()->user()?->can('submission_special_orders-read');
//    }
//
//    public static function canCreate(): bool
//    {
//        return auth()->user()?->can('submission_special_orders-create');
//    }
//
//    public static function canDelete(Model $record): bool
//    {
//        return auth()->user()?->can('submission_special_orders-delete');
//    }
//
//    public static function canUpdate(Model $record): bool
//    {
//        return auth()->user()?->can('submission_special_orders-update');
//    }
    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make(__('filament.specialOrder_details'))
                    ->description(__('filament.specialOrder_details'))
                    ->schema([
                        TextInput::make('specialOrder_order_user_username')
                            ->label(__('filament.username'))
                            ->disabled()
                            ->afterStateHydrated(function ($state, $record, $component) {
                                $component->state(optional($record->specialOrder->order->user)->username);
                            }),
                        TextInput::make('specialOrder_service_social_name')
                            ->label(__('filament.platform'))
                            ->disabled()
                            ->afterStateHydrated(function ($state, $record, $component) {
                                $component->state(optional($record->specialOrder->service->social)->name);
                            }),

                        TextInput::make('specialOrder_service_serviceName_name')
                            ->label(__('filament.service_name'))
                            ->disabled()
                            ->afterStateHydrated(function ($state, $record, $component) {
                                $component->state(optional($record->specialOrder->service->serviceName)->name);
                            }),

                        Textarea::make('specialOrder.details')
                            ->label(__('filament.details'))
                            ->afterStateHydrated(function ($state, $record, $component) {
                                $component->state(optional($record->specialOrder)->details);
                            }),


                        Forms\Components\Placeholder::make('specialOrderLink')
                            ->label(__('filament.link'))
                            ->content(function ($record) {
                                $link = optional($record->specialOrder)->link;

                                return $link
                                    ? new HtmlString('<a href="' . e($link) . '" target="_blank" class="text-primary-500 underline">🔗 ' . e($link) . '</a>')
                                    : '-';
                            }),


                        Forms\Components\TextInput::make('specialOrder.question')
                            ->label(__('filament.question'))
                            ->visible(fn($record) => optional($record->specialOrder?->service?->serviceName)->type === 'video'
                            ),


                        TextInput::make('specialOrder.created_at')
                            ->label(__('filament.created_at'))
                            ->disabled()
                            ->afterStateHydrated(function ($state, $record, $component) {
                                if ($record?->specialOrder?->created_at) {
                                    $formatted = \Carbon\Carbon::parse($record->specialOrder->created_at)->format('Y-m-d H:i');
                                    $component->state($formatted);
                                }
                            }),

                        TextInput::make('specialOrder.updated_at')
                            ->label(__('filament.updated_at'))
                            ->disabled()
                            ->afterStateHydrated(function ($state, $record, $component) {
                                if ($record?->specialOrder?->updated_at) {
                                    $formatted = \Carbon\Carbon::parse($record->specialOrder->updated_at)->format('Y-m-d H:i');
                                    $component->state($formatted);
                                }
                            }),
                    ]),

                Section::make(__('filament.SubmissionSpecialOrder_details'))
                    ->description(__('filament.SubmissionSpecialOrder_details'))
                    ->schema([
                        TextInput::make('user_username')
                            ->label(__('filament.username'))
                            ->disabled()
                            ->afterStateHydrated(function ($state, $record, $component) {
                                $component->state(optional($record->user)->username);
                            }),

                        TextInput::make('user_country_name')
                            ->label(__('filament.country'))
                            ->disabled()
                            ->afterStateHydrated(function ($state, $record, $component) {
                                $component->state(optional($record->user?->country)->name);
                            }),

                        Forms\Components\SpatieMediaLibraryFileUpload::make('submittedSpecialOrder_img')
                            ->label(__('filament.image'))
                            ->collection('submittedSpecialOrder_img')
                            ->downloadable()
                            ->previewable()
                            ->visible(fn($record) => optional($record->specialOrder?->service?->serviceName)->type === 'other'
                            ),


                        Forms\Components\TextInput::make('specialOrder.question')
                            ->label(__('filament.question'))
                            ->afterStateHydrated(function ($state, $record, $component) {
                                $component->state(optional($record->specialOrder)->question);
                            })
                            ->visible(fn($record) => optional($record->specialOrder?->service?->serviceName)->type === 'video'
                            ),

                        Forms\Components\TextInput::make('answer_id')
                            ->label(__('filament.answer'))
                            ->afterStateHydrated(function ($state, $record, $component) {
                                $component->state($record->orderAnswer?->answer);
                            })
                            ->visible(fn ($record) =>
                                optional($record->specialOrder->service->serviceName)->type === 'video'
                            ),

                        Forms\Components\TextInput::make('correct_answer')
                            ->label(__('filament.the_correct_answer'))
                            ->afterStateHydrated(function ($state, $record, $component) {
                                $component->state($record->correctAnswer?->answer);
                            })
                            ->visible(fn ($record) =>
                                optional($record->specialOrder->service->serviceName)->type === 'video'
                            ),
                        TextInput::make('status')
                            ->label(__('filament.status'))
                            ->formatStateUsing(fn($state) => __('filament.' . $state)),

                        Forms\Components\Placeholder::make('flag')
                            ->label(__('filament.flag'))
                            ->content(fn($record) => $record->flag ? '🚩' : '❌'
                            )->extraAttributes(['class' => 'text-lg']) // Optional
                            ->visible(fn($record) => isset($record->flag)),

                        Textarea::make('reason_flag')
                            ->label(__('filament.reason_flag'))
                            ->disabled()
                            ->visible(fn($record) => $record->flag === 1),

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
                Tables\Columns\TextColumn::make('specialOrder.service.serviceName.name')
                    ->label(__('filament.service_name'))
                    ->sortable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('user.country.name')
                    ->label(__('filament.country'))
                    ->sortable()
                    ->searchable(),

                Tables\Columns\TextColumn::make('user.socialLinks')
                    ->label(__('filament.provider_account'))
                    ->formatStateUsing(function ($state, $record) {
                        $user = $record->user;

                        $socialName = null;

                        if ($record->specialOrder && $record->specialOrder->service->social) {
                            $socialName = ucfirst(json_decode($record->specialOrder->service->social->getRawOriginal('name'), true)['en'] ?? '');
                        }

                        return optional($user->socialLinks)->firstWhere('social_name', $socialName)?->social_link ?? '-';
                    }),


                Tables\Columns\ImageColumn::make('image')
                    ->label(__('filament.image'))
                    ->getStateUsing(function ($record) {
                        return $record->hasMedia('submittedSpecialOrder_img')
                            ? $record->getFirstMediaUrl('submittedSpecialOrder_img')
                            : '-';
                    })
                    ->url(function ($record) {
                        return $record->hasMedia('submittedSpecialOrder_img')
                            ? $record->getFirstMediaUrl('submittedSpecialOrder_img')
                            : asset('storage/default.png');
                        }, shouldOpenInNewTab: true),


                Tables\Columns\TextColumn::make('orderAnswer.answer')
                    ->label(__('filament.answer'))
                    ->getStateUsing(function ($record) {
                        return optional($record->orderAnswer)?->answer ?? 'No answer';
                    }),

                Tables\Columns\TextColumn::make('correct_Answer')
                    ->label(__('filament.the_correct_answer'))
                    ->getStateUsing(function ($record) {
                        return optional($record->correctAnswer)?->answer ?? 'No answer';
                    }),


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
                    ->formatStateUsing(fn($state) => __('filament.' . $state)),


                Tables\Columns\TextColumn::make('created_at')->label(__('filament.created_at')),
                Tables\Columns\TextColumn::make('updated_at')->label(__('filament.updated_at')),
            ])->query(
                SubmissionSpecialOrder::query()->where('status', '=', 'canceled')->with([
                    'specialOrder.service.serviceName',
                    'media',
                    'user',
                ])
            )
            ->filters([
                //
            ])
            ->actions([
//                Tables\Actions\EditAction::make(),


                Tables\Actions\ViewAction::make()
                    ->url(fn ($record) => SubmissionSpecialOrderCanceledResource::getUrl('view', ['record' => $record])),

            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
//                    Tables\Actions\DeleteBulkAction::make(),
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
            'index' => Pages\ListSubmissionSpecialOrderCanceleds::route('/'),
            'view' => Pages\ViewSubmissionSpecialOrderCanceled::route('/{record}'),
//            'create' => Pages\CreateSubmissionSpecialOrderCanceled::route('/create'),
//            'edit' => Pages\EditSubmissionSpecialOrderCanceled::route('/{record}/edit'),
        ];
    }
}
