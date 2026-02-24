<?php

namespace App\Filament\Resources\CompletedTaskResource\Pages;

use App\Filament\Resources\CompletedTaskResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreateCompletedTask extends CreateRecord
{
    protected static string $resource = CompletedTaskResource::class;
}
