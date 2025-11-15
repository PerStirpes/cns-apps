<?php

namespace App\Filament\Resources;

use App\Filament\Resources\NetworkSegmentResource\Pages;
use App\Models\NetworkSegment;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class NetworkSegmentResource extends Resource
{
    protected static ?string $model = NetworkSegment::class;

    protected static ?string $navigationIcon = 'heroicon-o-square-3-stack-3d';

    protected static ?string $navigationLabel = 'Network Segments';

    protected static ?string $navigationGroup = 'Network Management';

    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Segment Information')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->required()
                            ->maxLength(255)
                            ->placeholder('e.g., Production VLAN 100'),
                        Forms\Components\Textarea::make('description')
                            ->rows(2)
                            ->placeholder('Describe this network segment')
                            ->columnSpanFull(),
                        Forms\Components\Select::make('type')
                            ->options([
                                'vlan' => 'VLAN',
                                'subnet' => 'Subnet',
                                'management' => 'Management Network',
                                'dmz' => 'DMZ',
                                'guest' => 'Guest Network',
                                'iot' => 'IoT Network',
                            ])
                            ->required()
                            ->default('vlan'),
                        Forms\Components\Select::make('status')
                            ->options([
                                'active' => 'Active',
                                'inactive' => 'Inactive',
                                'planned' => 'Planned',
                                'deprecated' => 'Deprecated',
                            ])
                            ->required()
                            ->default('active'),
                    ])->columns(2),

                Forms\Components\Section::make('Network Configuration')
                    ->schema([
                        Forms\Components\TextInput::make('vlan_id')
                            ->numeric()
                            ->minValue(1)
                            ->maxValue(4094)
                            ->placeholder('e.g., 100')
                            ->helperText('VLAN ID (1-4094)'),
                        Forms\Components\TextInput::make('subnet')
                            ->required()
                            ->placeholder('e.g., 10.0.1.0')
                            ->helperText('Network address'),
                        Forms\Components\TextInput::make('subnet_mask')
                            ->required()
                            ->placeholder('e.g., 255.255.255.0')
                            ->helperText('Subnet mask'),
                        Forms\Components\TextInput::make('gateway')
                            ->placeholder('e.g., 10.0.1.1')
                            ->helperText('Default gateway'),
                        Forms\Components\TagsInput::make('dns_servers')
                            ->placeholder('Add DNS servers')
                            ->helperText('DNS server IP addresses')
                            ->columnSpanFull(),
                        Forms\Components\TextInput::make('location')
                            ->maxLength(255)
                            ->placeholder('e.g., Data-Center-1'),
                    ])->columns(3),

                Forms\Components\Section::make('DHCP Configuration')
                    ->schema([
                        Forms\Components\Toggle::make('dhcp_enabled')
                            ->label('DHCP Enabled')
                            ->default(false)
                            ->reactive(),
                        Forms\Components\TextInput::make('dhcp_range_start')
                            ->placeholder('e.g., 10.0.1.10')
                            ->helperText('Start of DHCP range')
                            ->visible(fn ($get) => $get('dhcp_enabled')),
                        Forms\Components\TextInput::make('dhcp_range_end')
                            ->placeholder('e.g., 10.0.1.254')
                            ->helperText('End of DHCP range')
                            ->visible(fn ($get) => $get('dhcp_enabled')),
                    ])->columns(3),

                Forms\Components\Section::make('Additional Metadata')
                    ->schema([
                        Forms\Components\KeyValue::make('metadata')
                            ->keyLabel('Key')
                            ->valueLabel('Value'),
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
                Tables\Columns\BadgeColumn::make('type')
                    ->formatStateUsing(fn ($state) => strtoupper($state))
                    ->colors([
                        'primary' => 'vlan',
                        'success' => 'subnet',
                        'warning' => 'management',
                        'danger' => 'dmz',
                        'info' => 'guest',
                        'secondary' => 'iot',
                    ]),
                Tables\Columns\TextColumn::make('vlan_id')
                    ->label('VLAN')
                    ->sortable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('cidr')
                    ->label('Network (CIDR)')
                    ->getStateUsing(fn ($record) => $record->cidr)
                    ->copyable(),
                Tables\Columns\TextColumn::make('gateway')
                    ->searchable()
                    ->copyable()
                    ->toggleable(),
                Tables\Columns\IconColumn::make('dhcp_enabled')
                    ->label('DHCP')
                    ->boolean()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('location')
                    ->searchable()
                    ->toggleable(),
                Tables\Columns\BadgeColumn::make('status')
                    ->colors([
                        'success' => 'active',
                        'secondary' => 'inactive',
                        'warning' => 'planned',
                        'danger' => 'deprecated',
                    ]),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('type')
                    ->options([
                        'vlan' => 'VLAN',
                        'subnet' => 'Subnet',
                        'management' => 'Management',
                        'dmz' => 'DMZ',
                        'guest' => 'Guest',
                        'iot' => 'IoT',
                    ])
                    ->multiple(),
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'active' => 'Active',
                        'inactive' => 'Inactive',
                        'planned' => 'Planned',
                        'deprecated' => 'Deprecated',
                    ])
                    ->multiple(),
                Tables\Filters\TernaryFilter::make('dhcp_enabled')
                    ->label('DHCP Enabled')
                    ->placeholder('All segments')
                    ->trueLabel('DHCP enabled')
                    ->falseLabel('DHCP disabled'),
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
            'index' => Pages\ListNetworkSegments::route('/'),
            'create' => Pages\CreateNetworkSegment::route('/create'),
            'view' => Pages\ViewNetworkSegment::route('/{record}'),
            'edit' => Pages\EditNetworkSegment::route('/{record}/edit'),
        ];
    }
}
