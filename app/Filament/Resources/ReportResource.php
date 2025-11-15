<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ReportResource\Pages;
use App\Models\Report;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ReportResource extends Resource
{
    protected static ?string $model = Report::class;

    protected static ?string $navigationIcon = 'heroicon-o-document-chart-bar';

    protected static ?string $navigationLabel = 'Reports';

    protected static ?string $navigationGroup = 'Reports';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Report Information')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->required()
                            ->maxLength(255)
                            ->placeholder('e.g., Monthly Network Inventory'),
                        Forms\Components\Textarea::make('description')
                            ->rows(3)
                            ->placeholder('Describe what this report shows')
                            ->columnSpanFull(),
                        Forms\Components\Select::make('type')
                            ->options([
                                'network_device' => 'Network Device Report',
                                'job' => 'Data Toolbox Job Report',
                                'custom' => 'Custom Report',
                                'system' => 'System Report',
                            ])
                            ->required()
                            ->default('custom')
                            ->reactive(),
                        Forms\Components\Select::make('category')
                            ->options([
                                'inventory' => 'Inventory',
                                'performance' => 'Performance',
                                'compliance' => 'Compliance',
                                'utilization' => 'Utilization',
                                'capacity' => 'Capacity Planning',
                                'troubleshooting' => 'Troubleshooting',
                            ])
                            ->placeholder('Select a category'),
                    ])->columns(2),

                Forms\Components\Section::make('Query Configuration')
                    ->description('Define the data source and query for this report')
                    ->schema([
                        Forms\Components\Textarea::make('query')
                            ->label('SQL or MongoDB Query')
                            ->rows(6)
                            ->placeholder('SELECT * FROM network_devices WHERE status = :status')
                            ->helperText('Use :parameter_name for parameterized queries')
                            ->columnSpanFull(),
                        Forms\Components\KeyValue::make('parameters')
                            ->keyLabel('Parameter Name')
                            ->valueLabel('Default Value')
                            ->helperText('Define query parameters (e.g., status => active)')
                            ->columnSpanFull(),
                    ]),

                Forms\Components\Section::make('Display Configuration')
                    ->schema([
                        Forms\Components\Repeater::make('columns')
                            ->schema([
                                Forms\Components\TextInput::make('name')
                                    ->required()
                                    ->placeholder('Column name'),
                                Forms\Components\TextInput::make('label')
                                    ->required()
                                    ->placeholder('Display label'),
                                Forms\Components\Select::make('type')
                                    ->options([
                                        'text' => 'Text',
                                        'number' => 'Number',
                                        'date' => 'Date',
                                        'datetime' => 'Date & Time',
                                        'boolean' => 'Yes/No',
                                        'badge' => 'Badge',
                                    ])
                                    ->default('text'),
                                Forms\Components\Toggle::make('sortable')
                                    ->default(true),
                                Forms\Components\Toggle::make('searchable')
                                    ->default(false),
                            ])
                            ->columns(5)
                            ->defaultItems(0)
                            ->addActionLabel('Add Column')
                            ->columnSpanFull(),
                    ]),

                Forms\Components\Section::make('Filters & Sorting')
                    ->schema([
                        Forms\Components\KeyValue::make('filters')
                            ->keyLabel('Filter Field')
                            ->valueLabel('Options (comma separated)')
                            ->helperText('Define available filters for users')
                            ->columnSpanFull(),
                        Forms\Components\TextInput::make('sort_by')
                            ->placeholder('Default column to sort by'),
                        Forms\Components\Select::make('sort_direction')
                            ->options([
                                'asc' => 'Ascending',
                                'desc' => 'Descending',
                            ])
                            ->default('asc'),
                    ])->columns(2),

                Forms\Components\Section::make('Access & Metadata')
                    ->schema([
                        Forms\Components\Toggle::make('is_public')
                            ->label('Public Report')
                            ->helperText('Allow all users to view this report')
                            ->default(false),
                        Forms\Components\TextInput::make('created_by')
                            ->placeholder('Creator username'),
                        Forms\Components\KeyValue::make('metadata')
                            ->keyLabel('Key')
                            ->valueLabel('Value')
                            ->columnSpanFull(),
                    ])->columns(2),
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
                        'network_device' => 'Network Device',
                        'job' => 'Job Report',
                        'custom' => 'Custom',
                        'system' => 'System',
                        default => ucfirst($state),
                    })
                    ->colors([
                        'primary' => 'network_device',
                        'success' => 'job',
                        'warning' => 'custom',
                        'info' => 'system',
                    ]),
                Tables\Columns\BadgeColumn::make('category')
                    ->formatStateUsing(fn ($state) => $state ? ucfirst($state) : 'Uncategorized')
                    ->colors([
                        'primary' => 'inventory',
                        'success' => 'performance',
                        'warning' => 'compliance',
                        'info' => ['utilization', 'capacity'],
                        'danger' => 'troubleshooting',
                        'secondary' => null,
                    ])
                    ->toggleable(),
                Tables\Columns\TextColumn::make('description')
                    ->limit(50)
                    ->toggleable(),
                Tables\Columns\IconColumn::make('is_public')
                    ->label('Public')
                    ->boolean()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('created_by')
                    ->searchable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime('M j, Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('schedules_count')
                    ->counts('schedules')
                    ->label('Schedules')
                    ->badge()
                    ->color('info'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('type')
                    ->options([
                        'network_device' => 'Network Device',
                        'job' => 'Job Report',
                        'custom' => 'Custom',
                        'system' => 'System',
                    ])
                    ->multiple(),
                Tables\Filters\SelectFilter::make('category')
                    ->options([
                        'inventory' => 'Inventory',
                        'performance' => 'Performance',
                        'compliance' => 'Compliance',
                        'utilization' => 'Utilization',
                        'capacity' => 'Capacity Planning',
                        'troubleshooting' => 'Troubleshooting',
                    ])
                    ->multiple(),
                Tables\Filters\TernaryFilter::make('is_public')
                    ->label('Public Reports')
                    ->placeholder('All reports')
                    ->trueLabel('Public only')
                    ->falseLabel('Private only'),
            ])
            ->actions([
                Tables\Actions\Action::make('run')
                    ->icon('heroicon-o-play')
                    ->color('success')
                    ->url(fn (Report $record): string => route('filament.admin.resources.reports.run', ['record' => $record]))
                    ->openUrlInNewTab(),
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
            'index' => Pages\ListReports::route('/'),
            'create' => Pages\CreateReport::route('/create'),
            'view' => Pages\ViewReport::route('/{record}'),
            'edit' => Pages\EditReport::route('/{record}/edit'),
            'run' => Pages\RunReport::route('/{record}/run'),
        ];
    }
}
