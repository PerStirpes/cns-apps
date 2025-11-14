<?php

namespace App\Filament\Resources\NetworkDeviceResource\Pages;

use App\Filament\Resources\NetworkDeviceResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditNetworkDevice extends EditRecord
{
    protected static string $resource = NetworkDeviceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
