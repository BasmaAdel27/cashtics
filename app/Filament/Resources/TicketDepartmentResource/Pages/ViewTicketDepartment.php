<?php

namespace App\Filament\Resources\TicketDepartmentResource\Pages;

use App\Filament\Resources\TicketDepartmentResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewTicketDepartment extends ViewRecord
{
    protected static string $resource = TicketDepartmentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
        ];
    }
}
