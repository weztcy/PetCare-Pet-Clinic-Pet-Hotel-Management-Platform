<?php

namespace App\Database\Seeds;

final class OperationsCatalog
{
    public const AREAS = [
        'Jakarta Selatan' => ['Jl. Benda Raya', 'Jl. Bangka XI', 'Jl. Kramat Pela', 'Jl. Haji Nawi Raya'],
        'Jakarta Barat' => ['Jl. Taman Ratu', 'Jl. Kedoya Raya', 'Jl. Puri Kencana'],
        'Tangerang Selatan' => ['Jl. Bintaro Utama', 'Jl. Pahlawan Seribu', 'Jl. Ciater Raya'],
        'Depok' => ['Jl. Siliwangi', 'Jl. Meruyung Raya', 'Jl. Tole Iskandar'],
        'Bekasi' => ['Jl. Kemang Pratama', 'Jl. Taman Galaxy', 'Jl. Pekayon Raya'],
        'Bogor' => ['Jl. Pandu Raya', 'Jl. Bangbarung Raya', 'Jl. Ahmad Yani'],
        'Bandung' => ['Jl. Ciumbuleuit', 'Jl. Taman Sari', 'Jl. Sukajadi', 'Jl. Batununggal Indah'],
        'Surabaya' => ['Jl. Darmo Permai', 'Jl. Rungkut Asri', 'Jl. Raya Prapen'],
        'Denpasar' => ['Jl. Tukad Yeh Aya', 'Jl. Teuku Umar Barat', 'Jl. Danau Poso'],
    ];

    public const PROVIDERS = [
        ['Klinik Hewan Taman Ratu', 'clinic', 'Jakarta Barat', 'verified', 'Ruang periksa kucing tenang dan antrean terpisah dari anjing. Pemeriksaan kulit dan telinga tersedia setiap hari praktik.', ['Ruang tunggu kucing', 'Laboratorium', 'Parkir']],
        ['Rumah Tiga Ekor', 'hotel', 'Jakarta Selatan', 'verified', 'Penitipan rumahan dengan ruang kucing terpisah. Porsi makanan dari rumah bisa disimpan dalam wadah berlabel.', ['Ruangan ber-AC', 'Update harian', 'Ruang isolasi']],
        ['Satwa Sore Bintaro', 'both', 'Tangerang Selatan', 'verified', 'Klinik dengan ruang observasi dan penitipan di lantai berbeda. Penitipan menyesuaikan jadwal makan serta kebiasaan dari rumah.', ['Laboratorium', 'CCTV 24 jam', 'Parkir']],
        ['Klinik Hewan Pulo Arum', 'clinic', 'Depok', 'verified', 'Melayani konsultasi kesehatan, pemeriksaan gigi dan kunjungan preventif. Bawa riwayat perawatan jika hewan sedang dalam pemantauan dokter lain.', ['Parkir', 'Apotek', 'Ruang tunggu kucing']],
        ['Paviliun Kaki Empat', 'hotel', 'Bekasi', 'verified', 'Paviliun dengan sesi bermain bergantian untuk anjing. Staf menjadwalkan waktu makan terpisah berdasarkan instruksi masing-masing pemilik.', ['Area bermain', 'CCTV 24 jam', 'Update harian']],
        ['Griya Satwa Pajajaran', 'both', 'Bogor', 'verified', 'Menangani kontrol kesehatan hewan kecil dan penitipan dengan area istirahat terpisah. Serah terima berlangsung dengan pencatatan barang bawaan.', ['Ruangan ber-AC', 'Update harian', 'Apotek']],
        ['Klinik Hewan Ciumbuleuit', 'clinic', 'Bandung', 'verified', 'Klinik lingkungan untuk pemantauan berat badan, vaksinasi berkala, serta pemeriksaan keluhan kulit dan pencernaan.', ['Laboratorium', 'Apotek', 'Parkir']],
        ['Pondok Kucing Batununggal', 'hotel', 'Bandung', 'verified', 'Ruang menginap tenang dengan rak bertingkat. Kucing yang baru datang beradaptasi dahulu di kamar masing-masing.', ['Ruang isolasi', 'Ruangan ber-AC', 'CCTV 24 jam']],
        ['Ruang Satwa Darmo', 'both', 'Surabaya', 'verified', 'Layanan pemeriksaan terjadwal dengan area penitipan untuk pemilik yang bepergian. Jadwal dokter sore tersedia pada hari kerja.', ['Laboratorium', 'Area bermain', 'Update harian']],
        ['Klinik Hewan Tukad Aya', 'clinic', 'Denpasar', 'verified', 'Klinik hewan kecil dengan reservasi per janji temu. Tim menyediakan konsultasi kunjungan pertama, kontrol, dan vaksinasi berkala.', ['Ruang tunggu kucing', 'Apotek', 'Parkir']],
        ['Paviliun Satwa Sanur', 'hotel', 'Denpasar', 'verified', 'Penitipan dengan jadwal aktivitas pagi dan sore. Pemilik menerima kabar setelah hewan mulai nyaman di ruangan.', ['Area bermain', 'Ruangan ber-AC', 'Update harian']],
        ['Praktik Hewan Siliwangi', 'clinic', 'Depok', 'pending', 'Praktik dokter hewan lingkungan dengan fokus kesehatan preventif dan pemeriksaan terjadwal.', ['Parkir', 'Ruang tunggu kucing']],
        ['Kamar Ekor Pekayon', 'hotel', 'Bekasi', 'pending', 'Penitipan harian dengan ruang istirahat individual dan rencana area bermain bergantian.', ['Area bermain', 'CCTV 24 jam']],
        ['Rumah Satwa Kencana', 'both', 'Jakarta Barat', 'rejected', 'Usulan lokasi klinik dan penitipan dengan ruang periksa serta area serah terima terpisah.', ['Ruang tunggu kucing', 'Parkir']],
    ];

