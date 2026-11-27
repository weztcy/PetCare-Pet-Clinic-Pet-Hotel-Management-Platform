# Product Requirements Document (PRD)

## PetCare --- Pet Clinic & Pet Hotel Management Platform

**Versi:** 1.0\
**Tanggal:** 11 November 2026\
**Status:** Draft untuk validasi kebutuhan dan perencanaan pengembangan\
**Platform:** Web responsif\
**Bahasa awal:** Bahasa Indonesia\
**Zona waktu:** Asia/Jakarta (dapat dikonfigurasi per penyedia)

------------------------------------------------------------------------

## 1. Ringkasan Produk

PetCare adalah platform pengelolaan layanan hewan peliharaan yang
menghubungkan pemilik hewan, klinik hewan, dokter hewan, penyedia pet
hotel, dan administrator platform. Sistem menyatukan proses pencarian
layanan, pengelolaan profil dan rekam kesehatan hewan, pemesanan
konsultasi, reservasi penitipan, pembayaran, notifikasi, serta
pengelolaan operasional penyedia.

Produk terdiri dari tiga area utama:

1.  **Portal pemilik hewan (customer):** mencari klinik dan pet hotel,
    mengelola hewan, membuat janji konsultasi dan reservasi penitipan,
    membayar, serta melihat riwayat perawatan.
2.  **Dashboard penyedia layanan (provider):** mengelola profil
    fasilitas, dokter, jadwal, kapasitas penitipan, janji konsultasi,
    reservasi, rekam perawatan, dan transaksi.
3.  **Dashboard administrator (admin):** mengelola pengguna, penyedia,
    layanan, transaksi, moderasi, konfigurasi platform, dan laporan
    operasional.

Firebase digunakan sebagai layanan pendukung untuk push notification
dan/atau sinkronisasi status secara real-time. Data transaksi dan data
inti tetap disimpan pada MySQL melalui backend CodeIgniter.

## 2. Latar Belakang dan Masalah

Pemilik hewan sering perlu menggunakan beberapa kanal berbeda untuk
menemukan klinik, menghubungi dokter, memesan penitipan, menyimpan
catatan kesehatan, dan mengingat jadwal vaksin. Di sisi penyedia, jadwal
dokter, kapasitas kandang, data pelanggan, dan pembayaran dapat dikelola
secara terpisah sehingga berisiko menimbulkan data ganda, benturan
jadwal, atau kesalahan pencatatan.

PetCare ditujukan untuk: - Memusatkan informasi layanan klinik dan pet
hotel. - Memudahkan pemilik hewan melakukan pemesanan dengan informasi
ketersediaan yang jelas. - Menyediakan catatan kesehatan hewan yang
dapat ditelusuri. - Membantu penyedia mengelola operasional dalam satu
dashboard. - Memberikan visibilitas transaksi dan aktivitas kepada admin
platform.

## 3. Tujuan Produk dan Indikator Keberhasilan

### 3.1 Tujuan

-   Pengguna dapat menemukan dan memesan layanan tanpa harus berpindah
    kanal.
-   Penyedia dapat mengelola jadwal konsultasi dan kapasitas penitipan
    secara konsisten.
-   Riwayat kesehatan hewan tersimpan terstruktur dan dapat diakses oleh
    pemilik serta pihak berwenang.
-   Status pemesanan dan pembayaran dapat dipantau oleh seluruh pihak
    terkait.
-   Admin memiliki kontrol operasional dan pelaporan lintas penyedia.

### 3.2 Indikator keberhasilan (KPI)

Target numerik ditetapkan setelah baseline dan pilot ditentukan. KPI
yang perlu diukur: - Rasio pencarian layanan menjadi pemesanan. - Rasio
pemesanan berhasil dibandingkan pemesanan yang dimulai. - Tingkat
pembatalan dan no-show konsultasi. - Tingkat pembatalan reservasi pet
hotel. - Persentase benturan jadwal atau overbooking (target
operasional: 0). - Persentase transaksi dengan status pembayaran
tersinkron. - Persentase profil hewan yang memiliki data wajib
lengkap. - Waktu respons penyedia terhadap permintaan pemesanan. -
Jumlah tiket bantuan/keluhan per 100 transaksi. - Ketersediaan layanan
dan tingkat keberhasilan pengiriman notifikasi.

## 4. Ruang Lingkup Produk

### 4.1 Termasuk dalam MVP

-   Registrasi, login, logout, dan pengelolaan akun.
-   Role dan hak akses: customer, provider, dokter/staf provider, admin.
-   Profil hewan peliharaan.
-   Direktori klinik dan pet hotel, pencarian dan filter dasar.
-   Profil penyedia, layanan, dokter, jam operasional, dan fasilitas.
-   Janji konsultasi berdasarkan jadwal dokter.
-   Reservasi pet hotel berdasarkan tanggal, tipe kandang, dan
    kapasitas.
-   Pengelolaan status pemesanan.
-   Pembayaran dengan pencatatan status transaksi. Integrasi payment
    gateway dapat diaktifkan setelah penyedia dan metode dipilih.
-   Rekam pemeriksaan dan vaksinasi.
-   Pengingat vaksin dan notifikasi status pemesanan.
-   Dashboard provider dan admin.
-   Laporan operasional dasar.
-   Audit log untuk aktivitas penting.

### 4.2 Di luar MVP (pengembangan lanjutan)

-   Konsultasi video/telemedicine.
-   Marketplace produk makanan, obat, dan aksesori.
-   Pengantaran atau penjemputan hewan.
-   Program loyalitas, kupon kompleks, dan referral.
-   Rekomendasi klinik berbasis AI.
-   Integrasi perangkat wearable/IoT.
-   Aplikasi mobile native.
-   Multi-cabang dengan konsolidasi inventaris tingkat lanjut.
-   Asuransi hewan dan klaim asuransi.

### 4.3 Asumsi dan keputusan yang perlu divalidasi

-   Satu akun customer dapat memiliki beberapa profil hewan.
-   Satu penyedia dapat menawarkan layanan klinik, pet hotel, atau
    keduanya.
-   Penyedia bertanggung jawab atas kebenaran jadwal, layanan, harga,
    fasilitas, dan kapasitas yang dipublikasikan.
-   Pemesanan dapat menggunakan model **langsung terkonfirmasi** atau
    **menunggu persetujuan penyedia**. MVP sebaiknya mendukung keduanya
    melalui konfigurasi per layanan.
-   Pembayaran online memerlukan pemilihan payment gateway, skema
    settlement, biaya platform, dan kebijakan refund.
-   Data medis hewan bukan pengganti diagnosis dokter hewan. Catatan
    yang dimasukkan pengguna harus dibedakan dari catatan profesional.

