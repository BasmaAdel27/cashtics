<?php

namespace App\Filament\Resources\SubmittedTaskCanceledResource\Pages;

use App\Filament\Resources\SubmittedTaskCanceledResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListSubmittedTaskCanceleds extends ListRecords
{
    protected static string $resource = SubmittedTaskCanceledResource::class;

    protected function getHeaderActions(): array
    {
        return [
//            Actions\CreateAction::make(),
        ];
    }
}
