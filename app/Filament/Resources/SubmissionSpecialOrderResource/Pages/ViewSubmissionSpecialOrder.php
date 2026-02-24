<?php

namespace App\Filament\Resources\SubmissionSpecialOrderResource\Pages;

use App\Filament\Resources\SubmissionSpecialOrderResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewSubmissionSpecialOrder extends ViewRecord
{
    protected static string $resource = SubmissionSpecialOrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
//            Actions\EditAction::make(),
        ];
    }
}