## 5. Pengguna, Peran, dan Hak Akses

  -------------------------------------------------------------------------
  Peran                   Deskripsi                 Hak akses utama
  ----------------------- ------------------------- -----------------------
  Pengunjung              Belum login               Melihat halaman publik,
                                                    mencari penyedia,
                                                    melihat profil dan
                                                    layanan

  Customer                Pemilik/wali hewan        Mengelola akun dan
                                                    hewan, membuat
                                                    pemesanan, membayar,
                                                    melihat riwayat

  Provider Owner/Manager  Pemilik/pengelola klinik  Mengelola profil
                          atau pet hotel            penyedia, staf,
                                                    layanan, jadwal,
                                                    kapasitas, pemesanan,
                                                    transaksi, laporan

  Dokter Hewan            Profesional klinik        Melihat janji yang
                                                    ditugaskan, mengakses
                                                    data relevan hewan,
                                                    menulis catatan
                                                    pemeriksaan dan
                                                    vaksinasi

  Staf Provider           Resepsionis/perawat/pet   Mengelola check-in/out,
                          hotel                     status reservasi, dan
                                                    data operasional sesuai
                                                    izin

  Admin Platform          Pengelola PetCare         Mengelola akun,
                                                    penyedia, transaksi,
                                                    konfigurasi, laporan,
                                                    dan penanganan masalah

  Super Admin             Pengelola hak istimewa    Semua hak admin,
                                                    termasuk pengaturan
                                                    role dan konfigurasi
                                                    sensitif
  -------------------------------------------------------------------------

**Aturan akses:** - Customer hanya dapat mengubah profil hewan dan data
pemesanannya sendiri. - Provider hanya dapat mengakses data
customer/hewan yang terkait dengan pemesanan atau relasi layanan yang
sah. - Dokter hanya dapat mengakses janji dan rekam kesehatan yang
menjadi kewenangannya. - Staf provider memperoleh izin minimum sesuai
tugas. - Admin dapat melakukan tindakan lintas platform; tindakan
sensitif harus tercatat dalam audit log. - Penghapusan akun/data
mengikuti kebijakan retensi, kewajiban hukum, dan kebutuhan rekam
transaksi.

## 6. Alur Pengguna Utama

### 6.1 Customer

1.  Pengunjung membuka PetCare dan mencari klinik atau pet hotel.
2.  Pengunjung melihat detail penyedia, layanan, dokter, jadwal,
    fasilitas, harga, dan kebijakan.
3.  Pengunjung mendaftar atau login untuk melanjutkan pemesanan.
4.  Customer menambahkan atau memilih profil hewan.
5.  Customer memilih layanan, waktu/tanggal, dan mengisi informasi
    tambahan.
6.  Sistem memvalidasi jadwal atau kapasitas.
7.  Sistem membuat pemesanan dengan status awal yang sesuai.
8.  Customer melakukan pembayaran jika diwajibkan.
9.  Customer menerima notifikasi perubahan status.
10. Customer melihat detail pemesanan dan riwayat layanan.

### 6.2 Konsultasi klinik

1.  Customer memilih klinik dan jenis konsultasi.
2.  Sistem menampilkan dokter yang melayani dan slot tersedia.
3.  Customer memilih dokter, tanggal, dan slot waktu.
4.  Sistem mengunci slot sementara selama proses checkout dengan batas
    waktu.
5.  Setelah permintaan dikirim/pembayaran selesai, status menjadi
    menunggu konfirmasi atau terkonfirmasi sesuai konfigurasi.
6.  Provider menerima dan memproses janji.
7.  Dokter melakukan pemeriksaan dan mengisi catatan.
8.  Customer dapat melihat ringkasan pemeriksaan dan tindak lanjut.

### 6.3 Reservasi pet hotel

1.  Customer memilih pet hotel, tanggal check-in/check-out, jumlah
    hewan, dan tipe kandang.
2.  Sistem menghitung durasi dan memeriksa kapasitas per malam/periode.
3.  Customer memilih opsi tambahan jika tersedia.
4.  Sistem menampilkan ringkasan biaya dan kebijakan pembatalan.
5.  Customer mengirim reservasi dan melakukan pembayaran/deposit sesuai
    kebijakan.
6.  Provider menyetujui atau sistem mengonfirmasi otomatis.
7.  Saat kedatangan, staf memproses check-in dan mencatat kondisi awal
    hewan.
8.  Selama penitipan, staf dapat menambahkan catatan/perkembangan.
9.  Saat pengambilan, staf memproses check-out dan biaya tambahan yang
    sah.
10. Customer menerima ringkasan masa penitipan dan status akhir.

## 7. Persyaratan Fungsional

Prioritas: **P0 = wajib MVP**, **P1 = penting setelah alur inti
stabil**, **P2 = pengembangan lanjutan**.

### 7.1 Akun dan Autentikasi

  ----------------------------------------------------------------------------
  ID                Fungsionalitas    Persyaratan/perilaku   Prioritas
                                      sistem                 
  ----------------- ----------------- ---------------------- -----------------
  AUTH-01           Registrasi        Pengguna mendaftar     P0
                                      menggunakan nama,      
                                      email/nomor telepon,   
                                      dan kata sandi; sistem 
                                      memvalidasi format dan 
                                      keunikan identitas     

  AUTH-02           Verifikasi        Sistem dapat mengirim  P0
                                      verifikasi email atau  
                                      OTP sesuai kanal yang  
                                      dipilih                

  AUTH-03           Login/logout      Pengguna dapat login   P0
                                      dan logout dengan      
                                      sesi/token yang aman   

  AUTH-04           Lupa kata sandi   Pengguna dapat meminta P0
                                      tautan/OTP reset yang  
                                      memiliki masa berlaku  

  AUTH-05           Profil akun       Customer dapat melihat P0
                                      dan memperbarui nama,  
                                      kontak, foto, dan      
                                      alamat                 

  AUTH-06           Role pengguna     Sistem menerapkan      P0
                                      role-based access      
                                      control pada API dan   
                                      UI                     

  AUTH-07           Undangan staf     Provider Manager dapat P1
                                      mengundang staf dan    
                                      menentukan peran/izin  

  AUTH-08           Penonaktifan akun Admin dapat            P0
                                      menonaktifkan akun     
                                      dengan alasan dan      
                                      jejak audit            
  ----------------------------------------------------------------------------

### 7.2 Profil Hewan Peliharaan

  ----------------------------------------------------------------------------
  ID                Fungsionalitas    Persyaratan/perilaku   Prioritas
                                      sistem                 
  ----------------- ----------------- ---------------------- -----------------
  PET-01            Tambah hewan      Customer dapat         P0
                                      menambahkan beberapa   
                                      hewan                  

  PET-02            Data dasar        Data minimal: nama,    P0
                                      jenis/spesies, ras,    
                                      tanggal lahir atau     
                                      perkiraan umur, jenis  
                                      kelamin, berat badan,  
                                      foto                   

  PET-03            Data kesehatan    Customer dapat         P0
                                      memasukkan alergi,     
                                      kondisi khusus, obat   
                                      yang sedang digunakan, 
                                      riwayat penyakit, dan  
                                      catatan penting        

  PET-04            Perbarui profil   Customer dapat         P0
                                      memperbarui data dan   
                                      melihat waktu          
                                      pembaruan              

  PET-05            Arsip hewan       Customer dapat         P1
                                      menandai hewan tidak   
                                      aktif/meninggal tanpa  
                                      menghilangkan riwayat  
                                      transaksi              

  PET-06            Dokumen           Customer dapat         P1
                                      mengunggah dokumen     
                                      relevan seperti buku   
                                      vaksin atau hasil      
                                      pemeriksaan            

  PET-07            Validasi data     Sistem memvalidasi     P0
                                      berat badan, tanggal,  
                                      ukuran file, tipe      
                                      file, dan panjang teks 
  ----------------------------------------------------------------------------

