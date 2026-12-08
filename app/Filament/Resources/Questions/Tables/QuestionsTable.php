<?php

namespace App\Filament\Resources\Questions\Tables;

use App\Models\Question;
use App\Support\TestCatalog;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;

class QuestionsTable
{
    public static function configure(Table $table): Table
    {
        // Every multiple-choice test, so rows left over from a test that is now generated keep their name.
        $testOptions = TestCatalog::all()->where('format', TestCatalog::FORMAT_MULTIPLE_CHOICE)->pluck('name', 'slug')->all();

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
                Action::make('preview')
                    ->label('Pratinjau')
                    ->icon(Heroicon::OutlinedEye)
                    ->color('gray')
                    // The explanation is not in the table, so previewing needs View, not just ViewAny.
                    ->authorize('view')
                    ->modalHeading('Pratinjau soal')
                    ->modalDescription(fn (Question $record): string => $testOptions[$record->test] ?? $record->test)
                    ->modalContent(fn (Question $record): View => view('filament.questions.preview', ['question' => $record]))
                    ->modalWidth(Width::TwoExtraLarge)
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup'),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
