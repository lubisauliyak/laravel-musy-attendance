# TODOLIST-2-1 — Phase 2 Tahap A: Tata Kelola (`Superadmin`), Rekap Tahunan, & Ekspor

Dokumen eksekusi untuk **Sub-Milestone P2-A** sesuai [PRD-v2.md](../PRD-v2.md) (mengikuti baseline arsitektur P1 + REV-1).

---

## 0. Keputusan & Prasyarat Sebelum Coding

- [ ] **Kunci Aturan Hitung Rekap (`2.8`):**
  - Tetapkan definisi persentase kehadiran: apakah `Hadir` saja atau `Hadir + Izin`, serta bagaimana memperlakukan peserta baru di tengah tahun dan pertemuan `Closed` tanpa peserta (`0` snapshot).
  - Catat aturan final pada bagian atas dokumen atau file aturan hitung agar tidak berubah saat implementasi ekspor.
- [ ] **Persetujuan Dependency Ekspor (`2.9`):**
  - Tentukan dan pasang paket PHP murni yang kompatibel dengan PHP 8.4 & shared hosting (`QUEUE_CONNECTION=sync`, tanpa Node/Chromium):
    - PDF: `barryvdh/laravel-dompdf` (atau `dompdf/dompdf`).
    - Excel: `openspout/openspout` (ringan, hemat memori) atau `maatwebsite/excel`.
  - *(Wajib konfirmasi sebelum mengubah `composer.json`.)*

---

## 1. Role `Superadmin` (`2.0`)

- [ ] **Enum & Model `User`:**
  - Tambahkan `case Superadmin = 'superadmin';` pada [UserRole.php](../../app/Enums/UserRole.php) (`getLabel()`: `'Superadmin'`, `getColor()`: `'danger'`).
  - Tambahkan helper `isSuperadmin(): bool` pada [User.php](../../app/Models/User.php), dan pastikan `canAccessPanel()` mengizinkan `isAdmin() || isSuperadmin()`.
- [ ] **Bypass `GroupScope` & Penyesuaian Policy:**
  - Perbarui `GroupScope` agar query tidak dibatasi oleh `group_id` ketika `$user->isSuperadmin()`.
  - Perbarui `GroupPolicy`, `PositionPolicy`, `ParticipantPolicy`, `MeetingTypePolicy`, `MeetingPolicy`, dan `UserPolicy`:
    - `Superadmin` memiliki akses penuh lintas daerah (tetap larang hapus diri sendiri / hapus data berelasi `restrictOnDelete`).
    - `Admin` daerah tetap dibatasi oleh `accessibleGroupIds()` & aturan Opsi A pada `UserPolicy`.
- [ ] **UI Filament `Users` & `Groups`:**
  - Tambahkan Tab `Superadmin` pada [ListUsers.php](../../app/Filament/Resources/Users/Pages/ListUsers.php) (khusus terlihat oleh `Superadmin`) dan opsi peran `Superadmin` pada `UserForm` (hanya muncul untuk `Superadmin`).
  - Pastikan pembuatan akun `Admin` level `daerah` baru tersedia untuk `Superadmin`.
- [ ] **Seeder / Command Opsional:**
  - Tambahkan dukungan seeding / Artisan command aman untuk membuat akun `Superadmin` awal (idempoten, tanpa mengubah file create migration `users`).

---

## 2. Service Rekap Tahunan, Tren, & Kehadiran Peserta (`2.8`)

- [ ] **Buat `AttendanceReportService` (`app/Services/AttendanceReportService.php`):**
  - Seluruh kalkulasi membaca dari snapshot `meeting_participants` (termasuk `level`, `group_id`, `position_name`) + `attendances`, **bukan** dari data master `participants` saat ini, serta hanya menghitung pertemuan berstatus `Closed` (atau sesuai aturan hitung terkunci).
  - Sediakan method terstruktur untuk:
    1. **Rekap Tahunan Daerah / Grup / Jenis Musyawarah:** filter `tahun`, `group_id` (dalam `GroupScope`), `meeting_type_id`, `level` (`daerah`/`desa`/`kelompok`), dengan urutan peserta mengacu ke hierarki `positions.sort_order` lalu `name`.
    2. **Tren Antar Pertemuan:** deret waktu per pertemuan (`judul`, `starts_at`, `hadir`, `izin`, `tidak_hadir`, `% hadir`).
    3. **Ringkasan Kehadiran Per Peserta (`getParticipantSummary(Participant $participant)`):**
       - Persentase kehadiran keseluruhan.
       - Rasio `hadir_daerah / total_musy_daerah`.
       - Rasio `hadir_desa / total_musy_desa`.
       - Jumlah `Izin` dan `Tidak Hadir`, plus daftar riwayat pertemuan (`meeting_participants` + `meetings`).

