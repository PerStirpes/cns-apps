<?php

namespace App\Filament\Resources\LoadBalancerResource\Pages;

use App\Filament\Resources\LoadBalancerResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListLoadBalancers extends ListRecords
{
    protected static string $resource = LoadBalancerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
