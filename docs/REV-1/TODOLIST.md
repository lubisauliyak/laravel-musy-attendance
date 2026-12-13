# REV-1 — Rencana Perbaikan Terintegrasi Pasca-Deploy Phase 1

Dokumen ini menjadi acuan tunggal eksekusi perbaikan terintegrasi hasil uji coba di `musy.generus.site` sebelum masuk ke Phase 2.

---

## 1. Migration & Skema Database

- [x] **Tambah `group_id` pada `positions`** langsung di [2026_12_11_063558_create_positions_table.php](../../database/migrations/2026_12_11_063558_create_positions_table.php):
  - Kolom `foreignId('group_id')->after('id')->constrained('groups')->restrictOnDelete()`.
  - Tambahkan index `group_id`.
  - *(Tidak mengubah file create migration `users`; `migrate:fresh` akan dijalankan manual oleh pemilik proyek setelah deploy.)*

---

## 2. Model, `GroupScope`, & Policy

- [x] **Model `Position`** ([Position.php](../../app/Models/Position.php)):
  - Tambahkan `group_id` ke `$fillable`, relasi `group(): BelongsTo`, dan pasang `#[ScopedBy([GroupScope::class])]`.
- [x] **`PositionPolicy`** ([PositionPolicy.php](../../app/Policies/PositionPolicy.php)):
  - Batasi `view()` dan `update()` agar hanya mengizinkan `admin` yang `group_id` dapukannya termasuk dalam `$user->accessibleGroupIds()`.
  - [x] Kunci `create()` dan `update()` dapukan hanya untuk `admin` level `daerah` (`$user->group?->level === GroupLevel::Daerah`).
- [x] **`UserPolicy`** ([UserPolicy.php](../../app/Policies/UserPolicy.php)) — **Opsi A**:
  - `view()` / `update()` / `delete()`: izinkan jika target adalah diri sendiri (`$model->getKey() === $user->getKey()` untuk view/update; delete diri sendiri tetap dilarang), **atau** target adalah `scanner` di grup yang sama, **atau** target berada di grup children di bawah `$user->group_id`. Tolak akses ke sesama `admin` se-level.

---

## 3. Factory & Seeder

- [x] **`PositionFactory`** ([PositionFactory.php](../../database/factories/PositionFactory.php)):
  - Tambahkan default `'group_id' => Group::factory()`.
- [x] **`InitialDataSeeder`** ([InitialDataSeeder.php](../../database/seeders/InitialDataSeeder.php)) & template [initial.json](../../database/seeders/.example/initial.json):
  - Tetap fokus pada **setup & master data awal produksi**: `groups`, `positions`, `participants`, ditambah dukungan `users` (`admin` & `scanner` awal) serta opsional `meeting_types`.
  - Pada `seedPositions()`: dukung `group` & `group_level` (default ke grup `daerah` pertama pada payload jika tidak disebutkan di item dapukan), lalu `firstOrCreate` berdasar `group_id`, `name`, dan `level`.
  - Pada `seedParticipants()`: cari dapukan berdasarkan `group_id` (atau grup induk daerah), `name`, dan `level`.
  - Pastikan `users` dan `meeting_types` juga idempoten (`firstOrCreate`), serta gunakan password placeholder pada template `.example/initial.json`.
- [x] **`DemoSeeder`** (baru, `database/seeders/DemoSeeder.php`):
  - Khusus untuk **data demo/simulasi** (memanggil `InitialDataSeeder` terlebih dahulu, lalu mengisi data transaksional: `meetings` `draft`/`published`/`closed`, `meeting_participants`, `attendances`, agenda, notulensi, dan `audit_logs`).

---

## 4. Navigasi & Resource Filament

