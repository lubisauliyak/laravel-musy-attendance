# TODOLIST-2-1 — Phase 2 Tahap A: Tata Kelola (`Superadmin`), Rekap Tahunan, & Ekspor

Dokumen eksekusi untuk **Sub-Milestone P2-A** sesuai [PRD-v2.md](../PRD-v2.md) (mengikuti baseline arsitektur P1 + REV-1).

---

## 0. Keputusan & Prasyarat Sebelum Coding

- [x] **Kunci Aturan Hitung Rekap (`2.8`):**
  - **Aturan Terkunci:** Persentase kehadiran = `Hadir / Total Pertemuan Closed yang diikuti (di snapshot)` × 100%. Status `Izin` dipisah (tidak dihitung sebagai `Hadir`). Peserta baru di tengah tahun hanya dihitung pada pertemuan di mana ia masuk snapshot `meeting_participants`. Pertemuan `Closed` dengan `0` snapshot dilewati.
- [x] **Persetujuan Dependency Ekspor (`2.9`):**
  - Menggunakan `openspout/openspout` untuk ekspor Excel (`.xlsx`) yang ringan di PHP 8.3/8.4 & shared hosting (`QUEUE_CONNECTION=sync`). Ekspor PDF dilewati pada tahap ini.

---

## 1. Role `Superadmin` (`2.0`)

- [x] **Enum & Model `User`:**
  - Tambahkan `case Superadmin = 'superadmin';` pada [UserRole.php](../../app/Enums/UserRole.php) (`getLabel()`: `'Superadmin'`, `getColor()`: `'danger'`).
  - Tambahkan helper `isSuperadmin(): bool` pada [User.php](../../app/Models/User.php), dan pastikan `canAccessPanel()` mengizinkan `isAdmin() || isSuperadmin()`.
- [x] **Bypass `GroupScope` & Penyesuaian Policy:**
  - Perbarui `GroupScope` agar query tidak dibatasi oleh `group_id` ketika `$user->isSuperadmin()`.
  - Perbarui `GroupPolicy`, `PositionPolicy`, `ParticipantPolicy`, `MeetingTypePolicy`, `MeetingPolicy`, dan `UserPolicy`:
    - `Superadmin` memiliki akses penuh lintas daerah (tetap larang hapus diri sendiri / hapus data berelasi `restrictOnDelete`).
    - `Admin` daerah tetap dibatasi oleh `accessibleGroupIds()` & aturan Opsi A pada `UserPolicy`.
- [x] **UI Filament `Users` & `Groups`:**
  - Tab filter pada [ListUsers.php](../../app/Filament/Resources/Users/Pages/ListUsers.php) tetap `Semua`, `Admin`, `Petugas` (tanpa tab `Superadmin` sesuai keputusan), dan opsi peran `Superadmin` pada `UserForm` hanya muncul untuk `Superadmin`.
  - Pastikan pembuatan akun `Admin` level `daerah` baru tersedia untuk `Superadmin`.
- [x] **Seeder / Command Opsional:**
  - Tambahkan dukungan seeding / Artisan command aman (`php artisan musy:create-superadmin`) untuk membuat akun `Superadmin` awal (idempoten, tanpa mengubah file create migration `users`).

---

## 2. Service Rekap Tahunan, Tren, & Kehadiran Peserta (`2.8`)

- [x] **Buat `AttendanceReportService` (`app/Services/AttendanceReportService.php`):**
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

- [x] **Tab `Kehadiran Musyawarah` pada `ViewParticipant`:**
  - Ubah [ViewParticipant.php](../../app/Filament/Resources/Participants/Pages/ViewParticipant.php) menjadi Tab View (`hasCombinedRelationManagerTabsWithContent()`, Tab 1: `Informasi Umum`, Tab 2: `Kehadiran Musyawarah` dengan `?relation=attendances`, breadcrumb mengikuti `HasResourceBreadcrumbs`).
  - Tampilkan ringkasan metrik (card/stat: **Persentase Kehadiran**, **Kehadiran Daerah (`X / Y`)**, **Kehadiran Desa (`X / Y`)**, **Izin / Tidak Hadir**) serta tabel riwayat kehadiran pertemuan peserta tersebut.
- [x] **Halaman Rekap & Tren Tahunan (Filament Page — Sementara Disembunyikan):**
  - Halaman `Rekap Kehadiran` (`/admin/attendance-reports`) di `app/Filament/Pages/AttendanceReportPage.php` sudah dibuat, namun sementara disembunyikan dari navigasi (`$shouldRegisterNavigation = false;`) karena belum dibutuhkan. Untuk mengaktifkan kembali, hapus atau ubah properti tersebut menjadi `true`.

---

## 4. Ekspor Daftar Hadir & Rekap Tahunan Excel / PDF (`2.9`)

- [x] **Service Ekspor (`app/Services/ReportExportService.php`):**
  - **Daftar Hadir Pertemuan (Excel `.xlsx`):** header informasi pertemuan (`title`, `group`, `starts_at`, `location`), ringkasan H/I/TH, dan tabel peserta snapshot terurut sesuai `positions.sort_order` + `name` (kolom status & catatan utusan). *(Ekspor PDF dilewati pada tahap ini.)*
  - **Rekap Tahunan Daerah (Excel `.xlsx`):** rekap per peserta & per pertemuan dalam satu tahun sesuai filter aktif.
  - Query memakai agregasi SQL agar aman di `QUEUE_CONNECTION=sync`.
- [x] **Integrasi Tombol Ekspor di Filament:**
  - Di `ActionGroup` header Tab `Informasi Umum` pada [ViewMeeting.php](../../app/Filament/Resources/Meetings/Pages/ViewMeeting.php): tambahkan aksi **Unduh Daftar Hadir (Excel)** (untuk pertemuan `Published`/`Closed`).
  - Di halaman `Rekap Kehadiran`: tambahkan header action **Ekspor Excel (.xlsx)** sesuai filter aktif.

---

## 5. Pengujian Otomatis & Verifikasi

- [x] **Feature Tests:**
  - `SuperadminScopeTest`: `Superadmin` bisa melihat & mengelola lintas daerah, sedangkan `Admin` daerah tetap terisolasi.
  - `AttendanceReportServiceTest`: verifikasi akurasi persentase kehadiran, rasio daerah/desa, pemakaian snapshot historis (tidak berubah walau master diubah), dan isolasi `GroupScope`.
  - `ReportExportTest`: endpoint/action ekspor daftar hadir & rekap tahunan mengembalikan file valid (`.xlsx`).
- [x] **Kualitas Kode & Suite Lengkap:**
  - Jalankan `vendor/bin/pint --dirty --format agent`.
  - Jalankan `php artisan test --compact` dan pastikan 100% lulus.

---

## 6. Definisi Selesai (DoD) TODOLIST-2-1

1. `Superadmin` dapat mengelola multi-daerah secara aman tanpa merusak isolasi `GroupScope` antar-daerah bagi `Admin` biasa.
2. Halaman detail `Peserta` memiliki Tab `Kehadiran Musyawarah` dengan kartu persentase dan rasio kehadiran daerah/desa yang akurat dari data snapshot.
3. Admin dapat melihat halaman `Rekap Kehadiran` tahunan dan mengunduh Daftar Hadir Pertemuan serta Rekap Tahunan dalam format Excel dan PDF di shared hosting tanpa timeout.
