<?php

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\MotivationalQuote;

$quotesData = <<<EOT
"PKL itu singkatnya 'Praktek Kerja Lapangan', tapi sejatinya: Praktek jadi orang dewasa."
"Lelah hari ini, bangga besok. Istirahat sebentar, tapi jangan berhenti."
"Datang tepat waktu itu gratis. Tapi nilainya tidak ternilai."
"Kamu bukan sekadar magang. Kamu sedang membangun fondasi masa depanmu."
"Absen penuh bukan prestasi, tapi absennya bolong itu masalah."
"Kerja keras hari ini, healing gratis besok."
"Jangan takut salah. Orang yang tidak pernah salah adalah orang yang tidak pernah mencoba."
"Setiap tugas yang kamu selesaikan adalah satu level naik dalam game kehidupan."
"PKL mengajarkan hal yang tidak ada di buku pelajaran manapun: attitude."
"Bukan gajinya yang besar, tapi ilmunya yang mahal. Manfaatin PKL-mu sebaik-baiknya."
"Semangat pagi! Kopi atau tidak, hari ini harus produktif."
"Kalau capek, istirahat. Tapi jangan lupa balik lagi ya!"
"Pembimbing yang galak bukan musuh. Mereka adalah guru paling jujur yang kamu punya."
"Mulai dari hal kecil, selesaikan dengan sepenuh hati."
"Ngantuk boleh, tapi jangan sampai ketahuan. Semangat!"
"Satu hari PKL = satu cerita yang bisa kamu banggakan besok."
"Kamu tidak harus jago di hari pertama. Yang penting mau belajar setiap hari."
"Deadline itu teman, bukan musuh. Dia yang bikin kamu terlatih."
"Pekerjaan tidak akan selesai kalau kamu terus menunda. Mulai sekarang, mulai hari ini."
"Nilai PKL bukan dari seberapa banyak yang kamu tahu, tapi dari seberapa mau kamu belajar."
"Jangan malu bertanya. Malu bertanya sesat di jalan — dan kerjaan pun berantakan."
"Setiap hari PKL adalah investasi terbaik untuk masa depanmu."
"Profesional bukan soal usia, tapi soal sikap."
"Kalau ada yang sulit, itu tandanya kamu sedang bertumbuh."
"Satu langkah kecil setiap hari lebih baik dari satu lompatan besar yang tak pernah dimulai."
"PKL mengajarkan: dunia kerja itu beda dengan dunia sekolah. Dan itu bukan hal buruk."
"Tantangan hari ini adalah skill kamu di masa depan."
"Jangan hanya hadir secara fisik, hadir juga dengan pikiran dan semangatmu."
"Makan siang bukan hanya soal lapar, tapi momen isi ulang energi buat sore hari."
"Selesaikan apa yang sudah kamu mulai. Konsistensi itu kekuatan yang sesungguhnya."
"Setiap pagi kamu bangun, itu adalah kesempatan baru untuk tampil lebih baik dari kemarin."
"Kalau kerjaannya membosankan, ubah caramu memandangnya — tidak ada pekerjaan yang tidak penting."
"PKL bukan tentang mendapat pengalaman semata, tapi tentang membuktikan bahwa kamu bisa."
"Rasa malu karena tidak tahu itu wajar. Rasa malu karena tidak mau tahu itu sayang."
"Kesalahan pertama itu wajar, kesalahan yang sama untuk kedua kalinya adalah pilihan."
"Pagi yang susah dimulai adalah pagi yang paling sering menghasilkan malam yang membanggakan."
"Kamu tidak perlu sempurna dari awal. Kamu perlu berani untuk memulai."
"Semua ahli pernah menjadi pemula. Kamu sedang di tahap yang tepat."
"Bangun pagi, berangkat semangat, pulang dengan bangga."
"Tugas hari ini, jangan ditinggal buat besok. Besok ada tugasnya sendiri."
"Kerja itu ibadah. Maka kerjakan dengan niat dan hati yang bersih."
"Yang membedakan orang sukses dan tidak bukan kecerdasan, tapi ketekunan."
"Senyum di tempat kerja itu gratis, tapi dampaknya luar biasa."
"Jangan lihat jam terlalu sering. Fokus pada pekerjaannya."
"PKL selesai, tapi ilmu yang didapat tidak akan pernah habis."
"Hari yang berat hari ini adalah cerita lucu yang kamu tertawakan nanti."
"Lebih baik capek karena kerja daripada capek karena menyesal tidak kerja keras."
"Hargai setiap kesempatan belajar, sekecil apapun itu."
"Niat baik + usaha sungguh-sungguh = hasil yang memuaskan."
"PKL bukan akhir dari segalanya, tapi awal dari segalanya."

