# Sistem Informasi Manajemen Gudang

Aplikasi web untuk mengelola barang gudang secara terstruktur: mulai dari input dan pencarian barang (scan barcode atau manual), penempatan ke rak dan denah area visual, pencatatan mutasi masuk/keluar, stock opname, sampai laporan.

Berbeda dari inventaris generik, sistem ini memetakan setiap barang ke **lokasi fisik** (rak atau area pada denah gudang) yang bisa dilihat di peta dan dijangkau lewat **scan barcode** dari HP di lapangan.

## Fitur

- **Autentikasi berbasis role**: login dengan email dan password, lupa/reset password, dan dashboard terpisah untuk Admin, Staff, dan Pimpinan. Role ditentukan otomatis dari akun, bukan dipilih di form login.
- **Master data**: barang (dengan foto, satuan, stok, dan stok minimum), kategori, rak, dan denah area.
- **Denah gudang visual**: lihat rak beserta status isinya, tempatkan barang ke rak, serta kelola area pada denah (posisi, ukuran, warna, gambar denah per area) dan pindahkan barang ke area. Posisi area bisa digeser (drag & drop via `PATCH /denah-area/{id}/posisi`), upload/hapus gambar denah, dan assign barang ke area (otomatis lepas dari rak).
- **Input & pencarian barang**:
  - Scan barcode lewat kamera HP (`/input-barang`): lookup via `GET /input-barang/lookup` → jika kode dikenali `POST /input-barang/proses` stok otomatis bertambah dan barang dipindah ke rak yang dipilih; jika belum dikenali `POST /input-barang/manual` lengkapi data barang lewat form manual.
  - Pencarian global (`/cari`) berdasarkan nama atau kode, dengan filter tipe (semua/buku/barang) dan kategori.
  - Input suara: rekam audio → `POST /voice/transcribe` (Groq `whisper-large-v3` prioritas, fallback OpenAI `whisper-1`, bahasa `id`) → isi otomatis ke form.
- **Mutasi barang**: catat barang masuk dan keluar. Barang keluar ditolak jika stok tidak mencukupi.
- **Stock opname**: bandingkan jumlah tercatat dengan jumlah fisik per barang, lengkap dengan riwayatnya. Opname hanya mencatat selisih (tercatat dikurangi fisik) dan tidak mengubah stok barang secara otomatis; koreksi stok dilakukan lewat mutasi.
- **Peringatan stok menipis**: barang dengan stok di bawah atau sama dengan stok minimum ditampilkan di dashboard dan halaman khusus.
- **Notifikasi push ke HP (Web Push)**: admin dan pimpinan yang mengaktifkannya dari menu profil akan menerima notifikasi begitu stok menyeberang ke kondisi menipis (nama barang, sisa stok vs minimum, lokasi rak), dan admin menerima notifikasi saat stock opname menghasilkan selisih. Pengiriman lewat antrian (`queue`), jadi tidak memperlambat penyimpanan mutasi/opname.
- **Laporan**: ringkasan stok dan aktivitas terbaru, ekspor data barang ke Excel (`.xlsx`, dua sheet) atau CSV, dan impor barang baru dari Excel maupun CSV.
- **Manajemen user** (khusus Admin): tambah dan hapus user beserta rolenya.

## Hak Akses per Role

| Fitur | Admin | Staff | Pimpinan |
| --- | :---: | :---: | :---: |
| Dashboard sesuai role | ✅ | ✅ | ✅ |
| Lihat barang, kategori, rak, denah gudang, pencarian, mutasi, laporan | ✅ | ✅ | ✅ |
| Tambah barang baru | ✅ | ✅ | ❌ |
| Ubah/hapus barang | ✅ | ❌ | ❌ |
| Tambah/ubah/hapus kategori dan rak | ✅ | ❌ | ❌ |
| Kelola denah area (tambah/ubah/hapus area, upload gambar denah, geser posisi) dan tempatkan barang | ✅ | ✅ | ❌ |
| Input barang (scan barcode / manual / suara) | ✅ | ✅ | ❌ |
| Catat mutasi barang | ✅ | ✅ | ❌ |
| Stock opname | ✅ | ✅ | ❌ |
| Ekspor laporan Excel/CSV | ✅ | ✅ | ✅ |
| Impor laporan Excel/CSV | ✅ | ❌ | ❌ |
| Kelola user | ✅ | ❌ | ❌ |
| Aktifkan notifikasi push (menu profil) | ✅ | ❌ | ✅ |
| Terima notifikasi stok menipis | ✅ | ❌ | ✅ |
| Terima notifikasi selisih opname | ✅ | ❌ | ❌ |

