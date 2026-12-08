<?php

use App\Arithmetic\QuestionGenerator as ArithmeticGenerator;
use App\DataComparison\QuestionGenerator as DataComparisonGenerator;
use App\NumberSeries\QuestionGenerator as NumberSeriesGenerator;

return [

    /*
    |--------------------------------------------------------------------------
    | Daftar tes
    |--------------------------------------------------------------------------
    |
    | format menentukan mesinnya: 'pilihan-ganda' (soal teks A–E, dari tabel
    | questions atau dari kelas di 'generator'), 'pelat-warna' (pelat dibuat
    | app/ColorVision), 'koran' (lajur dibuat app/Kraepelin), atau 'gambar'
    | (soal gambar dibuat app/FigureReasoning). 'lengths' berisi pilihan jumlah
    | soal => menit untuk 'pilihan-ganda' dan 'gambar'.
    | Tes dalam satu kategori harus berdampingan agar penomorannya konsisten.
    |
    */

    'tests' => [
        [
            'slug' => 'deret-angka',
            'name' => 'Deret angka',
            'category' => 'Psikotes kerja',
            'description' => 'Temukan pola pada urutan bilangan, lalu tentukan angka berikutnya.',
            'format' => 'pilihan-ganda',
            'status' => 'tersedia',
            'generator' => NumberSeriesGenerator::class,
            'lengths' => [10 => 10, 20 => 20, 30 => 30],
        ],
        [
            'slug' => 'penalaran-verbal',
            'name' => 'Penalaran verbal',
            'category' => 'Psikotes kerja',
            'description' => 'Sinonim, antonim, analogi, kelompok kata, dan penarikan kesimpulan dalam bahasa Indonesia.',
            'format' => 'pilihan-ganda',
            'status' => 'tersedia',
            'lengths' => [10 => 8, 20 => 16, 30 => 24],
        ],
        [
            'slug' => 'penalaran-gambar',
            'name' => 'Penalaran gambar',
            'category' => 'Psikotes kerja',
            'description' => 'Lanjutkan deret gambar, lengkapi analogi, dan temukan gambar yang berbeda.',
            'format' => 'gambar',
            'status' => 'tersedia',
            'lengths' => [10 => 10, 20 => 20, 30 => 30],
        ],
        [
            'slug' => 'hitung-cepat',
            'name' => 'Hitung cepat',
            'category' => 'Psikotes kerja',
            'description' => 'Soal aritmetika dasar yang dikerjakan dengan batas waktu.',
            'format' => 'pilihan-ganda',
            'status' => 'tersedia',
            'generator' => ArithmeticGenerator::class,
            'lengths' => [10 => 5, 20 => 10, 30 => 15],
        ],
        [
            'slug' => 'tes-koran',
            'name' => 'Tes koran (Kraepelin/Pauli)',
            'category' => 'Psikotes kerja',
            'description' => 'Menjumlahkan pasangan angka per lajur untuk melatih kecepatan, ketelitian, dan daya tahan kerja.',
            'format' => 'koran',
            'status' => 'tersedia',
            'digits_per_column' => 50,
            'modes' => [
                'singkat' => ['columns' => 10, 'seconds' => 20],
                'sedang' => ['columns' => 20, 'seconds' => 30],
            ],
        ],
        [
            'slug' => 'ketelitian',
            'name' => 'Ketelitian',
            'category' => 'Psikotes kerja',
            'description' => 'Bandingkan nama, alamat, nomor, dan kode, lalu pilih yang sama persis dengan data di soal.',
            'format' => 'pilihan-ganda',
            'status' => 'tersedia',
            'generator' => DataComparisonGenerator::class,
            'lengths' => [10 => 4, 20 => 8, 30 => 12],
            // Satu pilihan per baris, supaya data tidak terpotong di tengah dan semua pilihan sejajar untuk dibandingkan.
            'stacked_options' => true,
        ],
        [
            'slug' => 'buta-warna',
            'name' => 'Tes buta warna',
            'category' => 'Tes buta warna',
            'description' => 'Baca angka yang tersembunyi di pelat titik berwarna, seperti pada pemeriksaan kesehatan kerja.',
            'format' => 'pelat-warna',
            'status' => 'tersedia',
            'demo_number' => '12',
            // Pelat uji per mode, dan jumlah pelat salah paling banyak yang masih disarankan mengulang tes.
            'modes' => [
                'singkat' => ['plates' => 10, 'retry_errors' => 2],
                'lengkap' => ['plates' => 20, 'retry_errors' => 4],
            ],
            // Tanpa digit 0, 1, 3, 7, 8 yang mudah tertukar satu sama lain dalam bentuk titik.
            'numbers' => [
                '2', '4', '5', '6', '9',
                '22', '24', '25', '26', '29', '42', '44', '45', '46', '49', '52', '54', '55', '56', '59',
                '62', '64', '65', '66', '69', '92', '94', '95', '96', '99',
            ],
        ],
    ],

];
