<?php

namespace App\Filament\Resources\CelebrityResource\Pages;

use App\Filament\Resources\CelebrityResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreateCelebrity extends CreateRecord
{
    protected static string $resource = CelebrityResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['type'] = 'celebrity';
        $data['is_popular'] = true;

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
