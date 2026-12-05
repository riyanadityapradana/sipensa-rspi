# SIPENSA-RSPI

Portal pengajuan sarana/prasarana RS Pelita Insani menggunakan **PHP Native 8.1+**, PDO, MySQL/MariaDB, CSS dan JavaScript lokal. Tampilan biru muda, tanpa Node.js atau build frontend untuk menjalankan aplikasi. TCPDF 6.10.0 disertakan beserta lisensi LGPL pada `library/tcpdf`; ekspor XLSX dibuat langsung sebagai paket OpenXML.

Acuan: [SDD Confluence versi 3](https://pelitainsani.atlassian.net/wiki/x/EgDQBQ). Penyesuaian yang diminta: PHP Native menggantikan Next.js/Node.js, warna biru muda menggantikan hijau, database web dibuat lokal terlebih dahulu. Autentikasi menggunakan sesi PHP dengan cookie HttpOnly/SameSite dan CSRF, menggantikan JWT. Permission dan status akun dibaca ulang pada setiap permintaan agar pencabutan akses langsung berlaku.

## Menjalankan di komputer lokal

1. Nyalakan Apache dan MySQL XAMPP.
2. Buka **http://localhost/sipensa-rspi/**.
3. Akun awal berada di `.local-credentials.txt`. File ini ditolak melalui HTTP dan diabaikan Git.
4. Akun baru dapat langsung membuka menu sesuai izin. Password dapat diganti melalui **Pengaturan Akun** tanpa kewajiban menggantinya saat login pertama.
5. Buka **Manajemen User**, edit akun admin, cari pegawai SIMRS dan pilih NIK Anda. Akun bootstrap tidak dikaitkan secara otomatis kepada pegawai tertentu. Akun tanpa NIK dapat membaca dan mengelola pengguna, tetapi tidak dapat melakukan tindakan pengajuan.

Konfigurasi lokal saat ini:

| Komponen | Lokasi |
| --- | --- |
| Aplikasi | `C:\xampp\htdocs\sipensa-rspi` |
| Database SIPENSA | `127.0.0.1` / `sipensa_rspi` |
| Sumber pengajuan dan pegawai | `192.168.1.4` / `sik9` |
| Sinkronisasi keputusan final PJ | **Aktif** (`SIMRS_SYNC_ENABLED=1`, aktivasi SPSDP-26) |

Semua pembacaan pengajuan menggunakan data SIMRS sebenarnya. Tidak ada data contoh di database aplikasi. Sesuai SPSDP-26, sinkronisasi keputusan final PJ telah diaktifkan pada instalasi lokal setelah pemeriksaan koneksi dan hak pembaruan. Saat pengguna berizin menyimpan `Disetujui PJ` atau `Ditolak PJ`, aplikasi memperbarui kolom `sik9.pengajuan_inventaris.status` menjadi `Disetujui` atau `Ditolak`. `Cek Teknis`, lampiran dan transaksi pendukung tetap disimpan di database lokal. Pengujian otomatis memakai database terpisah; tidak ada keputusan pada pengajuan SIMRS sebenarnya yang dibuat sebagai bagian dari pengujian.

## Fitur

- Login, password hash, pembatasan percobaan login, sesi kedaluwarsa 60 menit, ganti password dan invalidasi sesi setelah reset.
- Dashboard KPI, antrean prioritas, filter tanggal satu sisi atau rentang, pencarian, urgensi, kode unit dan status PJ; antrean berhalaman.
- Agregasi dua database dengan batch lookup; tidak mengubah struktur `sik9` dan tidak membuat foreign key lintas server.
- Detail pengajuan, verifikasi PJ, validasi anggaran penuh/sebagian/ditolak, progres pembelian/pengerjaan dan nilai realisasi.
- 15 permission sesuai SDD. Izin berlaku pada halaman, endpoint, foto dan payload API. Akun dengan hanya izin `PENGAJUAN_FILTER_PJ_APPROVED` dibatasi ke pengajuan disetujui, termasuk akses detail langsung.
- Unggah JPG/PNG/WebP maksimal 5 MB dan 20 megapiksel; gambar di-encode ulang ke JPEG. Berkas tidak disajikan langsung dari storage.
- Foto survei dikunci setelah validasi Keuangan. Bukti serah terima memerlukan persetujuan Keuangan. Pekerjaan Selesai memerlukan foto BAST; setelah Selesai, progres dan lampiran dikunci.
- Keputusan PJ final dan validasi Keuangan final tidak dapat ditimpa. Formulir lama ditolak menggunakan nomor versi.
- Rekapitulasi beserta seluruh hasil filter, total estimasi/pagu/realisasi, ekspor PDF dan XLSX.
- CRUD akun, pencarian pegawai SIMRS, aktivasi/nonaktivasi, reset password dan matriks permission. Administrator aktif terakhir tidak dapat dinonaktifkan atau kehilangan izin administrasi.
- Audit perubahan serta jurnal sinkronisasi yang dapat direkonsiliasi.

Status `Disetujui`/`Ditolak` SIMRS yang sudah ada dipetakan sebagai status PJ ketika belum ada ekstensi lokal; aplikasi tidak menandainya sebagai pengajuan baru yang menunggu verifikasi. Unit pada versi ini memakai kode `pegawai.departemen`, sesuai sumber yang diverifikasi.

## Memindahkan melalui GitHub ke server 192.168.1.108

1. Push **folder proyek ini** ke repository Anda. `.gitignore` mengecualikan `.env`, password awal, sesi, berkas unggahan, log dan artefak pengujian. Tidak ada push otomatis yang dilakukan.
2. Clone repository ke document root server. Pastikan PHP memiliki PDO MySQL, Fileinfo, GD, mbstring, XML dan zlib; aktifkan konfigurasi Apache yang membaca `.htaccess` (`AllowOverride All`).
3. Salin `.env.example` menjadi `.env`. Isi kredensial database lokal server untuk `WEB_DB_*`, dan koneksi SIMRS untuk `SIMRS_DB_*`. Gunakan `WEB_DB_HOST=127.0.0.1` jika MariaDB berada di server aplikasi yang sama. Jangan menyalin kredensial root pengembangan ke konfigurasi operasional.
4. Buat instalasi baru pada database **kosong** dengan `php bin/install.php --apply`. Installer hanya menerima koneksi database lokal serta nama berawalan `sipensa_`, tidak menjatuhkan tabel dan menolak database yang sudah berisi tabel. Installer mengimpor struktur, mengisi 15 permission dan membuat akun awal; jangan mengimpor `database/schema.sql` terlebih dahulu karena SQL tersebut hanya berisi struktur.
5. Pastikan `storage/` dapat ditulis oleh proses PHP, sementara `app/`, `bin/`, `database/`, `library/`, `tests/`, `.env` dan storage tidak dapat diunduh melalui HTTP. Untuk Nginx, tambahkan aturan deny yang setara karena `.htaccess` tidak dibaca.
6. Login, ganti password dan hubungkan NIK admin. Buat akun serta permission pengguna operasional.
7. Jalankan `php bin/check-simrs.php` untuk memeriksa koneksi, engine transaksi dan hak pembaruan tanpa menulis ke SIMRS. Setelah aktivasi disetujui, atur **`SIMRS_SYNC_ENABLED=1` pada `.env` server tujuan**, dan gunakan akun SIMRS dengan `SELECT` pada `pengajuan_inventaris`/`pegawai`, serta `UPDATE(status)` pada `pengajuan_inventaris`. `.env` lokal tidak dikirim ke GitHub; aktivasi harus diterapkan juga di server tujuan. Tidak diperlukan DDL, trigger, atau perubahan aplikasi desktop SIMRS.
8. Gunakan HTTPS di server. Cadangkan database SIPENSA dan isi storage secara bersamaan. Backup data dan foto tidak dikirim ke GitHub.

Untuk memindahkan data lokal yang sudah disepakati, ekspor database `sipensa_rspi` dan salin storage secara terpisah. Pada database hasil restore, **jangan** jalankan installer. Lindungi dan perbarui kredensial serta periksa ulang seluruh akun dan transaksi sebelum digunakan.

## Konsistensi dua server

Ketika sinkronisasi aktif, keputusan final PJ memakai jurnal `sync_jobs`, penguncian baris serta transaksi lokal dan SIMRS. Jika pembaruan SIMRS gagal, transaksi web dibatalkan. Jika koneksi terputus ketika commit sehingga hasilnya belum pasti, jurnal tetap pending dan tindakan berikutnya dikunci; database terpisah tidak dianggap memiliki transaksi atomik tunggal.

Periksa jurnal melalui **Log Audit**, lalu jalankan:

```text
php bin/reconcile.php
php bin/reconcile.php --apply
```

Perintah pertama hanya memeriksa. `--apply` memperbaiki **data SIPENSA saja** setelah membaca status SIMRS dan nomor versi. Kondisi konflik ditandai `review` dan perlu pemeriksaan administrator; perintah ini tidak menulis ke SIMRS. Jalankan pemeriksaan berkala melalui Task Scheduler/cron setelah operasional disetujui.

## Endpoint API

URL dasar: `api.php/v1/`. Seluruh endpoint menggunakan sesi PHP yang sama dengan antarmuka. Ambil token melalui `GET auth/csrf`, kirim cookie sesi dan header `X-CSRF-Token` pada mutasi. Contoh: `GET api.php/v1/pengajuan`. Tidak ada endpoint untuk membuat pengajuan SIMRS dari portal.

| Method | Path |
| --- | --- |
| GET / POST | `auth/csrf`, `auth/login` |
| GET | `auth/me`, `monitoring/summary`, `pengajuan`, `pengajuan/{nomor}` |
| POST | `auth/logout`, `auth/password` |
| PATCH | `pengajuan/{nomor}/verifikasi-pj`, `pengajuan/{nomor}/tindak-lanjut` |
| POST | `pengajuan/{nomor}/validasi-keuangan`, `pengajuan/{nomor}/lampiran` |
| DELETE | `pengajuan/{nomor}/lampiran/{id}` |
| GET | `laporan/rekapitulasi` (`export=pdf` atau `export=xlsx` opsional) |
| GET / POST | `users` (POST membuat atau memperbarui dengan `id_user`) |
| GET | `pegawai?q=nama` (khusus administrator) |

Form aksi pengajuan wajib menyertakan `version` dari detail terakhir. Nama field mengikuti kolom database; unggahan memakai multipart dengan field `foto`, `jenis_lampiran`, `keterangan_gambar`, `version`. Filter: `from`, `to`, `q`, `pj`, `urgensi`, `unit`, `page`. Contoh tanggal ISO `2026-11-30`. SQL menggunakan parameter binding.

## Verifikasi

Pengujian otomatis menggunakan **dua database lokal terpisah**, `sipensa_test_web` dan `sipensa_test_simrs`. Koneksi dan nama pengujian ditetapkan eksplisit; pengujian tidak menulis ke `192.168.1.4` atau `sipensa_rspi`.

```text
node tests/integration.mjs
php tests/setup.php --cleanup
```

PHP dan Chrome lokal digunakan oleh pengujian; ubah lokasi executable pada script untuk sistem operasi lain. Suite menguji API, urutan persetujuan, validasi parsial, unggahan, BAST, penguncian versi, jurnal pemulihan, pencabutan akses, PDF/XLSX, dan tampilan desktop/mobile. Artefak terdapat di `tests/artifacts` dan diabaikan Git. Bila dua database uji masih berisi data dari eksekusi sebelumnya, script setup menolak mengubahnya; cleanup hanya menjatuhkan dua database uji yang namanya tetap tersebut.

Hasil awal: **93 pemeriksaan terisolasi dan 19 pemeriksaan instalasi Apache/SIMRS secara baca saja lulus**. Akun sementara untuk pemeriksaan langsung dihapus setelah selesai. Koneksi baca SIMRS berhasil, terdapat tiga pengajuan pada periode November 2026 saat verifikasi. Jumlah dapat berubah mengikuti data SIMRS. Sinkronisasi tulis ke SIMRS produksi sengaja belum diuji/diaktifkan.

### Perbaikan SPSDP-25 — foto galeri gagal secara acak

Pemuatan `.env` disimpan dalam memori masing-masing request dan tidak lagi memakai `putenv()`. Pada Apache Windows yang menjalankan request secara bersamaan, konfigurasi environment proses sebelumnya dapat hilang ketika request foto lain selesai. Sebagian koneksi SIMRS kemudian memakai database lokal dan menghasilkan HTTP 503, walaupun file JPEG tersimpan dengan benar. Perbaikan ini mempertahankan prioritas environment deployment/pengujian, permission foto, dan pembatasan cakupan pengajuan.

Regresi `php tests/config-isolation.php` memeriksa bahwa bootstrap tidak mengubah environment proses; suite integrasi juga memeriksa byte JPEG dan ukuran respons saat foto survei/BAST diminta bersamaan. Error tak terduga pada endpoint gambar dicatat pada log privat, sementara respons pengguna tetap tidak mengekspos detail database. Perbaikan tidak memerlukan perubahan schema, konfigurasi server, ataupun unggah ulang foto yang sudah ada.

Verifikasi 1 Desember 2026: sebelum perbaikan, 34 dari 48 permintaan foto bersamaan pada Apache lokal gagal HTTP 503. Setelah perbaikan, seluruh 48 permintaan berhasil. Galeri asli juga diperiksa melalui 16 pemuatan ulang di Chrome desktop/HP: semua 48 respons foto HTTP 200 dan gambar berhasil di-decode. Suite terisolasi lulus 94 pemeriksaan, ditambah regresi isolasi environment. Data dan berkas foto yang sudah ada hanya dibaca; deployment ke server lain tidak dilakukan.

### SPSDP-26 — aktivasi sinkronisasi keputusan final PJ

Pesan pada tiket disebabkan `SIMRS_SYNC_ENABLED=0`, yaitu pembatasan awal pengujian lokal. Pada 1 Desember 2026, sesuai permintaan pengerjaan tiket, `.env` instalasi ini diubah menjadi `SIMRS_SYNC_ENABLED=1` setelah pemeriksaan baca saja terhadap koneksi `192.168.1.4/sik9`, enum status, engine InnoDB, serta grant pembaruan status. Konfigurasi `.env.example` tetap nonaktif sebagai nilai awal instalasi baru; file `.env` aktif tidak masuk GitHub.

Penanganan kegagalan pembaruan SIMRS kini menampilkan pesan bahwa keputusan PJ belum disimpan, serta mengarahkan pemeriksaan koneksi/izin. Transaksi lokal dibatalkan dan jurnal kegagalan dipertahankan; kegagalan rollback koneksi SIMRS dicatat tanpa menghalangi rollback lokal. Jika hasil commit belum pasti, mekanisme jurnal dan rekonsiliasi yang sudah ada tetap berlaku.

Verifikasi: **97 pemeriksaan integrasi lulus**, termasuk pemetaan persetujuan/penolakan, sinkronisasi dinonaktifkan, simulasi kegagalan UPDATE, rollback status dan audit lokal, pencatatan kegagalan dan percobaan ulang, serta pemulihan jurnal. Simulasi trigger kegagalan hanya dibuat di `sipensa_test_simrs`; tidak ada trigger atau perubahan schema pada SIMRS sebenarnya. Pemeriksaan koneksi/grant tidak mengeksekusi UPDATE terhadap pengajuan aktif. Tidak diperlukan restart Apache/MySQL.

### SPSDP-27 — password minimal 5 karakter

Password baru mendukung minimal **5 karakter**, termasuk 5 digit angka atau kombinasi karakter. Aturan berlaku pada Ganti Password, pembuatan user baru dan reset password oleh administrator, baik melalui form HTML maupun API. Teks panduan dan atribut `minlength` telah disamakan. Batas maksimum tetap 128; password tetap di-hash, konfirmasi dan password saat ini tetap diperiksa. Pada edit akun, kolom password kosong tetap berarti mempertahankan password lama.

Pengujian memakai akun dan database terisolasi: password 4 karakter ditolak, password 5 digit dan 5 karakter campuran dapat disimpan serta dipakai login, konfirmasi tidak cocok ditolak, dan reset password tetap membatalkan sesi lama. Validasi browser diperiksa dengan input pengguna dan penyimpanan formulir sebenarnya. Password akun operasional yang sudah ada tidak diubah oleh perbaikan ini.

Verifikasi 1 Desember 2026: **114 pemeriksaan integrasi/API/browser lulus**, termasuk penyimpanan password 5 digit pada form Ganti Password dan reset password 5 karakter campuran pada form Manajemen User.

### SPSDP-28 — akun baru langsung dapat bekerja

Pembuatan akun melalui Manajemen User/API kini secara eksplisit menyimpan `must_change_password=0`, termasuk ketika database lama masih memiliki default 1. Schema instalasi baru menggunakan default 0, sehingga akun admin pada instalasi baru juga mengikuti nilai awal ini. Pengguna langsung masuk ke halaman kerja yang diizinkan setelah login pertama, dan tetap dapat mengganti password sendiri melalui Pengaturan Akun.

Untuk database lama, jalankan migrasi lokal berikut setelah pull kode:

```text
php bin/migrate-password-default.php --check
php bin/migrate-password-default.php --apply
```

Perintah pertama hanya memeriksa. `--apply` hanya mengubah default kolom `web_users.must_change_password`, dapat dijalankan ulang, dan tidak memperbarui flag/password akun yang sudah ada. Target dibatasi ke database berawalan `sipensa_` pada loopback; tidak ada koneksi atau perubahan ke schema SIMRS. Pada server aplikasi dengan MariaDB di mesin yang sama, gunakan `WEB_DB_HOST=127.0.0.1` saat menjalankan migrasi.

Permintaan ganti password yang sudah ditetapkan untuk akun lama tetap dihormati. Reset password eksplisit oleh admin tetap membatalkan sesi lama dan memakai mekanisme ganti password setelah reset seperti sebelumnya; perubahan tiket ini berlaku pada pembuatan akun baru.

Verifikasi 1 Desember 2026: **126 pemeriksaan lulus**, termasuk login pertama tanpa penguncian pada API dan browser desktop/HP, pembatasan menu sesuai permission, default schema baru, kompatibilitas pembuatan akun pada schema lama, migrasi check/apply/idempoten, dan perlindungan flag akun yang sudah ada. Migrasi default sudah diterapkan pada database lokal `sipensa_rspi`.

### SPSDP-29 — Tahap 03 mengikuti persetujuan anggaran

Panel **Tahap 03: Pelaksanaan & serah terima** hanya dirender setelah PJ menyetujui dan Keuangan menetapkan `Disetujui Keuangan` atau `Disetujui Sebagian`. Pengguna juga harus memiliki minimal satu izin `TINDAK_LANJUT_UPDATE`, `TINDAK_LANJUT_CLOSE`, `LAMPIRAN_BAST_VIEW`, atau `LAMPIRAN_BAST_UPLOAD`; masing-masing kontrol tetap mengikuti izin spesifiknya. Tanpa keputusan Keuangan atau ketika `Ditolak Keuangan`, panel dan formulirnya tidak dimasukkan ke HTML.

API detail menyediakan `tahap_pelaksanaan_terbuka`, yang dihitung dari keputusan sebenarnya sebelum rincian Keuangan disaring. Dengan demikian, petugas pelaksanaan yang tidak memiliki `VALIDASI_KEUANGAN_VIEW` tetap dapat bekerja setelah anggaran disetujui tanpa menerima rincian validasi Keuangan. Metadata BAST dan endpoint `file.php` juga memeriksa kesiapan tahap; berkas lama tidak dapat diakses langsung sebelum persetujuan atau setelah penolakan. Mutasi progres, penutupan, unggah dan hapus BAST memakai aturan yang sama di dalam transaksi.

Verifikasi 2 Desember 2026: **158 pemeriksaan lulus**, termasuk semua keputusan Keuangan, masing-masing dari empat permission, pencabutan izin, akses tanpa izin melihat Keuangan, penolakan aksi API langsung, metadata BAST lama dan unduhan langsung, serta pemeriksaan DOM desktop/HP. Pengujian menggunakan database terpisah; perubahan ini tidak memerlukan migrasi database maupun perubahan pengaturan sinkronisasi.

### SPSDP-30 — isian pelaksanaan boleh kosong saat berjalan

Pada status `On Proses Pembelian` dan `On Proses Pengerjaan`, Nomor SPK/faktur, Nilai realisasi dan Catatan pelaksanaan bersifat opsional. Isian kosong, spasi saja, atau JSON `null` disimpan sebagai SQL `NULL`. Nilai `0` yang sengaja diisi tetap disimpan sebagai angka nol. Pada PATCH, field yang tidak dikirim mempertahankan nilai sebelumnya; field kosong yang dikirim secara eksplisit membersihkan nilai tersebut selama status masih berjalan.

Ketiga isian tetap dapat dilengkapi atau diperbarui pada penyimpanan berikutnya. Ketika memilih `Selesai`, form dan backend tetap meminta kelengkapan data penutupan serta minimal satu foto BAST. Setelah penutupan berhasil, penguncian pekerjaan selesai tetap berlaku. Izin pelaksanaan dan persetujuan PJ/Keuangan tetap diperiksa sesuai SPSDP-29.

Catatan yang kosong tetap menghasilkan jejak audit perubahan status. Nilai realisasi yang belum diisi ditampilkan sebagai tanda `—` pada laporan web/PDF dan sebagai sel kosong pada XLSX; nilai nol eksplisit tetap tampil sebagai nominal nol. Total laporan tetap menjumlahkan nilai realisasi yang sudah tersedia.

Kolom terkait pada schema aplikasi sudah nullable; tidak diperlukan migrasi database. Verifikasi 2 Desember 2026: **195 pemeriksaan lulus**, termasuk SQL NULL, nol eksplisit, validasi angka dan batas panjang, pengisian ulang, PATCH yang mempertahankan data, perbedaan nilai kosong/nol pada laporan, formulir desktop/HP, serta pembaruan data akhir dan BAST saat penutupan. Seluruh perubahan data pengujian dilakukan pada database terpisah.

### SPSDP-31 — filter Departemen dan Pemohon pada Laporan Rekap

Pada halaman Laporan Rekap, input Kode unit diganti dropdown Departemen. Opsi berasal dari SIMRS `departemen`, diurutkan berdasarkan `nama`, dengan nilai parameter `departemen=dep_id`. Opsi bawaan adalah Semua departemen. Penyaringan memakai relasi `pengajuan_inventaris.nik = pegawai.nik` dan `pegawai.departemen = departemen.dep_id`.

Filter Pemohon menyediakan pencarian sebagian nama atau NIK melalui `GET api.php/v1/laporan/pemohon?q=...`, dengan izin `LAPORAN_REKAP_VIEW`. Hasil menampilkan nama dan NIK, maksimal 25 pegawai per pencarian, termasuk pegawai nonaktif agar pengajuan historis tetap dapat ditemukan. Pemilihan mengirim parameter `pemohon=nik`; tombol hapus dan opsi Semua pemohon membersihkan pilihan. Dropdown mendukung keyboard panah, Enter dan Escape. Mengedit teks pilihan menghapus NIK lama dan meminta pengguna memilih hasil pencarian sebelum menerapkan filter.

Departemen dan Pemohon digabungkan dengan filter tanggal, pencarian pengajuan, status PJ dan urgensi menggunakan kondisi AND. Ringkasan, tabel, API rekap, PDF dan XLSX memakai hasil penyaringan yang sama; tautan unduhan mempertahankan filter yang sudah diterapkan. Kombinasi yang tidak cocok menghasilkan tabel kosong dan total nol. Reset mengembalikan seluruh filter ke kondisi bawaan. Filter Kode unit pada Dashboard dan Daftar Pengajuan tetap tersedia.

Tidak diperlukan migrasi database. Verifikasi 2 Desember 2026: **239 pemeriksaan lulus** menggunakan database lokal khusus pengujian, termasuk isi transaksi dan ketiga total dalam PDF/XLSX, izin pencarian, pegawai nonaktif, karakter wildcard, pemilihan melalui nama/NIK, pembersihan pilihan dan Reset. Tampilan diuji di Chrome pada desktop 1440×1050, tablet 820×1180 dan HP 390×844 tanpa overflow horizontal halaman. Pemeriksaan SIMRS yang dikonfigurasi dilakukan baca-saja; hasil filter serta total estimasi sesuai query relasi langsung.

### SPSDP-32 — surat pengajuan formal, QR dan lampiran foto

Tombol **Cetak PDF** tersedia pada baris status halaman Detail Pengajuan, di sebelah kanan pada desktop dan menyesuaikan ruang pada HP. Tautan `index.php?view=detail&id=...&export=pdf` membuka PDF A4 pada tab baru. Endpoint yang sama tersedia melalui `GET api.php/v1/pengajuan/{no_pengajuan}/cetak`. Keduanya memeriksa `PENGAJUAN_DETAIL_VIEW` dan cakupan pengajuan sebelum memuat dokumen; pencabutan izin langsung berlaku.

Kop resmi memakai `setting.nama_instansi`, `alamat_instansi`, `kabupaten`, `propinsi`, `kontak`, `email` dan blob `logo` dari koneksi SIMRS yang dikonfigurasi. Dokumen mencakup identitas pengajuan dan departemen, item dan estimasinya, latar belakang, keterangan, verifikasi PJ, validasi Keuangan dan realisasi. Kondisi belum diverifikasi/divalidasi memiliki keterangan eksplisit. Tata letak terbaru mengikuti SPSDP-33: pengesahan tiga pihak disusun sejajar dan tetap berada pada halaman pertama bersama bagian I–III.

QR dibuat lokal menggunakan modul 2D TCPDF 6.10.0 yang disertakan beserta lisensi LGPL. Payload JSON memuat aplikasi, nomor pengajuan, peran, nama, NIP/NIK, keputusan dan waktu yang tercatat. Pengaju memakai tanggal pengajuan tanpa mengarang jam pengajuan. PJ memakai identitas verifikator sebenarnya, sedangkan kolom PJ yang masih menunggu menampilkan pejabat yang ditunjuk. Keuangan memakai identitas validator. Status SIMRS saja tidak membuat QR pengesahan PJ jika identitas dan waktu verifikasi web belum tercatat. Cetak tidak mengubah keputusan maupun data sumber.

Dokumen mengikuti izin Keuangan dan lampiran yang sudah berlaku. Tanpa `VALIDASI_KEUANGAN_VIEW`, rincian dan QR Keuangan tidak dicetak; validasi yang sudah ada disebut tercatat dengan rincian dibatasi. Foto survei memerlukan `LAMPIRAN_SURVEI_VIEW`; BAST memerlukan `LAMPIRAN_BAST_VIEW` serta persetujuan PJ/Keuangan sesuai SPSDP-29. Lampiran mulai pada halaman kedua; kategori survei dan BAST dapat berbagi halaman sesuai SPSDP-33, memakai grid dua kolom, rasio asli dan keterangan di bawah gambar. Kategori kosong tidak membuat halaman kosong. Lokasi berkas dibatasi pada folder uploads; foto rusak/hilang atau lokasi yang tidak sah menghasilkan penanda Foto tidak tersedia. Logo dan foto didekode serta dienkode ulang sebagai raster; tidak memuat URL dari teks pengguna. Respons PDF bersifat `private, no-store`.

Verifikasi 3 Desember 2026: **270 pemeriksaan aplikasi lulus**, ditambah **53 pemeriksaan PDF/QR independen** dan **2 pemeriksaan identitas yang tidak tersedia**. Mencakup kondisi awal, Cek Teknis, persetujuan penuh/sebagian, penolakan PJ/Keuangan, identitas verifikator yang berbeda dari PJ penugasan, akses terbatas, pencabutan izin, foto portrait/landscape, banyak foto dan keterangan panjang, batas halaman cetak, serta tombol desktop/HP. QR dibaca dari PDF yang telah dirender menggunakan jsQR/ZXing. Pemeriksaan pada sumber SIMRS terkonfigurasi dilakukan baca-saja dan kop/logo aktual berhasil dirender. Tidak diperlukan migrasi database. Penanda pembuat setelah login berada di sidebar, tepat di bawah Portal Internal Rumah Sakit; penanda di halaman login tetap tersedia.

Pemeriksaan tambahan opsional setelah `node tests/integration.mjs`, sebelum membersihkan database uji:

```powershell
& 'C:\xampp\php\php.exe' tests/document-identity.php
& 'C:\xampp\php\php.exe' tests/document-layout.php
npm.cmd install --prefix tests/artifacts/pdf-tools --no-package-lock --no-save pdfjs-dist@5.4.624 @zxing/library@0.21.3 jsqr@1.4.0 --no-audit --no-fund
node tests/verify-document-pdfs.mjs
node tests/verify-report-pdf.mjs
```

Paket renderer/pembaca QR hanya alat pengujian pada folder artifacts yang diabaikan Git. Aplikasi tetap berjalan dengan PHP Native, MariaDB/MySQL dan TCPDF lokal, tanpa Node.js pada server.

### SPSDP-33 — layout surat utama satu halaman dan lampiran gabungan

Acuan: tiket SPSDP-33 dan kedua mockup JPG lampirannya, dibaca 4 Desember 2026; tidak ada komentar tambahan. Judul menjadi **SURAT PENGAJUAN PENGADAAN SARANA & PRASARANA**, diikuti nomor pengajuan dan tanggal. Kata Pemeliharaan serta seluruh catatan penjelasan QR di bawah pengesahan dihapus. Kop tetap berasal dari `setting` SIMRS; logo rumah sakit menjadi satu-satunya elemen berwarna. Teks, garis, header tabel, judul seksi, footer dan salinan foto di PDF memakai grayscale. Berkas foto asli tidak diubah.

Bagian I–IV memakai susunan grid: identitas/status berpasangan, rincian enam kolom dengan justifikasi pada baris gabungan, riwayat tiga tahap dalam satu tabel, serta pengesahan tiga kolom sejajar. Tinggi setiap baris dan blok pengesahan diukur sebelum digambar. Ukuran teks isi dipilih antara 9 dan 6 pt sesuai panjang isian; ukuran fisik QR tetap **36 × 36 mm**, tidak ikut diperkecil. QR menggunakan hitam/putih murni, error correction **M** dan quiet zone **empat modul**. Isi tidak dipotong; baris baru dalam teks bebas dirapikan menjadi spasi. Isian yang melampaui kapasitas fisik halaman ditolak dengan pesan cetak yang jelas, tanpa menghasilkan surat terpotong atau menyembunyikan isi.

Jika ada lampiran yang dapat diakses, halaman kedua bertajuk **LAMPIRAN DOKUMENTASI FOTO PENGAJUAN** dengan nomor pengajuan di kanan atas. Blok A memuat Dokumentasi Survei Teknis dan blok B memuat Bukti Serah Terima Barang/Pekerjaan. Kedua blok berbagi halaman apabila ruang mencukupi. Banyak foto dilanjutkan dengan tajuk dan kategori lanjutan pada halaman berikutnya; judul kategori dijaga bersama baris foto pertamanya. Grid dua kolom mempertahankan proporsi gambar dan keterangan bernomor. Kategori kosong tidak menghasilkan halaman tambahan. Izin detail, Keuangan, jenis foto dan kesiapan BAST tetap mengikuti SPSDP-29/32.

Verifikasi 4 Desember 2026:

- **270 pemeriksaan aplikasi lulus** pada database pengujian terpisah, termasuk izin cetak, penyaringan Keuangan/foto, pencabutan akses, persetujuan/penolakan dan halaman desktop/HP.
- **147 pemeriksaan PDF/QR independen lulus**: bagian I–IV berada di halaman pertama untuk seluruh kasus; halaman selanjutnya hanya lampiran; pasangan satu foto survei dan satu BAST menghasilkan total dua halaman; teks berada dalam batas cetak; tidak ada warna di luar logo; QR dibaca kembali dari raster PDF dan diperiksa isi identitas, keputusan, waktu, ukuran modul serta quiet zone. Pemeriksaan memakai jsQR/ZXing pada render 288 dpi, dengan sampling alternatif 216/360 dpi bila diperlukan.
- **3 kasus panjang maksimum, teks tanpa spasi dan banyak baris baru lulus** melalui `tests/document-layout.php`; penanda akhir tiap isian tetap ditemukan pada PDF hasil render. Panjang sumber mengacu metadata SIMRS: nama barang 70, spesifikasi/latar belakang 200 dan keterangan 70 karakter, serta batas isian web yang berlaku. Nominal besar juga diperiksa.
- **2 pemeriksaan identitas tidak tersedia lulus** melalui `tests/document-identity.php`: NIK pengaju kosong tidak menghasilkan QR dan identitas verifikator yang hilang tidak diganti pejabat penugasan yang berbeda.
- Tiga contoh dari SIMRS terkonfigurasi dibuat dan dirender secara baca-saja. Semuanya memiliki bagian I–IV pada halaman pertama; contoh dengan lima foto menghasilkan satu halaman utama dan satu halaman lampiran. Tidak ada migrasi schema, perubahan `.env`, atau perubahan data SIMRS/aplikasi utama.

Jalankan suite integrasi, kemudian pemeriksaan identitas/layout dan renderer dengan urutan pada petunjuk pengujian di atas, sebelum membersihkan database uji. Screenshot dan PDF contoh terdapat di `tests/artifacts` dan diabaikan Git.

### SPSDP-34 — penamaan Laporan Pengadaan pada web, PDF dan XLSX

Acuan: tiket SPSDP-34, dibaca 4 Desember 2026; tidak ada komentar tambahan. Halaman laporan sekarang menampilkan **Laporan pengadaan**, dengan subjudul **Bandingkan estimasi awal, pagu yang disetujui, dan realisasi pengadaan.** Judul tab browser dan breadcrumb menjadi Laporan Pengadaan. Label menu Laporan Rekap tetap mengarah ke halaman yang sama.

Tajuk PDF menjadi **SIPENSA-RSPI — Rekapitulasi Pengadaan**, dengan metadata document title **Rekapitulasi Pengadaan**. Excel memakai nama sheet dan judul baris pertama **Rekapitulasi Pengadaan**. Baris judul digabung A1:M1; 13 header kolom berada di baris 2, transaksi dimulai pada baris 3, dan baris TOTAL tetap menjumlahkan tiga nominal yang sama. Freeze panes mempertahankan dua baris atas; autofilter dimulai pada baris header dan tidak mencakup TOTAL. Nilai angka, nol eksplisit, sel realisasi kosong dan seluruh hasil filter tetap dipertahankan.

Nama unduhan PDF dan XLSX menggunakan awalan `Rekapitulasi_Pengadaan_`. Pilihan satu bulan penuh menghasilkan contoh `Rekapitulasi_Pengadaan_2026-12.pdf` dan `.xlsx`. Rentang parsial/lintas bulan menggunakan tanggal lengkap, misalnya `Rekapitulasi_Pengadaan_2026-11-15_sd_2026-12-04.xlsx`; tanggal satu sisi memakai `Mulai_...` atau `Sampai_...`; tanpa batas tanggal memakai `Semua_Periode`.

Pengambilan transaksi tetap berawal dari `SIMRS.pengajuan_inventaris`, dengan identitas pegawai/departemen dari SIMRS. Status, pagu dan realisasi digabung dari ekstensi WEB berdasarkan `no_pengajuan` yang benar-benar ditemukan pada sumber. Query, rumus agregasi, permission dan konfigurasi koneksi tidak diubah. Pemeriksaan baca-saja pada konfigurasi lokal menemukan empat transaksi sumber; nomor transaksi dan ketiga total sesuai query sumber/ekstensi yang dihitung terpisah. SIMRS lokal terkonfigurasi ke `192.168.1.4/sik9`, sedangkan ekstensi pengembangan tetap `127.0.0.1/sipensa_rspi` sesuai lingkup kerja lokal; tidak ada penerapan ke server tujuan dalam tiket ini.

Verifikasi 4 Desember 2026: **290 pemeriksaan aplikasi lulus**, termasuk struktur XML workbook dengan parser independen, format header/title/total, nama file berbagai rentang tanggal, data kosong, nol/NULL, izin ekspor, kombinasi Departemen/Pemohon/status/urgensi, serta data ekstensi tanpa pengajuan sumber yang tidak ikut menambah baris atau nominal. Tampilan diperiksa di desktop 1440×1050, tablet 820×1180 dan HP 390×844. **8 pemeriksaan PDF independen lulus** untuk metadata judul, tajuk, seluruh nomor transaksi dan ketiga total pada laporan normal maupun terfilter melalui `node tests/verify-report-pdf.mjs`. PNG hasil render dan workbook contoh tersimpan di `tests/artifacts`. Tidak diperlukan migrasi database maupun perubahan `.env`.
