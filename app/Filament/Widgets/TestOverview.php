<?php

namespace App\Filament\Widgets;

use App\Http\Controllers\TestController;
use App\Models\Question;
use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class TestOverview extends TableWidget
{
    use HasWidgetShield;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Ringkasan tes')
            ->description('Keadaan setiap tes seperti yang dilihat pengunjung.')
            ->records(fn (): array => $this->tests())
            ->paginated(false)
            ->columns([
                TextColumn::make('name')
                    ->label('Tes'),
                TextColumn::make('source')
                    ->label('Sumber soal')
                    ->visibleFrom('md'),
                TextColumn::make('availability')
                    ->label('Di situs')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Terbuka' => 'primary',
                        'Soal kurang' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('questions')
                    ->label('Soal aktif')
                    ->visibleFrom('md'),
                TextColumn::make('choices')
                    ->label('Pilihan')
                    ->visibleFrom('md'),
            ]);
    }

    /**
     * One row per test in config/psikotes.php, keyed by slug.
     *
     * @return array<string, array{name: string, source: string, availability: string, questions: string, choices: string}>
     */
    private function tests(): array
    {
        return collect(config('psikotes.tests'))
            ->mapWithKeys(function (array $test): array {
                $isBank = $test['format'] === 'pilihan-ganda' && ! isset($test['generator']);
                $lengths = $test['format'] === 'pilihan-ganda' ? TestController::offeredLengths($test) : ($test['lengths'] ?? []);

                $choices = match ($test['format']) {
                    'koran' => implode(', ', array_column($test['modes'], 'columns')).' lajur',
                    'pelat-warna' => implode(', ', array_column($test['modes'], 'plates')).' pelat',
                    default => $lengths === [] ? '–' : implode(', ', array_keys($lengths)).' soal',
                };

                $availability = match (true) {
                    $test['status'] !== 'tersedia' => 'Belum dibuka',
                    $isBank && $lengths === [] => 'Soal kurang',
                    default => 'Terbuka',
                };

                $questions = $isBank
                    ? Question::forTest($test['slug'])->active()->count().' aktif dari '.Question::forTest($test['slug'])->count()
                    : '–';

                return [$test['slug'] => [
                    'name' => $test['name'],
                    'source' => $isBank ? 'Bank soal' : 'Dibuat kode',
                    'availability' => $availability,
                    'questions' => $questions,
                    'choices' => $choices,
                ]];
            })
            ->all();
    }
}
