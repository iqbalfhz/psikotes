<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Daftar tes
    |--------------------------------------------------------------------------
    |
    | Status 'tersedia' hanya untuk tes pilihan ganda yang soalnya ada di tabel
    | questions; tes itu wajib punya question_count dan duration_minutes.
    | Tes dalam satu kategori harus berdampingan agar penomorannya konsisten.
    |
    */

    'tests' => [
        [
            'slug' => 'deret-angka',
            'name' => 'Deret angka',
            'category' => 'Psikotes kerja',
            'description' => 'Temukan pola pada urutan bilangan, lalu tentukan angka berikutnya.',
            'status' => 'tersedia',
            'question_count' => 10,
            'duration_minutes' => 10,
        ],
        [
            'slug' => 'penalaran-verbal',
            'name' => 'Penalaran verbal',
            'category' => 'Psikotes kerja',
            'description' => 'Sinonim, antonim, dan analogi kata dalam bahasa Indonesia.',
            'status' => 'segera',
        ],
        [
            'slug' => 'penalaran-gambar',
            'name' => 'Penalaran gambar',
            'category' => 'Psikotes kerja',
            'description' => 'Lengkapi pola dan urutan bentuk yang hilang.',
            'status' => 'segera',
        ],
        [
            'slug' => 'hitung-cepat',
            'name' => 'Hitung cepat',
            'category' => 'Psikotes kerja',
            'description' => 'Soal aritmetika dasar yang dikerjakan dengan batas waktu.',
            'status' => 'segera',
        ],
        [
            'slug' => 'tes-koran',
            'name' => 'Tes koran (Kraepelin/Pauli)',
            'category' => 'Psikotes kerja',
            'description' => 'Menjumlahkan pasangan angka per lajur untuk melatih kecepatan, ketelitian, dan daya tahan kerja.',
            'status' => 'segera',
        ],
        [
            'slug' => 'buta-warna',
            'name' => 'Tes buta warna',
            'category' => 'Tes buta warna',
            'description' => 'Baca angka yang tersembunyi di pelat titik berwarna, seperti pada pemeriksaan kesehatan kerja.',
            'status' => 'segera',
        ],
    ],

];
