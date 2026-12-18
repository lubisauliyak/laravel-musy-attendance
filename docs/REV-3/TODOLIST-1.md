# REV-3 / TODOLIST-1 — Penyempurnaan UX, Pewarnaan Level, Panel Detail, & Keamanan Kalender Musyawarah

Dokumen ini menjadi acuan eksekusi revisi halaman **Kalender Musyawarah** (`/calendar/{group:uid}`) hasil review UX dan keamanan pasca-implementasi Phase 3.

---

## 1. Keamanan Akses & Payload Data (`GroupCalendarController`)

- [x] **Kunci Otorisasi `$isAuthorized` ([GroupCalendarController.php](../../app/Http/Controllers/GroupCalendarController.php)):**
  - Ubah pengecekan menjadi:
    `$user instanceof User && $user->is_active && ($user->isSuperadmin() || ($user->isAdmin() && in_array((int) $group->getKey(), $user->accessibleGroupIds(), true)))`.
  - Pastikan peran `scanner` dan tamu publik **tidak pernah** masuk `Mode Admin` dan **tidak pernah** menerima pertemuan berstatus `Draft`.
- [x] **Lengkapi Payload Event (`formatEvent()`):**
  - Tambahkan `start_time_label` (contoh: `16:00`) terpisah dari `time_label` lengkap (`16:00 - 19:00`), serta pastikan `status`, `status_label`, `group_name`, `group_level`, `group_level_label`, dan `location` tersedia untuk chip, tooltip, dan panel detail.

---

## 2. Pewarnaan `GroupLevel` & Filter Multi-Select On/Off (`calendar/show.blade.php`)

- [x] **Pewarnaan Chip Mengacu ke [GroupLevel.php](../../app/Enums/GroupLevel.php):**
  - `Daerah` (`primary`) → **Emerald** (`bg-emerald-50 text-emerald-800 border-emerald-200`)
  - `Desa` (`info`) → **Sky** (`bg-sky-50 text-sky-800 border-sky-200`)
  - `Kelompok` (`gray`) → **Slate** (`bg-slate-100 text-slate-700 border-slate-200`)
  - Warna status (`Published`/`Closed`) tidak lagi mewarnai chip kalender (status ditampilkan pada tooltip & badge di panel detail).
  - Khusus status **`Draft`** (hanya mode Admin/Superadmin) ditandai dengan `border-dashed` + label mikro `Draft` langsung pada chip tanggal.
- [x] **Sakelar Filter Multi-Select On/Off:**
  - Letakkan sebaris dengan keterangan penanda (`Draft` / `Agenda Induk`) di atas kalender agar hemat ruang vertikal.
  - Gunakan tombol toggle on/off berwarna senada dengan chip hanya untuk **`Daerah`** & **`Desa`** (keduanya aktif secara default; tanpa filter `Kelompok`).

---

## 3. Isi Chip Sel Tanggal & Tooltip (`calendar/show.blade.php`)

- [x] **Format Chip Ringkas 2 Baris:**
  - Baris 1: **Jam Mulai · Nama Grup** (contoh: `16:00 · DAERAH CONTOH`) + badge mikro `Draft` jika berstatus `draft`.
  - Baris 2: **Judul Pertemuan** (*truncate* rapi).
- [x] **Tooltip Saat Hover (`title`):**
  - Tampilkan ringkasan lengkap saat di-hover: `Judul Lengkap · Nama Grup (Tingkat) · Jam Lengkap WIB · Status`.

---

## 4. Panel Detail Dinamis dengan Transisi Halus (`calendar/show.blade.php`)

- [x] **State Awal Lebar Penuh (`selectedDate = null`):**
  - Saat halaman dibuka, panel detail dalam kondisi **tertutup** sehingga grid kalender tampil lebar penuh (`w-full`).
- [x] **Side Panel Kanan (Desktop `lg:`) Saat Tanggal Dipilih:**
  - Ketika pengguna mengklik sel tanggal yang memiliki kegiatan (atau mengklik salah satu chip kegiatan), **Side Panel Detail** muncul di sebelah kanan dengan animasi transisi halus (`x-transition`).
  - Panel menampilkan **seluruh kegiatan pada tanggal terpilih** (sesuai filter tingkat aktif): judul, badge status & tingkat/grup, waktu lengkap, lokasi, serta informasi sensitif sesuai hak akses:
    - **Ringkasan Kehadiran (`H / I / TH`), Notulensi, & Lampiran:** Hanya dikirim dan ditampilkan jika `$isAuthorized || $isUnlocked` (dan bukan Agenda Induk); jika terkunci, tampilkan placeholder blur tanpa mengirim data asli ke DOM.
    - **Tombol `Buka Detail di Admin`:** Hanya tampil jika `$isAuthorized` (`Admin` / `Superadmin`).
  - Klik tombol tutup (`×`) atau klik ulang tanggal yang sama akan menyembunyikan panel dengan transisi mulus.
