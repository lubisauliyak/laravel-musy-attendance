# Musy

Sistem presensi musyawarah berbasis QR code, manajemen notulensi, kalender agenda, dan rekap matriks kehadiran tahunan.

## Ringkasan

**Musy** dirancang untuk mencatat kehadiran musyawarah berskala puluhan hingga ratusan peserta secara cepat dan akurat—mendukung pemindaian QR, pencatatan perwakilan terstruktur, ketahanan *offline* saat sinyal tidak stabil, hingga rekapitulasi kehadiran lintas pertemuan (`Hadir`, `Izin`, `Tidak Hadir`).

## Fitur Utama & Rute Aplikasi

- **Landing Page (`/`) & Autentikasi (`/login`)**
  - Halaman informasi utama Musy dan pintu masuk terpusat menuju panel login (`/login` → `/admin/login`).
  - Mendukung tiga peran pengguna: `Superadmin` (lintas daerah), `Admin` (terisolasi per cakupan grup/daerah via `GroupScope`), dan `Petugas` (`scanner`).
  - Mendukung klaim sesi cepat khusus petugas lapangan melalui *QR Auth Link* (`/scan/claim/{token}`).

- **Panel Admin (`/admin`)** *(Filament v5 — tema Emerald)*
  - **Data Master**: Pengelolaan `Grup` (`Daerah`, `Desa`, `Kelompok`), `Dapukan` (berikut urutan hierarki `sort_order`), `Peserta` (kode anggota unik & unduh QR PNG satuan maupun arsip ZIP per batch), serta `Jenis Musyawarah` (target peserta, daftar musyawarah terkait, dan pintasan matriks kehadiran).
  - **Pertemuan & Notulensi**: Alur status `Draft` → `Published` → `Closed`, peringatan bentrok jadwal, agenda dan notulensi teks polos, unggah lampiran privat (`storage/app/private`, maks 3 MB dengan kompresi gambar otomatis), snapshot peserta (`meeting_participants`), koreksi kehadiran pasca-tutup, manajemen sesi scanner, serta log audit (`audit_logs`, termasuk pencatatan konflik multi-scanner).
  - **Ekspor Laporan**: Unduh daftar hadir pertemuan maupun rekap tahunan ke format Excel (`.xlsx`).

- **Layar Presensi (`/scan` & `/scan/{meeting:uid}`)** *(Blade + Alpine.js + `html5-qrcode` + IndexedDB)*
  - Pemindaian QR via kamera maupun pencarian manual dan input status (`Hadir`, `Izin`, `Tidak Hadir`).
  - **Mewakili Terstruktur**: Catat peserta yang datang mewakili peserta target lain (`represented_participant_id`) atau gunakan catatan utusan teks bebas (`represented_by`), lengkap dengan deteksi QR non-target satu grup (saat online) dan panel status kehadiran satu grup.
  - **Mode Offline & Ketahanan Lapangan**: Unduh snapshot pertemuan ke IndexedDB (`idb`), antrean sinkronisasi lokal berurutan dengan idempotensi `client_uuid` (`attendance_actions`), koreksi selisih jam perangkat (*clock skew*), resolusi konflik multi-scanner (*timestamp* terkoreksi terbaru menang), pemantauan koneksi (`/api/ping`), dan muat ulang data ringan berkala.

- **Daftar Hadir Live (`/meetings/{meeting:uid}/live`)**
  - Pantauan status dan ringkasan kehadiran secara *real-time* (auto-refresh) lengkap dengan informasi utusan, filter cepat, serta tampilan siap cetak browser.

- **Kalender Musyawarah (`/calendar/{group:uid}`)**
  - Tampilan kalender bulanan (grid desktop & agenda list mobile) dengan pewarnaan tingkat grup (`Daerah`, `Desa`, `Kelompok`), penanda `Draft` dan `Agenda Induk`, filter toggle tingkat, serta panel detail dinamis (`Alpine.js`).
  - Mendukung mode preview publik (`is_calendar_public`) dan proteksi password/token (`?k=`) untuk membuka ringkasan kehadiran, notulensi, dan lampiran privat.

- **Matriks Kehadiran Tahunan (`/reports/attendance-matrix`)**
  - Tabel matriks kehadiran lintas pertemuan berstatus `Closed` dalam satu tahun per `Jenis Musyawarah` (`H`, `I`, `TH`, `—`), dilengkapi filter Tahun, Grup Peserta, Dapukan, pencarian nama, kolom dan header *sticky*, ekspor Excel (`.xlsx`), serta mode cetak lanskap.

