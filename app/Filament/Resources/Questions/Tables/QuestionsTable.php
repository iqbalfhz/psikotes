<?php

namespace App\Filament\Resources\Questions\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class QuestionsTable
{
    public static function configure(Table $table): Table
    {
        // Every multiple-choice test, so rows left over from a test that is now generated keep their name.
        $testOptions = collect(config('psikotes.tests'))->where('format', 'pilihan-ganda')->pluck('name', 'slug')->all();

        return $table
            ->columns([
                TextColumn::make('test')
                    ->label('Tes')
                    ->formatStateUsing(fn (string $state): string => $testOptions[$state] ?? $state)
                    ->sortable(),
                TextColumn::make('body')
                    ->label('Soal')
                    ->limit(60)
                    ->searchable(),
                TextColumn::make('answer')
                    ->label('Kunci')
                    ->badge(),
                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),
                TextColumn::make('updated_at')
                    ->label('Diperbarui')
                    ->since()
                    ->dateTimeTooltip()
                    ->sortable(),
            ])
            ->defaultSort('updated_at', 'desc')
            ->filters([
                SelectFilter::make('test')
                    ->label('Tes')
                    ->options($testOptions),
                TernaryFilter::make('is_active')
                    ->label('Aktif'),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
