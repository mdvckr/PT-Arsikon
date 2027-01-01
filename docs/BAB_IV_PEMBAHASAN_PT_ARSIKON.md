# BAB IV
# PEMBAHASAN

## 4.1 Pelaksanaan Magang

Kegiatan magang di PT Arsikon Cipta Karya berlangsung sejak 7 September hingga 7 Desember 2026. Pekerjaan yang dibahas dalam bab ini mencakup pengembangan aplikasi web PT-Arsikon untuk mengelola kebutuhan material, pembelian, persediaan, dan pengeluaran proyek. Keterkaitan antarkegiatan tersebut terlihat ketika satu permintaan dari lapangan perlu ditelusuri hingga barang diterima atau dikirim dari gudang lain.

### 4.1.1 Analisis kebutuhan dan penyusunan *product backlog*

Dalam kerangka Scrum yang dibahas pada Bab III, kebutuhan pengguna menjadi dasar penentuan pekerjaan. Sebagai contoh, untuk mengetahui apakah permintaan lapangan sudah terpenuhi, petugas memerlukan identitas proyek, rincian barang, jumlah yang diminta, dan catatan pemenuhan. Kebutuhan tersebut melibatkan petugas teknis, pengadaan, dan logistik. Oleh karena itu, pembagian pekerjaan memperhatikan urutan ketergantungan data antarmodul.

**Tabel 4.1 Rekonstruksi daftar kebutuhan pengembangan**

| Kebutuhan pengguna | Pekerjaan dalam *product backlog* | Kriteria pemenuhan |
|---|---|---|
| Membatasi akses menurut penugasan | Menyiapkan autentikasi, peran, gudang, dan data induk | Pengguna bekerja dalam lingkup gudang yang diizinkan. |
| Menelusuri pengadaan | Menghubungkan PO Lapangan dengan pesanan pembelian | Rincian kebutuhan dapat ditelusuri pada pesanan terkait. |
| Mengetahui posisi barang | Memisahkan penerimaan, pengiriman, dan pemakaian | Perubahan stok dapat dikaitkan dengan jenis transaksi dan gudangnya. |
| Memeriksa pengeluaran | Mencatat pengajuan kas, nota, dan bukti pembayaran | Pemeriksa dapat mencocokkan nilai dan bukti transaksi. |
| Mengevaluasi kegiatan | Menyediakan laporan, notifikasi, dan pemeriksaan validasi | Pengguna dapat meninjau transaksi menurut periode dan menindaklanjuti penyimpangan. |

### 4.1.2 Kronologi pelaksanaan sprint

Riwayat pengembangan mencakup 165 komit sampai dengan revisi `3d1e27c` pada 7 Desember 2026. Komit pertama tercatat pada 8 September. Karena 60 komit terakhir hanya menjangkau awal November, penelusuran diperluas hingga September. Pengelompokan ke dalam empat sprint mengikuti fokus pekerjaan pada Bab III. Sejumlah modul telah tersedia sejak awal dan disempurnakan kembali pada sprint berikutnya. Tanggal perubahan kode menunjukkan waktu pencatatan pekerjaan. Jadwal rapat, pembagian sprint resmi, dan berita acara evaluasi tidak tersedia dalam arsip yang diperiksa.

**Tabel 4.2 Log kegiatan mingguan dan kronologi sprint**

| Minggu / Periode | Tahapan Scrum | Rincian Kegiatan Aktual | Luaran (*Deliverable*) |
|---|---|---|---|
| 1 / 7–13 September | Analisis kebutuhan dan *product backlog* | Pemetaan kebutuhan awal berdasarkan struktur data, pengadaan, status pembayaran, penyaringan daftar, dan pengisian stok awal pada 8 September. | Cakupan kebutuhan dan data awal persediaan. |
| 2 / 14–20 September | Sprint 1 | Penyesuaian satuan, log harian, pembatalan transaksi, dan proses logistik pada 17 September. | Acuan satuan dan pencatatan aktivitas gudang. |
| 3 / 21–27 September | Sprint 1 | Penyesuaian pengelolaan pengguna, peran, profil, dasbor, gudang, serta data material dan alat. | Dasar pengaturan akses dan data induk per gudang. |
| 4 / 28 September–4 Oktober | Sprint 1 | Penyelarasan data proyek dan gudang dengan material, alat, dan penerimaan barang. | Data acuan untuk transaksi pada ruang kerja terkait. |
| 5 / 5–11 Oktober | Sprint 2 | Penyesuaian alur permintaan material, pengadaan, pesanan pembelian, dan pembayaran. | Rangkaian dokumen kebutuhan dan pembelian. |
| 6 / 12–18 Oktober | Sprint 2 | Pengembangan pembuatan PO langsung dari permintaan material, persetujuan PO, jadwal kedatangan, serta penataan menu menurut fungsi pengguna. | Hubungan PO Lapangan dengan PO resmi dan jadwal pengiriman. |
| 7 / 19–25 Oktober | Sprint 3 | Pemisahan kewenangan pengadaan proyek serta penyesuaian pencatatan nota harian dan permintaan saldo. | Pencatatan pengeluaran dan pengajuan dana proyek. |
| 8 / 26 Oktober–1 November | Sprint 3 | Perubahan pada penerimaan barang, kehilangan dalam perjalanan, pembayaran, nota, dan akses lampiran. | Rincian penerimaan dan dokumen pendukung transaksi. |
| 9 / 2–8 November | Sprint 3 | Pengembangan penerimaan mandiri, pencocokan kode material, serta pembedaan barang yang belum dikirim dan yang dinyatakan hilang. Penyesuaian akses logistik dan pengamanan login. | Pencatatan selisih penerimaan dan pembaruan autentikasi. |
| 10 / 9–15 November | Sprint 4 | Penambahan foto wajib pada nota, lampiran PO, informasi saldo, ekspor stok bulanan, dan cetak kelompok material. | Bukti transaksi dan laporan persediaan. |
| 11 / 16–22 November | Sprint 4 | Penyesuaian nama peran dan tampilan, termasuk perubahan pada distribusi, pemakaian, catatan proyek, serta pengajuan kas. | Antarmuka operasional sesuai pembagian tugas. |
| 12 / 23–29 November | Sprint 4 | Peninjauan kembali permintaan material, pengadaan, PO, dan templat cetak. | Pembaruan dokumen pengadaan. |
| 13 / 30 November–6 Desember | Sprint 4 | Perbaikan pemotongan kas proyek dan penambahan metode pembayaran piutang pada nota pembelian. | Pencatatan nilai nota menurut metode pembayaran. |
| 14 / 7 Desember | Sprint 4 dan bahan *sprint review* | Perubahan terakhir selama magang pada PO Lapangan dan PO resmi. Revisi akhir digunakan untuk meninjau keterhubungan dokumen. | Versi acuan untuk evaluasi dan panduan penggunaan. |

### 4.1.3 Evaluasi hasil sprint

Peninjauan hasil sprint dapat dilakukan dengan mengikuti satu kebutuhan sejak diajukan hingga dicatat sebagai persediaan. Pada sprint pertama, ketepatan gudang dan satuan menentukan cara membaca jumlah barang. Pada sprint kedua, hubungan antara permintaan dan pesanan menentukan asal kebutuhan. Pada sprint ketiga, jumlah fisik yang diterima menjadi dasar pemeriksaan stok. Pada sprint keempat, keluaran cetak dan berkas ekspor menyediakan bahan pencocokan dengan transaksi sumber.

Pengujian dan perbaikan juga berlangsung di tengah pengembangan. Sebagai contoh, perubahan autentikasi pada 6 November mencakup pengujian jejak audit login. Pada periode yang sama, panel notifikasi disesuaikan agar dapat digunakan pada layar perangkat seluler. Kedua pekerjaan tersebut menjadi bahan evaluasi keamanan akses dan kemudahan penggunaan.

## 4.2 Analisis Kegiatan

### 4.2.1 Analisis implementasi teknis dan arsitektur

**a. Lingkungan pengembangan**

**Tabel 4.3 Teknologi aplikasi pada akhir masa magang**

| Komponen | Versi atau konfigurasi | Fungsi |
|---|---|---|
| PHP | `^8.2` dalam `composer.json` | Persyaratan lingkungan eksekusi aplikasi. |
| Laravel dan Blade | Laravel 12.70.1 | Pengaturan rute, pemrosesan permintaan, dan penyajian halaman. |
| Tailwind CSS | 3.4.19 | Pengaturan tata letak dan tampilan antarmuka. |
| Alpine.js | 3.17.2 | Interaksi pada formulir dan komponen halaman. |
| Basis data | Koneksi `mysql` | Penyimpanan data relasional. Versi dan jenis peladen produksi belum terverifikasi. |
| Spatie Laravel Permission | `^6.25` | Pengelolaan peran dan izin. |
| Laravel Dompdf dan Laravel Excel | Masing-masing `^3.1` | Pembuatan dokumen PDF dan pengolahan lembar kerja. |