### 7.3 Direktori dan Pencarian Penyedia

  ----------------------------------------------------------------------------
  ID                Fungsionalitas    Persyaratan/perilaku   Prioritas
                                      sistem                 
  ----------------- ----------------- ---------------------- -----------------
  DIR-01            Daftar penyedia   Menampilkan klinik dan P0
                                      pet hotel yang         
                                      berstatus              
                                      aktif/terverifikasi    

  DIR-02            Pencarian         Pencarian berdasarkan  P0
                                      nama penyedia,         
                                      layanan, dan lokasi    

  DIR-03            Filter klinik     Filter lokasi, jenis   P1
                                      layanan, dokter,       
                                      jadwal, dan rentang    
                                      harga                  

  DIR-04            Filter pet hotel  Filter lokasi,         P0
                                      tanggal, tipe kandang, 
                                      fasilitas, dan kisaran 
                                      harga                  

  DIR-05            Detail penyedia   Menampilkan alamat,    P0
                                      kontak, jam            
                                      operasional,           
                                      deskripsi, foto,       
                                      layanan, harga,        
                                      kebijakan, dan status  
                                      verifikasi             

  DIR-06            Peta              Menampilkan lokasi     P1
                                      penyedia pada peta     
                                      bila integrasi peta    
                                      tersedia               

  DIR-07            Status            Menampilkan informasi  P0
                    operasional       jam layanan; tidak     
                                      boleh menyimpulkan     
                                      ketersediaan slot      
                                      hanya dari status buka 

  DIR-08            Ulasan            Customer yang memiliki P2
                                      transaksi selesai      
                                      dapat memberi          
                                      rating/ulasan;         
                                      provider dapat         
                                      menanggapi             
  ----------------------------------------------------------------------------

### 7.4 Manajemen Klinik, Dokter, dan Jadwal

  ----------------------------------------------------------------------------
  ID                Fungsionalitas    Persyaratan/perilaku   Prioritas
                                      sistem                 
  ----------------- ----------------- ---------------------- -----------------
  CLN-01            Profil klinik     Provider mengelola     P0
                                      nama, deskripsi,       
                                      alamat, kontak, jam    
                                      operasional, foto, dan 
                                      dokumen                
                                      legal/verifikasi       

  CLN-02            Data dokter       Provider               P0
                                      menambah/mengubah      
                                      dokter, spesialisasi,  
                                      bio, foto, dan status  
                                      aktif                  

  CLN-03            Layanan klinik    Provider mengelola     P0
                                      jenis                  
                                      konsultasi/tindakan,   
                                      durasi, harga, dan     
                                      persyaratan            

  CLN-04            Jadwal praktik    Provider menetapkan    P0
                                      hari, jam praktik,     
                                      durasi slot, jeda, dan 
                                      kapasitas per slot     

  CLN-05            Pengecualian      Provider dapat menutup P0
                    jadwal            jadwal untuk libur,    
                                      cuti, atau keadaan     
                                      khusus                 

  CLN-06            Penugasan dokter  Janji dapat diarahkan  P0
                                      ke dokter tertentu     
                                      atau antrean klinik    
                                      sesuai konfigurasi     

  CLN-07            Cegah benturan    Sistem mencegah dua    P0
                                      janji mengambil        
                                      kapasitas slot yang    
                                      sama                   

  CLN-08            Perubahan jadwal  Provider dapat         P1
                                      mengusulkan perubahan  
                                      jadwal; customer       
                                      menerima notifikasi    
                                      dan pilihan konfirmasi 
                                      sesuai kebijakan       
  ----------------------------------------------------------------------------

### 7.5 Janji Konsultasi

  -----------------------------------------------------------------------------
  ID                Fungsionalitas    Persyaratan/perilaku    Prioritas
                                      sistem                  
  ----------------- ----------------- ----------------------- -----------------
  APT-01            Buat janji        Customer memilih        P0
                                      klinik, layanan, hewan, 
                                      dokter (jika ada),      
                                      tanggal, dan slot       

  APT-02            Ketersediaan slot Slot hanya ditawarkan   P0
                                      jika jadwal aktif dan   
                                      kapasitas masih         
                                      tersedia                

  APT-03            Hold slot         Slot dapat dikunci      P0
                                      sementara saat          
                                      checkout; hold          
                                      kedaluwarsa otomatis    
                                      bila tidak diselesaikan 

  APT-04            Konfirmasi        Sistem mendukung        P0
                                      konfirmasi otomatis     
                                      atau persetujuan        
                                      provider                

  APT-05            Status janji      Status minimal: draft,  P0
                                      pending_confirmation,   
                                      awaiting_payment,       
                                      confirmed, checked_in,  
                                      in_progress, completed, 
                                      cancelled, rejected,    
                                      no_show, expired        

  APT-06            Pembatalan        Customer/provider dapat P0
                                      membatalkan sesuai      
                                      aturan; alasan dan      
                                      konsekuensi biaya       
                                      dicatat                 

  APT-07            Penjadwalan ulang Customer mengajukan     P1
                                      slot baru; sistem       
                                      memvalidasi             
                                      ketersediaan dan        
                                      mencatat perubahan      

  APT-08            Check-in          Staf menandai           P0
                                      customer/hewan telah    
                                      hadir                   

  APT-09            No-show           Provider dapat menandai P1
                                      no-show setelah batas   
                                      waktu yang ditentukan   

  APT-10            Detail janji      Menampilkan kode        P0
                                      booking, hewan,         
                                      layanan, dokter, waktu, 
                                      lokasi, biaya, dan      
                                      status                  
  -----------------------------------------------------------------------------

### 7.6 Pet Hotel dan Kapasitas

  -----------------------------------------------------------------------------
  ID                Fungsionalitas    Persyaratan/perilaku    Prioritas
                                      sistem                  
  ----------------- ----------------- ----------------------- -----------------
  HTR-01            Profil pet hotel  Provider mengelola      P0
                                      deskripsi, alamat, jam  
                                      check-in/out, kontak,   
                                      foto, dan kebijakan     

  HTR-02            Tipe kandang      Provider membuat tipe   P0
                                      kandang beserta         
                                      kapasitas,              
                                      ukuran/kelas,           
                                      fasilitas, dan harga    

  HTR-03            Inventaris        Provider menetapkan     P0
                    kapasitas         jumlah unit/kapasitas   
                                      tersedia per tipe       
                                      kandang                 

  HTR-04            Kalender          Sistem menampilkan      P0
                    ketersediaan      ketersediaan untuk      
                                      rentang tanggal yang    
                                      diminta                 

  HTR-05            Hitung durasi     Sistem menghitung       P0
                                      malam/hari berdasarkan  
                                      aturan check-in dan     
                                      check-out yang          
                                      ditetapkan provider     

  HTR-06            Validasi          Sistem memastikan       P0
                    kapasitas         jumlah reservasi aktif  
                                      tidak melebihi          
                                      kapasitas pada setiap   
                                      malam yang terlibat     

  HTR-07            Data penitipan    Customer mengisi hewan, P0
                                      tanggal, tipe kandang,  
                                      kebutuhan khusus,       
                                      kontak darurat, dan     
                                      catatan                 

  HTR-08            Add-on            Provider dapat          P1
                                      menawarkan layanan      
                                      tambahan seperti        
                                      grooming atau makanan   
                                      khusus                  

  HTR-09            Check-in/out      Staf mencatat waktu     P0
                                      aktual, kondisi         
                                      awal/akhir, barang      
                                      bawaan, dan catatan     

  HTR-10            Catatan selama    Staf dapat menambahkan  P1
                    menginap          pembaruan kondisi,      
                                      aktivitas, makan, atau  
                                      kejadian penting        

  HTR-11            Overstay/biaya    Sistem dapat mencatat   P1
                    tambahan          biaya tambahan dengan   
                                      alasan dan persetujuan  
                                      sesuai kebijakan        

  HTR-12            Status reservasi  Status minimal:         P0
                                      pending_confirmation,   
                                      awaiting_payment,       
                                      confirmed, checked_in,  
                                      checked_out, cancelled, 
                                      rejected, expired       
  -----------------------------------------------------------------------------

