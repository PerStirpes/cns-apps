<?php

namespace App\Filament\Resources\DataToolboxJobResource\Pages;

use App\Filament\Resources\DataToolboxJobResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListDataToolboxJobs extends ListRecords
{
    protected static string $resource = DataToolboxJobResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