- [x] **Grup Navigasi di [AdminPanelProvider.php](../../app/Providers/Filament/AdminPanelProvider.php)**:
  - Urutan grup navigasi menggunakan `NavigationGroup::make(...)` ber-icon:
    1. `Data Master` (ber-icon, `->collapsed()` secara default)
    2. `Musyawarah` (ber-icon, collapsible, terbuka secara default)
    3. `Pengaturan` (ber-icon, `->collapsed()` secara default)
  - Hapus `$navigationIcon` pada seluruh Resource (`GroupResource`, `PositionResource`, `ParticipantResource`, `MeetingTypeResource`, `MeetingResource`, `UserResource`) menjadi `null` sehingga hanya grup navigasi yang memiliki icon.
  - Pindahkan `UserResource` dari grup `Data Master` ke grup `Pengaturan`.
- [x] **`GroupResource`, `PositionResource`, `UserResource` — Modal Popup, `View` Infolist, & `Section`**:
  - Seragamkan `Create` & `Edit` pada `GroupResource`, `PositionResource`, dan `UserResource` menjadi **modal popup** langsung dari halaman daftar (tanpa halaman `/create` & `/edit` terpisah; modal tetap ringkas tanpa `Section`).
  - Sediakan halaman `ViewGroup`, `ViewPosition`, dan `ViewUser` berbasis **Infolist** dengan `Section` penegas berbahasa Indonesia yang singkat dan konsisten (misal *Informasi Utama*, *Status & Lingkup*).
  - Khusus `UserResource`: modal `Edit` hanya mengubah profil, grup, peran, dan status aktif (tanpa password); sediakan aksi modal terpisah **"Ubah Password"** (wajib password lama bila mengubah akun sendiri; reset langsung bila admin mengubah akun lain).
  - Rapikan form & infolist penuh (`ParticipantForm`, `MeetingForm`, `ViewMeeting`) memakai `Section` yang ringkas (misal *Informasi Utama*, *Agenda*, *Notulensi*).
  - [x] Pastikan seluruh `Section` pada `ParticipantForm`, `MeetingForm`, `ViewMeeting`, `ViewGroup`, `ViewPosition`, dan `ViewUser` menggunakan `->columnSpanFull()` agar memenuhi lebar layar.
  - [x] Bungkus `recordActions` tabel (`GroupsTable`, `PositionsTable`, `UsersTable`) ke dalam `ActionGroup`.
  - [x] Tambahkan `->inline(false)` pada `Toggle::make('is_active')` di form modal agar sejajar rapi dengan input lain.
  - [x] Pada `MeetingForm`, buat `Section::make('Notulensi')` `->collapsible()->collapsed(...)` saat `create`/kosong, dan tambahkan aksi modal popup **"Isi / Ubah Notulensi"** di `ViewMeeting`.
- [x] **Halaman Login Demo** ([Login.php](../../app/Filament/Pages/Auth/Login.php), [AdminPanelProvider.php](../../app/Providers/Filament/AdminPanelProvider.php)):
  - Tambahkan tombol **"Isi Akun Demo (Admin)"** & **"Isi Akun Demo (Scanner)"** yang hanya tampil saat `DEMO_MODE=true` (`config('app.demo_mode')`).
- [x] **`GroupResource` & `GroupsTable`** ([GroupResource.php](../../app/Filament/Resources/Groups/GroupResource.php), [GroupsTable.php](../../app/Filament/Resources/Groups/Tables/GroupsTable.php)):
  - Batasi `GroupResource::getEloquentQuery()` ke `whereIn('id', $user->accessibleGroupIds())` (jika kosong -> `whereRaw('1 = 0')`), tanpa filter `where('level', GroupLevel::Daerah)` agar grup sendiri dan children (`desa` & `kelompok`) terlihat.
  - Tambahkan kolom `Tingkat` (`level` badge), `Induk` (`parent.name`), dan filter `Tingkat` (`SelectFilter::make('level')`).