Pembatasan akses dilakukan lewat middleware `role:*` (`app/Http/Middleware/CheckRole.php`) + `SecurityHeaders`; login dibatasi `throttle:10,1` dan reset password `throttle:5,1`.

## Teknologi

- **Backend**: PHP ^8.5, Laravel 12
- **Frontend**: Blade, Vite 7, Tailwind CSS 4
- **Database**: SQLite (default di `.env.example`); MySQL bisa dipakai dengan mengubah konfigurasi `DB_*`
- **Scanner barcode**: `BarcodeDetector` bawaan browser, dengan fallback `html5-qrcode` (dimuat dari CDN)
- **Input suara**: Whisper via Groq (`whisper-large-v3`, prioritas) atau OpenAI (`whisper-1`) di `POST /voice/transcribe` (`VoiceController`)
- **Notifikasi push**: Web Push standar (VAPID) lewat `laravel-notification-channels/webpush` + service worker `public/sw.js` — tanpa Firebase, tanpa app native. Pengiriman & dedup memakai queue/cache driver `database`
- **Testing**: PHPUnit dan Playwright (E2E)

## Struktur Data

| Tabel | Isi |
| --- | --- |
| `users` | Akun pengguna dengan kolom `role` (`admin`, `staff`, `pimpinan`) |
| `kategori` | Kategori barang (`kode_kategori`, `nama`, `deskripsi`) — helper `Kategori::bukuId()` untuk filter BKU |
| `rak` | Rak penyimpanan (`kode_rak`, `nama_lokasi`, `kapasitas`, `denah_area_id` opsional ke area) |
| `denah_area` | Area pada denah visual (`kode_area`, posisi `x`/`y`, ukuran `w`/`h`, `warna`, `denah_image`) |
| `barang` | Data barang (`kode_barang`, `nama`, `satuan`, `stok`, `stok_minimum` otomatis via `stokMinimumForKategori` — FRN=0 lainnya 10, `rak_id`/`denah_area_id` saling eksklusif, `gambar`, `keterangan` JSON) |
| `mutasi_barang` | Riwayat barang masuk/keluar beserta staff pencatatnya |
| `stock_opname_barang` | Riwayat opname: jumlah tercatat, jumlah fisik, dan selisih |
| `audit_logs` | Log audit perubahan data |
| `push_subscriptions` | Langganan notifikasi push per user (endpoint browser + kunci enkripsi, terhubung ke `users` lewat relasi morph). Tabel dari paket webpush; **tidak menyimpan data stok** — stok tetap hanya di tabel `barang` |

Data buku dari versi sebelumnya sudah dimigrasikan menjadi `barang` dengan kategori `BKU`.

## Instalasi

### Prasyarat

- PHP 8.5 atau lebih baru (ekstensi umum Laravel, termasuk `pdo_sqlite` bila memakai SQLite)
- Composer
- Node.js 20 atau lebih baru dan npm

> **Windows + XAMPP:** CLI (artisan/composer) memakai PHP 8.5 di `C:\php\php85`, sedangkan Apache XAMPP tetap memakai PHP 8.2 di `C:\xampp\php`. Pastikan `C:\php\php85` berada di depan `PATH` sistem, buka terminal baru, lalu cek dengan `php -v`.

### Langkah-langkah

1. Clone repositori dan masuk ke foldernya.

2. Jalankan setup otomatis (install dependency, salin `.env`, buat app key, migrasi, dan build asset):

   ```bash
   composer setup
   ```

3. Sesuaikan `.env` untuk pengembangan lokal. File `.env.example` berisi default untuk production, jadi ubah nilai berikut:

   ```env
   APP_ENV=local
   APP_DEBUG=true
   APP_URL=http://127.0.0.1:8000
   SESSION_SECURE_COOKIE=false
   # Opsional untuk input suara (pilih salah satu):
   GROQ_API_KEY=gsk_xxxx
   # OPENAI_API_KEY=sk-xxxx
   ```

   Nilai `APP_ENV=local` juga diperlukan agar seeder user bisa berjalan. Untuk voice, isi `GROQ_API_KEY` (prioritas, `whisper-large-v3`) atau `OPENAI_API_KEY` lalu `php artisan config:clear`.

4. Buat symlink agar foto barang yang diunggah bisa diakses:

   ```bash
   php artisan storage:link
   ```

