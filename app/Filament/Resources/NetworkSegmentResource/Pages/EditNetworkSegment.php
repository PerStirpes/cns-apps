<?php

namespace App\Filament\Resources\NetworkSegmentResource\Pages;

use App\Filament\Resources\NetworkSegmentResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditNetworkSegment extends EditRecord
{
    protected static string $resource = NetworkSegmentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make(),
        ];
    }
}
