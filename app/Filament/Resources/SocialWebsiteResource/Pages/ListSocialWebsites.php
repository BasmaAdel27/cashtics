<?php

namespace App\Filament\Resources\SocialWebsiteResource\Pages;

use App\Filament\Resources\SocialWebsiteResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListSocialWebsites extends ListRecords
{
    protected static string $resource = SocialWebsiteResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
