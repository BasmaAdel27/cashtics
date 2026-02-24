<?php

namespace App\Filament\Resources\UserResource\Pages;

use App\Filament\Resources\UserResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    protected ?float $walletAmount = null; // temporary storage

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Force user type
        $data['type'] = 'user';

        // Read wallet before dehydration (not in $data anymore)
        $this->walletAmount = $this->form->getState()['wallet_amount'] ?? 0;

        // Remove fake field (not exist in users table)
        unset($data['wallet_amount']);

        return $data;
    }

    protected function afterCreate(): void
    {
        // Create wallet record for the user
        $this->record->wallet()->create([
            'amount' => $this->walletAmount ?? 0,
        ]);
    }
}
