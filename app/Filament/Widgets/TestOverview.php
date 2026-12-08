<?php

namespace App\Filament\Widgets;

use App\Http\Controllers\TestController;
use App\Models\Question;
use App\Support\TestCatalog;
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
        return TestCatalog::all()
            ->mapWithKeys(fn (array $test): array => [$test['slug'] => $this->row($test)])
            ->all();
    }

    /**
     * @param  array<string, mixed>  $test
     * @return array{name: string, source: string, availability: string, questions: string, choices: string}
     */
    private function row(array $test): array
    {
        $usesBank = TestCatalog::usesQuestionBank($test);
        $lengths = $test['format'] === TestCatalog::FORMAT_MULTIPLE_CHOICE ? TestController::offeredLengths($test) : ($test['lengths'] ?? []);

        return [
            'name' => $test['name'],
            'source' => $usesBank ? 'Bank soal' : 'Dibuat kode',
            'availability' => $this->availability($test, $usesBank, $lengths),
            'questions' => $usesBank ? $this->questionCounts($test['slug']) : '–',
            'choices' => $this->choices($test, $lengths),
        ];
    }

    /**
     * @param  array<string, mixed>  $test
     * @param  array<int, int>  $lengths
     */
    private function availability(array $test, bool $usesBank, array $lengths): string
    {
        return match (true) {
            $test['status'] !== TestCatalog::STATUS_AVAILABLE => 'Belum dibuka',
            $usesBank && $lengths === [] => 'Soal kurang',
            default => 'Terbuka',
        };
    }

    private function questionCounts(string $slug): string
    {
        return Question::forTest($slug)->active()->count().' aktif dari '.Question::forTest($slug)->count();
    }

    /**
     * @param  array<string, mixed>  $test
     * @param  array<int, int>  $lengths
     */
    private function choices(array $test, array $lengths): string
    {
        return match ($test['format']) {
            TestCatalog::FORMAT_KRAEPELIN => implode(', ', array_column($test['modes'], 'columns')).' lajur',
            TestCatalog::FORMAT_COLOR_PLATES => implode(', ', array_column($test['modes'], 'plates')).' pelat',
            default => $lengths === [] ? '–' : implode(', ', array_keys($lengths)).' soal',
        };
    }
}
