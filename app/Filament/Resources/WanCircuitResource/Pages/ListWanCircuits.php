<?php

namespace App\Filament\Resources\WanCircuitResource\Pages;

use App\Filament\Resources\WanCircuitResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListWanCircuits extends ListRecords
{
    protected static string $resource = WanCircuitResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
