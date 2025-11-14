<?php

namespace App\Filament\Resources\DataToolboxJobResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class SnapshotsRelationManager extends RelationManager
{
    protected static string $relationship = 'snapshots';

    protected static ?string $title = 'Snapshot History';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Placeholder::make('executed_at')
                    ->label('Executed At')
                    ->content(fn ($record) => $record->executed_at->format('M j, Y g:i A')),
                Forms\Components\Placeholder::make('row_count')
                    ->label('Row Count')
                    ->content(fn ($record) => number_format($record->row_count)),
                Forms\Components\Placeholder::make('execution_time_ms')
                    ->label('Execution Time')
                    ->content(fn ($record) => number_format($record->execution_time_ms) . ' ms'),
                Forms\Components\Placeholder::make('status')
                    ->label('Status')
                    ->content(fn ($record) => ucfirst($record->status)),
                Forms\Components\Textarea::make('error_message')
                    ->label('Error Message')
                    ->visible(fn ($record) => !empty($record->error_message))
                    ->disabled(),
                Forms\Components\Textarea::make('data')
                    ->label('Data Preview (JSON)')
                    ->formatStateUsing(fn ($state) => json_encode($state, JSON_PRETTY_PRINT))
                    ->rows(15)
                    ->disabled(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('executed_at')
            ->columns([
                Tables\Columns\TextColumn::make('executed_at')
                    ->label('Executed At')
                    ->dateTime('M j, g:i A')
                    ->sortable()
                    ->since(),
                Tables\Columns\BadgeColumn::make('status')
                    ->colors([
                        'danger' => 'failed',
                        'success' => 'success',
                    ]),
                Tables\Columns\TextColumn::make('row_count')
                    ->label('Rows')
                    ->formatStateUsing(fn ($state) => number_format($state))
                    ->sortable(),
                Tables\Columns\TextColumn::make('execution_time_ms')
                    ->label('Execution Time')
                    ->formatStateUsing(fn ($state) => number_format($state) . ' ms')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'success' => 'Success',
                        'failed' => 'Failed',
                    ]),
            ])
            ->headerActions([
                // Snapshots are created by jobs, not manually
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('executed_at', 'desc')
            ->poll('30s'); // Auto-refresh every 30 seconds
    }
}
