<?php

namespace App\Filament\Resources\WithdrawMethodResource\Pages;

use App\Filament\Resources\WithdrawMethodResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewWithdrawMethod extends ViewRecord
{
    protected static string $resource = WithdrawMethodResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
        ];
    }
}
