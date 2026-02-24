<?php

namespace App\Filament\Resources\SubmittedTaskResource\Pages;

use App\Filament\Resources\SubmittedTaskResource;
use App\Models\Wallet;
use Filament\Actions;
use Filament\Resources\Pages\view;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Support\Facades\DB;

class ViewSubmittedTask extends ViewRecord
{
    protected static string $resource = SubmittedTaskResource::class;

    public function getHeaderActions(): array
    {
        return [
            Actions\Action::make('approve')
                ->label(__('filament.approve'))
                ->color('success')
                ->icon('heroicon-o-check')
                ->requiresConfirmation()
                ->action(function ($livewire) {
                    $record = $livewire->record;

                    $record->update(['status' => 'completed']);

                    Wallet::updateOrCreate(
                        ['user_id' => $record->user_id],
                        ['amount' => DB::raw("amount + {$record->task->amount_per_person}")]
                    );

                    $transaction = $record->task?->withdrawRequests()->first();
                    if ($transaction) {
                        $transaction->update(['status' => 'completed']);
                    }
                    return redirect(SubmittedTaskResource::getUrl());
                }),

            Actions\Action::make('reject')
                ->label(__('filament.reject'))
                ->color('danger')
                ->icon('heroicon-o-x-mark')
                ->requiresConfirmation()
                ->action(function ($livewire) {
                    $record = $livewire->record;

                    $record->update(['status' => 'canceled']);

                    $transaction = $record->task?->withdrawRequests()->first();
                    if ($transaction) {
                        $transaction->update(['status' => 'canceled']);
                    }
                    return redirect(SubmittedTaskResource::getUrl());
                })
        ];
    }
}
