# REV-3 / TODOLIST-2 — Sentralisasi Alur Musyawarah ke dalam Jenis Musyawarah

Dokumen ini menjadi acuan eksekusi **Tahap 2** untuk memusatkan seluruh alur pengelolaan **Musyawarah** ke dalam menu **Jenis Musyawarah** ([MeetingTypeResource.php](../../app/Filament/Resources/MeetingTypes/MeetingTypeResource.php)), menyederhanakan sidebar admin, dan menghilangkan pengisian ulang `Grup` & `Jenis Musy` saat membuat pertemuan baru.

---

## 1. Penyederhanaan Navigasi Sidebar (`MeetingResource`)

- [ ] **Sembunyikan Menu Sidebar `Musyawarah` ([MeetingResource.php](../../app/Filament/Resources/Meetings/MeetingResource.php)):**
  - Set `protected static bool $shouldRegisterNavigation = false;` agar menu sidebar `Pertemuan` lebih ringkas (hanya `Jenis Musyawarah` dan `Kalender Musyawarah`).
  - **Pertahankan seluruh route halaman `MeetingResource`** (`index`, `create`, `view`, `edit`) agar tautan langsung dari `Kalender Musyawarah`, `Live Monitor`, `Scanner`, dan `Matriks Kehadiran` ke `/admin/meetings/{uid}` tetap berjalan normal tanpa putus.

---

## 2. Pembuatan Musyawarah Otomatis dari `Jenis Musyawarah`

- [ ] **Tombol `Buat Musyawarah` di Tab `Musyawarah` ([MeetingsRelationManager.php](../../app/Filament/Resources/MeetingTypes/RelationManagers/MeetingsRelationManager.php)):**
  - Tambahkan `headerActions` **`Buat Musyawarah`** yang mengarah ke `MeetingResource::getUrl('create', ['meeting_type' => $ownerRecord->getRouteKey()])`.
- [ ] **Auto-Fill Konteks `MeetingType` di [CreateMeeting.php](../../app/Filament/Resources/Meetings/Pages/CreateMeeting.php) & [MeetingForm.php](../../app/Filament/Resources/Meetings/Schemas/MeetingForm.php):**
  - Saat `CreateMeeting` menerima query `?meeting_type={uid}`:
    - Validasi `MeetingType` masih aktif dan berada dalam cakupan akses user (untuk non-superadmin, pastikan `group_id` masuk `accessibleGroupIds()`).
    - Isi otomatis `meeting_type_id`, `group_id` (dari `MeetingType->group_id`), dan `title` (dari `MeetingType->default_title`).
    - Pada form create dari konteks `Jenis Musyawarah`, tampilkan `group_id` dan `meeting_type_id` dalam kondisi terkunci/read-only (`disabled()` + `dehydrated()`) agar admin tidak perlu memilih ulang dan tidak terjadi ketidaksesuaian jenis musyawarah.

---

## 3. Penyamakan Aksi & Pengalaman Tabel `MeetingsRelationManager`

- [ ] **Ekstrak Aksi Bersama dari [MeetingsTable.php](../../app/Filament/Resources/Meetings/Tables/MeetingsTable.php):**
  - Refactor definisi `recordActions` (`Publikasikan`, `Tutup pertemuan`, `Duplikat`, `Lihat`, `Ubah`, `Hapus`) ke helper/method bersama di `MeetingsTable` (tanpa duplikasi kode) agar dapat dipakai ulang oleh `MeetingsRelationManager`.
- [ ] **Lengkapi [MeetingsRelationManager.php](../../app/Filament/Resources/MeetingTypes/RelationManagers/MeetingsRelationManager.php):**
  - Gunakan aksi bersama dari `MeetingsTable` sehingga admin bisa langsung mempublikasikan, menutup, menduplikat, mengubah, atau menghapus musyawarah langsung dari tab `Musyawarah` pada `ViewMeetingType`.
  - Pertahankan kolom `Judul`, `Grup`, `Waktu Mulai`, `Status`, tambahkan kolom `Peserta` (`counts('meetingParticipants')`), filter `Status`, serta `recordUrl` menuju `ViewMeeting`.

---

## 4. Breadcrumb & Alur Kembali Terpadu

- [ ] **Breadcrumb Hierarkis (`Jenis Musyawarah → {Nama Jenis} → Musyawarah`):**
  - Perbarui breadcrumb pada [CreateMeeting.php](../../app/Filament/Resources/Meetings/Pages/CreateMeeting.php), [ViewMeeting.php](../../app/Filament/Resources/Meetings/Pages/ViewMeeting.php), dan [EditMeeting.php](../../app/Filament/Resources/Meetings/Pages/EditMeeting.php) agar berakar ke `Jenis Musyawarah` → detail `ViewMeetingType` (`?tab=musyawarah`) → judul rapat terkait (atau `Buat Musyawarah`).
- [ ] **Redirect Pasca-Hapus ([EditMeeting.php](../../app/Filament/Resources/Meetings/Pages/EditMeeting.php)):**
  - Setelah menghapus rapat pada `EditMeeting`, arahkan kembali ke `ViewMeetingType` (`?tab=musyawarah`) milik jenis musyawarah terkait (bukan ke daftar `ListMeetings` yang tersembunyi dari sidebar).

---

## 5. Pengujian Otomatis & Verifikasi

- [ ] **Feature Tests ([MasterDataResourcesTest.php](../../tests/Feature/MasterDataResourcesTest.php) / test khusus `MeetingType`):**
  - Verifikasi `MeetingResource::shouldRegisterNavigation()` bernilai `false` (tidak tampil di sidebar), sementara rute `/admin/meetings/{record}` (`view` & `edit`) tetap dapat diakses (`200`).
  - Verifikasi `CreateMeeting` dengan `?meeting_type={uid}` otomatis mengisi `meeting_type_id`, `group_id`, dan `default_title` serta menyimpan pertemuan baru dengan benar.
  - Verifikasi `MeetingsRelationManager` menampilkan tombol `Buat Musyawarah` dan aksi status (`Publikasikan`, `Tutup pertemuan`, `Duplikat`) berjalan konsisten.
- [ ] **Dokumentasi & Kualitas Kode:**
  - Perbarui catatan alur pada [DESIGN.md](../DESIGN.md) bila diperlukan.
  - Jalankan `php vendor/bin/pint --dirty --format agent`.
  - Jalankan `php artisan test --compact` dan pastikan 100% lulus.
