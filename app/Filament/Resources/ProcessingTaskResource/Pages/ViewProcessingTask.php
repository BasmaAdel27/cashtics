<?php

namespace App\Filament\Resources\ProcessingTaskResource\Pages;

use App\Filament\Resources\ProcessingTaskResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewProcessingTask extends ViewRecord
{
    protected static string $resource = ProcessingTaskResource::class;

    protected function getHeaderActions(): array
    {
        return [
//            Actions\EditAction::make(),
        ];
    }
}