5. Buat kunci VAPID untuk notifikasi push (sekali saja per environment, otomatis mengisi `.env`):

   ```bash
   php artisan webpush:vapid
   ```

   Lalu lengkapi `VAPID_SUBJECT` di `.env` dengan URL domain produksi atau alamat `mailto:` yang valid (contoh `mailto:admin@gudangku.com`). Safari/iOS **menolak** pengiriman push kalau nilai ini kosong atau domainnya tidak valid.

   > **Jangan ganti kunci VAPID setelah dipakai.** Semua langganan browser lama akan langsung mati dan penerima harus mengaktifkan notifikasi lagi. Kalau perlu generate ulang, hapus isi tabel `push_subscriptions` sekalian.

   > **Windows + XAMPP:** kalau muncul error `Unable to create the key`, PHP tidak menemukan `openssl.cnf`. Jalankan dengan menunjuk file bawaan XAMPP (atau salinannya di instalasi PHP 8.5):
   >
   > ```powershell
   > $env:OPENSSL_CONF='C:\php\php85\extras\ssl\openssl.cnf'; php artisan webpush:vapid
   > ```
   >
   > Jika perintah dijalankan dengan PHP 8.2 (Apache XAMPP), pakai `C:\xampp\php\extras\ssl\openssl.cnf`.

   Catatan: `composer setup` tidak menjalankan langkah ini — jalankan manual saat pertama kali setup.

6. Isi data awal (user demo, rak, kategori, barang contoh, mutasi, dan opname):

   ```bash
   php artisan db:seed
   ```

7. Jalankan aplikasi beserta queue, log, dan Vite:

   ```bash
   composer dev
   ```

   Aplikasi tersedia di `http://127.0.0.1:8000`. Perintah ini sekaligus menjalankan **queue worker** — wajib hidup agar notifikasi push benar-benar terkirim.

### Akun demo (hanya untuk pengembangan)

Login memakai **email dan password** yang diketik langsung di form — tidak ada pilihan role. Dashboard yang terbuka mengikuti `role` pada akun tersebut.

| Role | Email | Password |
| --- | --- | --- |
| Admin | `admin@gmail.com` | `admin123` |
| Staff | `staff@gmail.com` | `staff123` |
| Pimpinan | `pimpinan@gmail.com` | `pimpinan123` |

`UserSeeder` otomatis menolak berjalan saat `APP_ENV=production`. Buat akun asli lewat menu **Users** (login sebagai Admin) dan jangan pakai akun demo di server production.

## Menggunakan Scan Barcode

- Kamera hanya bisa diakses lewat **HTTPS** atau `localhost`. Untuk mencoba dari HP saat pengembangan, buka aplikasi lewat tunnel HTTPS (misalnya ngrok) atau domain ber-HTTPS.
- Format yang didukung: EAN-13, EAN-8, Code 128, Code 39, QR Code, UPC-A, dan UPC-E.
- Jika browser tidak mendukung `BarcodeDetector`, scanner memakai `html5-qrcode` yang dimuat dari CDN, sehingga butuh koneksi internet.
- Kode sumber scanner ada di `resources/js/barcode-scanner.js`.

### Tunnel HTTPS untuk menguji dari HP (ngrok)

Prasyarat: `ngrok` ada di PATH dan authtoken sudah terdaftar (`ngrok config add-authtoken <TOKEN>`).

1. Build aset produksi, lalu jalankan server tanpa Vite:

   ```bash
   npm run build
   php artisan serve
   ```

   Jangan pakai `composer dev` saat menguji lewat tunnel: proses Vite menulis `public/hot` berisi `localhost:5173`, sehingga CSS/JS tidak termuat di HP.

2. Buka tunnel ke port 8000:

   ```bash
   ngrok http 8000
   ```

   URL `https://*.ngrok-free.app` yang muncul dipakai untuk membuka aplikasi di HP. Panel inspeksi request ada di `http://127.0.0.1:4040`.

   Cara cepat: double-click `mobile.bat` di root proyek. Script menyalakan `php artisan serve` + ngrok, menyamakan `APP_URL`, dan menampilkan URL HP. Pakai `mobile.bat build` kalau CSS/JS baru diubah. Isi `set DOMAIN=` di dalamnya dengan static domain ngrok (dashboard.ngrok.com/domains) supaya URL dan redirect URI Google tidak berubah tiap run.

3. Catatan saat memakai domain ngrok:

   - Login Google lewat tunnel: tambahkan `https://<domain>/auth/google/callback` di Authorized redirect URIs Google Console. Dengan static domain, cukup sekali.

   - Halaman peringatan ngrok (paket gratis) muncul sekali di browser. Untuk request `fetch()` yang mengharapkan JSON, kirim header `ngrok-skip-browser-warning: true`.
   - Notifikasi push memakai `APP_URL`, bukan host request. Saat menguji push lewat tunnel, set `APP_URL=https://<domain>.ngrok-free.app` di `.env`, jalankan `php artisan config:clear`, lalu restart queue worker.
   - Langganan push yang dibuat di `localhost:8000` tidak berlaku di origin tunnel; lakukan subscribe ulang dari HP.

