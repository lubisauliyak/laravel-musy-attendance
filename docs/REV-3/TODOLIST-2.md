# REV-3 / TODOLIST-2 — Sentralisasi Alur Musyawarah ke dalam Jenis Musyawarah

Dokumen ini menjadi acuan eksekusi **Tahap 2** untuk memusatkan seluruh alur pengelolaan **Musyawarah** ke dalam menu **Jenis Musyawarah** ([MeetingTypeResource.php](../../app/Filament/Resources/MeetingTypes/MeetingTypeResource.php)), menyederhanakan sidebar admin, dan menghilangkan pengisian ulang `Grup` & `Jenis Musy` saat membuat pertemuan baru.

---

## 1. Penyederhanaan Navigasi Sidebar (`MeetingResource`)

- [x] **Sembunyikan Menu Sidebar `Musyawarah` ([MeetingResource.php](../../app/Filament/Resources/Meetings/MeetingResource.php)):**
  - Set `protected static bool $shouldRegisterNavigation = false;` agar menu sidebar `Pertemuan` lebih ringkas (hanya `Jenis Musyawarah` dan `Kalender Musyawarah`).
  - **Pertahankan seluruh route halaman `MeetingResource`** (`index`, `create`, `view`, `edit`) agar tautan langsung dari `Kalender Musyawarah`, `Live Monitor`, `Scanner`, dan `Matriks Kehadiran` ke `/admin/meetings/{uid}` tetap berjalan normal tanpa putus.

---

## 2. Pembuatan Musyawarah Otomatis dari `Jenis Musyawarah`

- [x] **Tombol `Buat Musyawarah` di Tab `Musyawarah` ([MeetingsRelationManager.php](../../app/Filament/Resources/MeetingTypes/RelationManagers/MeetingsRelationManager.php)):**
  - Tambahkan `headerActions` **`Buat Musyawarah`** yang mengarah ke `MeetingResource::getUrl('create', ['meeting_type' => $ownerRecord->getRouteKey()])`.
- [x] **Auto-Fill Konteks `MeetingType` di [CreateMeeting.php](../../app/Filament/Resources/Meetings/Pages/CreateMeeting.php) & [MeetingForm.php](../../app/Filament/Resources/Meetings/Schemas/MeetingForm.php):**
  - Saat `CreateMeeting` menerima query `?meeting_type={uid}`:
    - Validasi `MeetingType` masih aktif dan berada dalam cakupan akses user (untuk non-superadmin, pastikan `group_id` masuk `accessibleGroupIds()`).
    - Isi otomatis `meeting_type_id`, `group_id` (dari `MeetingType->group_id`), dan `title` (dari `MeetingType->default_title`).
    - Pada form create dari konteks `Jenis Musyawarah`, tampilkan `group_id` dan `meeting_type_id` dalam kondisi terkunci/read-only (`disabled()` + `dehydrated()`) agar admin tidak perlu memilih ulang dan tidak terjadi ketidaksesuaian jenis musyawarah.

---

## 3. Penyamakan Aksi & Pengalaman Tabel `MeetingsRelationManager`

- [x] **Ekstrak Aksi Bersama dari [MeetingsTable.php](../../app/Filament/Resources/Meetings/Tables/MeetingsTable.php):**
  - Refactor definisi `recordActions` (`Publikasikan`, `Tutup pertemuan`, `Duplikat`, `Lihat`, `Ubah`, `Hapus`) ke helper/method bersama di `MeetingsTable` (tanpa duplikasi kode) agar dapat dipakai ulang oleh `MeetingsRelationManager`.
- [x] **Lengkapi [MeetingsRelationManager.php](../../app/Filament/Resources/MeetingTypes/RelationManagers/MeetingsRelationManager.php):**
  - Gunakan aksi bersama dari `MeetingsTable` sehingga admin bisa langsung mempublikasikan, menutup, menduplikat, mengubah, atau menghapus musyawarah langsung dari tab `Musyawarah` pada `ViewMeetingType`.
  - Pertahankan kolom `Judul`, `Grup`, `Waktu Mulai`, `Status`, tambahkan kolom `Peserta` (`counts('meetingParticipants')`), filter `Status`, serta `recordUrl` menuju `ViewMeeting`.

