<?php

namespace App\Filament\Resources\SubmissionSpecialOrderCanceledResource\Pages;

use App\Filament\Resources\SubmissionSpecialOrderCanceledResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditSubmissionSpecialOrderCanceled extends EditRecord
{
    protected static string $resource = SubmissionSpecialOrderCanceledResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