### 7.7 Rekam Medis, Vaksinasi, dan Pengingat

  ----------------------------------------------------------------------------
  ID                Fungsionalitas    Persyaratan/perilaku   Prioritas
                                      sistem                 
  ----------------- ----------------- ---------------------- -----------------
  MED-01            Catatan           Dokter mencatat        P0
                    pemeriksaan       tanggal, keluhan,      
                                      pemeriksaan, temuan,   
                                      diagnosis, tindakan,   
                                      resep/instruksi, dan   
                                      tindak lanjut          

  MED-02            Riwayat           Customer dapat melihat P0
                    pemeriksaan       catatan pemeriksaan    
                                      yang telah             
                                      dipublikasikan dokter  

  MED-03            Catatan internal  Dokter dapat menyimpan P1
                                      catatan internal yang  
                                      tidak ditampilkan ke   
                                      customer jika          
                                      diperlukan             

  MED-04            Vaksinasi         Dokter/staf berwenang  P0
                                      mencatat jenis vaksin, 
                                      tanggal pemberian,     
                                      batch (opsional),      
                                      pemberi, dan tanggal   
                                      berikutnya             

  MED-05            Pengingat vaksin  Sistem membuat         P0
                                      pengingat berdasarkan  
                                      tanggal vaksin         
                                      berikutnya dan         
                                      preferensi notifikasi  

  MED-06            Lampiran medis    Dokter dapat           P1
                                      melampirkan hasil      
                                      pemeriksaan/dokumen    

  MED-07            Koreksi rekam     Catatan medis tidak    P0
                    medis             dihapus diam-diam;     
                                      koreksi dibuat sebagai 
                                      revisi dengan          
                                      identitas dan waktu    
                                      perubahan              

  MED-08            Asal data         Sistem membedakan data P0
                                      yang diinput customer  
                                      dengan catatan         
                                      profesional dari       
                                      klinik                 
  ----------------------------------------------------------------------------

### 7.8 Pembayaran dan Transaksi

  ----------------------------------------------------------------------------
  ID                Fungsionalitas    Persyaratan/perilaku   Prioritas
                                      sistem                 
  ----------------- ----------------- ---------------------- -----------------
  PAY-01            Ringkasan biaya   Sistem menampilkan     P0
                                      rincian harga layanan, 
                                      durasi, add-on,        
                                      pajak/biaya, diskon,   
                                      dan total jika berlaku 

  PAY-02            Metode pembayaran Sistem mendukung       P0
                                      konfigurasi metode     
                                      pembayaran manual      
                                      dan/atau payment       
                                      gateway                

  PAY-03            Status pembayaran Status minimal:        P0
                                      unpaid, pending, paid, 
                                      failed, expired,       
                                      partially_refunded,    
                                      refunded               

  PAY-04            Konfirmasi        Status dari gateway    P0
                    pembayaran        diverifikasi melalui   
                                      callback/webhook       
                                      backend; jangan hanya  
                                      mempercayai redirect   
                                      browser                

  PAY-05            Bukti pembayaran  Customer dapat         P1
                                      melihat/unduh bukti    
                                      transaksi              

  PAY-06            Refund            Admin/provider         P1
                                      berwenang memproses    
                                      refund sesuai          
                                      kebijakan dan mencatat 
                                      alasan                 

  PAY-07            Rekonsiliasi      Admin dapat            P1
                                      mencocokkan transaksi  
                                      internal dengan        
                                      laporan gateway        

  PAY-08            Pembayaran di     Jika diaktifkan,       P1
                    tempat            provider dapat         
                                      mencatat pembayaran    
                                      offline dan bukti      
                                      penerimaan             

  PAY-09            Biaya platform    Sistem mendukung       P2
                                      konfigurasi            
                                      komisi/biaya platform  
                                      per layanan atau       
                                      provider               
  ----------------------------------------------------------------------------

### 7.9 Notifikasi

  ----------------------------------------------------------------------------
  ID                Fungsionalitas    Persyaratan/perilaku   Prioritas
                                      sistem                 
  ----------------- ----------------- ---------------------- -----------------
  NOT-01            Notifikasi in-app Sistem menampilkan     P0
                                      daftar notifikasi dan  
                                      status telah dibaca    

  NOT-02            Konfirmasi        Customer menerima      P0
                    booking           notifikasi saat        
                                      janji/reservasi        
                                      dibuat, disetujui,     
                                      ditolak, atau          
                                      dibatalkan             

  NOT-03            Pengingat jadwal  Sistem mengirim        P0
                                      pengingat sebelum      
                                      konsultasi dan         
                                      check-in sesuai        
                                      konfigurasi            

  NOT-04            Pengingat vaksin  Sistem mengirim        P0
                                      pengingat vaksin       
                                      berdasarkan tanggal    
                                      berikutnya             

  NOT-05            Push notification Firebase Cloud         P1
                                      Messaging digunakan    
                                      untuk push             
                                      notification pada      
                                      perangkat/browser yang 
                                      mengizinkan            

  NOT-06            Preferensi        Customer dapat         P1
                    notifikasi        mengatur kanal dan     
                                      jenis notifikasi yang  
                                      diizinkan              

  NOT-07            Kegagalan         Sistem mencatat        P1
                    pengiriman        kegagalan dan dapat    
                                      mencoba ulang secara   
                                      terbatas               
  ----------------------------------------------------------------------------

