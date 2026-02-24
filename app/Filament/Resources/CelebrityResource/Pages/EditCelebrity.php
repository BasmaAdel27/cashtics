<?php

namespace App\Filament\Resources\CelebrityResource\Pages;

use App\Filament\Resources\CelebrityResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditCelebrity extends EditRecord
{
    protected static string $resource = CelebrityResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }


    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['type'] = 'celebrity';
        $data['is_popular'] = true;
        // Get wallet input correct value
        $walletAmount = $data['wallet_amount'] ?? 0;

        // Update wallet table
        $this->record->wallet()->updateOrCreate([], [
            'amount' => $walletAmount,
        ]);

        // Remove column from users table
        unset($data['wallet_amount']);

        return $data;
    }
}
