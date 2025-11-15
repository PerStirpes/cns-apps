<?php

namespace App\Filament\Resources\NetworkSegmentResource\Pages;

use App\Filament\Resources\NetworkSegmentResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListNetworkSegments extends ListRecords
{
    protected static string $resource = NetworkSegmentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