### 7.10 Dashboard Provider

  ----------------------------------------------------------------------------
  ID                Fungsionalitas    Persyaratan/perilaku   Prioritas
                                      sistem                 
  ----------------- ----------------- ---------------------- -----------------
  PRO-01            Ringkasan         Menampilkan janji hari P0
                    dashboard         ini, reservasi aktif,  
                                      check-in/out,          
                                      transaksi, dan tugas   
                                      yang perlu             
                                      ditindaklanjuti        

  PRO-02            Kelola layanan    Provider membuat,      P0
                                      mengubah,              
                                      mengaktifkan, dan      
                                      menonaktifkan layanan  

  PRO-03            Kelola jadwal     Provider mengatur      P0
                                      jadwal dokter dan      
                                      pengecualian           

  PRO-04            Kelola reservasi  Provider memfilter,    P0
                                      melihat detail,        
                                      menyetujui, menolak,   
                                      membatalkan, dan       
                                      memperbarui status     
                                      booking                

  PRO-05            Kelola fasilitas  Provider mengelola     P0
                                      tipe kandang,          
                                      fasilitas, foto, dan   
                                      kapasitas              

  PRO-06            Kelola staf       Manager mengundang     P1
                                      staf dan mengatur izin 

  PRO-07            Data              Provider melihat data  P0
                    customer/hewan    yang terkait dengan    
                                      booking dan sesuai hak 
                                      akses                  

  PRO-08            Rekam layanan     Dokter/staf berwenang  P0
                                      membuat catatan        
                                      pemeriksaan, vaksin,   
                                      check-in, dan          
                                      check-out              

  PRO-09            Transaksi         Provider melihat       P0
                                      transaksi dan status   
                                      pembayaran yang        
                                      terkait dengan         
                                      penyedianya            

  PRO-10            Laporan           Provider melihat       P1
                                      ringkasan pemesanan,   
                                      pendapatan, okupansi,  
                                      dan layanan populer    
  ----------------------------------------------------------------------------

### 7.11 Dashboard Admin

  ----------------------------------------------------------------------------
  ID                Fungsionalitas    Persyaratan/perilaku   Prioritas
                                      sistem                 
  ----------------- ----------------- ---------------------- -----------------
  ADM-01            Ringkasan         Menampilkan jumlah     P0
                    platform          customer, provider     
                                      aktif, booking,        
                                      transaksi, dan         
                                      indikator operasional  

  ADM-02            Kelola pengguna   Admin mencari,         P0
                                      melihat,               
                                      menonaktifkan, dan     
                                      mengaktifkan akun      

  ADM-03            Kelola provider   Admin meninjau         P0
                                      pendaftaran,           
                                      memverifikasi dokumen, 
                                      menyetujui, menolak,   
                                      menangguhkan, dan      
                                      mengaktifkan provider  

  ADM-04            Kelola kategori   Admin mengelola        P1
                                      kategori hewan,        
                                      layanan, dan atribut   
                                      direktori              

  ADM-05            Kelola transaksi  Admin mencari          P0
                                      transaksi, memeriksa   
                                      status, dan menangani  
                                      kasus                  
                                      pembayaran/refund      
                                      sesuai izin            

  ADM-06            Kelola konten     Admin mengelola        P1
                                      banner, halaman        
                                      bantuan, syarat, dan   
                                      kebijakan              

  ADM-07            Laporan           Admin melihat laporan  P0
                                      booking, pendapatan,   
                                      provider, pembatalan,  
                                      dan aktivitas          

  ADM-08            Audit log         Admin melihat catatan  P0
                                      tindakan penting oleh  
                                      admin/provider/staf    

  ADM-09            Penanganan        Admin mencatat dan     P1
                    keluhan           memperbarui status     
                                      tiket/keluhan          

  ADM-10            Konfigurasi       Admin mengelola        P1
                                      parameter seperti      
                                      batas hold slot,       
                                      pengingat, dan         
                                      kebijakan platform     
  ----------------------------------------------------------------------------

## 8. Aturan Bisnis

### 8.1 Pemesanan konsultasi

-   Slot konsultasi memiliki tanggal, waktu mulai/selesai, dokter atau
    resource, dan kapasitas.
-   Sistem harus memeriksa ketersediaan kembali pada saat booking
    dikonfirmasi, bukan hanya ketika kalender ditampilkan.
-   Slot yang sedang di-hold tidak boleh diambil pengguna lain sampai
    hold kedaluwarsa.
-   Hold memiliki batas waktu yang dapat dikonfigurasi, misalnya 10--15
    menit.
-   Pemesanan tidak dapat dibuat pada jadwal yang ditutup atau di luar
    jam praktik.
-   Perubahan jadwal harus menyimpan histori waktu dan pelaku perubahan.

### 8.2 Reservasi pet hotel

-   Kapasitas dihitung per tipe kandang dan per malam dalam rentang
    check-in sampai sebelum tanggal check-out.
-   Check-out pada tanggal tertentu tidak otomatis menggunakan kapasitas
    malam berikutnya.
-   Reservasi yang pending hanya mengurangi kapasitas selama masa hold
    atau sesuai kebijakan provider.
-   Transaksi kedaluwarsa harus melepaskan kapasitas/slot yang ditahan.
-   Sistem harus mendukung kebutuhan satu hewan satu kandang atau
    beberapa hewan dalam satu kandang hanya jika kebijakan provider
    mengizinkan.
-   Kebijakan vaksin, usia minimum, jenis hewan, dan persyaratan
    kesehatan dapat ditentukan provider.

### 8.3 Pembatalan dan refund

-   Kebijakan pembatalan ditampilkan sebelum customer mengirim
    pemesanan.
-   Biaya pembatalan/refund dihitung berdasarkan kebijakan yang berlaku
    saat booking dibuat.
-   Perubahan kebijakan provider tidak boleh mengubah ketentuan booking
    yang sudah dikonfirmasi secara retroaktif.
-   Setiap refund memiliki status, nominal, alasan, waktu, dan pelaku.

### 8.4 Rekam kesehatan

-   Data yang dibuat dokter harus memiliki identitas pencatat dan
    timestamp.
-   Customer tidak boleh mengubah catatan profesional.
-   Koreksi dilakukan melalui mekanisme revisi atau addendum.
-   Akses rekam kesehatan dibatasi pada pemilik dan provider yang
    memiliki relasi layanan sah.
-   Pengingat vaksin bukan diagnosis atau rekomendasi medis otomatis.

### 8.5 Verifikasi provider

-   Provider yang belum disetujui tidak tampil pada pencarian publik dan
    tidak dapat menerima booking.
-   Admin dapat meminta perbaikan dokumen.
-   Perubahan status provider dicatat dalam audit log.

## 9. Persyaratan Non-Fungsional

  -----------------------------------------------------------------------
  Area                                Persyaratan
  ----------------------------------- -----------------------------------
  Keamanan                            HTTPS, password hashing yang kuat,
                                      validasi server-side, proteksi
                                      CSRF/XSS/SQL injection, rate
                                      limiting, dan kontrol akses per
                                      resource

  Privasi                             Data customer dan rekam kesehatan
                                      hewan hanya dapat diakses sesuai
                                      izin; sediakan kebijakan privasi
                                      dan persetujuan penggunaan data

  Kinerja                             Target awal: 95% request API umum
                                      selesai di bawah 2 detik pada beban
                                      normal; endpoint pencarian dapat
                                      memakai pagination dan indeks

  Skalabilitas                        Backend stateless sejauh mungkin;
                                      proses notifikasi dan tugas
                                      terjadwal dapat dipisahkan ke
                                      queue/worker

  Ketersediaan                        Target awal ketersediaan 99,5% per
                                      bulan setelah fase produksi stabil

  Konsistensi                         Booking, kapasitas, dan pembayaran
                                      harus menggunakan transaksi
                                      database serta mekanisme
                                      idempotensi

  Auditabilitas                       Perubahan jadwal, status booking,
                                      pembayaran, rekam medis, dan hak
                                      akses tercatat

  Kompatibilitas                      Mendukung versi modern Chrome,
                                      Edge, Firefox, Safari, serta
                                      tampilan mobile dan desktop

  Aksesibilitas                       Form memiliki label, navigasi
                                      keyboard, kontras memadai, dan
                                      pesan error yang jelas

  Backup                              Backup database terjadwal, retensi
                                      ditetapkan, dan uji pemulihan
                                      dilakukan berkala

  Observabilitas                      Logging terstruktur, pemantauan
                                      error, metrik API, dan notifikasi
                                      untuk kegagalan job penting

  Maintainability                     Kode TypeScript/PHP terstruktur,
                                      dokumentasi API, migrasi database,
                                      dan automated tests
  -----------------------------------------------------------------------