- [x] **`PositionResource` & `PositionForm`** ([PositionResource.php](../../app/Filament/Resources/Positions/PositionResource.php), [PositionForm.php](../../app/Filament/Resources/Positions/Schemas/PositionForm.php)):
  - Tambahkan field `group_id` (Select grup aktif dalam `GroupScope`, default grup user yang login) dan kolom `Grup` di [PositionsTable.php](../../app/Filament/Resources/Positions/Tables/PositionsTable.php).
  - Pada tombol tambah cepat (`+`) dapukan di [ParticipantForm.php](../../app/Filament/Resources/Participants/Schemas/ParticipantForm.php), isi `group_id` otomatis dari `group_id` peserta (atau grup user yang login).
  - [x] Sembunyikan tombol tambah cepat (`+`) dapukan pada `ParticipantForm` jika user bukan `admin` level `daerah`.
- [x] **`UserResource`** ([UserResource.php](../../app/Filament/Resources/Users/UserResource.php)) — **Opsi A**:
  - Terapkan filter pada `getEloquentQuery()`: tampilkan hanya akun sendiri (`id = $user->getKey()`), akun `scanner` di grup yang sama, atau akun di grup children (`descendantIds` di luar `group_id` user). Sesama `admin` se-level tidak tampil.

---

## 5. Pengujian Otomatis & Verifikasi

- [x] Perbarui/tambahkan test pada [MasterDataResourcesTest.php](../../tests/Feature/MasterDataResourcesTest.php) dan [InitialDataSeederTest.php](../../tests/Feature/InitialDataSeederTest.php):
  - `GroupResource` hanya menampilkan grup sendiri + children, tidak menampilkan `daerah` lain.
  - `Position` terisolasi oleh `GroupScope` antar-daerah.
  - `UserResource` (Opsi A): `admin` melihat dirinya sendiri + `scanner` se-level + user children, tidak melihat `admin` se-level lain.
- [x] Jalankan `vendor/bin/pint --test` dan `php artisan test --compact` (seluruh test lulus).
- [x] Push ke `origin/main` (tanpa menjalankan `php artisan migrate` di lokal; `migrate:fresh --seed` dijalankan di server).

---

## 6. Definisi Selesai (DoD) REV-1

1. Tidak ada lagi kebocoran tampilan `daerah` lain di `Grup`, `Dapukan`, maupun `Pengguna` se-level.
2. Sidebar Filament rapi sesuai urutan `Data Master` (collapsed) -> `Musyawarah` (terbuka) -> `Pengaturan` (collapsed), hanya grup yang ber-icon.
3. Seluruh test PHPUnit dan Pint lulus, serta siap `git pull` + `php artisan migrate:fresh --seed` di hosting.

---

## 7. Penyeragaman `uid` (ULID) di URL Resource

- [x] **Migration `uid` (`char(26)`, unique):**
  - Tambahkan kolom `uid` langsung pada file create migration `groups`, `positions`, `participants`, dan `meeting_types`.
  - Buat migration baru terpisah `add_uid_to_users_table` untuk tabel `users` (tidak mengubah file create migration `users`).
- [x] **Model & Route Key (`HasUid`):**
  - Buat trait `HasUid` (mengisi `Str::ulid()` pada event `creating` jika kosong + `getRouteKeyName(): string { return 'uid'; }`).
  - Pasang `HasUid` pada model `Group`, `Position`, `Participant`, `MeetingType`, dan `User` (selaras dengan `Meeting`).
- [x] **Verifikasi:**
  - Pastikan seluruh route Filament (`list`, `create`, `edit`, `view`, `manage_participants`) berjalan dengan `uid` dan seluruh test PHPUnit + Pint lulus.

---

## 8. Konsistensi UI/UX, Satu Pintu Login, & Tabel

- [x] **ActionGroup Tabel Filament:**
  - Bungkus `->recordActions([...])` dengan `ActionGroup::make([...])` pada `MeetingsTable`, `MeetingTypesTable`, `ParticipantsTable`, dan `MeetingParticipantsRelationManager`.
- [x] **Satu Pintu Login Filament & Tema:**
  - Arahkan `/` dan `/login` ke `filament.admin.auth.login` (`/admin/login`), sesuaikan `Login::authenticate()` & `LoginResponse` agar `admin` ke `/admin` dan `scanner` ke `/scan`.
  - Gunakan `Color::Emerald` sebagai `primary` dan pasang `favicon(asset('favicon.ico'))` di `AdminPanelProvider`.
