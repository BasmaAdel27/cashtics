<?php

namespace App\Filament\Resources\SubmittedTaskResource\Pages;

use App\Filament\Resources\SubmittedTaskResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditSubmittedTask extends EditRecord
{
    protected static string $resource = SubmittedTaskResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
