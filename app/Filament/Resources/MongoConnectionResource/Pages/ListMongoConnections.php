<?php

namespace App\Filament\Resources\MongoConnectionResource\Pages;

use App\Filament\Resources\MongoConnectionResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListMongoConnections extends ListRecords
{
    protected static string $resource = MongoConnectionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
