<?php

namespace Database\Seeders;

use App\Models\Question;
use Illuminate\Database\Seeder;

class QuestionSeeder extends Seeder
{
    /**
     * Seed the question bank tests; tests with a generator in config/psikotes.php need no rows. Safe to run more than once.
     */
    public function run(): void
    {
        $questionSets = [
            'penalaran-verbal' => $this->verbalReasoning(),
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
     * Twenty synonyms, twenty antonyms and twenty analogies with a single defensible answer each.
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
            ['Sinonim kata KUKUH adalah …', ['teguh', 'rapuh', 'kaku', 'lembut', 'tinggi'], 'A', 'Kukuh berarti kuat dan tidak mudah goyah; padanannya teguh.'],
            ['Sinonim kata ANTUSIAS adalah …', ['cemas', 'bersemangat', 'ragu', 'tenang', 'bosan'], 'B', 'Antusias berarti bergairah atau sangat bersemangat terhadap sesuatu.'],
            ['Sinonim kata LAZIM adalah …', ['langka', 'aneh', 'biasa', 'baru', 'resmi'], 'C', 'Lazim berarti sudah biasa atau umum dilakukan. Lawannya langka dan aneh.'],
            ['Sinonim kata SAHIH adalah …', ['palsu', 'lengkap', 'lama', 'valid', 'tegas'], 'D', 'Sahih berarti sah, benar, dan dapat dipertanggungjawabkan; padanannya valid.'],
            ['Sinonim kata RAMPUNG adalah …', ['mulai', 'tertunda', 'gagal', 'kacau', 'selesai'], 'E', 'Rampung berarti selesai atau tuntas dikerjakan.'],
            ['Sinonim kata MUFAKAT adalah …', ['kesepakatan', 'perselisihan', 'pertemuan', 'perdebatan', 'pengumuman'], 'A', 'Mufakat berarti kesepakatan yang dicapai bersama, seperti dalam "musyawarah untuk mufakat".'],
            ['Sinonim kata KOMPETEN adalah …', ['ceroboh', 'cakap', 'sombong', 'pemula', 'rajin'], 'B', 'Kompeten berarti cakap atau mampu mengerjakan sesuatu sesuai keahliannya. Rajin berarti giat, belum tentu cakap.'],
            ['Sinonim kata EVALUASI adalah …', ['perencanaan', 'pelaksanaan', 'penilaian', 'pengumpulan', 'pelaporan'], 'C', 'Evaluasi berarti penilaian, misalnya menilai hasil kerja setelah sebuah proyek selesai.'],
            ['Sinonim kata KREDIBEL adalah …', ['terkenal', 'berpengalaman', 'berpendidikan', 'dapat dipercaya', 'kaya'], 'D', 'Kredibel berarti dapat dipercaya. Orang terkenal atau berpengalaman belum tentu kredibel.'],
            ['Sinonim kata GIGIH adalah …', ['malas', 'mudah menyerah', 'ceria', 'teliti', 'ulet'], 'E', 'Gigih berarti teguh dan tidak mudah menyerah dalam berusaha; padanannya ulet.'],
            ['Sinonim kata FIKTIF adalah …', ['rekaan', 'nyata', 'sejarah', 'lucu', 'populer'], 'A', 'Fiktif berarti bersifat rekaan atau khayalan, tidak benar-benar terjadi.'],
            ['Sinonim kata KOMPREHENSIF adalah …', ['singkat', 'menyeluruh', 'sebagian', 'rumit', 'terbatas'], 'B', 'Komprehensif berarti luas dan lengkap, mencakup semua bagian; padanannya menyeluruh.'],
            ['Sinonim kata REVISI adalah …', ['penghapusan', 'pengesahan', 'perbaikan', 'penerbitan', 'pembatalan'], 'C', 'Revisi berarti peninjauan kembali untuk perbaikan, misalnya revisi laporan.'],
            ['Sinonim kata ESENSIAL adalah …', ['tambahan', 'mewah', 'langka', 'pokok', 'opsional'], 'D', 'Esensial berarti mendasar atau sangat perlu; padanannya pokok. Tambahan dan opsional justru kebalikannya.'],
            ['Sinonim kata LUGAS adalah …', ['berbelit-belit', 'kasar', 'sopan', 'panjang', 'apa adanya'], 'E', 'Lugas berarti langsung pada pokoknya, apa adanya, dan tidak berbelit-belit.'],
            ['Antonim kata EFISIEN adalah …', ['hemat', 'tepat', 'boros', 'cermat', 'ringkas'], 'C', 'Efisien berarti tepat guna, tidak membuang waktu, tenaga, atau biaya. Lawannya boros.'],
            ['Antonim kata MAYOR adalah …', ['minor', 'utama', 'mayoritas', 'umum', 'pokok'], 'A', 'Mayor berarti besar atau utama. Lawannya minor, yang berarti kecil atau kurang penting.'],
            ['Antonim kata KONKRET adalah …', ['nyata', 'jelas', 'padat', 'khusus', 'abstrak'], 'E', 'Konkret berarti nyata dan berwujud. Lawannya abstrak, yang berarti tidak berwujud.'],
            ['Antonim kata SEMENTARA adalah …', ['darurat', 'permanen', 'singkat', 'sebentar', 'sesaat'], 'B', 'Sementara berarti tidak tetap atau untuk sementara waktu. Lawannya permanen, yang berarti tetap.'],
            ['Antonim kata AMATIR adalah …', ['pemula', 'sukarela', 'awam', 'profesional', 'peserta'], 'D', 'Amatir berarti melakukan sesuatu sebagai kegemaran, bukan sebagai mata pencaharian. Lawannya profesional.'],
            ['Antonim kata OPTIMISTIS adalah …', ['pesimistis', 'yakin', 'gembira', 'realistis', 'tegas'], 'A', 'Optimistis berarti selalu berpengharapan baik. Lawannya pesimistis, yaitu selalu mengira hasilnya akan buruk.'],
            ['Antonim kata SPORADIS adalah …', ['jarang', 'rutin', 'acak', 'singkat', 'langka'], 'B', 'Sporadis berarti terjadi sesekali dan tidak tentu. Lawannya rutin, yaitu terjadi secara teratur.'],
            ['Antonim kata MAKMUR adalah …', ['kaya', 'sejahtera', 'melarat', 'subur', 'ramai'], 'C', 'Makmur berarti serba berkecukupan. Lawannya melarat, yang berarti sangat miskin.'],
            ['Antonim kata STATIS adalah …', ['diam', 'tetap', 'kaku', 'dinamis', 'tenang'], 'D', 'Statis berarti tidak bergerak atau tidak berubah. Lawannya dinamis, yang berarti terus bergerak dan berubah.'],
            ['Antonim kata IMPOR adalah …', ['dagang', 'pajak', 'bea', 'barang', 'ekspor'], 'E', 'Impor berarti memasukkan barang dari luar negeri. Lawannya ekspor, yaitu mengirim barang ke luar negeri.'],
            ['Antonim kata SKEPTIS adalah …', ['yakin', 'ragu', 'curiga', 'kritis', 'acuh'], 'A', 'Skeptis berarti kurang percaya atau ragu-ragu. Lawannya yakin.'],
            ['Antonim kata RAMAI adalah …', ['padat', 'sepi', 'riuh', 'meriah', 'sesak'], 'B', 'Ramai berarti banyak orang atau suara. Lawannya sepi. Riuh dan meriah justru sepadan dengan ramai.'],
            ['Antonim kata LONGGAR adalah …', ['lebar', 'luas', 'ketat', 'santai', 'renggang'], 'C', 'Longgar berarti tidak sempit atau tidak kencang. Lawannya ketat.'],
            ['Antonim kata PASIF adalah …', ['diam', 'malas', 'lambat', 'aktif', 'tenang'], 'D', 'Pasif berarti diam saja dan tidak berinisiatif. Lawannya aktif.'],
            ['Antonim kata MODERN adalah …', ['baru', 'canggih', 'mutakhir', 'praktis', 'kuno'], 'E', 'Modern berarti terbaru atau sesuai zaman. Lawannya kuno.'],
            ['Antonim kata VERTIKAL adalah …', ['mendatar', 'tegak', 'miring', 'tinggi', 'lurus'], 'A', 'Vertikal berarti tegak lurus dari bawah ke atas. Lawannya mendatar atau horizontal.'],
            ['Antonim kata SURPLUS adalah …', ['untung', 'defisit', 'laba', 'sisa', 'modal'], 'B', 'Surplus berarti kelebihan, misalnya pendapatan melebihi pengeluaran. Lawannya defisit, yaitu kekurangan.'],
            ['Antonim kata ABADI adalah …', ['kekal', 'langgeng', 'fana', 'lama', 'tua'], 'C', 'Abadi berarti kekal dan tidak berkesudahan. Lawannya fana, yang berarti tidak kekal.'],
            ['Antonim kata OTOMATIS adalah …', ['mesin', 'cepat', 'mekanis', 'manual', 'listrik'], 'D', 'Otomatis berarti bekerja dengan sendirinya. Lawannya manual, yang berarti dikerjakan dengan tangan.'],
            ['Antonim kata INTERNAL adalah …', ['dalam', 'pribadi', 'rahasia', 'sendiri', 'eksternal'], 'E', 'Internal berarti dari dalam atau menyangkut bagian dalam. Lawannya eksternal, yaitu dari luar.'],
            ['DOKTER : RUMAH SAKIT = GURU : …', ['murid', 'buku', 'pelajaran', 'sekolah', 'kapur'], 'D', 'Rumah sakit adalah tempat dokter bekerja. Tempat guru bekerja adalah sekolah.'],
            ['AIR : HAUS = MAKANAN : …', ['lapar', 'kenyang', 'piring', 'minum', 'sehat'], 'A', 'Air menghilangkan rasa haus. Makanan menghilangkan rasa lapar.'],
            ['PENA : MENULIS = GUNTING : …', ['kertas', 'tajam', 'menjahit', 'menggambar', 'memotong'], 'E', 'Pena adalah alat untuk menulis. Gunting adalah alat untuk memotong.'],
            ['JAM : WAKTU = TERMOMETER : …', ['panas', 'demam', 'suhu', 'raksa', 'cuaca'], 'C', 'Jam adalah alat untuk mengukur waktu. Termometer adalah alat untuk mengukur suhu.'],
            ['PADI : PETANI = IKAN : …', ['laut', 'nelayan', 'jala', 'perahu', 'pasar'], 'B', 'Padi dihasilkan oleh petani. Ikan ditangkap oleh nelayan.'],
            ['PILOT : PESAWAT = NAKHODA : …', ['kapal', 'pelabuhan', 'laut', 'awak', 'jangkar'], 'A', 'Pilot mengemudikan pesawat. Nakhoda memimpin dan mengemudikan kapal.'],
            ['KAKI : SEPATU = TANGAN : …', ['jari', 'sarung tangan', 'kaus kaki', 'lengan', 'kuku'], 'B', 'Sepatu dipakai untuk membungkus kaki. Sarung tangan dipakai untuk membungkus tangan.'],
            ['ULAT : KUPU-KUPU = BERUDU : …', ['kolam', 'ikan', 'katak', 'telur', 'air'], 'C', 'Ulat berubah bentuk menjadi kupu-kupu. Berudu berubah bentuk menjadi katak.'],
            ['BUKU : PERPUSTAKAAN = LUKISAN : …', ['pelukis', 'kanvas', 'kuas', 'galeri', 'bingkai'], 'D', 'Buku dikumpulkan dan dipajang di perpustakaan. Lukisan dipajang di galeri.'],
            ['GURU : MENGAJAR = HAKIM : …', ['pengadilan', 'terdakwa', 'hukum', 'palu', 'mengadili'], 'E', 'Tugas guru adalah mengajar. Tugas hakim adalah mengadili. Pengadilan adalah tempatnya, bukan tugasnya.'],
            ['KILOGRAM : BERAT = METER : …', ['panjang', 'waktu', 'luas', 'suhu', 'volume'], 'A', 'Kilogram adalah satuan berat. Meter adalah satuan panjang.'],
            ['SEMUT : SERANGGA = PAUS : …', ['ikan', 'mamalia', 'laut', 'reptil', 'raksasa'], 'B', 'Semut termasuk golongan serangga. Paus termasuk golongan mamalia, bukan ikan, karena menyusui anaknya.'],
            ['HUJAN : BANJIR = KEMARAU : …', ['panas', 'musim', 'kekeringan', 'hujan', 'debu'], 'C', 'Hujan yang berlebihan dapat menyebabkan banjir. Kemarau panjang dapat menyebabkan kekeringan.'],
            ['RODA : MOBIL = SAYAP : …', ['bulu', 'terbang', 'angin', 'pesawat', 'langit'], 'D', 'Roda adalah bagian dari mobil. Sayap adalah bagian dari pesawat.'],
            ['PENYAIR : PUISI = KOMPONIS : …', ['konser', 'panggung', 'piano', 'penyanyi', 'lagu'], 'E', 'Penyair menciptakan puisi. Komponis menciptakan lagu.'],
            ['TINGGI : RENDAH = TEBAL : …', ['tipis', 'lebar', 'berat', 'pendek', 'besar'], 'A', 'Tinggi berlawanan dengan rendah. Tebal berlawanan dengan tipis.'],
            ['KAYU : MEJA = BENANG : …', ['jarum', 'kain', 'gulungan', 'penjahit', 'kapas'], 'B', 'Meja dibuat dari kayu. Kain dibuat dari benang. Kapas adalah bahan benang, bukan hasilnya.'],
            ['DOKTER : STETOSKOP = TUKANG KAYU : …', ['meja', 'hutan', 'gergaji', 'bengkel', 'paku'], 'C', 'Stetoskop adalah alat kerja dokter. Gergaji adalah alat kerja tukang kayu; paku adalah bahan, bukan alat.'],
            ['KOMPAS : ARAH = TIMBANGAN : …', ['pasar', 'beras', 'pedagang', 'berat', 'jarum'], 'D', 'Kompas dipakai untuk menunjukkan arah. Timbangan dipakai untuk mengetahui berat.'],
            ['SINGA : KARNIVORA = SAPI : …', ['omnivora', 'mamalia', 'ternak', 'rumput', 'herbivora'], 'E', 'Singa adalah pemakan daging (karnivora). Sapi adalah pemakan tumbuhan (herbivora).'],
        ];
    }
}
