<?php

namespace Database\Seeders;

use App\Models\Question;
use Illuminate\Database\Seeder;

class QuestionSeeder extends Seeder
{
    /**
     * Seed the starter number-series questions; safe to run more than once.
     */
    public function run(): void
    {
        foreach ($this->numberSeries() as [$body, $options, $answer, $explanation]) {
            Question::updateOrCreate(
                ['test' => 'deret-angka', 'body' => $body],
                [
                    'options' => array_combine(Question::OPTION_KEYS, $options),
                    'answer' => $answer,
                    'explanation' => $explanation,
                    'is_active' => true,
                ],
            );
        }
    }

    /**
     * @return list<array{0: string, 1: list<string>, 2: string, 3: string}>
     */
    private function numberSeries(): array
    {
        return [
            ['3, 7, 11, 15, 19, …', ['21', '22', '23', '25', '27'], 'C', 'Setiap suku bertambah 4: 19 + 4 = 23.'],
            ['2, 6, 18, 54, …', ['108', '162', '164', '216', '270'], 'B', 'Setiap suku dikali 3: 54 × 3 = 162.'],
            ['1, 4, 9, 16, 25, …', ['30', '32', '35', '36', '49'], 'D', 'Ini bilangan kuadrat berurutan: 1², 2², 3², 4², 5². Berikutnya 6² = 36.'],
            ['5, 8, 12, 17, 23, …', ['30', '31', '32', '34', '35'], 'A', 'Selisihnya naik satu per langkah: +3, +4, +5, +6, lalu +7. 23 + 7 = 30.'],
            ['100, 95, 85, 70, 50, …', ['20', '25', '30', '35', '40'], 'B', 'Pengurangnya naik 5 per langkah: −5, −10, −15, −20, lalu −25. 50 − 25 = 25.'],
            ['2, 3, 5, 8, 13, 21, …', ['29', '31', '34', '36', '42'], 'C', 'Setiap suku adalah jumlah dua suku sebelumnya: 13 + 21 = 34.'],
            ['10, 13, 9, 12, 8, 11, …', ['7', '9', '10', '14', '15'], 'A', 'Polanya bergantian +3 lalu −4. Langkah berikutnya −4: 11 − 4 = 7.'],
            ['1, 20, 3, 18, 5, 16, 7, …', ['8', '9', '11', '13', '14'], 'E', 'Ada dua deret yang berselang-seling: 1, 3, 5, 7 (naik 2) dan 20, 18, 16 (turun 2). Suku berikutnya milik deret kedua: 16 − 2 = 14.'],
            ['3, 6, 12, 24, 48, …', ['72', '84', '90', '96', '100'], 'D', 'Setiap suku dikali 2: 48 × 2 = 96.'],
            ['2, 5, 11, 23, 47, …', ['70', '95', '96', '99', '141'], 'B', 'Setiap suku dikali 2 lalu ditambah 1: 47 × 2 + 1 = 95.'],
            ['1, 8, 27, 64, …', ['81', '96', '100', '121', '125'], 'E', 'Ini bilangan pangkat tiga berurutan: 1³, 2³, 3³, 4³. Berikutnya 5³ = 125.'],
            ['6, 11, 21, 41, 81, …', ['161', '162', '163', '165', '171'], 'A', 'Setiap suku dikali 2 lalu dikurangi 1: 81 × 2 − 1 = 161.'],
            ['81, 27, 9, 3, …', ['0', '1', '2', '3', '6'], 'B', 'Setiap suku dibagi 3: 3 ÷ 3 = 1.'],
            ['7, 10, 16, 25, 37, …', ['46', '49', '50', '52', '55'], 'D', 'Selisihnya kelipatan 3 yang terus naik: +3, +6, +9, +12, lalu +15. 37 + 15 = 52.'],
            ['2, 4, 3, 6, 5, 10, 9, …', ['8', '11', '16', '17', '18'], 'E', 'Polanya bergantian ×2 lalu −1. Langkah berikutnya ×2: 9 × 2 = 18.'],
        ];
    }
}
