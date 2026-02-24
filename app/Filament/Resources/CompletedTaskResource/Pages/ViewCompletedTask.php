<?php

namespace App\Filament\Resources\CompletedTaskResource\Pages;

use App\Filament\Resources\CompletedTaskResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewCompletedTask extends ViewRecord
{
    protected static string $resource = CompletedTaskResource::class;

    protected function getHeaderActions(): array
    {
        return [
//            Actions\EditAction::make(),
        ];
    }
}
