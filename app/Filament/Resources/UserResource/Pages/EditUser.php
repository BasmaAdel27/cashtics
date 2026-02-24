<?php

namespace App\Filament\Resources\UserResource\Pages;

use App\Filament\Resources\UserResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['type'] = 'user';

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
