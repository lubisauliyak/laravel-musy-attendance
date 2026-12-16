# Musy

Sistem presensi dan notulensi musyawarah berbasis QR code.

## Ringkasan

Musy membantu pencatatan kehadiran musyawarah secara cepat (scan QR atau pencarian manual), pemantauan Daftar Hadir Live, pengelolaan agenda dan notulensi teks polos, serta rekap kehadiran (`Hadir`, `Izin`, `Tidak hadir`).

- **Landing Page (`/`)**: Halaman informasi utama Musy dan pintu masuk menuju panel admin/petugas (`/login`).
- **Panel Admin (`/admin`)**: Filament v5 (data master, QR polos, Jenis Musy, pertemuan, snapshot, penutupan, notulensi, koreksi pasca-tutup, dan log pertemuan).
- **Kalender Musyawarah (`/calendar/{group:uid}`)**: Kalender bulanan per grup (grid desktop & agenda list mobile) dengan mode preview dasar dan proteksi password untuk notulensi/lampiran.
- **Layar Presensi (`/scan`)**: Blade + Alpine.js + `html5-qrcode` + PWA (aset lokal via Vite + Tailwind v4, pemantauan koneksi `/api/ping`, antrean offline).
- **Daftar Hadir Live (`/meetings/{meeting:uid}/live`)**: Ringkasan dan tabel kehadiran *real-time* (auto-refresh 75 detik) dengan tampilan cetak browser.
- **Matriks Kehadiran Tahunan (`/reports/attendance-matrix`)**: Tabel matriks kehadiran per Jenis Musyawarah lintas pelaksanaan bulan dan filter tahun dengan kolom *sticky*, ekspor Excel, dan mode cetak lanskap.

## Tech Stack

- PHP `^8.3` / `8.4`
- Laravel `^13.17`
- Filament `^5.12`
- MySQL (`utf8mb4_unicode_ci`) & SQLite (testing `:memory:`)
- Vite + Tailwind CSS v4 + Alpine.js + `html5-qrcode`
- `chillerlan/php-qrcode` (PNG QR via ekstensi PHP `gd`)

## Instalasi Lokal

1. Salin dan sesuaikan konfigurasi `.env` (database MySQL, `APP_URL`, dll.):
   ```sh
   cp .env.example .env
   ```
2. Pasang dependensi PHP dan JS, lalu build aset lokal:
   ```sh
   composer install
   npm install
   npm run build
   ```
3. Generate key, jalankan migrasi, dan seeder awal:
   ```sh
   php artisan key:generate
   php artisan migrate
   php artisan db:seed
   # Atau untuk data demo lengkap (pertemuan, presensi, notulensi):
   php artisan db:seed --class=DemoSeeder
   ```
   *(Catatan: contoh template JSON berada di `database/seeders/.example/initial.json`. Untuk menampilkan tombol isi akun demo di halaman login `/login` dan `/admin/login`, set `DEMO_MODE=true` di `.env`.)*

## Pengujian & Kualitas Kode

```sh
php artisan test --compact
vendor/bin/pint --test
```

## Dokumentasi Proyek

- [PRD](docs/PRD.md) — Kebutuhan produk, alur pengguna, arsitektur Phase 1, dan roadmap 4 fase
- [PRD v2](docs/PRD-v2.md) — Spesifikasi delta Phase 2 (`Superadmin`, rekap tahunan & ekspor, lampiran, kalender, mode offline, QR Auth Link)
- [PRD v3](docs/PRD-v3.md) — Spesifikasi delta Phase 3 Edisi Khusus Admin Daerah (mewakili terstruktur & matriks kehadiran tahunan non-Filament)
- [ERD](docs/ERD.md) — Skema database, enum, index, dan aturan integritas
- [NEXT](docs/NEXT.md) — Backlog tunda, log keputusan, dan daftar pantau
- [Todolist Phase 1](docs/TODOLIST-1/TODOLIST-1-1.md) — Checklist implementasi Phase 1 (`1-1` s.d. `1-8`)
- [REV-1](docs/REV-1/TODOLIST.md) — Rencana perbaikan terintegrasi pasca-deploy Phase 1
- [Todolist Phase 2](docs/TODOLIST-2/TODOLIST-2-1.md) — Checklist implementasi Phase 2 (`2-1` s.d. `2-3`)
- [Todolist Phase 3](docs/TODOLIST-3/TODOLIST-3-1.md) — Checklist implementasi Phase 3 Edisi Daerah (`3-1` s.d. `3-2`)
- [DESIGN](docs/DESIGN.md) — Panduan desain UI/UX halaman non-Filament (Emerald + Slate, tipografi, komponen)
- [CONTENT](docs/CONTENT.md) — Inventaris konten, struktur, dan data contoh halaman non-Filament
