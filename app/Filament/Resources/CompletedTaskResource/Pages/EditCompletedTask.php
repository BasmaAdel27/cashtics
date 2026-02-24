<?php

namespace App\Filament\Resources\CompletedTaskResource\Pages;

use App\Filament\Resources\CompletedTaskResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditCompletedTask extends EditRecord
{
    protected static string $resource = CompletedTaskResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
