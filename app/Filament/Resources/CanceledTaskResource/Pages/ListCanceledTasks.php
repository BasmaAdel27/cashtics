<?php

namespace App\Filament\Resources\CanceledTaskResource\Pages;

use App\Filament\Resources\CanceledTaskResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListCanceledTasks extends ListRecords
{
    protected static string $resource = CanceledTaskResource::class;

    protected function getHeaderActions(): array
    {
        return [
//            Actions\CreateAction::make(),
        ];
    }
}