"Jangan lihat masa lalu dengan penyesalan, jangan lihat masa depan dengan ketakutan, tapi lihatlah sekitarmu dengan penuh kesadaran."
— James Thurber
"Kesuksesan adalah hasil dari persiapan, kerja keras, dan belajar dari kegagalan."
— Colin Powell
"Orang yang berhenti belajar adalah orang yang berusia tua, entah di usia 20 atau 80 tahun."
— Henry Ford
"Jangan takut untuk bermimpi besar. Takutlah pada mimpi yang terlalu kecil."
— B.J. Habibie
"Satu-satunya cara untuk melakukan pekerjaan yang luar biasa adalah dengan mencintai apa yang kamu lakukan."
— Steve Jobs
"Hidup tidak diukur dari seberapa banyak napas yang kita ambil, tapi dari momen-momen yang membuat kita terpesona."
— Maya Angelou
"Jangan biarkan ketakutan akan kegagalan menghalangi kemajuanmu."
— Michael Jordan
"Kerja keras mengalahkan bakat jika bakat tidak bekerja keras."
— Tim Notke
"Hal terpenting adalah tidak berhenti bertanya. Rasa ingin tahu punya alasan tersendiri untuk ada."
— Albert Einstein
"Kamu tidak harus menjadi hebat untuk memulai, tapi kamu harus memulai untuk menjadi hebat."
— Zig Ziglar
"Berani bermimpi, berani berjuang, berani gagal, dan berani bangkit kembali."
— Ir. Soekarno
"Pendidikan adalah senjata paling kuat yang bisa kamu gunakan untuk mengubah dunia."
— Nelson Mandela
"Percayalah pada dirimu sendiri dan semua yang kamu miliki. Ketahuilah bahwa ada sesuatu di dalam dirimu yang lebih besar dari rintangan apapun."
— Christian D. Larson
"Cara terbaik untuk memprediksi masa depan adalah dengan menciptakannya."
— Abraham Lincoln
"Kesuksesan bukanlah kunci kebahagiaan. Kebahagiaanlah yang merupakan kunci kesuksesan."
— Albert Schweitzer
"Jika kamu bisa bermimpi, kamu bisa mewujudkannya."
— Walt Disney
"Seseorang yang tidak pernah melakukan kesalahan tidak pernah mencoba hal baru."
— Albert Einstein
"Kesempatan tidak datang, kesempatan diciptakan."
— Chris Grosser
"Yang membuat kita berbeda bukanlah apa yang kita miliki, tapi apa yang kita lakukan dengan apa yang kita miliki."
— Nelson Mandela
"Ketika kamu menyerah, itulah satu-satunya saat kamu benar-benar gagal."
— Michael Jordan
"Kegagalan adalah kondisi sukses yang tertunda."
— Napoleon Hill
"Mimpi tidak terwujud karena angan-angan. Mimpi terwujud karena kerja keras."
— Colin Powell
"Tantangan adalah hadiah dari kehidupan yang tidak terbungkus."
— Lewis Pugh
"Belajarlah dari kemarin, hiduplah untuk hari ini, berharaplah untuk hari esok."
— Albert Einstein
"Kamu hanya gagal ketika kamu berhenti mencoba."
— Albert Einstein
"Jalan menuju sukses dan jalan menuju kegagalan hampir sama persis."
— Colin R. Davis
"Seberapa keras kamu bekerja menentukan seberapa jauh kamu bisa pergi."
— Elon Musk
"Jangan menunggu. Waktu tidak pernah akan sempurna."
— Napoleon Hill
"Sukses bukan soal berapa kali kamu jatuh, tapi berapa kali kamu bangkit."
— Vince Lombardi
"Ambil risiko yang lebih besar karena itulah satu-satunya cara untuk bertumbuh."
— Robin Sharma
"Orang sukses tidak lahir, mereka dibentuk."
— James Clear
"Kamu lebih berani dari yang kamu percaya, lebih kuat dari yang kamu pikirkan."
— A.A. Milne
"Masa depan milik mereka yang percaya pada indahnya mimpi mereka."
— Eleanor Roosevelt
"Satu-satunya batasan yang ada dalam hidupmu adalah yang kamu izinkan ada."
— Napoleon Hill
"Jangan hitung hari-harinya. Jadikan setiap harinya berarti."
— Muhammad Ali
"Tidak ada yang menggantikan kerja keras."
— Thomas Edison
"Percaya bahwa kamu bisa — dan kamu sudah setengah jalan."
— Theodore Roosevelt
"Bukan apa yang terjadi padamu yang menentukan hidupmu, tapi bagaimana kamu meresponsnya."
— Viktor Frankl
"Mulailah dari tempatmu sekarang. Gunakan apa yang kamu miliki. Lakukan apa yang kamu bisa."
— Arthur Ashe
"Hidup adalah 10% apa yang terjadi padamu dan 90% bagaimana kamu meresponsnya."
— Charles R. Swindoll
"Keberanian bukan tidak adanya rasa takut, tapi menilai bahwa ada hal lain yang lebih penting dari rasa takut itu."
— Ambrose Redmoon
"Jadilah perubahan yang ingin kamu lihat di dunia."
— Mahatma Gandhi
"Satu buku, satu pena, satu anak, dan satu guru bisa mengubah dunia."
— Malala Yousafzai
"Kamu tidak bisa pergi kembali dan mengubah awal, tapi kamu bisa memulai dari sini dan mengubah akhirnya."
— C.S. Lewis
"Jangan biarkan apa yang tidak bisa kamu lakukan menghalangi apa yang bisa kamu lakukan."
— John Wooden
"Bila ada kemauan pasti ada jalan. Bila tidak ada kemauan, ada-ada saja alasannya."
— Peribahasa
"Jangan bandingkan dirimu dengan orang lain. Bandingkan dirimu dengan dirimu kemarin."
— Jordan B. Peterson
"Pemenang tidak berhenti, dan yang berhenti tidak menang."
— Vince Lombardi
"Investasi terbaik yang bisa kamu buat adalah pada dirimu sendiri."
— Warren Buffett
"Jadilah seperti bambu: fleksibel dalam sikap, kuat dalam pendirian."
— Pepatah Jepang