---

## 3. UI Filament: Halaman Rekap & Tab `Kehadiran Musyawarah` (`2.8`)

- [ ] **Tab `Kehadiran Musyawarah` pada `ViewParticipant`:**
  - Ubah [ViewParticipant.php](../../app/Filament/Resources/Participants/Pages/ViewParticipant.php) menjadi Tab View (`hasCombinedRelationManagerTabsWithContent()`, Tab 1: `Informasi Umum`, Tab 2: `Kehadiran Musyawarah` dengan `?relation=attendances`, breadcrumb mengikuti `HasResourceBreadcrumbs`).
  - Tampilkan ringkasan metrik (card/stat: **Persentase Kehadiran**, **Kehadiran Daerah (`X / Y`)**, **Kehadiran Desa (`X / Y`)**, **Izin / Tidak Hadir**) serta tabel riwayat kehadiran pertemuan peserta tersebut.
- [ ] **Halaman Rekap & Tren Tahunan (Filament Page):**
  - Buat Filament Page khusus di grup navigasi `Pertemuan` (mis. `Rekap Kehadiran`, URL `/admin/attendance-reports`) dengan filter `Tahun`, `Grup`, `Jenis Musyawarah`, dan `Tingkat`.
  - Tampilkan ringkasan angka (Hadir, Izin, Tidak Hadir, % Kehadiran), tabel rekap per peserta, dan tren antar pertemuan.

---

## 4. Ekspor Daftar Hadir & Rekap Tahunan Excel / PDF (`2.9`)

- [ ] **Service Ekspor (`app/Services/ReportExportService.php`):**
  - **Daftar Hadir Pertemuan (PDF & Excel):** header informasi pertemuan (`title`, `group`, `starts_at`, `location`), ringkasan H/I/TH, dan tabel peserta snapshot terurut sesuai `positions.sort_order` + `name` (kolom status & catatan utusan).
  - **Rekap Tahunan Daerah (PDF & Excel):** rekap per peserta & per pertemuan dalam satu tahun sesuai filter aktif.
  - Pastikan template Blade PDF ringan (CSS sederhana, tanpa asset eksternal yang lambat di shared hosting) dan query memakai eager loading / chunking agar aman di `QUEUE_CONNECTION=sync`.
- [ ] **Integrasi Tombol Ekspor di Filament:**
  - Di `ActionGroup` header Tab `Informasi Umum` pada [ViewMeeting.php](../../app/Filament/Resources/Meetings/Pages/ViewMeeting.php): tambahkan aksi **Unduh Daftar Hadir (PDF)** dan **Unduh Daftar Hadir (Excel)** (untuk pertemuan `Published`/`Closed`).
  - Di halaman `Rekap Kehadiran`: tambahkan header action **Ekspor Excel** dan **Ekspor PDF** sesuai filter aktif.

---

## 5. Pengujian Otomatis & Verifikasi

- [ ] **Feature Tests:**
  - `SuperadminScopeTest`: `Superadmin` bisa melihat & mengelola lintas daerah, sedangkan `Admin` daerah tetap terisolasi.
  - `AttendanceReportServiceTest`: verifikasi akurasi persentase kehadiran, rasio daerah/desa, pemakaian snapshot historis (tidak berubah walau master diubah), dan isolasi `GroupScope`.
  - `ReportExportTest`: endpoint/action ekspor daftar hadir & rekap tahunan mengembalikan file valid (`application/pdf` & `.xlsx`) serta menolak akses lintas daerah.
- [ ] **Kualitas Kode & Suite Lengkap:**
  - Jalankan `vendor/bin/pint --dirty --format agent`.
  - Jalankan `php artisan test --compact` dan pastikan 100% lulus.

---

## 6. Definisi Selesai (DoD) TODOLIST-2-1

1. `Superadmin` dapat mengelola multi-daerah secara aman tanpa merusak isolasi `GroupScope` antar-daerah bagi `Admin` biasa.
2. Halaman detail `Peserta` memiliki Tab `Kehadiran Musyawarah` dengan kartu persentase dan rasio kehadiran daerah/desa yang akurat dari data snapshot.
3. Admin dapat melihat halaman `Rekap Kehadiran` tahunan dan mengunduh Daftar Hadir Pertemuan serta Rekap Tahunan dalam format Excel dan PDF di shared hosting tanpa timeout.