Versi Laravel, Tailwind CSS, dan Alpine.js mengacu pada berkas pengunci dependensi. Tanda `^` menunjukkan rentang versi yang diizinkan. Blade merupakan bagian dari Laravel. Konfigurasi koneksi saja belum cukup untuk memastikan penggunaan MySQL atau MariaDB pada peladen perusahaan.

**b. Pemisahan tanggung jawab aplikasi**

Aplikasi menerapkan pola *Model–View–Controller* (MVC) dengan lapisan layanan pada proses yang memerlukan beberapa perubahan data sekaligus. Rute pada `routes/web.php` menghubungkan tindakan pengguna dengan pengendali. Model seperti `MaterialRequest`, `PurchaseOrder`, `GoodsReceipt`, dan `Distribution` mewakili dokumen yang berbeda. Templat Blade dalam `resources/views` menyajikan daftar, formulir, rincian, dan hasil cetak.

Sebagai contoh, saat petugas mengirim barang, `DistributionController.php` memeriksa izin pengiriman. Metode `ship()` pada `DistributionService.php` memproses pengiriman dan memanggil `deductStock()` pada `StockService.php` untuk material. Pengelompokan operasi dalam transaksi basis data memungkinkan perubahan dibatalkan apabila salah satu langkah gagal. Hal ini penting ketika satu surat memuat beberapa barang dan hanya sebagian yang memiliki stok cukup.

Migrasi memisahkan kelompok data identitas, data induk, persediaan, pengadaan, logistik, audit, dan catatan proyek. Dalam analisis persediaan, model `Inventory` digunakan untuk membaca posisi stok, sedangkan `StockMutation` mendukung penelusuran perubahan. Alat memiliki pencatatan tersendiri melalui `ToolInventory`. Pemisahan ini diperlukan karena alat yang dipinjam masih harus dipantau hingga dikembalikan.

**c. Pengendalian akses berdasarkan peran dan ruang kerja**

Pengendalian akses berbasis peran (*role-based access control* atau RBAC) mengatur tindakan yang dapat dilakukan pengguna. Ruang kerja (*workspace*) menentukan gudang yang sedang digunakan. Pengguna yang memiliki akses ke beberapa gudang perlu memastikan gudang aktif sebelum mencatat transaksi. Pergantian gudang diproses melalui `WorkspaceController.php`. Definisi peran mengacu pada `app/Support/RolePermissionDefinitions.php`.

**Tabel 4.4 Ringkasan sembilan peran pengguna**

| Peran | Lingkup pekerjaan utama |
|---|---|
| Owner | Meninjau informasi lintas gudang dengan akses baca. |
| Admin Pusat | Mengelola konfigurasi, pengguna, hak akses, serta transaksi sesuai kewenangan administratif. |
| Admin Logistik Pusat | Mengelola persediaan pusat, penerimaan, pengiriman, dan alat. |
| Admin Logistik Proyek | Menangani penerimaan distribusi, stok, pemakaian, dan alat pada gudang proyek. |
| Site Engineer | Menyusun kebutuhan lapangan serta meninjau persediaan dan aktivitas proyek. |
| Site Manager | Meninjau dan menyetujui kebutuhan lapangan serta mencatat penerimaan sesuai penugasan. |
| Project Manager | Mengawasi kebutuhan proyek, memberikan persetujuan, dan mencatat penerimaan sesuai izin. |
| Admin Pengadaan | Menangani pengadaan, pesanan pembelian, serta pemeriksaan transaksi keuangan. |
| Admin Pengadaan Proyek | Mencatat nota harian, buku proyek, dan pengajuan kas lapangan. |

Persetujuan kebutuhan dan konfirmasi barang merupakan dua keputusan yang berbeda. Persetujuan menyatakan bahwa kebutuhan dapat diproses. Konfirmasi penerimaan menyatakan bahwa barang telah diperiksa. Karena itu, izin membuat penerimaan perlu dibedakan dari izin mengonfirmasinya. Pada Surat Jalan, tugas operasional berada pada tim logistik pusat dan proyek. Admin Pusat memiliki kewenangan administratif penuh.

**d. Hubungan pengadaan, penerimaan, dan distribusi**

PO Lapangan merekam kebutuhan proyek. Setelah disetujui, kebutuhan dapat diproses melalui pembelian atau dipenuhi dari persediaan gudang. Pada jalur pembelian, PO resmi memuat rincian pesanan kepada pemasok. Penerimaan barang (*goods receipt*) mencatat barang yang datang, termasuk penerimaan terkait PO maupun pencatatan mandiri. Konfirmasi melalui `GoodsReceiptService.php` memproses penambahan stok sesuai barang yang diterima. Selisih yang masih menunggu pengiriman perlu dipisahkan dari kehilangan yang telah dipastikan agar tindak lanjutnya tepat.

**Tabel 4.5 Perbedaan dampak transaksi terhadap stok material**

| Tahap | Dasar pencatatan | Dampak terhadap persediaan |
|---|---|---|
| Pembuatan PO | Kebutuhan dan pesanan kepada pemasok | Pesanan belum menambah saldo fisik. |
| Konfirmasi penerimaan | Barang yang diperiksa di gudang penerima | Jumlah yang diterima menambah persediaan gudang terkait. |
| Pengiriman Surat Jalan | Barang yang keluar dari gudang asal | Stok asal berkurang saat pengiriman diproses. |
| Penerimaan Surat Jalan | Jumlah yang sampai di gudang tujuan | Stok tujuan bertambah sesuai penerimaan. |
| Pemakaian material | Material yang digunakan untuk pekerjaan | Stok tersedia berkurang sesuai pemakaian yang diproses. |

Sebagai ilustrasi, gudang pusat memiliki 100 unit material dan gudang proyek memiliki 20 unit. Ketika 15 unit dikirim, saldo pusat menjadi 85 unit. Selama perjalanan, saldo proyek masih 20 unit. Jika seluruh barang diterima, saldo proyek menjadi 35 unit. Jumlah akhir kedua gudang tetap 120 unit. Pencatatan ulang kiriman tersebut sebagai penerimaan dari pemasok akan menyebabkan penghitungan ganda. Contoh ini menggunakan angka simulasi.

**e. Keuangan, pelaporan, dan notifikasi**

Nota pembelian merekam nilai belanja dan bukti transaksi. Pada pemeriksaan kas, pengguna perlu memperhatikan metode pembayaran karena nilai pembelian secara piutang tidak dapat langsung disamakan dengan uang tunai yang dikeluarkan. Informasi saldo awal dan sisa saldo membantu pemeriksa menelusuri pengaruh nota terhadap dana proyek. Buku material, catatan sewa, dan catatan perpindahan barang memberikan rincian tambahan untuk meninjau aktivitas lapangan.

Laporan mingguan PO Lapangan dan PO resmi dapat ditinjau melalui tampilan cetak, PDF, dan ekspor Excel. Pengguna perlu menyamakan periode serta proyek sebelum mencocokkan hasilnya. Perbedaan jumlah antara permintaan dan pesanan perlu ditelusuri hingga baris barang karena satu kebutuhan dapat dipenuhi secara bertahap.

Kelas `SystemNotification.php` menyimpan pemberitahuan dalam basis data dan mendukung penyiaran waktu nyata serta *Web Push* sesuai konfigurasi. Surat elektronik digunakan dalam alur akun seperti pemulihan kata sandi apabila layanan pengiriman tersedia. Audit tidak menemukan direktori `app/Mail` atau bukti pengiriman pemberitahuan operasional melalui surat elektronik.

### 4.2.2 Perbandingan sebelum dan sesudah penerapan sistem

Tabel 4.6 membandingkan alur manual sebagai kondisi acuan dengan kemampuan aplikasi yang tersedia pada akhir magang. Arsip proyek belum memuat hasil observasi rinci mengenai media pencatatan sebelumnya, durasi pekerjaan, ataupun tingkat kesalahan di perusahaan. Oleh karena itu, perbandingan ini bersifat konseptual dan tidak digunakan untuk menyimpulkan besarnya peningkatan kinerja.

**Tabel 4.6 Perbandingan proses manual dan proses berbantuan aplikasi**