"Gas pol bro! Jangan sampai semangat kamu kalah sama alarm pagi."
"Udah capek? Healing dulu, habis itu balik lagi ya!"
— Gaya anak zaman now
"Glow up dimulai dari yang nggak keliatan — kerja keras, belajar, bangun pagi."
"No cap, PKL itu tf kamu jadi lebih ngerti dunia kerja."
"Beneran deh, yang namanya niat itu kunci. Kalau udah ada niat, bismillah aja!"
"Mabar boleh, tapi jangan lupa laporan PKL-nya dikerjain dulu, bro!"
"Hidup tuh kayak FYP — kalau kontennya bagus, bakal dilihat banyak orang."
"Aku lelah tapi aku gaul — dan itu cukup untuk hari ini."
"Santuy tapi produktif, itu namanya level up."
"Bestie, jangan sampe kamu jadi plot twist yang nyesel di akhir cerita hidupmu."
"Real talk: yang bikin kamu stuck bukan nasib, tapi kebiasaan."
"Kalau hidup kasih lemon, bikin es teh lemon — terus jual online. Entrepreneur mindset!"
"Its giving hardworker vibes. Proud of you!"
"Low-key bangga sama kamu yang tetep semangat meski capek."
"Main sosmed boleh, tapi jangan lupa skill-nya juga diasah ya, bestie!"
"Skuy, kita buktiin kalau generasi Z bisa juga jadi profesional!"
"Kamu tuh main character di cerita hidupmu sendiri. Jangan kasih side quest ngalahin main quest."
"That's so real — gagal sekali bukan berarti game over."
"Vibes-nya harus positif terus, meski situasinya lagi minus."
"Kalau ada yang bilang kamu nggak bisa, tunjukin saja hasilnya. Biar ngomong sendiri."
"Slay dulu, nangis belakangan — eh, maksudnya usaha dulu, istirahat belakangan!"
"Kita bukan yang paling pinter, tapi kita yang paling gigih. Itu udah cukup."
"Push the limit, bro. Zona nyaman itu ranjau karir."
"Era kamu udah dimulai. Tinggal gimana kamu ngisinya."
"Bukan soal siapa yang duluan, tapi siapa yang konsisten."
"Self-improvement itu bukan sprint, tapi marathon. Jangan burnout di awal."
"Kalau motivasimu lagi hilang, remind yourself kenapa kamu mulai."
"Toxic trait: nunda kerjaan sambil scroll TikTok. Quit it bestie!"
"You're doing great sweetie, bahkan di hari yang paling absurd sekalipun."
"Jangan iri sama orang lain punya. Fokus sama proses kamu sendiri, ntar hasilnya nyusul."
"Kamu nggak harus ada di puncak untuk bisa dibilang sukses. Yang penting naik terus."
"Lelah itu tanda kamu beneran usaha. Yang nggak lelah yang perlu dipertanyain."
"Stay humble, stay hungry. Dua-duanya penting buat tumbuh."
"Produktif itu bukan soal sibuk, tapi soal tepat sasaran."
"Rezeki nggak kemana — tapi usaha tetap harus ada."
"Jangan tunggu mood bagus buat mulai. Mood mengikuti tindakan, bukan sebaliknya."
"That girl/that guy energy: bangun pagi, kerja fokus, istirahat cukup. Repeat."
"Kamu bukan terlambat. Kamu lagi di jalur yang tepat untuk versi kamu sendiri."
"Dream big, start small, act now. Formula simpel buat yang mau maju."
"Bahasa cinta dunia kerja: on time, tanggung jawab, dan nggak drama."
"Apa yang kamu tanam hari ini, kamu panen di masa depan. Pilih benih yang baik."
"Nggak ada yang sia-sia dari setiap usaha yang tulus."
"Hustle culture boleh, asal jangan lupa self-care juga ya!"
"Mager itu musuh terbesar produktivitas. Lawan dengan satu langkah pertama."
"Plot twist terbaik dalam hidupmu adalah saat kamu buktiin semua keraguan salah."
"Passion + skill + attitude = combo mematikan di dunia kerja."
"Kamu lagi nulis bab terbaik hidupmu sekarang. Jangan asal-asalan."
"No pressure, no diamond. Tekanan hari ini membentuk kamu jadi lebih keras esok hari."
"Masa muda itu modal. Jangan habiskan tanpa investasi pada diri sendiri."
"Era belajarnya sekarang. Era panen nanti. Yang penting jangan skip prosesnya."