## Ekspor dan Impor (Excel & CSV)

Ada dua format ekspor laporan:

- **Excel** — `GET /laporan/export` menghasilkan `.xlsx` dengan dua sheet:
  - **Laporan Barang**: tabel barang lengkap (kode, nama, kategori, rak, stok, minimum, status, ISBN, kategori asli, jumlah halaman, catatan), header berwarna, angka asli yang bisa di-SUM, autofilter, dan header cetak berulang.
  - **Ringkasan**: metrik gudang dan tabel jumlah barang/total stok per kategori.
- **CSV** — `GET /laporan/export-csv` mempertahankan format lama dengan kolom berikut:

```
kode_barang, nama, kode_kategori, kategori, satuan, stok, stok_minimum, kode_rak, keterangan
```

Aturan impor (hanya Admin, `POST /laporan/import`):

- Menerima file **`.xlsx` dan `.csv`** (maksimum 5 MB). File CSV boleh memakai pemisah koma, titik koma, atau tab.
- Baris header dicari otomatis dalam 15 baris pertama. Nama kolom tidak peka huruf besar/kecil, spasi, atau garis bawah (`Kode Barang` = `kode_barang`). Kolom wajib: **Kode Barang**, **Nama Barang**, dan **Kode Kategori** (atau **Kategori**).
- Impor hanya **menambah barang baru**. Baris dengan `kode_barang` yang sudah ada ditolak sebagai konflik, dan data lama tidak diubah.
- `kode_kategori` harus sudah terdaftar. Jika `kode_rak` diisi, kode tersebut harus cocok dengan rak yang ada, dan jika dikosongkan barang masuk tanpa lokasi.
- Kolom `stok_minimum` **diabaikan** — sistem hitung ulang otomatis via `Barang::stokMinimumForKategori` (FRN/furniture = 0, lainnya = 10).
- Kolom `ISBN`, `Kategori Asli`, `Jumlah Halaman`, dan `Catatan` disimpan kembali ke `barang.keterangan`.
- Seluruh impor berjalan dalam satu transaksi dan menampilkan ringkasan jumlah data masuk, konflik, dan baris tidak valid. Ekspor boleh untuk Admin, Staff, dan Pimpinan.

## Notifikasi Web Push

Notifikasi dikirim langsung dari server ke browser (Web Push standar + VAPID). Tidak ada Firebase, tidak ada app native, dan **tidak ada duplikasi data** — isi notifikasi selalu dibaca dari MySQL saat dikirim.

**Yang dikabari:**

| Pemicu | Penerima | Isi |
| --- | --- | --- |
| Stok menyeberang ke kondisi menipis (stok ≤ stok minimum) akibat mutasi | Admin & Pimpinan | Nama barang, sisa stok vs minimum, lokasi rak |
| Stock opname menghasilkan selisih ≠ 0 | Admin | Tercatat, fisik, dan besar selisih |

Notifikasi hanya dikirim saat statusnya **berubah** (transisi), bukan setiap mutasi, dan dibatasi satu kali per barang per penerima dalam 24 jam supaya tidak spam.

**Cara mengaktifkan (Admin / Pimpinan):**

1. Buka aplikasi lewat **HTTPS** atau `localhost` (syarat wajib Web Push; `http://` biasa tidak bisa).
2. Klik avatar di kanan atas → **"Aktifkan notifikasi stok"**.
3. Izinkan permintaan notifikasi dari browser. Tombol akan berubah menjadi **"Matikan notifikasi stok"** kalau sudah aktif.

**iPhone / iPad (iOS 16.4+)** punya aturan khusus dari Apple: notifikasi web hanya jalan kalau situs dipasang sebagai aplikasi.

1. Buka situs di **Safari** (bukan browser lain).
2. Ketuk ikon **Bagikan** → **"Tambahkan ke Layar Utama"** → Tambah.
3. Tutup Safari, lalu buka aplikasi dari **ikon di Layar Utama**.
4. Aktifkan notifikasi seperti langkah di atas. Sistem menampilkan petunjuk ini otomatis di menu profil saat dibuka dari iPhone.

**Catatan penting:**

