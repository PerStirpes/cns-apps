<?php

namespace App\Filament\Resources\NetworkDeviceResource\Pages;

use App\Filament\Resources\NetworkDeviceResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListNetworkDevices extends ListRecords
{
    protected static string $resource = NetworkDeviceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
