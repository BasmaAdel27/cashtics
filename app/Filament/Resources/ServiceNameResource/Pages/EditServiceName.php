<?php

namespace App\Filament\Resources\ServiceNameResource\Pages;

use App\Filament\Resources\ServiceNameResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditServiceName extends EditRecord
{
    protected static string $resource = ServiceNameResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