- Tombol menampilkan **"Notifikasi diblokir browser"** kalau izin pernah ditolak — perbaikannya lewat setelan situs di browser (bukan dari aplikasi).
- Queue worker harus jalan (`composer dev` sudah menjalankannya di lokal; di server jalankan `php artisan queue:work`) — tanpa itu notifikasi tersimpan di tabel `jobs` dan tidak terkirim.
- Langganan browser yang sudah tidak valid (browser di-uninstall, izin dicabut) otomatis dibersihkan oleh paket webpush saat pengiriman gagal.

## Testing

```bash
# Unit/Feature test (SQLite in-memory, tanpa setup database)
composer test

# End-to-end (Playwright)
npx playwright install chromium
npm run test:e2e
```

Skenario E2E ada di folder `tests-e2e/`. Workflow CI (`.github/workflows/e2e.yml`) menjalankannya otomatis pada push dan pull request ke `main`/`master`.

Test fitur notifikasi ada di `tests/Feature/WebPushTest.php` (7 skenario: simpan/cabut langganan, staff ditolak 403, notifikasi saat stok menyeberang menipis, tidak berulang dalam 24 jam, dan notifikasi selisih opname hanya ke admin). Pengiriman push palsu dengan `Notification::fake()` — tidak ada request jaringan sungguhan saat test.

## Struktur Folder

```
app/
  Http/Controllers/   # Auth, Barang, Kategori, Rak, DenahArea, MutasiBarang, StockOpnameBarang,
                      # Pencarian, Laporan, Dashboard, User, Voice, Notifikasi
  Http/Middleware/    # CheckRole, SecurityHeaders
  Models/             # Barang (stokMinimumForKategori, scopeStokMenipis), Kategori (bukuId),
                      # Rak (denah_area_id), DenahArea, MutasiBarang, StockOpnameBarang, User
  Notifications/      # StokMenipisWebPush, OpnameSelisihWebPush (queued, channel WebPush)
config/
  webpush.php         # VAPID keys, model & table subscription, client options
database/
  migrations/         # Skema database (termasuk migrasi buku → barang & push_subscriptions)
  seeders/            # UserSeeder, DatabaseSeeder
public/
  sw.js               # Service worker (tampilkan notifikasi + buka halaman saat diklik)
resources/
  views/              # Blade: dashboard, barang, kategori, rak, denah-area,
                      # mutasi-barang, stock-opname-barang, pencarian, laporan, users, auth
  css/, js/           # Tailwind, dashboard.css, barcode-scanner.js, toggle notifikasi di app.js
routes/web.php        # Seluruh route aplikasi (role:* + throttle login/reset, voice/transcribe,
                      # notifikasi/subscribe & unsubscribe)
tests/, tests-e2e/    # PHPUnit dan Playwright
```

## Catatan Pengembangan

- **Migrasi adalah kontrak**: jangan hapus atau ganti nama migrasi yang sudah dipakai, dan hindari perubahan skema yang menghilangkan data barang, rak, atau kategori yang sudah ada.
- Antarmuka berbahasa Indonesia dengan istilah teknis tetap dalam bahasa Inggris (SKU, barcode, stock opname, mutasi, rak, denah).
- Tampilan dirancang mobile-first karena staff memakai HP di lorong rak.
- `public/build` dihasilkan oleh `npm run build`, jadi jangan diedit manual. `public/sw.js` bukan hasil build — itu file statis yang disajikan apa adanya.
- **Notifikasi tanpa Firebase (keputusan sengaja)**: sistem sengaja memakai Web Push + VAPID dengan MySQL sebagai satu-satunya sumber kebenaran. Menambahkan Firebase/Firestore akan membuat dua tempat data stok — risiko selisih stok justru bertentangan dengan prinsip akurasi sistem ini. Firebase baru masuk akal kalau nanti ada app native terpisah.
- **Kunci VAPID jangan dirotasi** kecuali darurat, dan ikuti `VAPID_SUBJECT` yang valid untuk Safari/iOS.
- Push tidak lewat queue = tidak terkirim. Pastikan queue worker hidup di server (`php artisan queue:work` atau supervisor).
- **Data dev berharga**: backup harian via `backup-db.bat` (dump ke `D:\backup\gudang`, retensi 14 hari, task "Backup DB Gudang" jam 23:00). `migrate:fresh`/`db:wipe` diblokir guard di `AppServiceProvider` — jalankan hanya dengan `ALLOW_DB_WIPE=1` setelah backup. Test/E2E tetap aman (SQLite).
- Dokumen acuan: `PRODUCT.md` (pengguna, prinsip, batasan), `DESIGN.md` (sistem visual), dan `AGENTS.md` (panduan perintah dan konvensi).

## Lisensi

Proyek ini dibangun di atas Laravel, yang berlisensi [MIT](https://opensource.org/licenses/MIT).
