<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SpecialOrderResource\Pages;
use App\Filament\Resources\SpecialOrderResource\RelationManagers;
use App\Models\SpecialOrder;
use Carbon\Carbon;
use Filament\Forms;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class SpecialOrderResource extends Resource
{
    protected static ?string $model = SpecialOrder::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';
    public static function getNavigationGroup(): ?string
    {
        return __('filament.celebrities_services');
    }
    public static function getNavigationSort(): int
    {
        return 2;
    }
    public static function getModelLabel(): string
    {
        return __('filament.celebrity_specialOrder');
    }
    public static function getNavigationLabel(): string
    {
        return __('filament.Celebrity_specialOrders');
    }

    public static function getPluralModelLabel(): string
    {
        return __('filament.Celebrity_specialOrders');
    }
    public static function canViewAny(): bool
    {
        return auth()->user()?->can('special_orders-read');
    }

    public static function canView(Model $record): bool
    {
        return auth()->user()?->can('special_orders-read');
    }


    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make('service Details')
                    ->description(__('filament.service_details'))
                    ->schema([
                        TextInput::make('service_celebrity_username')
                            ->label(__('filament.username'))
                            ->disabled()
                            ->afterStateHydrated(function ($state, $record, $component) {
                                $component->state($record->service->celebrity->username ?? null);
                            }),
                        TextInput::make('service_social_name')
                            ->label(__('filament.platform'))
                            ->disabled()
                            ->afterStateHydrated(function ($state, $record, $component) {
                                $component->state($record->service->social->name ?? null);
                            }),
                        TextInput::make('service_serviceName_name')
                            ->label(__('filament.service_name'))
                            ->disabled()
                            ->afterStateHydrated(function ($state, $record, $component) {
                                $component->state($record->service->serviceName->name ?? null);
                            }),
                        TextInput::make('service_provider_account')
                            ->label(__('filament.provider_account'))
                            ->disabled()
                            ->afterStateHydrated(function ($state, $record, $component) {
                                $component->state($record->service->provider_account?? null);
                            }),
                        Textarea::make('service_details')
                            ->label(__('filament.service_details'))
                            ->afterStateHydrated(function ($state, $record, $component) {
                                $component->state($record->service->service_details?? null);
                            }),
                        TextInput::make('service_price')
                            ->label(__('filament.price'))
                            ->disabled()
                            ->afterStateHydrated(function ($state, $record, $component) {
                                $component->state($record->service->price?? null);
                            }),
                        TextInput::make('service_created_at')
                            ->label(__('filament.created_at'))
                            ->disabled()
                            ->afterStateHydrated(function ($state, $record, $component) {
                                if ($record?->service?->created_at) {
                                    $formatted = Carbon::parse($record->service->created_at)->format('Y-m-d H:i');
                                    $component->state($formatted);
                                }
                            }),


                    ]),
                Section::make('special order Details')
                    ->description(__('filament.specialOrder_details'))
                    ->schema([
                        TextInput::make('order_user_username')
                            ->label(__('filament.username'))
                            ->disabled()
                            ->afterStateHydrated(function ($state, $record, $component) {
                                $component->state($record->order->user->username ?? null);
                            }),
                        Textarea::make('details')
                            ->label(__('filament.details')),
                        TextInput::make('link')
                            ->label(__('filament.link'))
                            ->suffixIcon('heroicon-o-link')
                            ->disabled(),

                        Forms\Components\TextInput::make('question')
                            ->label(__('filament.question'))
                            ->visible(fn ($record) => $record->service->serviceName->type === 'video'),

                        Repeater::make('answers')
                            ->relationship()
                            ->label(__('filament.answers'))
                            ->reactive()
                            ->schema([
                                TextInput::make('answer')
                                    ->label(__('filament.answer'))
                                    ->helperText(fn ($get) => $get('correct') ? '✅'. __('filament.correct_answer') : '❌' . __('filament.wrong_answer'))
                                    ->reactive(),

                            ])
                            ->visible(fn ($record) => $record->service->serviceName->type === 'video')
                            ->columnSpanFull()
                            ->collapsible(),

                        TextInput::make('status')
                            ->label(__('filament.status'))
                            ->formatStateUsing(fn ($state) => __('filament.' . $state)),
                        TextInput::make('created_at')
                            ->label(__('filament.created_at'))
                            ->disabled()
                            ->afterStateHydrated(function ($state, $record, $component) {
                                if ($record?->created_at) {
                                    $formatted = Carbon::parse($record->created_at)->format('Y-m-d H:i');
                                    $component->state($formatted);
                                }
                            }),

                        TextInput::make('updated_at')
                            ->label(__('filament.updated_at'))
                            ->disabled()
                            ->afterStateHydrated(function ($state, $record, $component) {
                                if ($record?->updated_at) {
                                    $formatted = Carbon::parse($record->updated_at)->format('Y-m-d H:i');
                                    $component->state($formatted);
                                }
                            }),

                    ])
    ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')->label('#')->sortable(),
                Tables\Columns\TextColumn::make('order.user.username')->label(__('filament.username'))->searchable(),
                Tables\Columns\TextColumn::make('service.celebrity.username')->label(__('filament.celebrity_name'))->searchable(),
                Tables\Columns\TextColumn::make('service.serviceName.name')->label(__('filament.service_name'))->searchable(),
                Tables\Columns\TextColumn::make('status')
                    ->label(__('filament.status'))
                    ->searchable()
                    ->formatStateUsing(fn ($state) => __('filament.' . $state)),
                Tables\Columns\TextColumn::make('created_at')->label(__('filament.created_at')),
                Tables\Columns\TextColumn::make('updated_at')->label(__('filament.updated_at')),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label(__('filament.status'))
                    ->options([
                        'pending' => __('filament.pending'),
                        'in progress' => __('filament.in_progress'),
                        'canceled' => __('filament.canceled'),
                        'completed' => __('filament.completed'),
                    ])
                    ->attribute('status') // Ensure it's filtering by the 'status' column
            ])
            ->actions([
//                Tables\Actions\EditAction::make(),
            Tables\Actions\ViewAction::make()
                ->url(fn ($record) => SpecialOrderResource::getUrl('view', ['record' => $record])),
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
            'index' => Pages\ListSpecialOrders::route('/'),
            'view' => Pages\ViewSpecialOrder::route('/{record}'),
//            'create' => Pages\CreateSpecialOrder::route('/create'),
//            'edit' => Pages\EditSpecialOrder::route('/{record}/edit'),
        ];
    }
}
