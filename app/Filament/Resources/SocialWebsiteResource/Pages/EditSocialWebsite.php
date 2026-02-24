<?php

namespace App\Filament\Resources\SocialWebsiteResource\Pages;

use App\Filament\Resources\SocialWebsiteResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditSocialWebsite extends EditRecord
{
    protected static string $resource = SocialWebsiteResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
