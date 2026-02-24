<?php

namespace App\Filament\Resources\ServiceNameResource\Pages;

use App\Filament\Resources\ServiceNameResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListServiceNames extends ListRecords
{
    protected static string $resource = ServiceNameResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
