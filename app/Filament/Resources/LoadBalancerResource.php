<?php

namespace App\Filament\Resources;

use App\Filament\Resources\LoadBalancerResource\Pages;
use App\Models\LoadBalancer;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class LoadBalancerResource extends Resource
{
    protected static ?string $model = LoadBalancer::class;

    protected static ?string $navigationIcon = 'heroicon-o-scale';

    protected static ?string $navigationLabel = 'Load Balancers';

    protected static ?string $navigationGroup = 'Network Management';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Tabs::make('LoadBalancer')
                    ->tabs([
                        Forms\Components\Tabs\Tab::make('Basic Information')
                            ->icon('heroicon-o-information-circle')
                            ->schema([
                                Forms\Components\Section::make('Load Balancer Details')
                                    ->schema([
                                        Forms\Components\TextInput::make('name')
                                            ->required()
                                            ->maxLength(255)
                                            ->placeholder('e.g., LB-Production-01'),
                                        Forms\Components\Select::make('type')
                                            ->options([
                                                'f5' => 'F5 BIG-IP',
                                                'citrix_adc' => 'Citrix ADC (NetScaler)',
                                                'nginx' => 'NGINX',
                                                'haproxy' => 'HAProxy',
                                                'aws_elb' => 'AWS ELB/ALB',
                                                'azure_lb' => 'Azure Load Balancer',
                                                'other' => 'Other',
                                            ])
                                            ->required()
                                            ->default('f5'),
                                        Forms\Components\TextInput::make('manufacturer')
                                            ->maxLength(255)
                                            ->placeholder('e.g., F5 Networks'),
                                        Forms\Components\Select::make('status')
                                            ->options([
                                                'active' => 'Active',
                                                'maintenance' => 'Maintenance',
                                                'failed' => 'Failed',
                                                'decommissioned' => 'Decommissioned',
                                            ])
                                            ->required()
                                            ->default('active'),
                                    ])->columns(2),

                                Forms\Components\Section::make('Network Configuration')
                                    ->schema([
                                        Forms\Components\TextInput::make('hostname')
                                            ->required()
                                            ->unique(ignoreRecord: true)
                                            ->maxLength(255)
                                            ->placeholder('e.g., lb-prod-01.example.com'),
                                        Forms\Components\TextInput::make('ip_address')
                                            ->ip()
                                            ->placeholder('e.g., 10.0.1.100'),
                                        Forms\Components\TextInput::make('location')
                                            ->maxLength(255)
                                            ->placeholder('e.g., Data-Center-1'),
                                        Forms\Components\TextInput::make('firmware_version')
                                            ->maxLength(255)
                                            ->placeholder('e.g., 16.1.3'),
                                        Forms\Components\DatePicker::make('license_expiration')
                                            ->native(false),
                                    ])->columns(2),
                            ]),

                        Forms\Components\Tabs\Tab::make('Virtual Servers')
                            ->icon('heroicon-o-server')
                            ->schema([
                                Forms\Components\Section::make('Virtual Server Configurations')
                                    ->description('Define virtual servers (VIPs) that receive client traffic')
                                    ->schema([
                                        Forms\Components\Repeater::make('virtual_servers')
                                            ->schema([
                                                Forms\Components\TextInput::make('name')
                                                    ->required()
                                                    ->placeholder('e.g., web-vip-443'),
                                                Forms\Components\TextInput::make('ip_address')
                                                    ->required()
                                                    ->ip()
                                                    ->placeholder('e.g., 203.0.113.10'),
                                                Forms\Components\TextInput::make('port')
                                                    ->required()
                                                    ->numeric()
                                                    ->default(443)
                                                    ->placeholder('e.g., 443'),
                                                Forms\Components\Select::make('protocol')
                                                    ->options([
                                                        'http' => 'HTTP',
                                                        'https' => 'HTTPS',
                                                        'tcp' => 'TCP',
                                                        'udp' => 'UDP',
                                                    ])
                                                    ->required()
                                                    ->default('https'),
                                                Forms\Components\TextInput::make('pool')
                                                    ->placeholder('e.g., web-pool-01'),
                                                Forms\Components\Toggle::make('enabled')
                                                    ->default(true),
                                                Forms\Components\Textarea::make('notes')
                                                    ->rows(2)
                                                    ->columnSpanFull(),
                                            ])
                                            ->columns(3)
                                            ->defaultItems(0)
                                            ->collapsible()
                                            ->itemLabel(fn (array $state): ?string => $state['name'] ?? null)
                                            ->addActionLabel('Add Virtual Server'),
                                    ]),
                            ]),

                        Forms\Components\Tabs\Tab::make('Pools')
                            ->icon('heroicon-o-rectangle-group')
                            ->schema([
                                Forms\Components\Section::make('Backend Pool Configurations')
                                    ->description('Define backend server pools that handle the actual traffic')
                                    ->schema([
                                        Forms\Components\Repeater::make('pools')
                                            ->schema([
                                                Forms\Components\TextInput::make('name')
                                                    ->required()
                                                    ->placeholder('e.g., web-pool-01'),
                                                Forms\Components\Select::make('load_balancing_method')
                                                    ->options([
                                                        'round_robin' => 'Round Robin',
                                                        'least_connections' => 'Least Connections',
                                                        'least_response_time' => 'Least Response Time',
                                                        'ip_hash' => 'IP Hash',
                                                        'weighted_round_robin' => 'Weighted Round Robin',
                                                    ])
                                                    ->default('round_robin'),
                                                Forms\Components\Repeater::make('members')
                                                    ->schema([
                                                        Forms\Components\TextInput::make('ip_address')
                                                            ->required()
                                                            ->ip()
                                                            ->placeholder('e.g., 10.0.2.10'),
                                                        Forms\Components\TextInput::make('port')
                                                            ->required()
                                                            ->numeric()
                                                            ->default(80),
                                                        Forms\Components\TextInput::make('weight')
                                                            ->numeric()
                                                            ->default(1),
                                                        Forms\Components\Toggle::make('enabled')
                                                            ->default(true),
                                                    ])
                                                    ->columns(4)
                                                    ->defaultItems(0)
                                                    ->addActionLabel('Add Pool Member')
                                                    ->columnSpanFull(),
                                                Forms\Components\Textarea::make('notes')
                                                    ->rows(2)
                                                    ->columnSpanFull(),
                                            ])
                                            ->columns(2)
                                            ->defaultItems(0)
                                            ->collapsible()
                                            ->itemLabel(fn (array $state): ?string => $state['name'] ?? null)
                                            ->addActionLabel('Add Pool'),
                                    ]),
                            ]),

                        Forms\Components\Tabs\Tab::make('Health Monitors')
                            ->icon('heroicon-o-heart')
                            ->schema([
                                Forms\Components\Section::make('Health Check Configurations')
                                    ->description('Configure health checks to monitor backend server availability')
                                    ->schema([
                                        Forms\Components\Repeater::make('health_monitors')
                                            ->schema([
                                                Forms\Components\TextInput::make('name')
                                                    ->required()
                                                    ->placeholder('e.g., http-health-check'),
                                                Forms\Components\Select::make('type')
                                                    ->options([
                                                        'http' => 'HTTP',
                                                        'https' => 'HTTPS',
                                                        'tcp' => 'TCP',
                                                        'icmp' => 'ICMP (Ping)',
                                                    ])
                                                    ->required()
                                                    ->default('http'),
                                                Forms\Components\TextInput::make('interval')
                                                    ->numeric()
                                                    ->suffix('seconds')
                                                    ->default(30)
                                                    ->helperText('How often to check'),
                                                Forms\Components\TextInput::make('timeout')
                                                    ->numeric()
                                                    ->suffix('seconds')
                                                    ->default(5)
                                                    ->helperText('Timeout for each check'),
                                                Forms\Components\TextInput::make('retries')
                                                    ->numeric()
                                                    ->default(3)
                                                    ->helperText('Retries before marking as down'),
                                                Forms\Components\TextInput::make('send_string')
                                                    ->placeholder('e.g., GET /health HTTP/1.1')
                                                    ->helperText('Request to send (for HTTP/HTTPS)'),
                                                Forms\Components\TextInput::make('receive_string')
                                                    ->placeholder('e.g., 200 OK')
                                                    ->helperText('Expected response'),
                                                Forms\Components\Textarea::make('notes')
                                                    ->rows(2)
                                                    ->columnSpanFull(),
                                            ])
                                            ->columns(3)
                                            ->defaultItems(0)
                                            ->collapsible()
                                            ->itemLabel(fn (array $state): ?string => $state['name'] ?? null)
                                            ->addActionLabel('Add Health Monitor'),
                                    ]),
                            ]),

                        Forms\Components\Tabs\Tab::make('Configuration')
                            ->icon('heroicon-o-cog-6-tooth')
                            ->schema([
                                Forms\Components\Section::make('Additional Configuration')
                                    ->schema([
                                        Forms\Components\KeyValue::make('config')
                                            ->keyLabel('Configuration Key')
                                            ->valueLabel('Value')
                                            ->helperText('Additional configuration parameters'),
                                    ]),

                                Forms\Components\Section::make('Metadata')
                                    ->schema([
                                        Forms\Components\KeyValue::make('metadata')
                                            ->keyLabel('Key')
                                            ->valueLabel('Value')
                                            ->helperText('Custom metadata fields'),
                                    ]),
                            ]),
                    ])
                    ->columnSpanFull(),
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
                    ->formatStateUsing(fn ($state) => match($state) {
                        'f5' => 'F5 BIG-IP',
                        'citrix_adc' => 'Citrix ADC',
                        'nginx' => 'NGINX',
                        'haproxy' => 'HAProxy',
                        'aws_elb' => 'AWS ELB',
                        'azure_lb' => 'Azure LB',
                        default => ucfirst($state),
                    })
                    ->colors([
                        'primary' => 'f5',
                        'success' => 'nginx',
                        'warning' => ['citrix_adc', 'haproxy'],
                        'info' => ['aws_elb', 'azure_lb'],
                    ]),
                Tables\Columns\TextColumn::make('hostname')
                    ->searchable()
                    ->copyable(),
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
                Tables\Columns\TextColumn::make('virtual_servers_count')
                    ->label('Virtual Servers')
                    ->getStateUsing(fn ($record) => is_array($record->virtual_servers) ? count($record->virtual_servers) : 0)
                    ->badge()
                    ->color('info'),
                Tables\Columns\TextColumn::make('pools_count')
                    ->label('Pools')
                    ->getStateUsing(fn ($record) => is_array($record->pools) ? count($record->pools) : 0)
                    ->badge()
                    ->color('success'),
                Tables\Columns\TextColumn::make('license_expiration')
                    ->date('M j, Y')
                    ->sortable()
                    ->toggleable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('type')
                    ->options([
                        'f5' => 'F5 BIG-IP',
                        'citrix_adc' => 'Citrix ADC',
                        'nginx' => 'NGINX',
                        'haproxy' => 'HAProxy',
                        'aws_elb' => 'AWS ELB',
                        'azure_lb' => 'Azure LB',
                    ])
                    ->multiple(),
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'active' => 'Active',
                        'maintenance' => 'Maintenance',
                        'failed' => 'Failed',
                        'decommissioned' => 'Decommissioned',
                    ])
                    ->multiple(),
                Tables\Filters\SelectFilter::make('location')
                    ->options(function () {
                        return LoadBalancer::query()
                            ->whereNotNull('location')
                            ->distinct()
                            ->pluck('location', 'location')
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
            'index' => Pages\ListLoadBalancers::route('/'),
            'create' => Pages\CreateLoadBalancer::route('/create'),
            'view' => Pages\ViewLoadBalancer::route('/{record}'),
            'edit' => Pages\EditLoadBalancer::route('/{record}/edit'),
        ];
    }
}
