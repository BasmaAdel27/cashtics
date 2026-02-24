<?php

namespace App\Filament\Resources\SubmissionSpecialOrderCanceledResource\Pages;

use App\Filament\Resources\SubmissionSpecialOrderCanceledResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewSubmissionSpecialOrderCanceled extends ViewRecord
{
    protected static string $resource = SubmissionSpecialOrderCanceledResource::class;

    protected function getHeaderActions(): array
    {
        return [
//            Actions\EditAction::make(),
        ];
    }
}
