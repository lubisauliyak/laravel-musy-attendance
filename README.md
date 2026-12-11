# Musy

Sistem presensi dan notulensi musyawarah berbasis QR code.

## Ringkasan

Musy membantu pencatatan kehadiran musyawarah secara cepat (scan QR atau pencarian manual), pemantauan Daftar Hadir Live, pengelolaan agenda dan notulensi teks polos, serta rekap kehadiran (`Hadir`, `Izin`, `Tidak hadir`).

- **Panel Admin (`/admin`)**: Filament v5 (data master, QR polos, Jenis Musy, pertemuan, snapshot, penutupan, notulensi, koreksi pasca-tutup, dan log pertemuan).
- **Layar Presensi (`/scan`)**: Blade + Alpine.js + `html5-qrcode` + PWA (aset lokal via Vite + Tailwind v4, pemantauan koneksi `/api/ping`).
- **Daftar Hadir Live (`/meetings/{meeting:uid}/live`)**: Ringkasan dan tabel kehadiran dengan tampilan cetak browser.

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
   ```
   *(Catatan: seeder data awal `.json` berada di `database/seeders/.data/` yang terabaikan oleh `.gitignore`; lihat `database/seeders/initial.example.json` untuk contoh formatnya.)*

## Pengujian & Kualitas Kode

```sh
php artisan test --compact
vendor/bin/pint --test
```

## Dokumentasi Proyek

- [PRD](docs/PRD.md) — Kebutuhan produk, alur pengguna, arsitektur, dan roadmap 4 fase
- [ERD](docs/ERD.md) — Skema database, enum, index, dan aturan integritas
- [NEXT](docs/NEXT.md) — Backlog Phase 2–4, log keputusan, dan daftar pantau
- [Todolist Phase 1](docs/TODOLIST-1/TODOLIST-1-1.md) — Checklist implementasi Phase 1 (`1-1` s.d. `1-8`)
