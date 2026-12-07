<?php

namespace Database\Seeders;

use App\Models\Question;
use Illuminate\Database\Seeder;

class QuestionSeeder extends Seeder
{
    /**
     * Seed the starter questions of every multiple-choice test; safe to run more than once.
     */
    public function run(): void
    {
        $questionSets = [
            'deret-angka' => $this->numberSeries(),
            'penalaran-verbal' => $this->verbalReasoning(),
            'hitung-cepat' => $this->quickArithmetic(),
        ];

        foreach ($questionSets as $test => $questions) {
            foreach ($questions as [$body, $options, $answer, $explanation]) {
                Question::updateOrCreate(
                    ['test' => $test, 'body' => $body],
                    [
                        'options' => array_combine(Question::OPTION_KEYS, $options),
                        'answer' => $answer,
                        'explanation' => $explanation,
                        'is_active' => true,
                    ],
                );
            }
        }
    }

    /**
     * Five synonyms, five antonyms and five analogies with a single defensible answer each.
     *
     * @return list<array{0: string, 1: list<string>, 2: string, 3: string}>
     */
    private function verbalReasoning(): array
    {
        return [
            ['Sinonim kata CERMAT adalah …', ['ceroboh', 'teliti', 'cepat', 'cerdas', 'cekatan'], 'B', 'Cermat berarti teliti dan saksama. Cekatan berarti tangkas, sedangkan cerdas berarti pandai.'],
            ['Sinonim kata KENDALA adalah …', ['tujuan', 'kendaraan', 'kesempatan', 'hambatan', 'keputusan'], 'D', 'Kendala adalah sesuatu yang membatasi atau menghalangi tercapainya sasaran; padanannya hambatan.'],
            ['Sinonim kata AKURAT adalah …', ['tepat', 'cepat', 'rapi', 'lengkap', 'jelas'], 'A', 'Akurat berarti teliti dan tepat benar.'],
            ['Sinonim kata NISCAYA adalah …', ['mungkin', 'jarang', 'segera', 'sering', 'pasti'], 'E', 'Niscaya berarti tentu atau pasti, misalnya "kalau rajin berlatih, niscaya hasilnya membaik".'],
            ['Sinonim kata KONTRIBUSI adalah …', ['hambatan', 'keuntungan', 'sumbangan', 'kerja sama', 'tanggung jawab'], 'C', 'Kontribusi berarti sumbangan, baik berupa uang, tenaga, maupun gagasan.'],
            ['Antonim kata EFISIEN adalah …', ['hemat', 'tepat', 'boros', 'cermat', 'ringkas'], 'C', 'Efisien berarti tepat guna, tidak membuang waktu, tenaga, atau biaya. Lawannya boros.'],
            ['Antonim kata MAYOR adalah …', ['minor', 'utama', 'mayoritas', 'umum', 'pokok'], 'A', 'Mayor berarti besar atau utama. Lawannya minor, yang berarti kecil atau kurang penting.'],
            ['Antonim kata KONKRET adalah …', ['nyata', 'jelas', 'padat', 'khusus', 'abstrak'], 'E', 'Konkret berarti nyata dan berwujud. Lawannya abstrak, yang berarti tidak berwujud.'],
            ['Antonim kata SEMENTARA adalah …', ['darurat', 'permanen', 'singkat', 'sebentar', 'sesaat'], 'B', 'Sementara berarti tidak tetap atau untuk sementara waktu. Lawannya permanen, yang berarti tetap.'],
            ['Antonim kata AMATIR adalah …', ['pemula', 'sukarela', 'awam', 'profesional', 'peserta'], 'D', 'Amatir berarti melakukan sesuatu sebagai kegemaran, bukan sebagai mata pencaharian. Lawannya profesional.'],
            ['DOKTER : RUMAH SAKIT = GURU : …', ['murid', 'buku', 'pelajaran', 'sekolah', 'kapur'], 'D', 'Rumah sakit adalah tempat dokter bekerja. Tempat guru bekerja adalah sekolah.'],
            ['AIR : HAUS = MAKANAN : …', ['lapar', 'kenyang', 'piring', 'minum', 'sehat'], 'A', 'Air menghilangkan rasa haus. Makanan menghilangkan rasa lapar.'],
            ['PENA : MENULIS = GUNTING : …', ['kertas', 'tajam', 'menjahit', 'menggambar', 'memotong'], 'E', 'Pena adalah alat untuk menulis. Gunting adalah alat untuk memotong.'],
            ['JAM : WAKTU = TERMOMETER : …', ['panas', 'demam', 'suhu', 'raksa', 'cuaca'], 'C', 'Jam adalah alat untuk mengukur waktu. Termometer adalah alat untuk mengukur suhu.'],
            ['PADI : PETANI = IKAN : …', ['laut', 'nelayan', 'jala', 'perahu', 'pasar'], 'B', 'Padi dihasilkan oleh petani. Ikan ditangkap oleh nelayan.'],
        ];
    }

