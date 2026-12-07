<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Daftar tes
    |--------------------------------------------------------------------------
    |
    | format menentukan mesinnya: 'pilihan-ganda' (soal di tabel questions,
    | wajib question_count dan duration_minutes saat tersedia), 'pelat-warna'
    | (pelat dibuat app/ColorVision), 'koran' (lajur dibuat app/Kraepelin), atau
    | 'gambar' (soal gambar dibuat app/FigureReasoning).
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
            'question_count' => 10,
            'duration_minutes' => 10,
        ],
        [
            'slug' => 'penalaran-verbal',
            'name' => 'Penalaran verbal',
            'category' => 'Psikotes kerja',
            'description' => 'Sinonim, antonim, dan analogi kata dalam bahasa Indonesia.',
            'format' => 'pilihan-ganda',
            'status' => 'tersedia',
            'question_count' => 10,
            'duration_minutes' => 8,
        ],
        [
            'slug' => 'penalaran-gambar',
            'name' => 'Penalaran gambar',
            'category' => 'Psikotes kerja',
            'description' => 'Lengkapi pola dan urutan bentuk yang hilang.',
            'format' => 'gambar',
            'status' => 'tersedia',
            'modes' => [
                'singkat' => ['questions' => 10, 'minutes' => 10],
                'lengkap' => ['questions' => 15, 'minutes' => 12],
            ],
        ],
        [
            'slug' => 'hitung-cepat',
            'name' => 'Hitung cepat',
            'category' => 'Psikotes kerja',
            'description' => 'Soal aritmetika dasar yang dikerjakan dengan batas waktu.',
            'format' => 'pilihan-ganda',
            'status' => 'tersedia',
            'question_count' => 10,
            'duration_minutes' => 5,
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
            'slug' => 'buta-warna',
            'name' => 'Tes buta warna',
            'category' => 'Tes buta warna',
            'description' => 'Baca angka yang tersembunyi di pelat titik berwarna, seperti pada pemeriksaan kesehatan kerja.',
            'format' => 'pelat-warna',
            'status' => 'tersedia',
            'demo_number' => '12',
            'test_plate_count' => 10,
            // Tanpa digit 0, 1, 3, 7, 8 yang mudah tertukar satu sama lain dalam bentuk titik.
            'numbers' => ['2', '5', '6', '9', '24', '25', '26', '29', '42', '45', '46', '49', '52', '54', '56', '59', '62', '64', '65', '69', '92', '94', '95', '96'],
        ],
    ],

];
