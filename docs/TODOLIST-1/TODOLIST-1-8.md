# TODOLIST 1.8 — PWA & Uji Lapangan (Phase 1: MVP Daerah)

Tahap 8 dari 8 dokumen todolist Phase 1 (menggabungkan Tahap 9 & Tahap 10 di [PRD.md bagian 9.1](../PRD.md#L605-L606)).  
Acuan: [PRD.md](../PRD.md) (bagian 1.5, 2.2, 7, 9.1, 9.3, 9.5) dan [NEXT.md](../NEXT.md) (bagian 1.2, 1.3, 6, 7).

**Target hasil tahap ini:** Aplikasi layar presensi dapat dipasang sebagai PWA di tablet dan HP dengan caching aset statis lokal, lalu lolos uji lapangan nyata dengan ~500 peserta hingga memenuhi seluruh Kriteria Selesai Phase 1.

---

## 1. PWA untuk Layar Presensi (Tahap 9 PRD)

Sesuai [PRD.md 1.5 & 7](../PRD.md#L537): **Service worker pada P1 hanya melakukan cache aset statis** (CSS/JS/ikon), **bukan** mode offline IndexedDB atau cache response API presensi (ditunda ke P2).

- [x] **Siapkan Ikon & Web App Manifest (`public/manifest.webmanifest`)**:
  - `name`: `"Musy"`
  - `short_name`: `"Musy"`
  - `start_url`: `"/scan"`
  - `display`: `"standalone"`
  - Siapkan ikon lokal (`192x192` dan `512x512` PNG) di `public/icons/`.
- [x] **Buat Service Worker (`public/sw.js`)**:
  - Cache aset statis lokal (manifest, ikon, dan aset hasil build Vite) dengan strategi yang aman saat update versi build.
  - **Jangan** mencegat atau menyimpan cache untuk endpoint `/api/*`, `/login`, `/admin`, atau permintaan `POST`.
- [x] **Integrasikan ke Layout `/scan`**:
  - Tambahkan tag `<link rel="manifest">`, meta theme/apple-touch-icon, dan registrasi `navigator.serviceWorker.register('/sw.js')`.
  - Pastikan seluruh aset termuat lokal tanpa CDN setelah `npm run build`.
- [ ] **Verifikasi PWA**:
  - Cek lewat Chrome/Edge DevTools (Application -> Manifest & Service Workers) dan tes instalasi "Tambahkan ke Layar Utama" di HP/tablet melalui HTTPS.

---

## 2. Persiapan Pra-Uji & Simulasi Skala 500 Peserta (Tahap 10 PRD)

Sesuai [NEXT.md 1.2](../NEXT.md#L21-L30) dan [PRD.md 2.2 & 9.3](../PRD.md#L617-L625):

- [ ] **Uji beban/performa lokal dengan ~500 peserta**:
  - Muat 500 peserta (lewat seeder uji) dan uji kelancaran:
    - Membuka tabel peserta di Filament (tidak lambat).
    - Memilih 500 peserta untuk Jenis Musy dengan layar konfirmasi.
    - Memublikasikan pertemuan (snapshot 500 baris dalam transaksi dengan `QUEUE_CONNECTION=sync`).
    - Mengunduh QR massal dalam beberapa batch ZIP (100 file/batch) tanpa timeout atau memori habis.
    - Pencarian manual 500 peserta di `/scan/{meeting:uid}` terasa instan (NFR-01).
- [ ] **Verifikasi Kesiapan Hosting & Produksi**:
  - HTTPS aktif dan valid (syarat kamera browser & service worker).
  - PHP versi sesuai, ekstensi `gd`/`imagick` dan `zip` aktif, `QUEUE_CONNECTION=sync`, timezone tampilan `Asia/Jakarta`.
  - Siapkan file `.json` data awal sesungguhnya (cek duplikat nama + dapukan + grup sebelum seeding), jalankan seeder, cetak kartu QR uji, dan tentukan pemegang akun `admin` serta penguji lapangan.

---

## 3. Checklist Uji Lapangan Nyata (Perangkat & Sinyal Nyata)

Uji pada **minimal 1 tablet dan 1 HP nyata** yang akan dipakai petugas di **lokasi uji sesungguhnya** (titik duduk petugas dan pintu masuk, bukan hanya di luar gedung — [NEXT.md 1.2](../NEXT.md#L26-L27)):

- [ ] **Skenario 1 — Siklus Pertemuan Lengkap (500 Peserta)**:
  - Buat pertemuan dari clone/baru -> publikasikan -> verifikasi peringatan peserta nonaktif (jika ada) -> cek jumlah snapshot.
- [ ] **Skenario 2 — Presensi QR & Manual di Perangkat Nyata**:
  - Scan QR kamera belakang/depan di pencahayaan lokasi nyata -> tampil nama, dapukan, grup, dan "Sugeng rawuh, [nama]".
  - Scan QR yang sama berturut-turut dalam < 3 detik -> tertahan di klien tanpa membanjiri log.
  - Scan QR peserta berstatus `izin` -> muncul konfirmasi 1 ketuk -> berubah ke `hadir`.
  - Scan QR tidak dikenal & QR peserta di luar snapshot -> ditolak dengan pesan tepat dan tercatat di log.
  - Cari peserta secara manual (Grup + Dapukan + Nama) -> catat Hadir dengan catatan utusan `represented_by`.
- [ ] **Skenario 3 — Putus Koneksi & Pulih**:
  - Putuskan koneksi Wi-Fi/seluler di HP/tablet uji -> setelah 2x gagal ping, overlay "Sinyal terputus" mengunci kamera dan input manual.
  - Pulihkan koneksi -> overlay menutup otomatis, data termuat ulang tanpa duplikat data.
- [ ] **Skenario 4 — Isolasi Snapshot, Penutupan, Koreksi & Akses**:
  - Ubah grup atau dapukan seorang peserta di master setelah pertemuan `published` -> pastikan data peserta di pertemuan itu tidak berubah.
  - Buka Daftar Hadir Live di HP/tablet dan uji cetak dari browser desktop.
  - Tutup pertemuan -> pastikan scanner langsung terkunci -> isi notulensi -> uji koreksi status oleh admin dengan alasan wajib -> periksa hasil di log pertemuan.
  - Verifikasi `admin` dan `scanner` hanya mengakses fitur dan data sesuai grup dan perannya.

---

## 4. Penutupan Phase 1 & Tindak Lanjut

- [ ] **Catat seluruh temuan uji lapangan**:
  - Bug/perbaikan mendesak P1 diselesaikan dan diuji ulang (`php artisan test`, `vendor/bin/pint --test`, `npm run build`).
  - Permintaan fitur baru atau perbaikan yang bukan penghalang P1 dicatat ke [NEXT.md](../NEXT.md) (bagian Phase 2/3/4 atau Daftar Pantau), bukan dikerjakan sebelum MVP berjalan nyata.
- [ ] **Tinjau ulang urutan backlog Phase 2** di [NEXT.md bagian 2](../NEXT.md#L38-L55) berdasarkan kondisi lapangan nyata (terutama apakah mode offline perlu menjadi prioritas pertama).

---

## 5. Definisi Selesai (DoD) Tahap 8 & Phase 1

Seluruh [Kriteria Selesai Phase 1 di PRD.md 9.3](../PRD.md#L617-L625) terpenuhi:
1. Aplikasi `/scan` terpasang sebagai PWA lewat HTTPS di tablet dan HP uji.
2. Satu siklus penuh musyawarah daerah (~500 peserta) berjalan nyata di lapangan tanpa kehilangan data atau duplikasi.
3. Seluruh test otomatis, Pint, dan build produksi lulus sebelum deployment final.