    /**
     * Mental arithmetic written with Indonesian notation (× and : for division, decimal comma).
     *
     * @return list<array{0: string, 1: list<string>, 2: string, 3: string}>
     */
    private function quickArithmetic(): array
    {
        return [
            ['48 + 37 = …', ['75', '83', '85', '86', '95'], 'C', '48 + 30 = 78, lalu 78 + 7 = 85.'],
            ['125 − 68 = …', ['57', '63', '67', '73', '83'], 'A', '125 − 70 = 55, lalu tambahkan kembali 2: 55 + 2 = 57.'],
            ['14 × 6 = …', ['64', '74', '76', '80', '84'], 'E', '10 × 6 = 60 dan 4 × 6 = 24, jadi 60 + 24 = 84.'],
            ['156 : 12 = …', ['12', '13', '14', '16', '18'], 'B', '12 × 13 = 156, jadi 156 : 12 = 13.'],
            ['25% dari 240 = …', ['24', '40', '48', '60', '96'], 'D', '25% sama dengan seperempat: 240 : 4 = 60.'],
            ['3/4 × 64 = …', ['48', '52', '54', '56', '60'], 'A', '64 : 4 = 16, lalu 16 × 3 = 48.'],
            ['0,5 × 86 = …', ['34', '41', '43', '46', '172'], 'C', 'Mengalikan dengan 0,5 sama dengan membagi dua: 86 : 2 = 43.'],
            ['17 × 11 = …', ['117', '167', '177', '178', '187'], 'E', '17 × 10 = 170, lalu 170 + 17 = 187.'],
            ['1.000 − 357 = …', ['633', '643', '653', '743', '757'], 'B', '1.000 − 300 = 700, 700 − 57 = 643.'],
            ['72 : 0,8 = …', ['8', '9', '80', '90', '900'], 'D', 'Kalikan keduanya dengan 10 agar tanpa koma: 720 : 8 = 90.'],
            ['15% dari 80 = …', ['12', '15', '16', '18', '20'], 'A', '10% dari 80 = 8 dan 5% dari 80 = 4, jadi 15% = 8 + 4 = 12.'],
            ['(36 + 24) : 5 = …', ['5', '8', '10', '11', '12'], 'E', 'Kerjakan yang di dalam kurung dulu: 36 + 24 = 60, lalu 60 : 5 = 12.'],
            ['2,5 × 18 = …', ['36', '40', '45', '48', '50'], 'C', '2 × 18 = 36 dan 0,5 × 18 = 9, jadi 36 + 9 = 45.'],
            ['9² − 4² = …', ['25', '65', '77', '81', '97'], 'B', '9² = 81 dan 4² = 16, jadi 81 − 16 = 65.'],
            ['1/3 dari 147 = …', ['37', '42', '47', '49', '51'], 'D', '147 : 3 = 49.'],
        ];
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
