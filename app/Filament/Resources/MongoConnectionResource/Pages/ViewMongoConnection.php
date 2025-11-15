<?php

namespace App\Filament\Resources\MongoConnectionResource\Pages;

use App\Filament\Resources\MongoConnectionResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewMongoConnection extends ViewRecord
{
    protected static string $resource = MongoConnectionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
            Actions\DeleteAction::make(),
        ];
    }
}
