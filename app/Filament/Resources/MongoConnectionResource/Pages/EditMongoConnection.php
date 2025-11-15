<?php

namespace App\Filament\Resources\MongoConnectionResource\Pages;

use App\Filament\Resources\MongoConnectionResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditMongoConnection extends EditRecord
{
    protected static string $resource = MongoConnectionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make(),
        ];
    }
}
