<?php

namespace App\Filament\Resources\SubmissionSpecialOrderResource\Pages;

use App\Filament\Resources\SubmissionSpecialOrderResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListSubmissionSpecialOrders extends ListRecords
{
    protected static string $resource = SubmissionSpecialOrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
//            Actions\CreateAction::make(),
        ];
    }
}