| Kegiatan | Sebelum penerapan sistem (acuan manual) | Sesudah penerapan sistem (kemampuan aplikasi) |
|---|---|---|
| Pembagian tugas | Petugas memeriksa kewenangan berdasarkan penugasan. | Akses tindakan diperiksa menurut izin dan lingkup gudang. |
| Permintaan material | Rincian kebutuhan disampaikan dan diperiksa melalui dokumen permintaan. | PO Lapangan memuat rincian kebutuhan dan status persetujuan. |
| Pengadaan | Petugas mencocokkan kembali permintaan dengan dokumen pemesanan. | Pesanan dapat disusun dari permintaan yang telah disetujui. |
| Penerimaan | Selisih antara pesanan dan kiriman dicatat secara terpisah. | Petugas dapat membedakan kekurangan kiriman dan kehilangan. |
| Distribusi | Catatan keluar dan masuk pada dua gudang perlu direkap kembali. | Pengiriman dan penerimaan mengubah saldo masing-masing gudang pada tahap berbeda. |
| Pemakaian | Petugas menghitung sisa material berdasarkan catatan pemakaian. | Rincian pemakaian dapat ditelusuri bersama perubahan persediaan. |
| Keuangan | Bukti belanja dicocokkan satu per satu dengan catatan kas. | Nota, foto, metode pembayaran, serta informasi saldo mendukung pemeriksaan. |
| Pelaporan | Rekap periode disusun dengan menghimpun dokumen transaksi. | Pengguna memilih periode dan meninjau hasil cetak atau ekspor sesuai modul. |

Manfaat utama yang dapat dijelaskan dari rancangan ini ialah keterlacakan transaksi. Namun, kesesuaian saldo dengan kondisi fisik tetap bergantung pada ketepatan pemilihan gudang, satuan, jumlah, dan waktu konfirmasi. Pemeriksaan fisik tetap diperlukan ketika terdapat selisih.

### 4.2.3 Hasil pengujian fungsional (*black-box testing*)

Pengujian berfokus pada masukan pengguna dan keluaran yang dapat diamati. Tujuh proses pertama merupakan pemetaan sementara berdasarkan fungsi aplikasi karena draf Bab III yang tersedia belum menyertakan diagram aktivitas dan diagram urutan. Angka dalam tabel merupakan data simulasi. Setiap skenario menggunakan keadaan awal tersendiri.

Catatan pengembangan dalam `docs/PERUBAHAN.md` melaporkan lima pengujian `MaterialRequestTest` lulus dengan 22 pemeriksaan. Pengujian `DistributionStockTransferTest` juga dilaporkan lulus setelah perbaikan. Bukti tersebut berlaku untuk kelompok pengujian pada saat dicatat. Hasil per skenario berikut belum didukung catatan eksekusi dengan data yang sama pada revisi akhir magang.

**Tabel 4.7 Matriks pengujian fungsional dan status verifikasi**

| No | Skenario Pengujian | Aktor | Data Uji / Aksi | Hasil yang Diharapkan | Hasil Aktual | Status |
|---|---|---|---|---|---|---|
| 1 | Login dan pergantian gudang | Admin Pusat | Masuk dengan akun aktif dan pilih gudang proyek yang diizinkan | Dasbor menunjukkan ruang kerja tujuan. | Belum diamati | Belum diuji ulang |
| 2 | Pengajuan PO Lapangan | Site Engineer dan Site Manager | Ajukan 10 unit material lalu setujui melalui akun pemeriksa | Status permintaan menjadi disetujui dan jumlah tetap 10. | Belum diamati | Belum diuji ulang |
| 3 | Pembuatan PO resmi | Admin Pengadaan | Pilih permintaan yang disetujui dan pesan 10 unit | Pesanan menyimpan hubungan dengan permintaan dan rincian barang. | Belum diamati | Belum diuji ulang |
| 4 | Penerimaan sebagian | Admin Logistik Pusat | Dari 10 unit pesanan, konfirmasi 8 unit baik dan tandai 2 belum dikirim | Stok bertambah 8 unit dan selisih 2 unit masih terbuka. | Belum diamati | Belum diuji ulang |
| 5 | Distribusi antargudang | Admin Logistik Pusat dan Admin Logistik Proyek | Kirim dan terima 15 unit dengan saldo awal 100 dan 20 | Saldo asal menjadi 85 saat dikirim dan saldo tujuan menjadi 35 setelah diterima. | Belum diamati | Belum diuji ulang |
| 6 | Pemakaian material | Admin Logistik Proyek | Catat pemakaian 4 dari 20 unit di gudang proyek sendiri | Saldo menjadi 16 unit setelah pemakaian diproses. | Belum diamati | Belum diuji ulang |
| 7 | Pelaporan mingguan | Admin Pengadaan | Siapkan PO di dalam dan di luar minggu terpilih lalu ekspor | Hanya PO yang sesuai periode masuk dalam laporan. | Belum diamati | Belum diuji ulang |
| 8 | Pengiriman melebihi stok | Admin Logistik Pusat | Coba kirim 11 unit saat tersedia 10 | Transaksi ditolak dan saldo asal tetap 10. | Belum diamati | Belum diuji ulang |
| 9 | Akses tulis oleh pembaca | Owner | Coba ajukan perubahan data gudang | Perubahan ditolak dan data tetap. | Belum diamati | Belum diuji ulang |
| 10 | Konfirmasi penerimaan berulang | Admin Logistik Pusat | Konfirmasi kembali penerimaan 8 unit yang telah dikonfirmasi | Tidak terjadi penambahan kedua. | Belum diamati | Belum diuji ulang |
| 11 | Nota tanpa foto | Admin Pengadaan Proyek | Kirim nota pembelian tanpa melampirkan foto | Validasi menolak penyimpanan. | Belum diamati | Belum diuji ulang |
| 12 | Pembatasan gudang | Admin Logistik Proyek | Pilih gudang di luar penugasan | Ruang kerja tidak beralih ke gudang tersebut. | Belum diamati | Belum diuji ulang |

Pada pengujian distribusi, pemeriksa perlu mencatat saldo sebelum pengiriman, sesudah pengiriman, dan sesudah penerimaan. Pemeriksaan saldo akhir saja dapat melewatkan kesalahan waktu pencatatan. Untuk skenario negatif, penolakan perlu disertai pemeriksaan bahwa data dan saldo tetap sesuai keadaan awal.

## 4.3 Pembahasan Lainnya

### 4.3.1 Tampilan antarmuka dan panduan penggunaan (*user manual*)

Panduan ini mengikuti antarmuka pada 7 Desember 2026. Nama menu dan tindakan yang terlihat bergantung pada peran, gudang aktif, serta status dokumen. Setiap penanda gambar menunjukkan lokasi tangkapan layar. Nama berkas pengendali merujuk pada direktori `app/Http/Controllers`, sedangkan berkas layanan berada dalam `app/Services`. Pada halaman cetak, periksa pratinjau sebelum memilih pencetak atau menyimpan dokumen sebagai PDF melalui peramban.

### 4.3.2 Akun dan ruang kerja

#### Masuk ke aplikasi

[Gambar 4.1: Masuk ke aplikasi]

**Deskripsi singkat.** Halaman ini digunakan untuk memeriksa identitas pengguna. Penanganan dilakukan oleh `Auth/AuthenticatedSessionController.php`.

**Cara menggunakan (*user manual*)**

1. Buka alamat aplikasi.
2. Isi alamat surel dan kata sandi.
3. Kirim formulir dan periksa dasbor.

#### Pendaftaran akun

[Gambar 4.2: Pendaftaran akun]

**Deskripsi singkat.** Halaman ini digunakan untuk mencatat identitas akun baru apabila pendaftaran tersedia. Penanganan dilakukan oleh `Auth/RegisteredUserController.php`.

**Cara menggunakan (*user manual*)**

1. Buka halaman pendaftaran.
2. Isi nama, surel, kata sandi, dan konfirmasinya.
3. Kirim formulir dan ikuti arahan akses akun.

#### Permintaan tautan pemulihan

[Gambar 4.3: Permintaan tautan pemulihan]

**Deskripsi singkat.** Halaman ini digunakan untuk meminta tautan pengaturan ulang kata sandi. Penanganan dilakukan oleh `Auth/PasswordResetLinkController.php`.

**Cara menggunakan (*user manual*)**

1. Buka halaman lupa kata sandi.
2. Isi surel akun.
3. Kirim permintaan dan periksa kotak masuk.

#### Pengaturan ulang kata sandi

[Gambar 4.4: Pengaturan ulang kata sandi]

**Deskripsi singkat.** Halaman ini digunakan untuk menetapkan kata sandi pengganti. Penanganan dilakukan oleh `Auth/NewPasswordController.php`.

**Cara menggunakan (*user manual*)**

1. Buka tautan pemulihan yang masih berlaku.
2. Isi surel dan kata sandi baru beserta konfirmasinya.
3. Simpan lalu masuk kembali.

#### Verifikasi surel

[Gambar 4.5: Verifikasi surel]

**Deskripsi singkat.** Halaman ini digunakan untuk memeriksa kepemilikan alamat surel apabila verifikasi diminta. Penanganan dilakukan oleh `Auth/EmailVerificationPromptController.php`, `Auth/EmailVerificationNotificationController.php`, `Auth/VerifyEmailController.php`.

**Cara menggunakan (*user manual*)**

1. Buka pemberitahuan verifikasi.
2. Minta pengiriman ulang bila diperlukan.
3. Ikuti tautan verifikasi dalam surel.

#### Konfirmasi kata sandi