"PKL itu singkatan dari 'Pelan-pelan Kerja, Lama-lama Bisa juga!'"
"Kata orang, ilmu itu cahaya. Berarti laporan PKL gue lampu sorot dong — nyilauin dan panas banget bikinnya."
"Tidur siang di PKL itu seni tertinggi. Seni bertahan hidup."
"Bos bilang: 'Kalau ada yang tidak jelas, tanya!' Gue tanya: 'Kapan pulang?'"
"Alarm: bunyi. Gue: denial. Nyokap: ultimatum. Akhirnya: berangkat juga."
"WiFi kantor: lemot. Semangat gue: sama."
"Kata Einstein, energi tidak bisa diciptakan atau dimusnahkan. Tapi semangat PKL gue entah kemana."
"Nulis laporan PKL itu kayak nulis novel — panjang, melelahkan, dan penuh drama."
"Kata guru: PKL bikin dewasa. Iya bener. Gue sekarang tidur lebih awal dari bokap."
"Absensi: hadir. Mental: entah kemana. Fisik: ada sih. Semangat: sedang dalam perjalanan."
"Printer kantor error persis saat deadline. Ini bukan kebetulan, ini konspirasi."
"Makan siang adalah satu-satunya waktu gue beneran semangat di kantor."
"Tugas PKL: dikerjain. Laporan: setengah jadi. Nilai: harap-harap cemas."
"Gue kerja keras setiap hari. Kerja keras melawan kantuk, maksudnya."
"Kata orang jaman dulu: berakit-rakit ke hulu. Kata gue: berangkat-berangkat ke kantor, enaknya nanti pulang."
"PKL mengajarkan gue satu hal penting: cara pura-pura sibuk dengan sangat meyakinkan."
"Ada 2 jenis manusia: yang suka Senin dan pembohong. Gue kategori dua."
"Kata bos: 'Revisi ini ya.' Kata hati gue: *insert meme skeleton*."
"Laporan PKL gue tebal banget. Sayangnya isi dan covernya aja yang bagus."
"Gue bukan malas. Gue sedang dalam mode hemat energi."
"Senin pagi: gue vs dunia. Spoiler: dunia menang."
"Tingkat kesulitan PKL: antara susah dan sangat susah, dengan interval 'kenapa gue pilih jurusan ini.'"
"Meme yang paling relatable buat anak PKL: 'Deadline esok, tidur dulu sebentar' — bangun jam 3 pagi."
"Badan di kantor, pikiran di kasur, hati di kuliner terdekat."
"Kata motivator: 'Hari ini lebih baik dari kemarin!' Kata gue: 'Kemarin gue libur.'"
"Chat grup PKL: 80% mengeluh, 15% tanya-tanya, 5% yang beneran kasih jawaban."
"Kalau capek PKL inget: setidaknya kamu nggak ujian dulu buat bisa capek ini."
"Setiap pagi gue berdoa: Ya Allah, lancarkanlah koneksi WiFi dan mood pembimbingku."
"Tanda-tanda PKL akan berakhir: 1. Laporan tebal. 2. Badan kurus. 3. Kantong kosong."
"Profesional? Iya. Tapi tetap nunggu momen yang tepat untuk diam-diam makan snack di meja kerja."
"Filosofi PKL: kalau ada jalan, jalan. Kalau tidak ada jalan, cari jalan. Kalau tetap tidak ada, tidur dulu."
"Kata bos: 'Kamu potensial!' Kata gue dalam hati: 'Potensial untuk apa? Mager?'"
"Puncak karir PKL gue: berhasil menemukan stopkontak yang nyaman buat cas HP."
"Satu hal yang bikin gue semangat PKL setiap hari: jadwal pulang."
"AC kantor: dingin banget. Semangat kerja: ternyata ikut membeku."
"Gue sudah professional: profesional pura-pura ngerti kalau lagi diterangin."
"Aneh ya, di sekolah ngantuk. Di kantor juga ngantuk. Mungkin memang bakat."
"Kata si A PKL di kantor keren. Kata si B PKL di perusahaan besar. Kata gue: yang penting selesai!"
"Kuncinya cuma satu: hadir, duduk, usaha, dan jangan sampe ketahuan ngantuk."
"PKL selesai, gue bukan orang yang sama. Gue lebih lelah, tapi lebih bijak."
"Pembimbing lagi pergi = mode santai: ON. Pembimbing balik = mode siaga: AKTIF."
"Tugas: 10 lembar. Yang selesai: 2. Yang dikira selesai: 10. Skill: meyakinkan diri sendiri."
"Filosofi hidup anak PKL: satu hari tanpa drama adalah hari yang membosankan."
"Gue bukan procrastinator. Gue hanya menunggu inspirasi yang tepat — biasanya datang H-1 deadline."
"Kalau bisa, PKL itu dikerjakan dengan sepenuh hati. Kalau tidak bisa — dikerjakan juga, pokoknya!"
"Laporan PKL: 80 halaman. Isi yang benar-benar penting: 8 halaman. Sisanya: seni merangkai kata."
"Dua hal pasti dalam hidup: kematian, pajak, dan revisi laporan PKL."
"PKL week 1: semangat. Week 2: mencoba tetap semangat. Week 3: semangat itu apa."
"Rejeki nggak kemana. Yang kemana itu semangat Senin pagi."
"PKL mengajarkan gue bahwa 'sebentar lagi' itu sangat relatif di dunia kerja."
EOT;

