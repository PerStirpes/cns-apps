<?php

namespace App\Filament\Resources;

use App\Filament\Resources\WanCircuitResource\Pages;
use App\Models\WanCircuit;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class WanCircuitResource extends Resource
{
    protected static ?string $model = WanCircuit::class;

    protected static ?string $navigationIcon = 'heroicon-o-globe-americas';

    protected static ?string $navigationLabel = 'WAN Circuits';

    protected static ?string $navigationGroup = 'Network Management';

    protected static ?int $navigationSort = 3;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Circuit Information')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->required()
                            ->maxLength(255)
                            ->placeholder('e.g., NYC-LAX MPLS Circuit'),
                        Forms\Components\Textarea::make('description')
                            ->rows(2)
                            ->placeholder('Describe this WAN circuit')
                            ->columnSpanFull(),
                        Forms\Components\TextInput::make('circuit_id')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(255)
                            ->placeholder('e.g., CIRC-001234'),
                        Forms\Components\Select::make('status')
                            ->options([
                                'active' => 'Active',
                                'inactive' => 'Inactive',
                                'pending' => 'Pending',
                                'decommissioned' => 'Decommissioned',
                            ])
                            ->required()
                            ->default('active'),
                    ])->columns(2),

                Forms\Components\Section::make('Circuit Details')
                    ->schema([
                        Forms\Components\Select::make('type')
                            ->options([
                                'mpls' => 'MPLS',
                                'internet' => 'Internet',
                                'p2p' => 'Point-to-Point',
                                'vpn' => 'VPN',
                                'dark_fiber' => 'Dark Fiber',
                                'ethernet' => 'Ethernet',
                            ])
                            ->required()
                            ->default('internet'),
                        Forms\Components\TextInput::make('provider')
                            ->required()
                            ->maxLength(255)
                            ->placeholder('e.g., Verizon, AT&T'),
                        Forms\Components\TextInput::make('bandwidth_mbps')
                            ->required()
                            ->numeric()
                            ->suffix('Mbps')
                            ->placeholder('e.g., 1000'),
                        Forms\Components\TextInput::make('sla_percentage')
                            ->numeric()
                            ->suffix('%')
                            ->step(0.01)
                            ->placeholder('e.g., 99.99')
                            ->helperText('Service Level Agreement uptime percentage'),
                    ])->columns(2),

                Forms\Components\Section::make('Locations')
                    ->schema([
                        Forms\Components\TextInput::make('location_a')
                            ->required()
                            ->label('Location A (Origin)')
                            ->maxLength(255)
                            ->placeholder('e.g., New York Data Center'),
                        Forms\Components\TextInput::make('location_z')
                            ->required()
                            ->label('Location Z (Destination)')
                            ->maxLength(255)
                            ->placeholder('e.g., Los Angeles Data Center'),
                    ])->columns(2),

                Forms\Components\Section::make('Network Configuration')
                    ->schema([
                        Forms\Components\TextInput::make('ipv4_network')
                            ->label('IPv4 Network')
                            ->placeholder('e.g., 192.168.1.0/30')
                            ->helperText('CIDR notation'),
                        Forms\Components\TextInput::make('ipv6_network')
                            ->label('IPv6 Network')
                            ->placeholder('e.g., 2001:db8::/64')
                            ->helperText('CIDR notation'),
                        Forms\Components\TextInput::make('vlan_id')
                            ->label('VLAN ID')
                            ->numeric()
                            ->minValue(1)
                            ->maxValue(4094)
                            ->placeholder('e.g., 100'),
                    ])->columns(3),

                Forms\Components\Section::make('Contract & Billing')
                    ->schema([
                        Forms\Components\TextInput::make('monthly_cost')
                            ->numeric()
                            ->prefix('$')
                            ->step(0.01)
                            ->placeholder('e.g., 5000.00'),
                        Forms\Components\Select::make('currency')
                            ->options([
                                'USD' => 'USD',
                                'EUR' => 'EUR',
                                'GBP' => 'GBP',
                                'JPY' => 'JPY',
                            ])
                            ->default('USD'),
                        Forms\Components\DatePicker::make('contract_start_date')
                            ->native(false),
                        Forms\Components\DatePicker::make('contract_end_date')
                            ->native(false)
                            ->after('contract_start_date'),
                    ])->columns(2),

                Forms\Components\Section::make('Contact Information')
                    ->schema([
                        Forms\Components\KeyValue::make('contact_info')
                            ->keyLabel('Contact Type')
                            ->valueLabel('Details')
                            ->helperText('Provider contact information (e.g., Support Phone, NOC Email)')
                            ->columnSpanFull(),
                    ])
                    ->collapsible()
                    ->collapsed(),

                Forms\Components\Section::make('Additional Metadata')
                    ->schema([
                        Forms\Components\KeyValue::make('metadata')
                            ->keyLabel('Key')
                            ->valueLabel('Value')
                            ->columnSpanFull(),
                    ])
                    ->collapsible()
                    ->collapsed(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                Tables\Columns\TextColumn::make('circuit_id')
                    ->searchable()
                    ->copyable(),
                Tables\Columns\BadgeColumn::make('type')
                    ->formatStateUsing(fn ($state) => strtoupper($state))
                    ->colors([
                        'primary' => 'mpls',
                        'success' => 'internet',
                        'warning' => 'p2p',
                        'info' => 'vpn',
                        'secondary' => ['dark_fiber', 'ethernet'],
                    ]),
                Tables\Columns\TextColumn::make('provider')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('bandwidth_mbps')
                    ->label('Bandwidth')
                    ->suffix(' Mbps')
                    ->sortable(),
                Tables\Columns\TextColumn::make('location_a')
                    ->label('Location A')
                    ->limit(20)
                    ->toggleable(),
                Tables\Columns\TextColumn::make('location_z')
                    ->label('Location Z')
                    ->limit(20)
                    ->toggleable(),
                Tables\Columns\TextColumn::make('monthly_cost')
                    ->label('Monthly Cost')
                    ->money('usd')
                    ->sortable()
                    ->toggleable(),
                Tables\Columns\BadgeColumn::make('status')
                    ->colors([
                        'success' => 'active',
                        'secondary' => 'inactive',
                        'warning' => 'pending',
                        'danger' => 'decommissioned',
                    ]),
                Tables\Columns\TextColumn::make('contract_end_date')
                    ->label('Contract Ends')
                    ->date('M j, Y')
                    ->sortable()
                    ->color(fn ($record) => $record->isExpiringSoon(90) ? 'warning' : null)
                    ->weight(fn ($record) => $record->isExpiringSoon(90) ? 'bold' : null)
                    ->toggleable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('type')
                    ->options([
                        'mpls' => 'MPLS',
                        'internet' => 'Internet',
                        'p2p' => 'Point-to-Point',
                        'vpn' => 'VPN',
                        'dark_fiber' => 'Dark Fiber',
                        'ethernet' => 'Ethernet',
                    ])
                    ->multiple(),
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'active' => 'Active',
                        'inactive' => 'Inactive',
                        'pending' => 'Pending',
                        'decommissioned' => 'Decommissioned',
                    ])
                    ->multiple(),
                Tables\Filters\SelectFilter::make('provider')
                    ->options(function () {
                        return WanCircuit::query()
                            ->distinct()
                            ->pluck('provider', 'provider')
                            ->toArray();
                    }),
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
            ->defaultSort('name');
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
            'index' => Pages\ListWanCircuits::route('/'),
            'create' => Pages\CreateWanCircuit::route('/create'),
            'view' => Pages\ViewWanCircuit::route('/{record}'),
            'edit' => Pages\EditWanCircuit::route('/{record}/edit'),
        ];
    }
}
