@php
    $points = [
        [
            'title' => 'Bukan tes psikologi resmi',
            'body' => 'Soal di situs ini adalah latihan. Tes psikologi untuk seleksi kerja diberikan dan ditafsirkan oleh psikolog dengan alat tes yang terstandar. Hasil latihan di sini tidak bisa menggantikannya dan tidak boleh dipakai untuk menilai kepribadian, kecerdasan, atau kelayakan kerja seseorang.',
        ],
        [
            'title' => 'Tidak menjamin lolos seleksi',
            'body' => 'Terbiasa dengan bentuk soal bisa membuat Anda lebih tenang saat tes, tetapi tidak menjamin Anda lolos seleksi di perusahaan atau instansi mana pun.',
        ],
        [
            'title' => 'Tes buta warna bukan diagnosis',
            'body' => 'Warna di layar bergantung pada jenis layar, kecerahan, filter cahaya biru, dan pencahayaan ruangan. Hasil tes di sini hanya gambaran awal. Pemeriksaan penglihatan warna yang sah dilakukan oleh dokter atau tenaga kesehatan. Periksakan mata ke dokter kalau hasilnya meragukan.',
        ],
        [
            'title' => 'Bukan soal asli perusahaan',
            'body' => 'Soal disusun untuk latihan dan bukan salinan soal seleksi milik perusahaan atau instansi tertentu. Situs ini tidak berafiliasi dengan perusahaan, instansi, atau lembaga psikologi mana pun.',
        ],
    ];
@endphp

<x-layout title="Disclaimer" description="Batasan penggunaan latihan psikotes dan tes buta warna di situs ini.">
    <article class="max-w-2xl">
        <h1 class="text-4xl font-medium sm:text-5xl">Disclaimer</h1>
        <p class="mt-5 text-lg leading-relaxed text-gray-600 dark:text-gray-300">
            Harap baca ini sebelum memakai hasil latihan dari situs ini.
        </p>

        <ol class="mt-12 space-y-9">
            @foreach ($points as $point)
                <li class="grid grid-cols-[2.25rem_1fr] gap-x-4">
                    <span class="font-serif text-2xl leading-tight text-primary-700 tabular-nums dark:text-primary-300">{{ $loop->iteration }}.</span>
                    <div>
                        <h2 class="text-xl leading-tight font-medium">{{ $point['title'] }}</h2>
                        <p class="mt-2 leading-relaxed text-gray-700 dark:text-gray-300">{{ $point['body'] }}</p>
                    </div>
                </li>
            @endforeach
        </ol>

        <p class="mt-14 border-t border-gray-950/[0.08] pt-6 text-sm text-gray-500 dark:border-white/10 dark:text-gray-400">
            Terakhir diperbarui 4 Desember 2026.
        </p>
    </article>
</x-layout>