---

## 4. Breadcrumb & Alur Kembali Terpadu

- [x] **Breadcrumb Hierarkis (`Jenis Musyawarah → {Nama Jenis} → Musyawarah`):**
  - Perbarui breadcrumb pada [CreateMeeting.php](../../app/Filament/Resources/Meetings/Pages/CreateMeeting.php), [ViewMeeting.php](../../app/Filament/Resources/Meetings/Pages/ViewMeeting.php), dan [EditMeeting.php](../../app/Filament/Resources/Meetings/Pages/EditMeeting.php) agar berakar ke `Jenis Musyawarah` → detail `ViewMeetingType` (`?tab=musyawarah`) → judul rapat terkait (atau `Buat Musyawarah`).
- [x] **Redirect Pasca-Hapus ([EditMeeting.php](../../app/Filament/Resources/Meetings/Pages/EditMeeting.php)):**
  - Setelah menghapus rapat pada `EditMeeting`, arahkan kembali ke `ViewMeetingType` (`?tab=musyawarah`) milik jenis musyawarah terkait (bukan ke daftar `ListMeetings` yang tersembunyi dari sidebar).

---

## 5. Pengujian Otomatis & Verifikasi

- [x] **Feature Tests ([MasterDataResourcesTest.php](../../tests/Feature/MasterDataResourcesTest.php) / test khusus `MeetingType`):**
  - Verifikasi `MeetingResource::shouldRegisterNavigation()` bernilai `false` (tidak tampil di sidebar), sementara rute `/admin/meetings/{record}` (`view` & `edit`) tetap dapat diakses (`200`).
  - Verifikasi `CreateMeeting` dengan `?meeting_type={uid}` otomatis mengisi `meeting_type_id`, `group_id`, dan `default_title` serta menyimpan pertemuan baru dengan benar.
  - Verifikasi `MeetingsRelationManager` menampilkan tombol `Buat Musyawarah` dan aksi status (`Publikasikan`, `Tutup pertemuan`, `Duplikat`) berjalan konsisten.
- [x] **Dokumentasi & Kualitas Kode:**
  - Perbarui catatan alur pada [DESIGN.md](../DESIGN.md) bila diperlukan.
  - Jalankan `php vendor/bin/pint --dirty --format agent`.
  - Jalankan `php artisan test --compact` dan pastikan 100% lulus.

---

## 6. Refaktor Sentralisasi Visual Status Kehadiran (`AttendanceStatus`)

- [x] **Tambah Helper Tampilan di [AttendanceStatus.php](../../app/Enums/AttendanceStatus.php):**
  - Tanpa menambah `case` baru ke database (nilai DB tetap `present` dan `excused`; `null` pada snapshot tetap berarti `Tidak Hadir`), tambahkan helper terpusat untuk tampilan:
    - `shortCodeFor(?string $status): string` → `'H'`, `'I'`, `'TH'`
    - `labelFor(?string $status): string` → `'Hadir'`, `'Izin'`, `'Tidak Hadir'`
    - `badgeClassesFor(?string $status): string` → token warna badge Tailwind/Emerald-Slate sesuai [DESIGN.md](../DESIGN.md)
- [x] **Ganti Hardcode di View & Service:**
  - Gunakan helper `AttendanceStatus` pada [attendance-matrix.blade.php](../../resources/views/reports/attendance-matrix.blade.php), [live.blade.php](../../resources/views/meetings/live.blade.php), dan [ReportExportService.php](../../app/Services/ReportExportService.php) (serta view/service lain yang menampilkan status `H`/`I`/`TH`).
- [x] **Verifikasi:**
  - Jalankan `php vendor/bin/pint --dirty --format agent` dan `php artisan test --compact`.

---

