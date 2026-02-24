<?php

namespace App\Filament\Resources\CompletedTaskResource\Pages;

use App\Filament\Resources\CompletedTaskResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListCompletedTasks extends ListRecords
{
    protected static string $resource = CompletedTaskResource::class;

    protected function getHeaderActions(): array
    {
        return [
//            Actions\CreateAction::make(),
        ];
    }
}