$lines = explode("\n", $quotesData);
$currentQuote = null;
$insertData = [];

foreach ($lines as $line) {
    $line = trim($line);
    if (empty($line)) continue;

    if (str_starts_with($line, '"')) {
        // It's a quote
        if ($currentQuote !== null) {
            $insertData[] = [
                'quote' => trim($currentQuote, '"'),
                'author' => 'Kata Pak Nando dengan nada bijak',
                'created_at' => now(),
                'updated_at' => now()
            ];
        }
        $currentQuote = $line;
    } elseif (str_starts_with($line, '—')) {
        // It's an author
        if ($currentQuote !== null) {
            $insertData[] = [
                'quote' => trim($currentQuote, '"'),
                'author' => trim(substr($line, 3)),
                'created_at' => now(),
                'updated_at' => now()
            ];
            $currentQuote = null; // Reset
        }
    } else {
        // Maybe multi-line quote or something else
        if ($currentQuote !== null) {
            $currentQuote .= ' ' . $line;
        }
    }
}

if ($currentQuote !== null) {
    $insertData[] = [
        'quote' => trim($currentQuote, '"'),
        'author' => 'Kata Pak Nando dengan nada bijak',
        'created_at' => now(),
        'updated_at' => now()
    ];
}

MotivationalQuote::insert($insertData);
echo "Successfully inserted " . count($insertData) . " quotes.\n";