## 7. Pengayaan Tab `Peserta` di `ViewGroup` & Modal Create/Edit (Menu Global Tetap Dipertahankan)

Keputusan arsitektur: Menu sidebar **`Peserta`** ([ParticipantResource.php](../../app/Filament/Resources/Participants/ParticipantResource.php)) **tetap dipertahankan** sebagai direktori global lintas grup (`Daerah` / `Desa` / `Kelompok`) untuk pencarian cepat, filter `Dapukan`, dan unduh QR *bulk* (ZIP). Tab **`Peserta`** di `ViewGroup` diperkaya agar pengelolaan langsung dari dalam grup tetap nyaman, dan form Create/Edit `Peserta` diubah menjadi **modal popup** (menghapus rute halaman terpisah `create` & `edit`).

- [x] **Modal Create/Edit di [ParticipantResource.php](../../app/Filament/Resources/Participants/ParticipantResource.php):**
  - Hapus rute `create` dan `edit` dari `getPages()` sehingga `CreateAction` dan `EditAction` otomatis terbuka sebagai **modal popup** di `ListParticipants`, `ViewParticipant`, maupun tab `Peserta` pada `ViewGroup`.
- [x] **Ekstrak Aksi Bersama di [ParticipantsTable.php](../../app/Filament/Resources/Participants/Tables/ParticipantsTable.php):**
  - Ekstrak `recordActions` (`Lihat`, `Unduh QR`, `Ubah`, `Hapus`, `Pulihkan`) dan *bulk action* (`Unduh QR terpilih`, `Hapus`, `Pulihkan`) ke helper statis bersama (`recordActionGroup()` & `bulkActionGroup()`).
- [x] **Perkaya [ParticipantsRelationManager.php](../../app/Filament/Resources/Groups/RelationManagers/ParticipantsRelationManager.php) pada `ViewGroup`:**
  - Gunakan `ParticipantForm::configure($schema)` untuk modal `CreateAction` (**`Tambah Peserta`**) dan `EditAction` (otomatis mengisi `group_id` milik grup yang sedang dibuka).
  - Gunakan aksi bersama (`recordActionGroup()` & `bulkActionGroup()`) dari `ParticipantsTable`.
  - Tambahkan filter `Dapukan` (`position_id`) dan `Status Aktif` (`is_active`), serta `recordUrl` menuju `ViewParticipant`.
- [x] **Pengujian & Verifikasi:**
  - Feature test memastikan `ParticipantResource::shouldRegisterNavigation()` bernilai `true`, tab `Peserta` pada `ViewGroup` menampilkan **`Tambah Peserta`** dan filter/aksi bersama.
  - Jalankan `php vendor/bin/pint --dirty --format agent` dan `php artisan test --compact`.

---

## 8. Penyesuaian Halaman `ViewGroup`, Sortir Peserta, & Halaman Kalender Nonaktif

- [x] **Tombol `Ubah` di `ViewGroup` ([ViewGroup.php](../../app/Filament/Resources/Groups/Pages/ViewGroup.php)):**
  - Pindahkan `EditAction` dari `getHeaderActions()` ke `headerActions` pada section **`Informasi Utama`** di dalam tab `Informasi Umum` (seragam dengan `ViewMeetingType`).
- [x] **Tombol `Tambah Peserta` di Tab `Peserta` ([ParticipantsRelationManager.php](../../app/Filament/Resources/Groups/RelationManagers/ParticipantsRelationManager.php)):**
  - Override `isReadOnly(): bool { return false; }` agar tombol **`Tambah Peserta`** (`CreateAction`) dan aksi baris muncul di halaman `ViewGroup`.
- [x] **Modal Password & Toggle Preview Kalender ([ViewGroup.php](../../app/Filament/Resources/Groups/Pages/ViewGroup.php)):**
  - Modal `Atur Password` / `Ubah Password`: set lebar `Width::Medium`, label tombol **`Simpan`** (bukan `Kirim`), dan tampilkan peringatan konfirmasi apabila password sebelumnya sudah diatur.
  - Aksi `toggle_calendar_public`: tambahkan `requiresConfirmation()` dengan keterangan jelas baik saat mengaktifkan maupun menonaktifkan.
