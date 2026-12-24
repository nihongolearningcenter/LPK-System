<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $seededKanjis = !Schema::hasTable('kanjis');
        if ($seededKanjis) {
            Schema::create('kanjis', function (Blueprint $table) {
                $table->id();
                $table->string('character', 16);
                $table->string('jlpt_level', 16)->default('N5')->index();
                $table->string('onyomi')->nullable();
                $table->string('kunyomi')->nullable();
                $table->string('meaning');
                $table->unsignedSmallInteger('strokes')->default(1);
                $table->json('examples')->nullable();
                $table->integer('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
            $this->seedDefaultKanjis();
        }

        $seededKanas = !Schema::hasTable('kanas');
        if ($seededKanas) {
            Schema::create('kanas', function (Blueprint $table) {
                $table->id();
                $table->enum('script', ['hiragana', 'katakana'])->index();
                $table->string('row_group', 50);
                $table->string('character', 16);
                $table->string('romaji', 32);
                $table->string('example_word')->nullable();
                $table->integer('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
            $this->seedDefaultKanas();
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('kanas');
        Schema::dropIfExists('kanjis');
    }

    private function seedDefaultKanjis(): void
    {
        $now = now();
        $n5 = [
            ['日', 'ニチ, ジツ', 'ひ, -び, -か', 'Hari, Matahari', 4, ['日曜日 (nichiyoubi) - Hari Minggu', '日本 (nihon) - Jepang']],
            ['月', 'ゲツ, ガツ', 'つき', 'Bulan', 4, ['月曜日 (getsuyoubi) - Hari Senin', '一月 (ichigatsu) - Januari']],
            ['火', 'カ', 'ひ, ほ-', 'Api', 4, ['火曜日 (kayoubi) - Hari Selasa', '火事 (kaji) - Kebakaran']],
            ['水', 'スイ', 'みず', 'Air', 4, ['水曜日 (suiyoubi) - Hari Rabu', '水 (mizu) - Air']],
            ['木', 'ボク, モク', 'き, こ-', 'Pohon, Kayu', 4, ['木曜日 (mokuyoubi) - Hari Kamis', '大木 (taiboku) - Pohon besar']],
            ['金', 'キン, コン', 'かね, かな-', 'Uang, Emas, Logam', 8, ['金曜日 (kin\'youbi) - Hari Jumat', 'お金 (okane) - Uang']],
            ['土', 'ド, ト', 'つち', 'Tanah', 3, ['土曜日 (doyoubi) - Hari Sabtu', '土地 (tochi) - Lahan/Tanah']],
            ['山', 'サン, セン', 'やま', 'Gunung', 3, ['富士山 (fujisan) - Gunung Fuji', '山登り (yamanobori) - Mendaki gunung']],
            ['川', 'セン', 'かわ', 'Sungai', 3, ['小川 (ogawa) - Sungai kecil', 'ナイル川 (nairugawa) - Sungai Nil']],
            ['田', 'デン', 'た', 'Sawah', 5, ['田んぼ (tanbo) - Sawah', '水田 (suiden) - Sawah berair']],
            ['人', 'ジン, ニン', 'ひと', 'Orang', 2, ['日本人 (nihonjin) - Orang Jepang', '三人 (sannin) - Tiga orang']],
            ['子', 'シ, ス', 'こ', 'Anak', 3, ['子供 (kodomo) - Anak-anak', '女の子 (onnanoko) - Anak perempuan']],
            ['女', 'ジョ, ニョ', 'おんな, め', 'Wanita, Perempuan', 3, ['女性 (josei) - Wanita', '彼女 (kanojo) - Dia (wanita)/Pacar']],
            ['男', 'ダン, ナン', 'おとこ', 'Pria, Laki-laki', 7, ['男性 (dansei) - Pria', '男の子 (otokonoko) - Anak laki-laki']],
            ['学', 'ガク', 'まな-ぶ', 'Belajar, Ilmu', 8, ['学校 (gakkou) - Sekolah', '学生 (gakusei) - Murid/Siswa']],
            ['校', 'コウ', '-', 'Sekolah', 10, ['中学校 (chuugakkou) - SMP', '高校 (koukou) - SMA']],
            ['先', 'セン', 'さき, ま-ず', 'Sebelumnya, Terdahulu', 6, ['先生 (sensei) - Guru/Pengajar', '先週 (senshuu) - Minggu lalu']],
            ['生', 'セイ, ショウ', 'い-きる, う-まれる', 'Hidup, Lahir', 5, ['誕生日 (tanjoubi) - Hari ulang tahun', '生きる (ikiru) - Hidup']],
            ['本', 'ホン', 'もと', 'Buku, Asal', 5, ['本屋 (hon\'ya) - Toko buku', '山本 (yamamoto) - Nama keluarga']],
            ['何', 'カ', 'なに, なん', 'Apa', 7, ['何時 (nanji) - Jam berapa', '何人 (nannin) - Berapa orang']],
        ];

        $n4 = [
            ['会', 'カイ, エ', 'あ-う', 'Bertemu, Perkumpulan', 6, ['会社 (kaisha) - Perusahaan', '会議 (kaigi) - Rapat']],
            ['社', 'シャ', 'やしろ', 'Perusahaan, Kuil', 7, ['社長 (shachou) - Direktur', '社会 (shakai) - Masyarakat']],
            ['話', 'ワ', 'はな-す, はなし', 'Berbicara, Cerita', 13, ['電話 (denwa) - Telepon', '会話 (kaiwa) - Percakapan']],
            ['買', 'バイ', 'か-う', 'Membeli', 12, ['買い物 (kaimono) - Belanja', '売買 (baibai) - Jual beli']],
            ['言', 'ゲン, ゴン', 'い-う, こと', 'Berkata, Perkataan', 7, ['言語 (gengo) - Bahasa', '方言 (hougen) - Dialek']],
            ['聞', 'ブン, モン', 'き-く, き-こえる', 'Mendengar, Bertanya', 14, ['新聞 (shinbun) - Koran', '見聞 (kenbun) - Pengalaman']],
            ['書', 'ショ', 'か-く', 'Menulis, Buku/Dokumen', 10, ['辞書 (jisho) - Kamus', '書類 (shorui) - Berkas']],
            ['読', 'ドク, トク', 'よ-む', 'Membaca', 14, ['読書 (dokusho) - Membaca buku', '句読点 (kutouten) - Tanda baca']],
        ];

        $rows = [];
        $order = 1;
        foreach (['N5' => $n5, 'N4' => $n4] as $level => $items) {
            foreach ($items as [$char, $on, $kun, $meaning, $strokes, $examples]) {
                $rows[] = [
                    'character'  => $char,
                    'jlpt_level' => $level,
                    'onyomi'     => $on,
                    'kunyomi'    => $kun,
                    'meaning'    => $meaning,
                    'strokes'    => $strokes,
                    'examples'   => json_encode($examples, JSON_UNESCAPED_UNICODE),
                    'sort_order' => $order++,
                    'is_active'  => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        DB::table('kanjis')->insert($rows);
    }

    private function seedDefaultKanas(): void
    {
        $now = now();
        $groups = [
            'hiragana' => [
                'Vokal'      => [['あ', 'a', 'あめ (ame) — Hujan'], ['い', 'i', 'いぬ (inu) — Anjing'], ['う', 'u', 'うみ (umi) — Laut'], ['え', 'e', 'えき (eki) — Stasiun'], ['お', 'o', 'おちゃ (ocha) — Teh']],
                'Ka-gyō'     => [['か', 'ka', 'かさ (kasa) — Payung'], ['き', 'ki', 'き (ki) — Pohon'], ['く', 'ku', 'くつ (kutsu) — Sepatu'], ['け', 'ke', 'けしごむ (keshigomu) — Penghapus'], ['こ', 'ko', 'こども (kodomo) — Anak']],
                'Sa-gyō'     => [['さ', 'sa', 'さかな (sakana) — Ikan'], ['し', 'shi', 'しごと (shigoto) — Pekerjaan'], ['す', 'su', 'すし (sushi) — Sushi'], ['せ', 'se', 'せんせい (sensei) — Guru'], ['そ', 'so', 'そら (sora) — Langit']],
                'Ta-gyō'     => [['た', 'ta', 'たべる (taberu) — Makan'], ['ち', 'chi', 'ちず (chizu) — Peta'], ['つ', 'tsu', 'つき (tsuki) — Bulan'], ['て', 'te', 'てがみ (tegami) — Surat'], ['と', 'to', 'ともだち (tomodachi) — Teman']],
                'Na-gyō'     => [['な', 'na', 'なまえ (namae) — Nama'], ['に', 'ni', 'にほん (nihon) — Jepang'], ['ぬ', 'nu', 'ぬの (nuno) — Kain'], ['ね', 'ne', 'ねこ (neko) — Kucing'], ['の', 'no', 'のむ (nomu) — Minum']],
                'Ha-gyō'     => [['は', 'ha', 'はな (hana) — Bunga'], ['ひ', 'hi', 'ひと (hito) — Orang'], ['ふ', 'fu', 'ふじさん (fujisan) — Gunung Fuji'], ['へ', 'he', 'へや (heya) — Kamar'], ['ほ', 'ho', 'ほん (hon) — Buku']],
                'Ma-gyō'     => [['ま', 'ma', 'まど (mado) — Jendela'], ['み', 'mi', 'みず (mizu) — Air'], ['む', 'mu', 'むし (mushi) — Serangga'], ['め', 'me', 'めがね (megane) — Kacamata'], ['も', 'mo', 'もり (mori) — Hutan']],
                'Ya-gyō'     => [['や', 'ya', 'やま (yama) — Gunung'], ['ゆ', 'yu', 'ゆき (yuki) — Salju'], ['よ', 'yo', 'よる (yoru) — Malam']],
                'Ra-gyō'     => [['ら', 'ra', 'らいげつ (raigetsu) — Bulan depan'], ['り', 'ri', 'りんご (ringo) — Apel'], ['る', 'ru', 'るす (rusu) — Tidak di rumah'], ['れ', 're', 'れいぞうこ (reizouko) — Kulkas'], ['ろ', 'ro', 'ろく (roku) — Enam']],
                'Wa-gyō & N' => [['わ', 'wa', 'わたし (watashi) — Saya'], ['を', 'wo', 'ほんをよむ (hon wo yomu) — Membaca buku'], ['ん', 'n', 'にほん (nihon) — Jepang']],
            ],
            'katakana' => [
                'Vokal'      => [['ア', 'a', 'アメリカ (Amerika)'], ['イ', 'i', 'インドネシア (Indonesia)'], ['ウ', 'u', 'ウエイター (Waiter)'], ['エ', 'e', 'エレベーター (Elevator)'], ['オ', 'o', 'オレンジ (Oranye/Jeruk)']],
                'Ka-gyō'     => [['カ', 'ka', 'カメラ (Kamera)'], ['キ', 'ki', 'キッチン (Dapur)'], ['ク', 'ku', 'クラス (Kelas)'], ['ケ', 'ke', 'ケーキ (Kue)'], ['コ', 'ko', 'コーヒー (Kopi)']],
                'Sa-gyō'     => [['サ', 'sa', 'サラダ (Salad)'], ['シ', 'shi', 'シャツ (Kemeja)'], ['ス', 'su', 'スーパー (Supermarket)'], ['セ', 'se', 'セーター (Sweter)'], ['ソ', 'so', 'ソファ (Sofa)']],
                'Ta-gyō'     => [['タ', 'ta', 'タクシー (Taksi)'], ['チ', 'chi', 'チーズ (Keju)'], ['ツ', 'tsu', 'ツアー (Tur)'], ['テ', 'te', 'テレビ (Televisi)'], ['ト', 'to', 'トイレ (Toilet)']],
                'Na-gyō'     => [['ナ', 'na', 'ナイフ (Pisau)'], ['ニ', 'ni', 'ニュース (Berita)'], ['ヌ', 'nu', 'ヌードル (Mi)'], ['ネ', 'ne', 'ネクタイ (Dasi)'], ['ノ', 'no', 'ノート (Buku catatan)']],
                'Ha-gyō'     => [['ハ', 'ha', 'ハンバーガー (Hamburger)'], ['ヒ', 'hi', 'ヒント (Petunjuk)'], ['フ', 'fu', 'フォーク (Garpu)'], ['ヘ', 'he', 'ヘルメット (Helm)'], ['ホ', 'ho', 'ホテル (Hotel)']],
                'Ma-gyō'     => [['マ', 'ma', 'マンション (Apartemen)'], ['ミ', 'mi', 'ミルク (Susu)'], ['ム', 'mu', 'ムード (Suasana)'], ['メ', 'me', 'メニュー (Menu)'], ['モ', 'mo', 'モニター (Monitor)']],
                'Ya-gyō'     => [['ヤ', 'ya', 'ヤング (Muda)'], ['ユ', 'yu', 'ユニフォーム (Seragam)'], ['ヨ', 'yo', 'ヨーロッパ (Eropa)']],
                'Ra-gyō'     => [['ラ', 'ra', 'ラーメン (Ramen)'], ['リ', 'ri', 'リスト (Daftar)'], ['ル', 'ru', 'ルール (Aturan)'], ['レ', 're', 'レストラン (Restoran)'], ['ロ', 'ro', 'ロボット (Robot)']],
                'Wa-gyō & N' => [['ワ', 'wa', 'ワイン (Anggur)'], ['ヲ', 'wo', 'ヲ (Wo partikel)'], ['ン', 'n', 'パン (Roti)']],
            ],
        ];

        $rows = [];
        $order = 1;
        foreach ($groups as $script => $scriptGroups) {
            foreach ($scriptGroups as $groupName => $items) {
                foreach ($items as [$char, $romaji, $example]) {
                    $rows[] = [
                        'script'       => $script,
                        'row_group'    => $groupName,
                        'character'    => $char,
                        'romaji'       => $romaji,
                        'example_word' => $example,
                        'sort_order'   => $order++,
                        'is_active'    => true,
                        'created_at'   => $now,
                        'updated_at'   => $now,
                    ];
                }
            }
        }

        DB::table('kanas')->insert($rows);
    }
};