## 10. Arsitektur Teknis Tingkat Tinggi

### 10.1 Komponen

-   **Frontend:** React.js + TypeScript + Tailwind CSS.
-   **Backend API:** PHP + CodeIgniter, menyediakan REST API berbasis
    JSON.
-   **Database utama:** MySQL untuk akun, provider, hewan, jadwal,
    booking, rekam kesehatan, transaksi, dan audit log.
-   **Firebase:** Firebase Cloud Messaging untuk push notification;
    Firebase Realtime Database/Firestore hanya jika diperlukan untuk
    sinkronisasi status non-transaksional.
-   **Infrastructure:** Docker dan Docker Compose untuk lingkungan
    development/staging; production menggunakan konfigurasi deployment
    yang terkontrol.
-   **File storage:** Object storage atau layanan file terkelola untuk
    foto dan dokumen; simpan metadata dan URL/objek file di MySQL.
    Jangan menjadikan filesystem container sebagai penyimpanan permanen.

### 10.2 Prinsip integrasi

1.  React berkomunikasi dengan CodeIgniter melalui HTTPS REST API.
2.  CodeIgniter menjadi sumber kebenaran (source of truth) untuk data
    bisnis dan transaksi.
3.  MySQL menyimpan status booking dan pembayaran.
4.  Firebase digunakan untuk mengirim notifikasi atau memublikasikan
    pembaruan status setelah backend memvalidasi perubahan.
5.  Webhook payment gateway diterima backend, diverifikasi, lalu status
    transaksi diperbarui secara idempotent.
6.  Jangan menyimpan rahasia server atau kredensial admin pada frontend.
7.  Operasi yang memengaruhi kapasitas harus dijalankan secara atomik di
    database.

### 10.3 Rekomendasi modul backend

-   Authentication & Authorization
-   User & Role Management
-   Provider Management
-   Pet Profile
-   Service Catalog
-   Doctor & Schedule
-   Appointment
-   Pet Hotel & Kennel Inventory
-   Boarding Reservation
-   Medical Record & Vaccination
-   Payment & Refund
-   Notification
-   Reporting
-   Audit Log
-   File Management
-   Admin Configuration

## 11. Model Data Konseptual

Entitas utama dan relasi konseptual:

  -----------------------------------------------------------------------
  Entitas                 Atribut inti            Relasi penting
  ----------------------- ----------------------- -----------------------
  users                   id, name, email, phone, memiliki role dan
                          password_hash, status   profil

  roles / permissions     id, name,               many-to-many dengan
                          permission_key          users

  customer_profiles       user_id, address,       satu user customer
                          contact_preferences     

  providers               id, name, type,         dimiliki/dioperasikan
                          address,                user
                          verification_status,    
                          status                  

  provider_members        provider_id, user_id,   staf provider
                          role_id                 

  pets                    id, owner_user_id,      dimiliki customer
                          name, species, breed,   
                          birth_date, sex, weight 

  pet_health_profiles     pet_id, allergies,      satu/lebih catatan
                          conditions,             kesehatan
                          medications, notes      

  provider_services       id, provider_id,        milik provider
                          service_type, name,     
                          duration, price, status 

  doctors                 id, provider_id, name,  terhubung ke jadwal
                          specialization, status  

  doctor_schedules        id, doctor_id,          memiliki slot
                          weekday/date,           
                          start_time, end_time,   
                          slot_duration, capacity 

  schedule_exceptions     id, doctor_id, date,    pengecualian jadwal
                          start_time, end_time,   
                          reason                  

  appointments            id, customer_id,        satu pemesanan
                          pet_id, provider_id,    konsultasi
                          doctor_id, service_id,  
                          start_at, end_at,       
                          status                  

  kennel_types            id, provider_id, name,  tipe kandang
                          capacity,               
                          price_per_night,        
                          facilities              

  kennel_inventory        id, kennel_type_id,     kapasitas per tanggal
                          date, total_units,      
                          blocked_units           

  boarding_reservations   id, customer_id,        reservasi penitipan
                          pet_id, provider_id,    
                          kennel_type_id,         
                          check_in, check_out,    
                          status                  

  boarding_updates        id, reservation_id,     pembaruan selama
                          created_by,             penitipan
                          update_type, note,      
                          created_at              

  medical_records         id, pet_id,             catatan pemeriksaan
                          provider_id, doctor_id, 
                          appointment_id,         
                          findings, diagnosis,    
                          treatment, visibility   

  vaccinations            id, pet_id,             riwayat vaksin
                          vaccine_name,           
                          administered_at,        
                          next_due_at,            
                          provider_id,            
                          recorded_by             

  payments                id, booking_type,       pembayaran
                          booking_id, amount,     
                          currency, method,       
                          status,                 
                          gateway_reference       

  refunds                 id, payment_id, amount, pengembalian dana
                          reason, status,         
                          processed_by            

  notifications           id, user_id, type,      notifikasi pengguna
                          title, body, read_at,   
                          sent_at                 

  device_tokens           id, user_id, token,     token push
                          platform, last_seen_at  

  reviews                 id, customer_id,        ulasan transaksi
                          provider_id,            
                          booking_id, rating,     
                          comment, status         

  audit_logs              id, actor_id, action,   jejak aktivitas
                          entity_type, entity_id, 
                          before_data,            
                          after_data, created_at  
  -----------------------------------------------------------------------

**Catatan desain data:** - Gunakan UUID/ULID atau integer ID yang
konsisten dan tidak terekspos sebagai satu-satunya kontrol keamanan. -
Gunakan `DECIMAL` untuk nominal uang dan `DATETIME`/timestamp dengan
aturan zona waktu yang konsisten. - Booking sebaiknya memiliki snapshot
harga dan kebijakan pada saat transaksi. - Gunakan foreign key, indeks
untuk kolom pencarian/filter, serta soft delete hanya pada data yang
memang membutuhkannya. - Model kapasitas pet hotel perlu dirinci saat
desain database fisik; hindari hanya menyimpan angka ketersediaan
agregat tanpa histori reservasi.

## 12. Status dan Transisi

### 12.1 Appointment

`draft → pending_confirmation → awaiting_payment → confirmed → checked_in → in_progress → completed`

Transisi alternatif: - `pending_confirmation → rejected` -
`awaiting_payment → expired` - `confirmed → cancelled` -
`confirmed → no_show` - `confirmed → checked_in` - Penjadwalan ulang
membuat histori perubahan dan memvalidasi slot baru.

### 12.2 Boarding reservation

`pending_confirmation → awaiting_payment → confirmed → checked_in → checked_out`

Transisi alternatif: - `pending_confirmation → rejected` -
`awaiting_payment → expired` - `confirmed → cancelled`