[Gambar 4.6: Konfirmasi kata sandi]

**Deskripsi singkat.** Halaman ini digunakan untuk memeriksa kembali identitas sebelum tindakan terbatas. Penanganan dilakukan oleh `Auth/ConfirmablePasswordController.php`.

**Cara menggunakan (*user manual*)**

1. Periksa tindakan yang memicu konfirmasi.
2. Masukkan kata sandi saat ini.
3. Kirim konfirmasi.

#### Pemilihan ruang kerja

[Gambar 4.7: Pemilihan ruang kerja]

**Deskripsi singkat.** Halaman ini digunakan untuk mengalihkan lingkup kerja pengguna. Penanganan dilakukan oleh `WorkspaceController.php`.

**Cara menggunakan (*user manual*)**

1. Buka pemilih gudang pada navigasi.
2. Pilih gudang pusat atau proyek yang ditugaskan.
3. Periksa identitas gudang aktif sebelum bertransaksi.

#### Dasbor pengguna

[Gambar 4.8: Dasbor pengguna]

**Deskripsi singkat.** Halaman ini digunakan untuk menampilkan ringkasan menurut fungsi manajemen, pengadaan, pembelian proyek, atau logistik. Penanganan dilakukan oleh `DashboardController.php`.

**Cara menggunakan (*user manual*)**

1. Masuk ke dasbor.
2. Periksa konteks gudang dan ringkasan yang tersedia.
3. Buka modul terkait untuk memeriksa rincian.

### 4.3.3 Administrasi dan data induk

#### Daftar pengguna

[Gambar 4.9: Daftar pengguna]

**Deskripsi singkat.** Halaman ini digunakan untuk menelusuri akun pegawai. Penanganan dilakukan oleh `UserController.php`.

**Cara menggunakan (*user manual*)**

1. Buka menu pengguna.
2. Cari nama pegawai.
3. Pilih akun yang sesuai.

#### Formulir pengguna baru

[Gambar 4.10: Formulir pengguna baru]

**Deskripsi singkat.** Halaman ini digunakan untuk menetapkan identitas dan akses awal. Penanganan dilakukan oleh `UserController.php`.

**Cara menggunakan (*user manual*)**

1. Pilih tambah pengguna.
2. Isi identitas dan kredensial.
3. Tentukan peran dan penugasan yang sesuai lalu simpan.

#### Rincian pengguna

[Gambar 4.11: Rincian pengguna]

**Deskripsi singkat.** Halaman ini digunakan untuk memeriksa informasi akun. Penanganan dilakukan oleh `UserController.php`.

**Cara menggunakan (*user manual*)**

1. Buka rincian dari daftar.
2. Cocokkan identitas dan peran.
3. Periksa penugasan sebelum mengubah akses.

#### Perubahan pengguna

[Gambar 4.12: Perubahan pengguna]

**Deskripsi singkat.** Halaman ini digunakan untuk memperbarui data pegawai. Penanganan dilakukan oleh `UserController.php`.

**Cara menggunakan (*user manual*)**

1. Pilih tindakan ubah.
2. Sesuaikan identitas atau peran.
3. Simpan dan periksa kembali akun.

#### Daftar peran dan izin

[Gambar 4.13: Daftar peran dan izin]

**Deskripsi singkat.** Halaman ini digunakan untuk meninjau pembagian kewenangan. Penanganan dilakukan oleh `RoleController.php`.

**Cara menggunakan (*user manual*)**

1. Buka menu peran.
2. Pilih peran yang diperiksa.
3. Cocokkan izin dengan tugas pengguna.

#### Formulir pengaturan peran

[Gambar 4.14: Formulir pengaturan peran]

**Deskripsi singkat.** Halaman ini digunakan untuk menetapkan izin pada peran yang dapat dikelola. Penanganan dilakukan oleh `RoleController.php`.

**Cara menggunakan (*user manual*)**

1. Buka formulir tambah atau ubah.
2. Tentukan nama dan izin yang diperlukan.
3. Simpan dan periksa daftar izin.

#### Daftar gudang

[Gambar 4.15: Daftar gudang]

**Deskripsi singkat.** Halaman ini digunakan untuk membedakan lokasi penyimpanan. Penanganan dilakukan oleh `WarehouseController.php`.

**Cara menggunakan (*user manual*)**

1. Buka menu gudang.
2. Periksa nama dan jenis gudang.
3. Tentukan lokasi yang akan dikelola.

#### Formulir gudang baru

[Gambar 4.16: Formulir gudang baru]

**Deskripsi singkat.** Halaman ini digunakan untuk mendaftarkan lokasi persediaan. Penanganan dilakukan oleh `WarehouseController.php`.

**Cara menggunakan (*user manual*)**

1. Pilih tambah gudang.
2. Isi identitas dan jenis lokasi.
3. Periksa data lalu simpan.

#### Perubahan gudang

[Gambar 4.17: Perubahan gudang]

**Deskripsi singkat.** Halaman ini digunakan untuk mengoreksi informasi lokasi. Penanganan dilakukan oleh `WarehouseController.php`.

**Cara menggunakan (*user manual*)**

1. Pilih gudang dan tindakan ubah.
2. Perbarui data lokasi.
3. Simpan dan cocokkan nama gudang.

#### Daftar proyek

[Gambar 4.18: Daftar proyek]

**Deskripsi singkat.** Halaman ini digunakan untuk menelusuri pekerjaan perusahaan. Penanganan dilakukan oleh `ProjectController.php`.

**Cara menggunakan (*user manual*)**

1. Buka menu proyek.
2. Temukan proyek berdasarkan identitasnya.
3. Periksa status proyek.

#### Formulir proyek baru

[Gambar 4.19: Formulir proyek baru]

**Deskripsi singkat.** Halaman ini digunakan untuk mencatat pekerjaan baru. Penanganan dilakukan oleh `ProjectController.php`.

**Cara menggunakan (*user manual*)**

1. Pilih tambah proyek.
2. Isi nama dan informasi pekerjaan yang diwajibkan.
3. Simpan dan periksa daftar.

#### Perubahan proyek

[Gambar 4.20: Perubahan proyek]

**Deskripsi singkat.** Halaman ini digunakan untuk memperbarui informasi pekerjaan. Penanganan dilakukan oleh `ProjectController.php`.

**Cara menggunakan (*user manual*)**

1. Pilih proyek yang dimaksud.
2. Buka formulir ubah dan sesuaikan data.
3. Simpan perubahan.

#### Kategori material dan alat

[Gambar 4.21: Kategori material dan alat]

**Deskripsi singkat.** Halaman ini digunakan untuk mengelompokkan data induk. Penanganan dilakukan oleh `CategoryController.php`.

**Cara menggunakan (*user manual*)**

1. Buka halaman kategori dan satuan.
2. Pilih bagian kategori dan masukkan nama kelompok.
3. Simpan atau ubah kategori yang dipilih.

#### Formulir satuan

[Gambar 4.22: Formulir satuan]

**Deskripsi singkat.** Halaman ini digunakan untuk menyeragamkan satuan pencatatan. Penanganan dilakukan oleh `CategoryController.php`.

**Cara menggunakan (*user manual*)**

1. Buka bagian satuan.
2. Tambahkan atau sesuaikan satuan yang digunakan.
3. Simpan dan periksa penulisannya.

### 4.3.4 Material, alat, dan inventaris

#### Daftar material

[Gambar 4.23: Daftar material]

**Deskripsi singkat.** Halaman ini digunakan untuk menampilkan kelompok dan jenis material. Penanganan dilakukan oleh `MaterialController.php`.

**Cara menggunakan (*user manual*)**

1. Buka menu material.
2. Pilih kelompok yang dicari.
3. Periksa kode serta satuan barang.

#### Formulir material baru

[Gambar 4.24: Formulir material baru]

**Deskripsi singkat.** Halaman ini digunakan untuk mendaftarkan material. Penanganan dilakukan oleh `MaterialController.php`.

**Cara menggunakan (*user manual*)**

1. Pilih tambah material.
2. Isi identitas, kategori, jenis, dan satuan.
3. Periksa rincian barang lalu simpan.

#### Rincian material

[Gambar 4.25: Rincian material]

**Deskripsi singkat.** Halaman ini digunakan untuk meninjau data barang terpilih. Penanganan dilakukan oleh `MaterialController.php`.

**Cara menggunakan (*user manual*)**

1. Pilih material dari daftar.
2. Cocokkan kode dan spesifikasi.
3. Periksa informasi persediaan yang ditampilkan.

#### Perubahan material

[Gambar 4.26: Perubahan material]

**Deskripsi singkat.** Halaman ini digunakan untuk memperbaiki data induk barang. Penanganan dilakukan oleh `MaterialController.php`.

**Cara menggunakan (*user manual*)**

1. Buka tindakan ubah.
2. Perbaiki atribut material yang keliru.
3. Simpan dan periksa kembali satuannya.

