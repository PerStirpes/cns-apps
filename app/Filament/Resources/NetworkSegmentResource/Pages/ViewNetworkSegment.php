<?php

namespace App\Filament\Resources\NetworkSegmentResource\Pages;

use App\Filament\Resources\NetworkSegmentResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewNetworkSegment extends ViewRecord
{
    protected static string $resource = NetworkSegmentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
            Actions\DeleteAction::make(),
        ];
    }
}
