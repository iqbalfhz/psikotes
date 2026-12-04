<x-layout title="Tentang" description="Tentang Latihan Psikotes: situs latihan psikotes kerja dan tes buta warna, gratis dan tanpa login.">
    <article class="max-w-2xl">
        <h1 class="text-4xl font-medium sm:text-5xl">Tentang situs ini</h1>
        <p class="mt-5 text-lg leading-relaxed text-gray-600 dark:text-gray-300">
            {{ config('app.name') }} adalah tempat latihan soal psikotes kerja dan tes buta warna. Semua tes bisa dibuka gratis, tanpa membuat akun.
        </p>

        <div class="mt-12 space-y-10 leading-relaxed text-gray-700 dark:text-gray-300">
            <section>
                <h2 class="text-2xl font-medium text-gray-900 dark:text-white">Untuk siapa</h2>
                <p class="mt-3">
                    Untuk pencari kerja yang akan menghadapi psikotes dalam seleksi karyawan, dan siapa saja yang ingin mengenal bentuk soalnya lebih dulu. Tes buta warna berguna bagi pelamar pekerjaan yang mensyaratkan penglihatan warna normal.
                </p>
            </section>

            <section>
                <h2 class="text-2xl font-medium text-gray-900 dark:text-white">Kenapa tanpa login</h2>
                <p class="mt-3">
                    Latihan seharusnya bisa langsung dimulai. Anda tidak perlu mendaftar, mengisi data diri, atau membayar untuk mengerjakan soal.
                </p>
            </section>

            <section>
                <h2 class="text-2xl font-medium text-gray-900 dark:text-white">Sampai mana sekarang</h2>
                <p class="mt-3">
                    Situs ini masih di tahap awal. <a href="{{ route('tests.index') }}" class="font-medium text-primary-700 underline decoration-primary-300 underline-offset-4 hover:decoration-primary-700 dark:text-primary-300 dark:decoration-primary-700">Daftar tesnya</a> sudah disusun, dan soal-soalnya sedang dibuat.
                </p>
            </section>

            <section>
                <h2 class="text-2xl font-medium text-gray-900 dark:text-white">Kode sumber</h2>
                <p class="mt-3">
                    Kode situs ini terbuka di <a href="https://github.com/iqbalfhz/psikotes" class="font-medium text-primary-700 underline decoration-primary-300 underline-offset-4 hover:decoration-primary-700 dark:text-primary-300 dark:decoration-primary-700">github.com/iqbalfhz/psikotes</a>.
                </p>
            </section>
        </div>
    </article>
</x-layout>