#### Ekspor kelompok material

[Gambar 4.27: Ekspor kelompok material]

**Deskripsi singkat.** Halaman ini digunakan untuk menyajikan rincian kelompok beserta tahap pencatatan. Penanganan dilakukan oleh `MaterialController.php`.

**Cara menggunakan (*user manual*)**

1. Pilih subkelompok material.
2. Gunakan tindakan ekspor kelompok.
3. Periksa jumlah desimal dan rincian tiap tahap.

#### Ekspor stok bulanan

[Gambar 4.28: Ekspor stok bulanan]

**Deskripsi singkat.** Halaman ini digunakan untuk menyusun lembar kerja menurut kategori dan jenis. Penanganan dilakukan oleh `MaterialController.php`.

**Cara menggunakan (*user manual*)**

1. Buka ekspor stok bulanan.
2. Tentukan bulan pelaporan.
3. Unduh Excel dan cocokkan saldo per kelompok.

#### Daftar alat

[Gambar 4.29: Daftar alat]

**Deskripsi singkat.** Halaman ini digunakan untuk menelusuri perlengkapan kerja. Penanganan dilakukan oleh `ToolController.php`.

**Cara menggunakan (*user manual*)**

1. Buka menu alat.
2. Temukan kelompok alat.
3. Pilih alat berdasarkan identitasnya.

#### Formulir alat baru

[Gambar 4.30: Formulir alat baru]

**Deskripsi singkat.** Halaman ini digunakan untuk mencatat alat dalam data induk. Penanganan dilakukan oleh `ToolController.php`.

**Cara menggunakan (*user manual*)**

1. Pilih tambah alat.
2. Isi nama, kategori, dan jenis alat.
3. Periksa data dan simpan.

#### Rincian alat

[Gambar 4.31: Rincian alat]

**Deskripsi singkat.** Halaman ini digunakan untuk menampilkan informasi alat terpilih. Penanganan dilakukan oleh `ToolController.php`.

**Cara menggunakan (*user manual*)**

1. Buka rincian alat.
2. Cocokkan identitas dan jenis.
3. Periksa informasi ketersediaan.

#### Perubahan alat

[Gambar 4.32: Perubahan alat]

**Deskripsi singkat.** Halaman ini digunakan untuk memperbarui keterangan alat. Penanganan dilakukan oleh `ToolController.php`.

**Cara menggunakan (*user manual*)**

1. Pilih ubah pada alat terkait.
2. Perbaiki informasi alat.
3. Simpan dan periksa daftar.

#### Inventaris gudang

[Gambar 4.33: Inventaris gudang]

**Deskripsi singkat.** Halaman ini digunakan untuk menampilkan persediaan dalam lingkup gudang aktif. Penanganan dilakukan oleh `InventoryController.php`.

**Cara menggunakan (*user manual*)**

1. Pastikan gudang yang dipilih benar.
2. Buka inventaris dan gunakan penyaring barang.
3. Cocokkan jumlah yang tersedia dengan satuan barang.

### 4.3.5 Permintaan material dan pengadaan

#### Daftar PO Lapangan

[Gambar 4.34: Daftar PO Lapangan]

**Deskripsi singkat.** Halaman ini digunakan untuk memantau kebutuhan proyek. Penanganan dilakukan oleh `MaterialRequestController.php` dan `MaterialRequestService.php`.

**Cara menggunakan (*user manual*)**

1. Buka PO Lapangan.
2. Saring menurut proyek atau status.
3. Pilih nomor permintaan.

#### Formulir PO Lapangan

[Gambar 4.35: Formulir PO Lapangan]

**Deskripsi singkat.** Halaman ini digunakan untuk mengajukan kebutuhan pekerjaan. Penanganan dilakukan oleh `MaterialRequestController.php` dan `MaterialRequestService.php`.

**Cara menggunakan (*user manual*)**

1. Pilih buat permintaan.
2. Lengkapi proyek dan informasi pemohon.
3. Tambahkan material serta jumlah yang diperlukan.
4. Periksa satuan lalu kirim pengajuan.

#### Perubahan PO Lapangan

[Gambar 4.36: Perubahan PO Lapangan]

**Deskripsi singkat.** Halaman ini digunakan untuk mengoreksi permintaan yang masih dapat disunting. Penanganan dilakukan oleh `MaterialRequestController.php` dan `MaterialRequestService.php`.

**Cara menggunakan (*user manual*)**

1. Buka permintaan dan pilih ubah.
2. Sesuaikan rincian kebutuhan.
3. Simpan dan cocokkan jumlah.

#### Rincian dan persetujuan PO Lapangan

[Gambar 4.37: Rincian dan persetujuan PO Lapangan]

**Deskripsi singkat.** Halaman ini digunakan untuk memeriksa kelayakan kebutuhan. Penanganan dilakukan oleh `MaterialRequestController.php` dan `MaterialRequestService.php`.

**Cara menggunakan (*user manual*)**

1. Buka rincian pengajuan.
2. Bandingkan jumlah yang diminta dengan persediaan.
3. Sebagai pemeriksa, pilih keputusan yang tersedia dan periksa status.

#### Cetak PO Lapangan

[Gambar 4.38: Cetak PO Lapangan]

**Deskripsi singkat.** Halaman ini digunakan untuk menghasilkan salinan permintaan. Penanganan dilakukan oleh `MaterialRequestController.php` dan `MaterialRequestService.php`.

**Cara menggunakan (*user manual*)**

1. Buka permintaan terkait.
2. Pilih cetak.
3. Periksa nomor, proyek, dan daftar barang.

#### Rekap mingguan PO Lapangan

[Gambar 4.39: Rekap mingguan PO Lapangan]

**Deskripsi singkat.** Halaman ini digunakan untuk menghimpun kebutuhan dalam satu periode. Penanganan dilakukan oleh `MaterialRequestController.php` dan `MaterialRequestService.php`.

**Cara menggunakan (*user manual*)**

1. Buka laporan mingguan.
2. Pilih periode dan periksa proyek.
3. Tinjau daftar lalu pilih keluaran PDF atau Excel.

#### Daftar permintaan pengadaan

[Gambar 4.40: Daftar permintaan pengadaan]

**Deskripsi singkat.** Halaman ini digunakan untuk menelusuri permintaan yang melalui tahap pengadaan. Penanganan dilakukan oleh `ProcurementController.php`.

**Cara menggunakan (*user manual*)**

1. Buka menu pengadaan.
2. Periksa status dokumen.
3. Pilih permintaan terkait.

#### Formulir permintaan pengadaan

[Gambar 4.41: Formulir permintaan pengadaan]

**Deskripsi singkat.** Halaman ini digunakan untuk mencatat kebutuhan pembelian. Penanganan dilakukan oleh `ProcurementController.php`.

**Cara menggunakan (*user manual*)**

1. Pilih buat permintaan pengadaan.
2. Lengkapi acuan kebutuhan dan rincian barang.
3. Periksa kuantitas lalu simpan.

#### Rincian pengadaan

[Gambar 4.42: Rincian pengadaan]

**Deskripsi singkat.** Halaman ini digunakan untuk menyajikan bahan keputusan pemeriksa. Penanganan dilakukan oleh `ProcurementController.php`.

**Cara menggunakan (*user manual*)**

1. Buka rincian permintaan.
2. Cocokkan barang dengan kebutuhan.
3. Setujui atau tolak sesuai hasil pemeriksaan.

#### Daftar PO resmi

[Gambar 4.43: Daftar PO resmi]

**Deskripsi singkat.** Halaman ini digunakan untuk memantau pesanan pembelian. Penanganan dilakukan oleh `PurchaseOrderController.php`.

**Cara menggunakan (*user manual*)**

1. Buka daftar pesanan.
2. Tentukan proyek dan status.
3. Pilih nomor PO.

#### Formulir PO resmi

[Gambar 4.44: Formulir PO resmi]

**Deskripsi singkat.** Halaman ini digunakan untuk menyusun pesanan kepada pemasok. Penanganan dilakukan oleh `PurchaseOrderController.php`.

**Cara menggunakan (*user manual*)**

1. Buka pembuatan PO dan tentukan sumber permintaan.
2. Lengkapi informasi pemasok serta kontak.
3. Periksa jumlah, harga, dan pengaturan pajak.
4. Tambahkan lampiran bila diperlukan lalu simpan.

#### Impor rincian PO

[Gambar 4.45: Impor rincian PO]

**Deskripsi singkat.** Halaman ini digunakan untuk memasukkan daftar barang melalui Excel. Penanganan dilakukan oleh `PurchaseOrderController.php`.

**Cara menggunakan (*user manual*)**

1. Unduh templat rincian barang.
2. Isi baris sesuai susunan kolom.
3. Unggah berkas dan periksa hasil impor sebelum menyimpan PO.

#### Perubahan PO resmi

[Gambar 4.46: Perubahan PO resmi]

