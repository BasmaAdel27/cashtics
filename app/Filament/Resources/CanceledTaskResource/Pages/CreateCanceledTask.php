<?php

namespace App\Filament\Resources\CanceledTaskResource\Pages;

use App\Filament\Resources\CanceledTaskResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreateCanceledTask extends CreateRecord
{
    protected static string $resource = CanceledTaskResource::class;
}