- [x] **Halaman Ramah Preview Kalender Nonaktif ([GroupCalendarController.php](../../app/Http/Controllers/GroupCalendarController.php) & [disabled.blade.php](../../resources/views/calendar/disabled.blade.php)):**
  - Pengunjung publik (belum login) yang mengakses kalender saat `is_calendar_public = false` menerima halaman informatif ramah (HTTP `403`) dengan tombol masuk ke sistem.
- [x] **Default Sort Tabel Peserta ([ParticipantsTable.php](../../app/Filament/Resources/Participants/Tables/ParticipantsTable.php)):**
  - Urutkan default berdasarkan **Grup Induk** (`COALESCE(parent.name, group.name)`), lalu **Grup**, lalu **`positions.sort_order`**, lalu **Nama Peserta**.
- [x] **Header Icon Button & Label Kehadiran Kalender ([show.blade.php](../../resources/views/calendar/show.blade.php)):**
  - Ubah tombol `Masukkan Password Preview` menjadi icon button (`lock`) dengan `title`/`aria-label`.
  - Gunakan label penuh dari `AttendanceStatus` (`Hadir`, `Izin`, `Tidak Hadir`) saat pertemuan berstatus `closed`, dan tampilkan **`Target Hadir`** (total snapshot) saat pertemuan masih berlangsung.

---

## 9. Format Hierarki Dropdown Grup & Alignment Toggle Form

- [x] **Kode Tingkat Grup ([GroupLevel.php](../../app/Enums/GroupLevel.php)):**
  - Tambahkan method `code(): string` (`DRH`, `DES`, `KEL`).
- [x] **Helper Dropdown Hierarkis ([Group.php](../../app/Models/Group.php)):**
  - Tambahkan `Group::dropdownOptions(?array $levels = null, bool $onlyActive = true, ?array $onlyIds = null)` yang mengurutkan **induk → anak** dengan format `(DRH) NAMA`, `(DES) NAMA`, `(KEL) NAMA`.
- [x] **Dropdown & Toggle `Jenis Musyawarah` ([MeetingTypeForm.php](../../app/Filament/Resources/MeetingTypes/Schemas/MeetingTypeForm.php)):**
  - Dropdown `Grup Pemilik` khusus memuat level `DRH` dan `DES` dengan format hierarkis.
  - Toggle `Status Aktif` diberi `inline(false)` agar label sejajar rapi di atas toggle.
- [x] **Filter Grup Peserta ([ParticipantsRelationManager.php](../../app/Filament/Resources/MeetingTypes/RelationManagers/ParticipantsRelationManager.php)):**
  - Gunakan `Group::dropdownOptions(onlyActive: false)`.

---

## 10. Penyempurnaan Form Create/Edit & Infolist `ViewMeeting`

- [x] **Sembunyikan Relation Manager di `EditMeeting` ([EditMeeting.php](../../app/Filament/Resources/Meetings/Pages/EditMeeting.php)):**
  - Override `getRelationManagers(): array { return []; }` agar tidak duplikat dengan tab di `ViewMeeting`.
- [x] **Sembunyikan Section `Notulensi` saat Create ([MeetingForm.php](../../app/Filament/Resources/Meetings/Schemas/MeetingForm.php)):**
  - Tambahkan `->visible(fn (?Meeting $record): bool => $record !== null)` pada section `Notulensi`.
- [x] **Aksi per Section di `ViewMeeting` ([ViewMeeting.php](../../app/Filament/Resources/Meetings/Pages/ViewMeeting.php)):**
  - Pindahkan `EditAction` ke `headerActions` pada section **`Informasi Utama`**.
  - Tambahkan button **`Ubah`** (modal) dan icon button **`Salin`** pada section **`Agenda`** (format daftar bernomor) dan **`Notulensi`**.