**Deskripsi singkat.** Halaman ini digunakan untuk menyesuaikan pesanan yang masih dapat diubah. Penanganan dilakukan oleh `PurchaseOrderController.php`.

**Cara menggunakan (*user manual*)**

1. Pilih ubah pada PO terkait.
2. Koreksi rincian yang masih terbuka.
3. Periksa kembali total lalu simpan.

#### Rincian dan persetujuan PO

[Gambar 4.47: Rincian dan persetujuan PO]

**Deskripsi singkat.** Halaman ini digunakan untuk meninjau pesanan sebelum diteruskan. Penanganan dilakukan oleh `PurchaseOrderController.php`.

**Cara menggunakan (*user manual*)**

1. Buka rincian PO.
2. Periksa pemasok, nilai, dan lampiran.
3. Proses persetujuan sesuai kewenangan.
4. Gunakan tindakan pengiriman ketika syaratnya terpenuhi.

#### Jadwal kedatangan PO

[Gambar 4.48: Jadwal kedatangan PO]

**Deskripsi singkat.** Halaman ini digunakan untuk mencatat rencana pengiriman pemasok. Penanganan dilakukan oleh `PurchaseOrderController.php`.

**Cara menggunakan (*user manual*)**

1. Buka pengaturan jadwal pada pesanan.
2. Isi tanggal dan pembagian jumlah kiriman.
3. Cocokkan dengan pesanan lalu simpan.

#### Cetak PO resmi

[Gambar 4.49: Cetak PO resmi]

**Deskripsi singkat.** Halaman ini digunakan untuk menyajikan dokumen pemesanan. Penanganan dilakukan oleh `PurchaseOrderController.php`.

**Cara menggunakan (*user manual*)**

1. Pilih PO terkait.
2. Buka tampilan cetak.
3. Cocokkan nomor, pemasok, dan barang sebelum mencetak.

#### Laporan mingguan PO resmi

[Gambar 4.50: Laporan mingguan PO resmi]

**Deskripsi singkat.** Halaman ini digunakan untuk merangkum pesanan menurut minggu. Penanganan dilakukan oleh `PurchaseOrderController.php`.

**Cara menggunakan (*user manual*)**

1. Buka laporan mingguan PO.
2. Pilih periode dan tinjau pesanan.
3. Cetak laporan atau unduh Excel.

### 4.3.6 Penerimaan, distribusi, dan penggunaan barang

#### Daftar penerimaan barang

[Gambar 4.51: Daftar penerimaan barang]

**Deskripsi singkat.** Halaman ini digunakan untuk menelusuri barang masuk. Penanganan dilakukan oleh `GoodsReceiptController.php` dan `GoodsReceiptService.php`.

**Cara menggunakan (*user manual*)**

1. Buka penerimaan barang.
2. Periksa gudang dan tanggal.
3. Pilih dokumen penerimaan.

#### Formulir penerimaan barang

[Gambar 4.52: Formulir penerimaan barang]

**Deskripsi singkat.** Halaman ini digunakan untuk mencatat kedatangan fisik barang. Penanganan dilakukan oleh `GoodsReceiptController.php` dan `GoodsReceiptService.php`.

**Cara menggunakan (*user manual*)**

1. Isi tanggal, nama penerima, dan gudang.
2. Pilih acuan kiriman bila tersedia atau masukkan barang secara mandiri.
3. Cocokkan kode dan jumlah fisik.
4. Tentukan penanganan selisih lalu simpan.

#### Perubahan penerimaan

[Gambar 4.53: Perubahan penerimaan]

**Deskripsi singkat.** Halaman ini digunakan untuk memperbaiki catatan sebelum konfirmasi. Penanganan dilakukan oleh `GoodsReceiptController.php` dan `GoodsReceiptService.php`.

**Cara menggunakan (*user manual*)**

1. Buka dokumen yang dapat diubah.
2. Sesuaikan jumlah, kondisi, atau keterangan selisih.
3. Simpan dan periksa kembali.

#### Rincian dan konfirmasi penerimaan

[Gambar 4.54: Rincian dan konfirmasi penerimaan]

**Deskripsi singkat.** Halaman ini digunakan untuk memproses barang masuk ke persediaan. Penanganan dilakukan oleh `GoodsReceiptController.php` dan `GoodsReceiptService.php`.

**Cara menggunakan (*user manual*)**

1. Buka rincian penerimaan.
2. Cocokkan jumlah fisik dengan catatan.
3. Konfirmasikan sekali dan periksa persediaan gudang penerima.

#### Cetak penerimaan barang

[Gambar 4.55: Cetak penerimaan barang]

**Deskripsi singkat.** Halaman ini digunakan untuk menyajikan bukti barang masuk. Penanganan dilakukan oleh `GoodsReceiptController.php` dan `GoodsReceiptService.php`.

**Cara menggunakan (*user manual*)**

1. Pilih dokumen penerimaan.
2. Buka tampilan cetak.
3. Periksa tanggal, penerima, dan rincian barang.

#### Daftar Surat Jalan

[Gambar 4.56: Daftar Surat Jalan]

**Deskripsi singkat.** Halaman ini digunakan untuk memantau perpindahan barang antargudang. Penanganan dilakukan oleh `DistributionController.php` dan `DistributionService.php`.

**Cara menggunakan (*user manual*)**

1. Buka Surat Jalan.
2. Periksa asal, tujuan, dan status.
3. Pilih dokumen pengiriman.

#### Formulir Surat Jalan

[Gambar 4.57: Formulir Surat Jalan]

**Deskripsi singkat.** Halaman ini digunakan untuk menentukan isi kiriman. Penanganan dilakukan oleh `DistributionController.php` dan `DistributionService.php`.

**Cara menggunakan (*user manual*)**

1. Tentukan gudang asal dan tujuan.
2. Pilih acuan permintaan, peminjaman, atau tambahkan barang.
3. Cocokkan jumlah dengan stok asal lalu simpan.

#### Rincian dan pengiriman Surat Jalan

[Gambar 4.58: Rincian dan pengiriman Surat Jalan]

**Deskripsi singkat.** Halaman ini digunakan untuk mencatat keberangkatan barang. Penanganan dilakukan oleh `DistributionController.php` dan `DistributionService.php`.

**Cara menggunakan (*user manual*)**

1. Buka dokumen yang siap dikirim.
2. Periksa barang dan tujuan.
3. Proses pengiriman dan periksa saldo asal.

#### Penerimaan Surat Jalan

[Gambar 4.59: Penerimaan Surat Jalan]

**Deskripsi singkat.** Halaman ini digunakan untuk mencatat barang yang sampai di gudang tujuan. Penanganan dilakukan oleh `DistributionController.php` dan `DistributionService.php`.

**Cara menggunakan (*user manual*)**

1. Buka kiriman dari gudang tujuan.
2. Hitung dan isikan jumlah aktual per barang.
3. Konfirmasikan penerimaan lalu periksa stok tujuan.

#### Cetak Surat Jalan

[Gambar 4.60: Cetak Surat Jalan]

**Deskripsi singkat.** Halaman ini digunakan untuk menyiapkan dokumen pendamping kiriman. Penanganan dilakukan oleh `DistributionController.php` dan `DistributionService.php`.

**Cara menggunakan (*user manual*)**

1. Buka Surat Jalan.
2. Pilih cetak.
3. Cocokkan gudang serta jumlah dengan muatan.

#### Daftar dan formulir kehilangan

[Gambar 4.61: Daftar dan formulir kehilangan]

**Deskripsi singkat.** Halaman ini digunakan untuk mencatat selisih yang perlu ditindaklanjuti. Penanganan dilakukan oleh `TransitLossController.php`.

**Cara menggunakan (*user manual*)**

1. Buka menu kehilangan dalam perjalanan.
2. Pilih sumber kejadian dan lengkapi rincian kehilangan.
3. Simpan lalu periksa status laporan.

#### Tindak lanjut kehilangan

[Gambar 4.62: Tindak lanjut kehilangan]

**Deskripsi singkat.** Halaman ini digunakan untuk memantau penyelesaian laporan. Penanganan dilakukan oleh `TransitLossController.php`.

**Cara menggunakan (*user manual*)**

1. Buka laporan terkait.
2. Periksa sumber dan jumlah kehilangan.
3. Berikan persetujuan atau perbarui status sesuai wewenang.

#### Daftar pemakaian material

[Gambar 4.63: Daftar pemakaian material]

**Deskripsi singkat.** Halaman ini digunakan untuk meninjau pengeluaran material untuk pekerjaan. Penanganan dilakukan oleh `MaterialUsageController.php` dan `MaterialUsageService.php`.

**Cara menggunakan (*user manual*)**

1. Buka pemakaian material.
2. Periksa gudang dan tanggal.
3. Pilih catatan pemakaian.

#### Formulir pemakaian material

[Gambar 4.64: Formulir pemakaian material]