## Tech Stack

- **Backend**: PHP `^8.3` (didukung hingga PHP 8.4), Laravel `^13.17`, Filament `^5.12`
- **Database**: SQLite (default `.env.example` & `:memory:` untuk testing) / MySQL (`utf8mb4_unicode_ci`)
- **Frontend**: Vite `^8.0`, Tailwind CSS `^4.0`, Alpine.js `^3.17`, `html5-qrcode` `^2.3`, `idb` `^8.0`
- **Ekspor & QR**: `openspout/openspout` `^4.33` (`.xlsx`) & `chillerlan/php-qrcode` (PNG QR via ekstensi PHP `gd`)

## Instalasi Lokal

1. Salin file konfigurasi `.env` dan sesuaikan (misalnya koneksi SQLite/MySQL dan `APP_URL`):
   ```sh
   cp .env.example .env
   ```
2. Pasang dependensi PHP dan JavaScript, lalu build aset lokal:
   ```sh
   composer install
   npm install
   npm run build
   ```
3. Generate application key dan jalankan migrasi database:
   ```sh
   php artisan key:generate
   php artisan migrate
   ```
4. Jalankan seeder sesuai kebutuhan:
   - **Data Demo / Uji Coba** *(menggunakan `database/seeders/.example/initial.json` — mencakup grup, dapukan, peserta, jenis musyawarah, pertemuan, presensi, dan notulensi)*:
     ```sh
     php artisan db:seed --class=DemoSeeder
     ```
     *(Tips: atur `DEMO_MODE=true` di `.env` untuk menampilkan tombol isi otomatis akun demo Admin & Scanner pada halaman login `/admin/login`.)*
   - **Data Awal Kustom**: Salin template dari `database/seeders/.example/` (`group.json`, `position.json`, `participant.json`, `user.json`) ke folder `database/seeders/.data/` (diabaikan oleh `.gitignore`), sesuaikan isinya, lalu jalankan:
     ```sh
     php artisan db:seed
     ```
5. Jalankan server pengembangan lokal:
   ```sh
   composer run dev
   # atau: php artisan serve
   ```

## Pengujian & Kualitas Kode

```sh
php artisan test --compact
vendor/bin/pint --test
```

## Dokumentasi Proyek

- [PRD](docs/PRD.md) — Kebutuhan produk, alur pengguna, arsitektur Phase 1, dan roadmap
- [PRD v2](docs/PRD-v2.md) — Spesifikasi delta Phase 2 (`Superadmin`, rekap tahunan & ekspor, lampiran, kalender, mode offline, QR Auth Link)
- [PRD v3](docs/PRD-v3.md) — Spesifikasi delta Phase 3 Edisi Khusus Admin Daerah (mewakili terstruktur & matriks kehadiran tahunan)
- [ERD](docs/ERD.md) — Skema database, enum, index, dan aturan integritas
- [DESIGN](docs/DESIGN.md) — Panduan desain UI/UX halaman non-Filament (Emerald + Slate, tipografi, komponen)
- [CONTENT](docs/CONTENT.md) — Inventaris konten, struktur, dan data contoh halaman non-Filament
- [NEXT](docs/NEXT.md) — Backlog tunda, log keputusan, dan daftar pantau
- [Todolist Phase 1](docs/TODOLIST-1/TODOLIST-1-1.md) — Checklist implementasi Phase 1 (`1-1` s.d. `1-8`)
- [REV-1](docs/REV-1/TODOLIST.md) — Rencana perbaikan pasca-deploy Phase 1
- [Todolist Phase 2](docs/TODOLIST-2/TODOLIST-2-1.md) — Checklist implementasi Phase 2 (`2-1` s.d. `2-3`)
- [Todolist Phase 3](docs/TODOLIST-3/TODOLIST-3-1.md) — Checklist implementasi Phase 3 Edisi Daerah (`3-1` s.d. `3-2`)
- [REV-3](docs/REV-3/TODOLIST-1.md) — Penyempurnaan kalender musyawarah, tab grup, integrasi matriks di Jenis Musyawarah, dan [rencana tahap 2](docs/REV-3/TODOLIST-2.md)