    public const FIRST_NAMES = ['Adita','Afiq','Aisyah','Akmal','Amalia','Ananda','Anjani','Ardi','Arini','Astrid','Aulia','Ayu','Bayu','Benedict','Cahya','Candra','Celine','Citra','Daniel','Damar','Dewi','Dian','Dio','Eka','Elang','Elisa','Fanny','Faris','Farah','Fina','Galih','Hana','Hendra','Indah','Intan','Ismail','Jefri','Karina','Khalid','Laras','Lintang','Made','Maya','Melati','Nadya','Nara','Nia','Niken','Nurul','Putri','Rafi','Rania','Ratih','Rendi','Rika','Rizal','Santi','Sekar','Shafira','Sinta','Tara','Taufik','Tiwi','Vania','Wahyu','Wayan','Yohana','Yuni','Zaenal'];
    public const FAMILY_NAMES = ['Adinata','Alamsyah','Andini','Anindita','Ardiansyah','Arifin','Atmadja','Azzahra','Basuki','Dalimunthe','Darmawan','Dewantara','Febriani','Gautama','Gunawan','Halim','Hapsari','Hartono','Hasanah','Hidayat','Irawan','Iskandar','Jatmiko','Kamil','Kartadipura','Kartika','Kuncoro','Kusuma','Lestari','Maharani','Mahendra','Maheswari','Marpaung','Maulana','Nugraha','Pamungkas','Pangestu','Permadi','Permana','Prabasari','Pramono','Prawira','Pusparini','Rachman','Ramli','Riyadi','Sadewa','Saputri','Setiadi','Situmorang','Subekti','Suherman','Utomo','Wardani','Widodo','Widyastuti','Wibisono','Wulandari','Yulianto'];

    public const PETS = [
        'Kucing' => [
            ['Domestik shorthair', 2.8, 5.4], ['Persia', 3.2, 5.9], ['British Shorthair', 3.6, 7.0],
            ['Maine Coon', 4.7, 8.8], ['Siamese', 2.9, 5.2], ['Ragdoll', 3.5, 7.2], ['Mix Anggora', 3.0, 5.7],
        ],
        'Anjing' => [
            ['Shih Tzu', 4.0, 7.3], ['Toy Poodle', 2.4, 4.4], ['Golden Retriever', 23.0, 34.0],
            ['Beagle', 8.2, 12.4], ['Pomeranian', 2.0, 3.8], ['Anjing Bali', 11.0, 19.5], ['Welsh Corgi', 9.0, 14.5],
        ],
        'Kelinci' => [['Holland Lop', 1.2, 1.9], ['Netherland Dwarf', 0.9, 1.4], ['Rex', 1.7, 3.5]],
        'Burung' => [['Parkit', 0.03, 0.05], ['Cockatiel', 0.08, 0.12], ['Lovebird', 0.04, 0.06]],
        'Lainnya' => [['Marmut', 0.7, 1.3], ['Hamster Syrian', 0.11, 0.20]],
    ];