**Deskripsi singkat.** Halaman ini digunakan untuk mencatat bahan yang digunakan. Penanganan dilakukan oleh `MaterialUsageController.php` dan `MaterialUsageService.php`.

**Cara menggunakan (*user manual*)**

1. Pastikan gudang aktif.
2. Pilih material dan masukkan jumlah terpakai.
3. Periksa satuan dan simpan.

#### Rincian pemakaian

[Gambar 4.65: Rincian pemakaian]

**Deskripsi singkat.** Halaman ini digunakan untuk memeriksa barang yang telah digunakan. Penanganan dilakukan oleh `MaterialUsageController.php` dan `MaterialUsageService.php`.

**Cara menggunakan (*user manual*)**

1. Buka rincian transaksi.
2. Bandingkan jumlah dengan catatan lapangan.
3. Periksa status dan gunakan pembatalan hanya jika transaksi keliru serta diizinkan.

#### Cetak pemakaian

[Gambar 4.66: Cetak pemakaian]

**Deskripsi singkat.** Halaman ini digunakan untuk menyajikan bukti penggunaan bahan. Penanganan dilakukan oleh `MaterialUsageController.php` dan `MaterialUsageService.php`.

**Cara menggunakan (*user manual*)**

1. Buka transaksi pemakaian.
2. Pilih cetak.
3. Cocokkan rincian dengan pekerjaan.

#### Daftar peminjaman alat

[Gambar 4.67: Daftar peminjaman alat]

**Deskripsi singkat.** Halaman ini digunakan untuk menelusuri alat yang dipinjam. Penanganan dilakukan oleh `ToolAssignmentController.php`.

**Cara menggunakan (*user manual*)**

1. Buka peminjaman alat.
2. Periksa identitas peminjam dan status.
3. Pilih transaksi.

#### Formulir peminjaman alat

[Gambar 4.68: Formulir peminjaman alat]

**Deskripsi singkat.** Halaman ini digunakan untuk mencatat kebutuhan alat kerja. Penanganan dilakukan oleh `ToolAssignmentController.php`.

**Cara menggunakan (*user manual*)**

1. Isi identitas peminjam atau pekerja yang diwakili.
2. Pilih alat dan jumlah.
3. Periksa waktu peminjaman lalu ajukan.

#### Rincian peminjaman dan pengembalian

[Gambar 4.69: Rincian peminjaman dan pengembalian]

**Deskripsi singkat.** Halaman ini digunakan untuk memantau siklus peminjaman. Penanganan dilakukan oleh `ToolAssignmentController.php`.

**Cara menggunakan (*user manual*)**

1. Periksa pengajuan alat.
2. Proses keputusan jika persetujuan diperlukan.
3. Saat alat kembali, periksa fisiknya dan catat pengembalian.

#### Log harian proyek

[Gambar 4.70: Log harian proyek]

**Deskripsi singkat.** Halaman ini digunakan untuk merangkum aktivitas menurut hari. Penanganan dilakukan oleh `DailyLogController.php` dan `DailyLogService.php`.

**Cara menggunakan (*user manual*)**

1. Buka log harian.
2. Tentukan tanggal dan gudang yang akan diperiksa.
3. Telusuri aktivitas yang tercatat.

#### Cetak log harian

[Gambar 4.71: Cetak log harian]

**Deskripsi singkat.** Halaman ini digunakan untuk menyiapkan ringkasan harian. Penanganan dilakukan oleh `DailyLogController.php` dan `DailyLogService.php`.

**Cara menggunakan (*user manual*)**

1. Pastikan tanggal telah sesuai.
2. Pilih cetak.
3. Periksa aktivitas pada pratinjau.

### 4.3.7 Nota pembelian dan keuangan operasional

#### Daftar nota pembelian

[Gambar 4.72: Daftar nota pembelian]

**Deskripsi singkat.** Halaman ini digunakan untuk menelusuri pengeluaran proyek. Penanganan dilakukan oleh `PurchaseReceiptController.php`.

**Cara menggunakan (*user manual*)**

1. Buka daftar nota.
2. Pilih periode terkait.
3. Periksa nilai dan metode pembayaran.

#### Formulir nota pembelian

[Gambar 4.73: Formulir nota pembelian]

**Deskripsi singkat.** Halaman ini digunakan untuk mencatat belanja harian. Penanganan dilakukan oleh `PurchaseReceiptController.php`.

**Cara menggunakan (*user manual*)**

1. Tentukan proyek dan tanggal.
2. Masukkan rincian barang, harga, serta potongan bila ada.
3. Pilih metode pembayaran dan unggah foto bukti.
4. Periksa total lalu simpan.

#### Rincian nota

[Gambar 4.74: Rincian nota]

**Deskripsi singkat.** Halaman ini digunakan untuk memeriksa perhitungan pengeluaran. Penanganan dilakukan oleh `PurchaseReceiptController.php`.

**Cara menggunakan (*user manual*)**

1. Buka nota terkait.
2. Cocokkan nilai dengan foto bukti.
3. Periksa pengaruh transaksi terhadap saldo.

#### Cetak nota

[Gambar 4.75: Cetak nota]

**Deskripsi singkat.** Halaman ini digunakan untuk menyajikan bukti pengeluaran. Penanganan dilakukan oleh `PurchaseReceiptController.php`.

**Cara menggunakan (*user manual*)**

1. Pilih nota.
2. Buka tampilan cetak.
3. Periksa jumlah dan informasi saldo.

#### Rekap nota mingguan

[Gambar 4.76: Rekap nota mingguan]

**Deskripsi singkat.** Halaman ini digunakan untuk menghimpun pengeluaran per periode. Penanganan dilakukan oleh `PurchaseReceiptController.php`.

**Cara menggunakan (*user manual*)**

1. Tentukan minggu laporan.
2. Cocokkan rincian harian dan total.
3. Cetak rekap atau unduh lembar kerja.

#### Daftar pengajuan kas proyek

[Gambar 4.77: Daftar pengajuan kas proyek]

**Deskripsi singkat.** Halaman ini digunakan untuk memantau kebutuhan dana. Penanganan dilakukan oleh `ProjectBalanceRequestController.php`.

**Cara menggunakan (*user manual*)**

1. Buka pengajuan kas.
2. Pilih proyek terkait.
3. Periksa status permintaan.

#### Formulir pengajuan kas

[Gambar 4.78: Formulir pengajuan kas]

**Deskripsi singkat.** Halaman ini digunakan untuk merinci kebutuhan dana lapangan. Penanganan dilakukan oleh `ProjectBalanceRequestController.php`.

**Cara menggunakan (*user manual*)**

1. Pilih proyek.
2. Masukkan uraian dan nilai tiap kebutuhan.
3. Hitung kembali total lalu ajukan.

#### Rincian pengajuan kas

[Gambar 4.79: Rincian pengajuan kas]

**Deskripsi singkat.** Halaman ini digunakan untuk menampilkan dasar keputusan pendanaan. Penanganan dilakukan oleh `ProjectBalanceRequestController.php`.

**Cara menggunakan (*user manual*)**

1. Buka pengajuan.
2. Periksa rincian dan nilai.
3. Tinjau keputusan atau proses persetujuan sesuai izin.

#### Cetak pengajuan kas

[Gambar 4.80: Cetak pengajuan kas]

**Deskripsi singkat.** Halaman ini digunakan untuk menyajikan dokumen permintaan dana. Penanganan dilakukan oleh `ProjectBalanceRequestController.php`.

**Cara menggunakan (*user manual*)**

1. Buka rincian pengajuan.
2. Pilih cetak.
3. Periksa proyek dan total dana.

#### Daftar pembayaran

[Gambar 4.81: Daftar pembayaran]

**Deskripsi singkat.** Halaman ini digunakan untuk meninjau transaksi dan saldo proyek. Penanganan dilakukan oleh `PaymentController.php`.

**Cara menggunakan (*user manual*)**

1. Buka menu pembayaran.
2. Pilih proyek.
3. Periksa transaksi dan riwayat saldo.

#### Rincian pembayaran

[Gambar 4.82: Rincian pembayaran]

**Deskripsi singkat.** Halaman ini digunakan untuk mendukung pemeriksaan pembayaran. Penanganan dilakukan oleh `PaymentController.php`.

**Cara menggunakan (*user manual*)**

1. Pilih transaksi.
2. Cocokkan nilai dengan bukti.
3. Verifikasi atau tolak sesuai hasil pemeriksaan.

#### Pengisian saldo proyek

[Gambar 4.83: Pengisian saldo proyek]

**Deskripsi singkat.** Halaman ini digunakan untuk mencatat penambahan dana. Penanganan dilakukan oleh `PaymentController.php`.

**Cara menggunakan (*user manual*)**

1. Pilih tindakan penambahan saldo jika tersedia.
2. Tentukan proyek dan nominal.
3. Konfirmasikan lalu periksa riwayat saldo.

#### Pemeriksaan permintaan saldo

