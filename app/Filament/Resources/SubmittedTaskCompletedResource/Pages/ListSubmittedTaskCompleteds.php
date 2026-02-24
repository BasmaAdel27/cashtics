<?php

namespace App\Filament\Resources\SubmittedTaskCompletedResource\Pages;

use App\Filament\Resources\SubmittedTaskCompletedResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListSubmittedTaskCompleteds extends ListRecords
{
    protected static string $resource = SubmittedTaskCompletedResource::class;

    protected function getHeaderActions(): array
    {
        return [
//            Actions\CreateAction::make(),
        ];
    }
}