### 12.3 Payment

`unpaid → pending → paid` - Alternatif: `pending → failed`,
`pending → expired`, `paid → partially_refunded`, `paid → refunded`. -
Status final dari payment gateway harus diverifikasi melalui webhook dan
dicatat dengan reference unik.

## 13. Halaman dan Navigasi

### 13.1 Area publik/customer

-   Beranda
-   Cari Klinik
-   Cari Pet Hotel
-   Detail Penyedia
-   Detail Dokter
-   Login/Registrasi
-   Dashboard Customer
-   Profil Saya
-   Daftar Hewan
-   Detail Hewan
-   Buat Janji Konsultasi
-   Reservasi Pet Hotel
-   Checkout/Pembayaran
-   Daftar Pemesanan
-   Detail Pemesanan
-   Riwayat Pemeriksaan
-   Riwayat Vaksin
-   Notifikasi
-   Pengaturan Akun

### 13.2 Area provider

-   Dashboard
-   Profil Penyedia
-   Layanan
-   Dokter dan Staf
-   Jadwal Praktik
-   Janji Konsultasi
-   Kalender Booking
-   Tipe Kandang dan Fasilitas
-   Kapasitas Pet Hotel
-   Reservasi Penitipan
-   Check-in/Check-out
-   Data Hewan terkait
-   Rekam Pemeriksaan
-   Vaksinasi
-   Transaksi
-   Laporan
-   Pengaturan

### 13.3 Area admin

-   Dashboard Platform
-   Pengguna
-   Provider dan Verifikasi
-   Kategori dan Master Data
-   Booking
-   Transaksi dan Refund
-   Keluhan
-   Laporan
-   Audit Log
-   Konten dan Kebijakan
-   Konfigurasi Platform
-   Role dan Permission

## 14. Acceptance Criteria Utama

### AC-01: Pembuatan profil hewan

-   Customer yang login dapat menambah hewan dengan data wajib.
-   Sistem menolak data yang tidak valid dan menampilkan pesan yang
    dapat dipahami.
-   Hewan tampil pada daftar akun pemilik.
-   Customer lain tidak dapat membaca atau mengubah profil tersebut.

### AC-02: Pencarian klinik

-   Pengunjung dapat mencari berdasarkan kata kunci/lokasi.
-   Hanya provider aktif dan terverifikasi yang tampil.
-   Halaman detail menampilkan layanan, dokter, jam praktik, lokasi, dan
    informasi harga yang tersedia.

### AC-03: Booking konsultasi

-   Customer dapat memilih hewan, layanan, dokter, dan slot yang
    tersedia.
-   Sistem memvalidasi ulang slot saat booking dibuat.
-   Dua permintaan bersamaan tidak dapat melebihi kapasitas slot.
-   Customer dan provider menerima status booking yang konsisten.

### AC-04: Reservasi pet hotel

-   Customer dapat memilih tanggal, tipe kandang, dan hewan.
-   Sistem menghitung durasi dan biaya dengan aturan check-in/out
    provider.
-   Kapasitas diperiksa untuk seluruh malam reservasi.
-   Sistem menolak reservasi yang menyebabkan overbooking.

### AC-05: Rekam kesehatan

-   Dokter berwenang dapat membuat catatan pemeriksaan dan vaksinasi.
-   Catatan menampilkan pencatat dan waktu pembuatan.
-   Customer dapat melihat catatan yang dipublikasikan.
-   Perubahan catatan memiliki jejak revisi.

### AC-06: Pembayaran

-   Sistem membuat transaksi dengan ID unik dan nominal yang sesuai
    ringkasan.
-   Callback pembayaran diverifikasi oleh backend.
-   Pengiriman callback berulang tidak menggandakan pembayaran atau
    booking.
-   Customer dapat melihat status transaksi terbaru.

### AC-07: Dashboard provider

-   Provider hanya melihat data milik/terkait providernya.
-   Provider dapat mengelola jadwal, layanan, fasilitas, booking, dan
    transaksi sesuai izin.
-   Perubahan status tercatat dan terlihat pada detail booking.

### AC-08: Dashboard admin

-   Admin dapat memverifikasi provider, mengelola akun, memantau
    transaksi, dan melihat laporan.
-   Tindakan sensitif masuk audit log.
-   Admin dengan role terbatas tidak dapat menjalankan fungsi super
    admin.

## 15. Analitik dan Laporan

### Customer

-   Jumlah janji konsultasi berdasarkan status.
-   Riwayat pengeluaran.
-   Jadwal vaksin yang akan datang.
-   Riwayat penitipan.

### Provider

-   Booking per periode dan jenis layanan.
-   Pendapatan kotor, pembayaran berhasil, refund, dan transaksi
    tertunda.
-   Tingkat pembatalan dan no-show.
-   Okupansi pet hotel per tipe kandang dan periode.
-   Kinerja pemanfaatan jadwal dokter.
-   Layanan paling banyak dipesan.

### Admin

-   Total customer dan pertumbuhan pengguna.
-   Provider aktif, pending verifikasi, dan ditangguhkan.
-   Volume booking klinik dan pet hotel.
-   Nilai transaksi, refund, dan transaksi gagal.
-   Tren booking dan pendapatan per periode.
-   Distribusi provider dan layanan berdasarkan wilayah.
-   Keluhan dan waktu penyelesaian.

Laporan harus menyediakan filter rentang tanggal, provider, jenis
layanan, dan status. Definisi metrik harus konsisten, terutama pembedaan
nilai booking, nilai pembayaran berhasil, pendapatan provider, dan
komisi platform.

## 16. Keamanan, Privasi, dan Kepatuhan Operasional

-   Terapkan prinsip least privilege untuk customer, dokter, staf,
    provider manager, dan admin.
-   Password disimpan dalam bentuk hash menggunakan algoritma yang
    direkomendasikan framework/runtime.
-   Gunakan validasi dan otorisasi pada setiap endpoint; menyembunyikan
    tombol di frontend bukan kontrol keamanan.
-   Terapkan rate limit untuk login, OTP, pencarian sensitif, dan
    endpoint yang berisiko disalahgunakan.
-   File upload harus membatasi ukuran dan tipe, mengganti nama file,
    memindai file bila memungkinkan, dan menggunakan URL akses terbatas.
-   Jangan menyimpan data kartu pembayaran. Gunakan halaman/SDK payment
    gateway yang sesuai.
-   Simpan secret Firebase, database, dan payment gateway hanya di
    environment/backend secret manager.
-   Catat akses dan perubahan data medis, pembayaran, role, serta status
    provider.
-   Sediakan mekanisme ekspor/penghapusan data akun sesuai kebijakan
    retensi dan ketentuan yang berlaku.
-   Tetapkan prosedur backup, restore, incident response, dan rotasi
    kredensial.

## 17. Testing dan Quality Assurance

### Pengujian fungsional

-   Registrasi, login, reset password, role/permission.
-   CRUD profil hewan dan validasi dokumen.
-   Pencarian, filter, dan detail provider.
-   Pengelolaan jadwal dan pengecualian.
-   Booking konsultasi pada kondisi normal dan bersamaan.
-   Reservasi pet hotel dengan tanggal tumpang tindih.
-   Check-in/check-out dan perubahan status.
-   Catatan medis, vaksin, dan pengingat.
-   Pembayaran sukses, gagal, timeout, callback duplikat, dan refund.
-   Notifikasi in-app dan push.
-   Laporan dengan filter.

