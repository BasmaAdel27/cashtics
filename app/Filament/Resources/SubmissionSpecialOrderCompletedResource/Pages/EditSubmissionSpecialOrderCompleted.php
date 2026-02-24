<?php

namespace App\Filament\Resources\SubmissionSpecialOrderCompletedResource\Pages;

use App\Filament\Resources\SubmissionSpecialOrderCompletedResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditSubmissionSpecialOrderCompleted extends EditRecord
{
    protected static string $resource = SubmissionSpecialOrderCompletedResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