[Gambar 4.84: Pemeriksaan permintaan saldo]

**Deskripsi singkat.** Halaman ini digunakan untuk mengelola pengajuan yang masuk ke bagian keuangan. Penanganan dilakukan oleh `PaymentController.php`.

**Cara menggunakan (*user manual*)**

1. Buka daftar permintaan saldo.
2. Periksa rincian pengajuan.
3. Proses keputusan dan unggah bukti melalui tindakan yang tersedia.

### 4.3.8 Buku catatan proyek

#### Buku catatan proyek

[Gambar 4.85: Buku catatan proyek]

**Deskripsi singkat.** Halaman ini digunakan untuk menghimpun catatan operasional proyek. Penanganan dilakukan oleh `ProjectMaterialNoteController.php`.

**Cara menggunakan (*user manual*)**

1. Buka buku catatan.
2. Tentukan proyek.
3. Pilih bagian material, sewa, perpindahan, atau material curah.

#### Formulir buku material

[Gambar 4.86: Formulir buku material]

**Deskripsi singkat.** Halaman ini digunakan untuk membuat catatan per material. Penanganan dilakukan oleh `ProjectMaterialNoteController.php`.

**Cara menggunakan (*user manual*)**

1. Buka bagian buku material.
2. Tambahkan identitas material yang dicatat.
3. Simpan dan buka buku baru.

#### Rincian buku dan entri material

[Gambar 4.87: Rincian buku dan entri material]

**Deskripsi singkat.** Halaman ini digunakan untuk menelusuri pencatatan material. Penanganan dilakukan oleh `ProjectMaterialNoteController.php`.

**Cara menggunakan (*user manual*)**

1. Pilih buku material.
2. Tambahkan entri sesuai tanggal dan jumlah.
3. Simpan lalu periksa urutan catatan.

#### Formulir sewa alat

[Gambar 4.88: Formulir sewa alat]

**Deskripsi singkat.** Halaman ini digunakan untuk mencatat penyewaan untuk proyek. Penanganan dilakukan oleh `ProjectMaterialNoteController.php`.

**Cara menggunakan (*user manual*)**

1. Buka bagian sewa.
2. Masukkan identitas alat dan informasi sewa.
3. Simpan dan periksa daftar.

#### Rincian sewa alat

[Gambar 4.89: Rincian sewa alat]

**Deskripsi singkat.** Halaman ini digunakan untuk mencatat perkembangan penggunaan alat sewaan. Penanganan dilakukan oleh `ProjectMaterialNoteController.php`.

**Cara menggunakan (*user manual*)**

1. Buka rincian sewa.
2. Tambahkan catatan penggunaan.
3. Periksa kembali riwayatnya.

#### Formulir perpindahan material

[Gambar 4.90: Formulir perpindahan material]

**Deskripsi singkat.** Halaman ini digunakan untuk membuat catatan perpindahan dalam buku proyek. Penanganan dilakukan oleh `ProjectMaterialNoteController.php`.

**Cara menggunakan (*user manual*)**

1. Buka bagian perpindahan.
2. Isi acuan perpindahan.
3. Simpan dan buka catatan.

#### Rincian perpindahan

[Gambar 4.91: Rincian perpindahan]

**Deskripsi singkat.** Halaman ini digunakan untuk merinci barang dalam catatan perpindahan. Penanganan dilakukan oleh `ProjectMaterialNoteController.php`.

**Cara menggunakan (*user manual*)**

1. Pilih catatan.
2. Tambahkan barang dan kuantitas.
3. Periksa rincian terhadap dokumen pendukung.

#### Formulir material curah

[Gambar 4.92: Formulir material curah]

**Deskripsi singkat.** Halaman ini digunakan untuk membuka catatan kelompok material curah. Penanganan dilakukan oleh `ProjectMaterialNoteController.php`.

**Cara menggunakan (*user manual*)**

1. Pilih bagian material curah.
2. Tambahkan identitas kelompok.
3. Simpan dan buka kelompok tersebut.

#### Rincian material curah

[Gambar 4.93: Rincian material curah]

**Deskripsi singkat.** Halaman ini digunakan untuk menghimpun rincian jumlah material curah. Penanganan dilakukan oleh `ProjectMaterialNoteController.php`.

**Cara menggunakan (*user manual*)**

1. Pilih kelompok.
2. Masukkan rincian tiap baris.
3. Simpan dan periksa jumlahnya.

#### Cetak material curah

[Gambar 4.94: Cetak material curah]

**Deskripsi singkat.** Halaman ini digunakan untuk menyajikan rincian satu kelompok. Penanganan dilakukan oleh `ProjectMaterialNoteController.php`.

**Cara menggunakan (*user manual*)**

1. Buka kelompok terkait.
2. Pilih cetak atau ekspor.
3. Periksa satuan dan jumlah.

#### Laporan buku material

[Gambar 4.95: Laporan buku material]

**Deskripsi singkat.** Halaman ini digunakan untuk merangkum entri material. Penanganan dilakukan oleh `ProjectMaterialNoteController.php`.

**Cara menggunakan (*user manual*)**

1. Pilih buku atau periode laporan.
2. Gunakan tindakan cetak atau ekspor.
3. Cocokkan rincian dengan buku sumber.

#### Laporan sewa alat

[Gambar 4.96: Laporan sewa alat]

**Deskripsi singkat.** Halaman ini digunakan untuk menyajikan catatan penyewaan. Penanganan dilakukan oleh `ProjectMaterialNoteController.php`.

**Cara menggunakan (*user manual*)**

1. Pilih periode sewa.
2. Buka laporan sewa.
3. Periksa daftar alat lalu cetak atau ekspor.

#### Rekap mingguan catatan proyek

[Gambar 4.97: Rekap mingguan catatan proyek]

**Deskripsi singkat.** Halaman ini digunakan untuk menyusun ringkasan kegiatan proyek. Penanganan dilakukan oleh `ProjectMaterialNoteController.php`.

**Cara menggunakan (*user manual*)**

1. Pilih proyek dan minggu.
2. Buka rekap mingguan.
3. Periksa periode lalu cetak atau ekspor.

### 4.3.9 Pemberitahuan dan pengaturan pribadi

#### Daftar pemberitahuan

[Gambar 4.98: Daftar pemberitahuan]

**Deskripsi singkat.** Halaman ini digunakan untuk menampilkan informasi yang diterima pengguna. Penanganan dilakukan oleh `NotificationController.php`.

**Cara menggunakan (*user manual*)**

1. Buka panel notifikasi.
2. Pilih pemberitahuan untuk membaca rincian.
3. Tandai seluruhnya telah dibaca setelah diperiksa.

#### Profil pegawai

[Gambar 4.99: Profil pegawai]

**Deskripsi singkat.** Halaman ini digunakan untuk memperbarui identitas pribadi. Penanganan dilakukan oleh `ProfileController.php`.

**Cara menggunakan (*user manual*)**

1. Buka profil.
2. Periksa nama dan surel serta pilih foto bila diperlukan.
3. Simpan perubahan.

#### Perubahan kata sandi

[Gambar 4.100: Perubahan kata sandi]

**Deskripsi singkat.** Halaman ini digunakan untuk mengganti kredensial pengguna aktif. Penanganan dilakukan oleh `Auth/PasswordController.php`.

**Cara menggunakan (*user manual*)**

1. Buka bagian kata sandi pada profil.
2. Isi kata sandi saat ini dan kata sandi baru.
3. Ulangi kata sandi baru lalu simpan.

#### Konfirmasi penghapusan akun

[Gambar 4.101: Konfirmasi penghapusan akun]

**Deskripsi singkat.** Halaman ini digunakan untuk meminta verifikasi sebelum penghapusan akun. Penanganan dilakukan oleh `ProfileController.php`.

**Cara menggunakan (*user manual*)**

1. Buka bagian penghapusan hanya jika akun memang akan dihapus.
2. Periksa peringatan dan identitas akun.
3. Batalkan untuk mempertahankan akun atau masukkan kata sandi dan konfirmasikan jika penghapusan telah disetujui.

### 4.3.10 Batasan panduan dan sumber penelusuran

Panduan mengikuti halaman dan formulir yang dapat diidentifikasi pada revisi acuan. Komponen tata letak, templat ekspor, dan bagian dasbor yang digunakan bersama dijelaskan pada halaman induknya. Rute pemasok memiliki pengendali, tetapi templat halaman pemasok yang dirujuk belum ditemukan. Oleh karena itu, langkah pengelolaan pemasok secara terpisah belum dapat dipastikan.

Sumber penyusunan bab ini meliputi riwayat Git sampai dengan 7 Desember 2026, catatan pengembangan dalam `docs/PERUBAHAN.md`, draf metodologi Bab III, definisi rute dan izin, migrasi, kode aplikasi, templat Blade, serta skenario pengujian pada `tests/Feature`. Perubahan setelah tanggal tersebut tidak dimasukkan dalam panduan.