### Pengujian non-fungsional

-   Uji beban untuk pencarian, kalender ketersediaan, dan checkout.
-   Uji keamanan autentikasi, otorisasi, upload, dan API.
-   Uji responsif pada layar ponsel, tablet, dan desktop.
-   Uji pemulihan backup.
-   Uji akses data lintas customer/provider untuk memastikan tidak
    terjadi kebocoran.

### Skenario kritis yang wajib diuji

1.  Dua customer memesan slot dokter yang sama secara bersamaan.
2.  Dua customer memesan unit kandang terakhir untuk periode yang
    tumpang tindih.
3.  Pembayaran berhasil di gateway tetapi browser customer tertutup.
4.  Webhook pembayaran yang sama dikirim berkali-kali.
5.  Provider menutup jadwal setelah customer membuka halaman checkout.
6.  Reservasi dibatalkan ketika pembayaran sudah berhasil.
7.  Staf provider mencoba membuka data provider lain.
8.  Customer mencoba mengubah catatan medis profesional.

## 18. Deployment dan Environment

Docker Compose untuk pengembangan lokal minimal menjalankan: -
`frontend`: React + TypeScript. - `backend`: PHP + CodeIgniter. -
`mysql`: database utama. - `worker` (opsional): proses queue/notifikasi
terjadwal. - `web`/reverse proxy (opsional): routing dan terminasi TLS
pada environment yang sesuai.

Environment yang disarankan: - **local:** pengembangan dan pengujian
developer. - **testing/CI:** automated test dan validasi integrasi. -
**staging:** simulasi sebelum rilis. - **production:** layanan pengguna.

Ketentuan: - Gunakan migration dan seeder untuk perubahan skema. - Data
production tidak digunakan langsung pada local/testing tanpa
anonimisasi. - Simpan konfigurasi per environment melalui environment
variables. - Sediakan health check untuk backend, database, dan
worker. - Jalankan backup terjadwal dan uji restore. - Deployment harus
memiliki prosedur rollback.

## 19. Rencana Rilis Bertahap

### Fase 0 --- Discovery dan desain

-   Validasi alur bisnis klinik dan pet hotel.
-   Finalisasi kebijakan booking, pembayaran, pembatalan, refund, dan
    kapasitas.
-   Susun wireframe, desain database, API contract, serta matriks
    role/permission.

### Fase 1 --- MVP fondasi

-   Autentikasi dan role.
-   Profil customer dan hewan.
-   Pendaftaran/verifikasi provider.
-   Direktori dan profil penyedia.
-   Dashboard dasar provider dan admin.

### Fase 2 --- Booking inti

-   Dokter, layanan, jadwal, dan janji konsultasi.
-   Tipe kandang, kapasitas, kalender, dan reservasi pet hotel.
-   Status booking, check-in, dan check-out.

### Fase 3 --- Kesehatan dan transaksi

-   Rekam pemeriksaan dan vaksinasi.
-   Pengingat vaksin.
-   Integrasi pembayaran.
-   Notifikasi in-app dan Firebase push.

### Fase 4 --- Pelaporan dan penyempurnaan

-   Laporan provider/admin.
-   Audit log lengkap.
-   Optimasi kinerja, keamanan, aksesibilitas, dan usability.
-   Pilot dengan penyedia terbatas sebelum peluncuran lebih luas.

## 20. Risiko dan Mitigasi

  -----------------------------------------------------------------------
  Risiko                  Dampak                  Mitigasi
  ----------------------- ----------------------- -----------------------
  Overbooking             Pengalaman buruk dan    Transaksi atomik,
  jadwal/kandang          konflik operasional     locking/unique
                                                  constraint yang tepat,
                                                  validasi ulang, dan uji
                                                  konkurensi

  Status pembayaran tidak Booking salah status    Webhook terverifikasi,
  sinkron                 atau kerugian finansial idempotensi,
                                                  rekonsiliasi, dan log
                                                  transaksi

  Data kesehatan tidak    Keputusan perawatan     Pisahkan input pemilik
  akurat                  berisiko                dan catatan
                                                  profesional; audit dan
                                                  revisi

  Provider tidak          Pemesanan gagal         Pengingat pengelolaan,
  memperbarui                                     dashboard tugas, dan
  jadwal/kapasitas                                pembatasan booking pada
                                                  data tidak valid

  Penyalahgunaan akses    Kebocoran data          RBAC/permission,
                                                  pemeriksaan ownership,
                                                  audit log, dan security
                                                  testing

  Notifikasi gagal        Pengguna melewatkan     In-app sebagai kanal
                          jadwal                  dasar, retry,
                                                  monitoring, dan kanal
                                                  alternatif

  Lingkup produk terlalu  Keterlambatan rilis     Fokus MVP dan kontrol
  luas                                            perubahan kebutuhan
  -----------------------------------------------------------------------

## 21. Pertanyaan Terbuka untuk Keputusan Stakeholder

1.  Apakah semua provider harus diverifikasi admin sebelum tampil dan
    menerima booking?
2.  Apakah booking klinik langsung terkonfirmasi atau menunggu
    persetujuan klinik?
3.  Apakah pet hotel menggunakan pembayaran penuh, deposit, atau
    pembayaran di tempat?
4.  Payment gateway apa yang akan digunakan dan bagaimana mekanisme
    settlement ke provider?
5.  Apakah satu reservasi dapat memuat lebih dari satu hewan?
6.  Apakah satu kandang boleh digunakan bersama oleh hewan dari pemilik
    yang sama?
7.  Bagaimana aturan pembatalan, reschedule, no-show, keterlambatan
    check-out, dan refund?
8.  Apakah dokter dapat bekerja pada lebih dari satu klinik?
9.  Apakah rekam medis dapat dibagikan lintas klinik atas persetujuan
    pemilik?
10. Apakah platform mendukung banyak cabang untuk satu provider pada
    MVP?
11. Apakah lokasi pencarian menggunakan alamat teks saja atau integrasi
    peta/geocoding?
12. Kanal notifikasi apa yang wajib: email, WhatsApp, SMS, dan/atau push
    notification?
13. Apakah provider dikenakan biaya langganan, komisi transaksi, atau
    model lain?
14. Apa kebijakan retensi data, persetujuan privasi, dan penghapusan
    akun?

------------------------------------------------------------------------

## 22. Definisi Selesai (Definition of Done)

Sebuah fitur dinyatakan selesai apabila: - Seluruh acceptance criteria
fitur terpenuhi. - Validasi frontend dan backend tersedia. - Hak akses
diuji untuk role yang berhak dan tidak berhak. - Unit test/integration
test untuk alur penting lulus. - Penanganan loading, empty state, error,
dan kondisi sukses tersedia. - Dokumentasi API dan perubahan database
diperbarui. - Log dan monitoring tersedia untuk proses kritis. - Tidak
ada bug kritis atau tinggi yang belum diselesaikan. - Fitur telah diuji
pada staging dan disetujui product owner/stakeholder.

**Akhir dokumen --- PRD PetCare v1.0**