- [x] **Badge Enum, Tab Filter, & Default Sort (`Groups` & `Positions`):**
  - Tambahkan `HasColor` pada `GroupLevel` (`Daerah`: `primary`, `Desa`: `info`, `Kelompok`: `gray`).
  - Tambahkan `getTabs()` dengan badge jumlah data (`Semua`, `Daerah`, `Desa`, `Kelompok`) pada `ListGroups` dan `ListPositions`, serta `defaultSort` terstruktur.

---

## 9. Rencana Penyesuaian Lanjutan (Participants, `sort_order` Dapukan, & Delete Guard)

- [x] **Participants (`ListParticipants` & `ParticipantsTable`):**
  - Tambahkan `getTabs()` (`Semua`, `Daerah`, `Desa`, `Kelompok`, `Dihapus`) dengan badge jumlah data, `defaultSort('name')`, dan hapus `TrashedFilter`.
- [x] **Kolom `sort_order` pada Dapukan (`Positions`):**
  - Tambah `unsignedSmallInteger('sort_order')->default(1)` di create migration `positions`, auto-fill per `group_id` + `level` di `Position` & `PositionForm`, serta tampilkan & urutkan di `PositionsTable`.
- [x] **Notifikasi Jelas Saat Hapus Data Bereferensi (Non-SoftDeletes):**
  - Tangani `QueryException` (`23000`) / cek relasi pada `DeleteAction` agar menampilkan notifikasi error yang jelas alih-alih error SQL 500.

---

## 10. Penamaan Menu, Tab View Detail, & Header Action Kontekstual

- [x] **Penamaan Grup Menu & Resource:**
  - Ubah grup navigasi `'Musyawarah'` → `'Pertemuan'` di `AdminPanelProvider`.
  - `MeetingTypeResource`: label `'Jenis Musyawarah'` (slug tetap `meeting-types`).
  - `MeetingResource`: label `'Musyawarah'` (slug tetap `meetings`).
- [x] **Tab View `Jenis Musyawarah` (`ViewMeetingType`):**
  - Buat `ViewMeetingType` + `ParticipantsRelationManager` dengan key `'participants'` (`?relation=participants`).
  - Tab `Informasi Umum`: header action hanya `EditAction` (`Ubah`).
  - Tab `Peserta Musyawarah`: header action hanya `Pilih Peserta` (link ke `ManageMeetingTypeParticipants`).
- [x] **Tab View `Musyawarah` (`ViewMeeting`):**
  - Gabungkan Infolist + RelationManager (`'participants'`, `'logs'` → `?relation=participants`, `?relation=logs`).
  - Tab `Informasi Umum`: header action `Ubah` + `ActionGroup` (`Isi / Ubah Notulensi`, `Publikasikan`, `Tutup pertemuan`, `Duplikat`, `Buka Scanner`, `Live Monitor`).
  - Tab `Kehadiran Peserta` & Tab `Log`: header action bersih.

---

## 11. Penyempurnaan Tab View Master Data & Header Action

- [x] **Grup (`ViewGroup`):** Gabungkan menjadi Tab `Informasi Umum` (tambah `Jumlah Peserta`) + Tab `Peserta` (`?relation=participants`).
- [x] **Dapukan (`ViewPosition`):** Gabungkan menjadi Tab `Informasi Umum` (tambah `Jumlah Peserta` & `Urutan`) + Tab `Peserta` (`?relation=participants`).
- [x] **Peserta (`ViewParticipant`):** Jadikan `Unduh QR` sebagai `iconButton` dengan tooltip `'Unduh QR Code'` di sebelah kiri tombol `Ubah`.
- [x] **Jenis Musyawarah (`ViewMeetingType`):** Tambahkan Tab ke-3 `Musyawarah` (`?relation=meetings`) untuk daftar pertemuan terkait.
