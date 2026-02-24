<?php

namespace App\Filament\Resources\CanceledTaskResource\Pages;

use App\Filament\Resources\CanceledTaskResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditCanceledTask extends EditRecord
{
    protected static string $resource = CanceledTaskResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
