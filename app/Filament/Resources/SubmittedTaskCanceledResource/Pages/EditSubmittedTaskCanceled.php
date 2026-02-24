<?php

namespace App\Filament\Resources\SubmittedTaskCanceledResource\Pages;

use App\Filament\Resources\SubmittedTaskCanceledResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditSubmittedTaskCanceled extends EditRecord
{
    protected static string $resource = SubmittedTaskCanceledResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