- [x] **Mobile (`< lg`):**
  - Tetap menampilkan modal/bottom-sheet dengan transisi `x-transition` saat item diklik.

---

## 5. Pengujian Otomatis & Verifikasi

- [x] **Feature Tests:**
  - Tambahkan/perbarui test kalender untuk memastikan:
    - Tamu publik dan `scanner` tidak melihat pertemuan `Draft` maupun `Mode Admin`.
    - `Admin` dan `Superadmin` melihat `Draft` dan `Mode Admin`.
    - Halaman kalender menampilkan tombol toggle tingkat (`Daerah`, `Desa`) dan data event terformat rapi (`start_time_label`, `group_level`).
- [x] **Build & Kualitas Kode:**
  - Jalankan `vendor/bin/pint --dirty --format agent`.
  - Jalankan `cmd /c npm run build`.
  - Jalankan `php artisan test --compact` dan pastikan 100% lulus.

---

## 6. Perbaikan Tab `ViewGroup` & Integrasi Matriks Kehadiran di `ViewMeetingType`

- [x] **Tab Sejajar pada `ViewGroup` ([ViewGroup.php](../../app/Filament/Resources/Groups/Pages/ViewGroup.php)):**
  - Hilangkan tab bersarang (`Informasi Umum` di dalam `Informasi Umum`).
  - Jadikan 1 baris tab utama di bagian atas halaman: **`Informasi Umum`** | **`Peserta`** (menampilkan `ParticipantsRelationManager` beserta badge jumlah) | **`Pengaturan`** (berisi *Pengaturan Kalender & Preview Publik*).
- [x] **Card `Rekap Kehadiran` pada Tab `Musyawarah` (`ViewMeetingType`):**
  - Pada [ViewMeetingType.php](../../app/Filament/Resources/MeetingTypes/Pages/ViewMeetingType.php) tab `Musyawarah`, tampilkan Section 1 `Rekap Kehadiran` native Filament (judul, deskripsi jumlah pertemuan `Closed` pada tahun berjalan, dan tombol **`Buka Matriks Kehadiran`** menuju `/reports/attendance-matrix?meeting_type_id={id}&year={tahun}&locked=1`), diikuti Section 2 `Daftar Musyawarah` ([MeetingsRelationManager.php](../../app/Filament/Resources/MeetingTypes/RelationManagers/MeetingsRelationManager.php)).
  - Menu sidebar `Matriks Kehadiran` (`AttendanceMatrixPage`) dihapus agar akses matriks terpusat melalui `Jenis Musyawarah`.
- [x] **Penyederhanaan Filter Halaman Matriks Kehadiran ([AttendanceMatrixController.php](../../app/Http/Controllers/AttendanceMatrixController.php) & [attendance-matrix.blade.php](../../resources/views/reports/attendance-matrix.blade.php)):**
  - Saat dibuka dengan konteks Jenis Musyawarah tertentu (`locked=1` dari `ViewMeetingType`), sembunyikan dropdown `Daerah` dan `Jenis Musyawarah` dari bar filter (cukup tampil di judul header), sehingga bar filter hanya berisi **Tahun**, **Filter Grup Peserta**, **Filter Dapukan**, dan **Cari nama peserta...** (serta tombol kembali yang mengarah ke `ViewMeetingType` terkait dengan `?tab=musyawarah`).
  - Saat diakses langsung dari menu sidebar, dropdown `Jenis Musyawarah` (dan `Daerah` untuk `Superadmin`) tetap tersedia.
- [x] **Pengujian & Verifikasi Lanjutan:**
  - Tambahkan/perbarui feature test untuk memastikan tab `ViewGroup` (`Informasi Umum`, `Peserta`, `Pengaturan`), card matriks di `ViewMeetingType`, serta mode filter ringkas (`locked=1`) di `/reports/attendance-matrix` berjalan normal.
  - Jalankan `vendor/bin/pint --dirty --format agent`, `cmd /c npm run build`, dan `php artisan test --compact`.