    public const PET_NAMES = ['Abu','Awan','Bambu','Bawang','Bebek','Bento','Biskuit','Bobi','Bolu','Bonbon','Bruno','Bubu','Cemil','Chili','Ciko','Cinca','Cleo','Cookie','Dango','Dewi','Donat','Dori','Dudu','Ebi','Emil','Filo','Gabin','Geri','Gula','Hana','Hiro','Jali','Jelly','Juno','Kacang','Keju','Kiko','Kimi','Kobi','Koda','Kopi','Kuro','Leci','Lilo','Loki','Lola','Lulu','Madu','Mango','Maple','Maru','Meli','Mimi','Miso','Mochi','Moni','Muffin','Nala','Nami','Nino','Nori','Nugget','Ocha','Odie','Oli','Opal','Oreo','Otis','Panda','Peci','Piko','Pita','Pocky','Pompom','Puding','Rara','Roti','Sage','Sasha','Sawi','Sena','Shiro','Siomay','Sora','Suki','Tahu','Taro','Tebe','Timo','Tofu','Tori','Ubi','Uma','Vito','Waffle','Wulan','Yuki','Zuzu'];

    public const SERVICES = [
        ['Konsultasi Kesehatan', 'Pemeriksaan fisik dan diskusi mengenai makan, perilaku, serta riwayat kesehatan.', 30, 145000, 'Bawa catatan kesehatan dan daftar makanan yang diberikan.'],
        ['Booster Vaksin Tahunan', 'Peninjauan buku vaksin dan pemeriksaan sebelum pemberian booster yang dijadwalkan.', 30, 285000, 'Bawa buku vaksin. Jadwal pemberian dikonfirmasi dokter setelah pemeriksaan.'],
        ['Konsultasi Kulit & Bulu', 'Evaluasi gatal, bulu rontok, atau perubahan kondisi kulit.', 45, 215000, 'Bawa foto perubahan kulit serta catatan sampo atau produk yang digunakan.'],
        ['Evaluasi Gigi & Mulut', 'Pemeriksaan mulut dan diskusi pilihan perawatan serta kontrol.', 30, 185000, 'Beri tahu klinik jika hewan sulit makan atau sulit diperiksa di sekitar mulut.'],
        ['Kontrol Pencernaan', 'Tinjauan pola makan dan evaluasi keluhan pencernaan pada kunjungan lanjutan.', 30, 165000, 'Siapkan catatan pola makan, perubahan feses dan berat badan.'],
        ['Konsultasi Nutrisi', 'Penilaian berat dan kondisi tubuh serta penyesuaian pola makan bersama pemilik.', 45, 195000, 'Catat merek, jumlah pakan dan camilan yang diberikan per hari.'],
    ];

    public const ROOMS = [
        ['Kamar Kucing Teduh', 'Kucing', '90 × 80 cm', 8, 135000, ['Rak bertingkat', 'AC', 'Kotak pasir']],
        ['Paviliun Anjing', 'Anjing', '180 × 150 cm', 5, 210000, ['Alas antiselip', 'Area bermain', 'CCTV']],
        ['Kandang Kelinci Senyap', 'Kelinci', '120 × 90 cm', 3, 115000, ['Alas padat', 'Area bersembunyi', 'Ventilasi']],
    ];

    public const ADDONS = [
        ['Sesi bermain individual', 40000, 'Sesi tambahan sesuai kenyamanan hewan dan instruksi pemilik.'],
        ['Perawatan bulu ringan', 65000, 'Penyisiran bulu dan pemeriksaan kebersihan sebelum penjemputan.'],
        ['Porsi pakan khusus dari dapur', 55000, 'Satu porsi sesuai catatan diet yang sudah dikonfirmasi.'],
        ['Antar pulang dalam area', 95000, 'Pengantaran terjadwal dalam radius layanan setelah konfirmasi alamat.'],
    ];
}
