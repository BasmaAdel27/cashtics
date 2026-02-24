<?php

namespace App\Filament\Resources;

use App\Filament\Resources\FlagResource\Pages;
use App\Filament\Resources\FlagResource\RelationManagers;
use App\Mail\UserStatusChanged;
use App\Models\Flag;
use Carbon\Carbon;
use Filament\Forms;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Actions\Action;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\HtmlString;

class FlagResource extends Resource
{
    protected static ?string $model = Flag::class;

    protected static ?string $navigationIcon = 'heroicon-o-flag';
    public static function getModelLabel(): string
    {
        return __('filament.flag');
    }
    public static function getNavigationLabel(): string
    {
        return __('filament.flags');
    }

    public static function getPluralModelLabel(): string
    {
        return __('filament.flags');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')->label('#')->sortable(),
                Tables\Columns\TextColumn::make('user.username')->label(__('filament.username'))->searchable(),
                Tables\Columns\TextColumn::make('submissionTask.task.serviceName.name')
                    ->label(__('filament.service_name'))
                    ->formatStateUsing(fn ($state, $record) => __('filament.' . ($record->submissionTask->task->serviceName->name ?? '')))
                    ->searchable(),
                Tables\Columns\TextColumn::make('flag_number')->label(__('filament.flag_number')),
                Tables\Columns\BadgeColumn::make('blocked_type')
                    ->label(__('filament.blocked_type'))
                    ->getStateUsing(function ($record) {
                        $user = $record->user;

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

        Tables\Columns\TextColumn::make('created_at')->label(__('filament.created_at')),
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\Action::make('viewTask')
                        ->label(__('filament.task_details'))
                        ->icon('heroicon-o-eye')
                        ->color('primary')
                        ->url(fn (Flag $record): string => FlagResource::getUrl('viewTask', ['record' => $record->id])),
                    Tables\Actions\Action::make('toggleBlock')
                    ->label(fn($record) => $record->user->is_blocked ? __('filament.unblock_user') : __('filament.block_user'))
                    ->color(fn($record) => $record->user->is_blocked ? 'success' : 'danger')
                    ->icon(fn($record) => $record->user->is_blocked ? 'heroicon-o-lock-open' : 'heroicon-o-hand-raised')
                    ->form(function ($record) {
                        if ($record->user->is_blocked) {
                            // 🔓 If user is already blocked, no form needed
                            return [];
                        }

                        // 🔒 If user is not blocked yet, show block form
                        return [
                            Forms\Components\Select::make('blocked_type')
                                ->label(__('filament.blocked_type'))
                                ->options([
                                    'temporary' => __('filament.temporary'),
                                    'permanent' => __('filament.permanent'),
                                ])
                                ->required()
                                ->reactive(),

                            Forms\Components\TextInput::make('blocked_days')
                                ->label(__('filament.blocked_days'))
                                ->numeric()
                                ->visible(fn($get) => $get('blocked_type') === 'temporary')
                                ->minValue(1)
                                ->maxValue(365)
                                ->suffix(__('filament.days')),
                        ];
                    })
                    ->action(function (array $data, $record): void {
                        $user = $record->user;
                        if ($user->is_blocked) {
                            // ✅ Unblock user
                            $user->update([
                                'is_blocked' => false,
                                'blocked_until' => null,
                                'blocked_days' => null,
                            ]);
                        } else {
                            // 🚫 Block user - revoke all tokens to force logout
                            $user->tokens()->delete();

                            if ($data['blocked_type'] === 'permanent') {
                                $user->update([
                                    'is_blocked' => true,
                                    'blocked_type'=>$data['blocked_type'],
                                    'blocked_until' => null,
                                    'blocked_days' => null,
                                ]);

                            } else {
                                $user->update([
                                    'is_blocked' => true,
                                    'blocked_type'=>$data['blocked_type'],
                                    'blocked_days' => $data['blocked_days'],
                                    'blocked_until' => now()->addDays((int) $data['blocked_days']),
                                ]);
                            }
                        }
                        $status=$record->user->is_blocked;
                        Mail::to($user->email)->send(new UserStatusChanged($user, $status));

                    })
                    ->modalHeading(fn($record) => $record->user->is_blocked ? __('filament.unblock_user') : __('filament.block_user'))
                    ->modalButton(fn($record) => $record->user->is_blocked ? __('filament.unblock') : __('filament.confirm'))
                    ->requiresConfirmation(),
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
            'index' => Pages\ListFlags::route('/'),
            'viewTask' => Pages\ViewTaskDetails::route('/{record}/view-task'),
        ];
    }
}
