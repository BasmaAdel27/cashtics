<?php

namespace App\Filament\Resources\SubmissionSpecialOrderCompletedResource\Pages;

use App\Filament\Resources\SubmissionSpecialOrderCompletedResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewSubmissionSpecialOrderCompleted extends ViewRecord
{
    protected static string $resource = SubmissionSpecialOrderCompletedResource::class;

    protected function getHeaderActions(): array
    {
        return [
//            Actions\EditAction::make(),
        ];
    }
}
