<?php

namespace App\Filament\Resources;

use App\Filament\Resources\NetworkDeviceResource\Pages;
use App\Filament\Resources\NetworkDeviceResource\RelationManagers;
use App\Models\NetworkDevice;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class NetworkDeviceResource extends Resource
{
    protected static ?string $model = NetworkDevice::class;

    protected static ?string $navigationIcon = 'heroicon-o-server';

    protected static ?string $navigationLabel = 'Network Devices';

    protected static ?string $navigationGroup = 'Inventory';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Device Information')
                    ->schema([
                        Forms\Components\Select::make('device_type')
                            ->options([
                                'switch' => 'Switch',
                                'router' => 'Router',
                                'firewall' => 'Firewall',
                                'blade' => 'Blade Server',
                                'wireless_controller' => 'Wireless Controller',
                                'access_point' => 'Access Point',
                                'ise_node' => 'ISE Node',
                            ])
                            ->required()
                            ->default('switch'),
                        Forms\Components\Select::make('manufacturer')
                            ->options([
                                'cisco' => 'Cisco',
                                'juniper' => 'Juniper',
                                'palo_alto' => 'Palo Alto',
                                'arista' => 'Arista',
                                'hp' => 'HP',
                                'dell' => 'Dell',
                            ])
                            ->required()
                            ->default('cisco'),
                        Forms\Components\TextInput::make('model')
                            ->required()
                            ->placeholder('e.g., Catalyst 9300'),
                        Forms\Components\Select::make('status')
                            ->options([
                                'active' => 'Active',
                                'maintenance' => 'Maintenance',
                                'decommissioned' => 'Decommissioned',
                                'failed' => 'Failed',
                            ])
                            ->required()
                            ->default('active'),
                    ])->columns(2),

                Forms\Components\Section::make('Network Configuration')
                    ->schema([
                        Forms\Components\TextInput::make('hostname')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->placeholder('e.g., sw-cisco-1'),
                        Forms\Components\TextInput::make('ip_address')
                            ->ip()
                            ->placeholder('e.g., 10.0.1.1'),
                        Forms\Components\TextInput::make('location')
                            ->placeholder('e.g., Data-Center-1'),
                        Forms\Components\TextInput::make('firmware_version')
                            ->placeholder('e.g., 17.3.4'),
                    ])->columns(2),

                Forms\Components\Section::make('Hardware Details')
                    ->schema([
                        Forms\Components\TextInput::make('serial_number')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->placeholder('e.g., FCW1234A0BL'),
                        Forms\Components\DatePicker::make('purchase_date')
                            ->native(false),
                        Forms\Components\DatePicker::make('warranty_expiration')
                            ->native(false),
                    ])->columns(3),

                Forms\Components\Section::make('Additional Metadata')
                    ->schema([
                        Forms\Components\KeyValue::make('metadata')
                            ->default([]),
                    ])->collapsible(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('hostname')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                Tables\Columns\BadgeColumn::make('device_type')
                    ->formatStateUsing(fn ($state) => ucwords(str_replace('_', ' ', $state)))
                    ->colors([
                        'primary' => 'switch',
                        'success' => 'router',
                        'danger' => 'firewall',
                        'warning' => 'blade',
                        'info' => ['wireless_controller', 'access_point'],
                        'secondary' => 'ise_node',
                    ]),
                Tables\Columns\BadgeColumn::make('manufacturer')
                    ->formatStateUsing(fn ($state) => ucwords(str_replace('_', ' ', $state)))
                    ->colors([
                        'primary' => 'cisco',
                        'success' => 'juniper',
                        'warning' => 'palo_alto',
                        'secondary' => ['arista', 'hp', 'dell'],
                    ]),
                Tables\Columns\TextColumn::make('model')
                    ->searchable()
                    ->limit(30),
                Tables\Columns\TextColumn::make('ip_address')
                    ->searchable()
                    ->copyable(),
                Tables\Columns\TextColumn::make('location')
                    ->searchable()
                    ->toggleable(),
                Tables\Columns\BadgeColumn::make('status')
                    ->colors([
                        'success' => 'active',
                        'warning' => 'maintenance',
                        'danger' => 'failed',
                        'secondary' => 'decommissioned',
                    ]),
                Tables\Columns\TextColumn::make('firmware_version')
                    ->searchable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('serial_number')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('purchase_date')
                    ->date('M j, Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('warranty_expiration')
                    ->date('M j, Y')
                    ->sortable()
                    ->toggleable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('device_type')
                    ->options([
                        'switch' => 'Switch',
                        'router' => 'Router',
                        'firewall' => 'Firewall',
                        'blade' => 'Blade Server',
                        'wireless_controller' => 'Wireless Controller',
                        'access_point' => 'Access Point',
                        'ise_node' => 'ISE Node',
                    ])
                    ->multiple(),
                Tables\Filters\SelectFilter::make('manufacturer')
                    ->options([
                        'cisco' => 'Cisco',
                        'juniper' => 'Juniper',
                        'palo_alto' => 'Palo Alto',
                        'arista' => 'Arista',
                        'hp' => 'HP',
                        'dell' => 'Dell',
                    ])
                    ->multiple(),
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'active' => 'Active',
                        'maintenance' => 'Maintenance',
                        'decommissioned' => 'Decommissioned',
                        'failed' => 'Failed',
                    ])
                    ->multiple(),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('hostname');
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListNetworkDevices::route('/'),
            'create' => Pages\CreateNetworkDevice::route('/create'),
            'edit' => Pages\EditNetworkDevice::route('/{record}/edit'),
        ];
    }
}
