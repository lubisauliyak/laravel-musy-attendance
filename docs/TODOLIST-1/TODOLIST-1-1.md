# TODOLIST 1.1 — Fondasi (Phase 1: MVP Daerah)

Tahap 1 dari 10 tahap pengerjaan Phase 1.  
Acuan: [PRD.md](../PRD.md) (bagian 5, 6, 7, 8, 9.1–9.2), [ERD.md](../ERD.md), dan [NEXT.md](../NEXT.md) (bagian 1).

**Target hasil tahap ini:** Proyek Laravel siap pakai, seluruh skema 11 tabel Phase 1 termigrasi, enum/model/relasi lengkap, `GroupScope` teruji pada skema 3 level, panel Filament (`/admin`) terpasang, aset lokal via Vite + Tailwind v4 berjalan, serta autentikasi dan pengalihan berbasis peran (`admin` ke `/admin`, `scanner` ke `/scan`) berfungsi.

---

## 1. Persiapan Lingkungan & Konfigurasi Dasar

- [x] **Verifikasi runtime & ekstensi PHP** (`php -v`, `composer -V`, `node -v`, `npm -v`):
  - Pastikan PHP memenuhi syarat [composer.json](../../composer.json) (`^8.3`) dan ekstensi `pdo_mysql`, `mbstring`, `openssl`, `gd` (atau `imagick`), serta `zip` aktif.
- [x] **Pasang Laravel Boost** sesuai [AGENTS.md](../../AGENTS.md):
  - Jalankan `composer require laravel/boost --dev` dan `php artisan boost:install`, lalu tinjau ulang `AGENTS.md` yang diperbarui.
- [x] **Verifikasi kompatibilitas & pasang Filament**:
  - Repo saat ini memakai Laravel `^13.17`. Cek versi Filament stabil yang kompatibel dengan Laravel 13 sebelum `composer require filament/filament`.
  - Jalankan `php artisan filament:install --panels` untuk membentuk panel default pada path `/admin`.
- [x] **Konfigurasi `.env` & `.env.example`**:
  - `APP_NAME=Musy`
  - `APP_LOCALE=id`, `APP_FALLBACK_LOCALE=id`
  - `QUEUE_CONNECTION=sync` (NFR-05: ramah shared hosting)
  - Database MySQL dengan charset `utf8mb4` dan collation `utf8mb4_unicode_ci` (`ERD.md` bagian 8).
  - Zona waktu: simpan `UTC` di `config/app.php` (`timezone => 'UTC'`), siapkan helper/konfigurasi tampilan `Asia/Jakarta` (`WIB`).
- [x] **Konfigurasi Vite + Tailwind v4 lokal**:
  - Pastikan seluruh aset (Tailwind CSS v4, Filament assets, dan nantinya JS layar `/scan`) dibundel lokal via `npm run build` tanpa ketergantungan CDN.

---

## 2. PHP Backed Enum

Buat enum di `app/Enums/` sesuai [ERD.md](../ERD.md#L217-L246) (seluruh kolom terkait di MySQL bertipe `varchar(30)` atau `varchar(60)`):

- [x] `GroupLevel`: `daerah`, `desa`, `kelompok` (plus label Bahasa Indonesia jika dibutuhkan UI).
- [x] `UserRole`: `admin`, `scanner` (siapkan enum yang rapi tanpa mengaktifkan `viewer`/`notulis` di UI P1).
- [x] `MeetingStatus`: `draft`, `published`, `closed`.
- [x] `AttendanceStatus`: `hadir`, `izin` (`tidak_hadir` **tidak** disimpan di DB).
- [x] `AttendanceSource`: `qr`, `manual`.
- [x] `AuditAction`: `meeting.published`, `meeting.closed`, `attendance.created`, `attendance.changed`, `attendance.unchanged`, `attendance.rejected`, `attendance.corrected`.

---

## 3. Migration Seluruh Tabel Phase 1 (11 Tabel)

Buat/sesuaikan migration sesuai urutan ketergantungan kunci asing di [ERD.md bagian 7](../ERD.md#L372-L386) dan index/constraint di [ERD.md bagian 5](../ERD.md#L250-L284). **Jangan** membuat tabel P2 (`meeting_attachments`, `scanner_sessions`).

- [x] **1. `groups`**
  - Kolom: `id`, `parent_id` (FK self `groups.id` nullable, `restrict`), `level` (`varchar(30)`), `name` (`varchar(150)`), `is_active` (default `true`), `timestamps`.
  - Index: `parent_id`, `level`.
- [x] **2. `positions`**
  - Kolom: `id`, `name` (`varchar(100)`), `level` (`varchar(30)`), `is_active` (default `true`), `timestamps`.
  - Index: `level`.
- [x] **3. `users`** (perbarui migration bawaan `0001_01_01_000000_create_users_table.php` atau migration tambahan yang konsisten):
  - Pastikan ada: `group_id` (FK `groups.id`, `restrict`), `name` (`varchar(150)`), `email` (`varchar(190)` unique), `password`, `role` (`varchar(30)`), `is_active` (default `true`), `remember_token`, `timestamps`.
  - Index: `group_id`.
- [x] **4. `participants`**
  - Kolom: `id`, `group_id` (FK `groups.id`, `restrict`), `position_id` (FK `positions.id`, `restrict`), `member_code` (`varchar(8)` unique), `name` (`varchar(150)`), `is_active` (default `true`), `softDeletes`, `timestamps`.
  - Index: `group_id`, `position_id`, `name`.
- [x] **5. `meeting_types`**
  - Kolom: `id`, `group_id` (FK `groups.id`, `restrict`), `name` (`varchar(150)`), `default_title` (`varchar(200)` nullable), `is_active` (default `true`), `timestamps`.
- [x] **6. `meeting_type_participant`** (pivot murni tanpa `id` dan tanpa `timestamps`)
  - Kolom: `meeting_type_id` (FK `meeting_types.id`, `cascade`), `participant_id` (FK `participants.id`, `restrict`).
  - Index: unique `(meeting_type_id, participant_id)`, index `participant_id`.
- [x] **7. `meetings`**
  - Kolom: `id`, `uid` (`char(26)` unique), `group_id` (FK `groups.id`, `restrict`), `meeting_type_id` (FK `meeting_types.id` nullable, `nullOnDelete`), `title` (`varchar(200)`), `location` (`varchar(200)` nullable), `starts_at` (`dateTime`), `ends_at` (`dateTime` nullable), `status` (`varchar(30)`), `minutes` (`text` nullable), `published_at` (`dateTime` nullable), `closed_at` (`dateTime` nullable), `created_by` (FK `users.id`, `restrict`), `softDeletes`, `timestamps`.
  - Index: `group_id`, `status`, `starts_at`.
- [x] **8. `meeting_agendas`**
  - Kolom: `id`, `meeting_id` (FK `meetings.id`, `cascade`), `sort_order` (`smallInteger`), `title` (`varchar(200)`), `description` (`text` nullable), `timestamps`.
  - Index: `(meeting_id, sort_order)`.
- [x] **9. `meeting_participants`** (snapshot, tanpa `SoftDeletes`)
  - Kolom: `id`, `meeting_id` (FK `meetings.id`, `cascade`), `participant_id` (FK `participants.id`, `restrict`), `group_id` (`unsignedBigInteger`), `level` (`varchar(30)`), `member_code` (`varchar(8)`), `name` (`varchar(150)`), `position_name` (`varchar(100)`), `group_name` (`varchar(150)`), `timestamps`.
  - Index: unique `(meeting_id, participant_id)`, index `(meeting_id, member_code)`, `(meeting_id, name)`, `(meeting_id, group_id, position_name)`.
- [x] **10. `attendances`** (tanpa `SoftDeletes`)
  - Kolom: `id`, `meeting_id` (FK `meetings.id`, `cascade`), `meeting_participant_id` (FK `meeting_participants.id`, `restrict`, unique), `status` (`varchar(30)`), `source` (`varchar(30)`), `client_uuid` (`char(36)` unique), `scanned_at` (`dateTime` nullable), `represented_by` (`varchar(255)` nullable), `recorded_by` (FK `users.id`, `restrict`), `timestamps`.
  - Index: `meeting_id`.
- [x] **11. `audit_logs`**
  - Kolom: `id`, `user_id` (FK `users.id` nullable, `nullOnDelete`), `meeting_id` (FK `meetings.id` nullable, `nullOnDelete`), `action` (`varchar(60)`), `subject_type` (`varchar(100)` nullable), `subject_id` (`unsignedBigInteger` nullable), `reason` (`varchar(255)` nullable), `meta` (`json` nullable), `timestamps`.
  - Index: `(meeting_id, created_at)`, `action`.
- [ ] **Verifikasi migration**: jalankan `php artisan migrate:fresh` dan pastikan tidak ada error FK/index.

---

## 4. Model, Relasi, Casts, dan Aturan Integritas Model

Buat model di `app/Models/` untuk seluruh 10 entitas di atas:

- [x] **`Group`**
  - Cast `level` -> `GroupLevel`, `is_active` -> `boolean`.
  - Relasi `parent()`, `children()`, `participants()`, `users()`, `meetingTypes()`, `meetings()`.
  - Method penelusuran turunan grup (misal `descendantIdsIncludingSelf(): array`) untuk dipakai `GroupScope`.
- [x] **`Position`**
  - Cast `level` -> `GroupLevel`, `is_active` -> `boolean`.
  - Relasi `participants()`.
- [x] **`User`**
  - Implementasikan `Filament\Models\Contracts\FilamentUser` (`canAccessPanel()` hanya mengizinkan `role === UserRole::Admin` dan `is_active === true`).
  - Cast `role` -> `UserRole`, `is_active` -> `boolean`, `password` -> `hashed`.
  - Relasi `group()`. Helper `isAdmin(): bool`, `isScanner(): bool`.
- [x] **`Participant`**
  - Gunakan `SoftDeletes`. Cast `is_active` -> `boolean`.
  - Relasi `group()`, `position()`, `meetingTypes()`, `meetingParticipants()`.
  - Generator `member_code` saat `creating`: `substr((string) Str::ulid(), -8)` dengan pengecekan/retry jika terjadi bentrok keunikan.
  - Guard `updating`: tolak atau cegah perubahan `member_code` setelah dibuat (`ERD.md` bagian 6.5).
- [x] **`MeetingType`**
  - Cast `is_active` -> `boolean`.
  - Relasi `group()`, `participants()` (`belongsToMany` melalui `meeting_type_participant`), `meetings()`.
- [x] **`Meeting`**
  - Gunakan `SoftDeletes`. Primary key tetap `bigint`, isi kolom `uid` dengan `Str::ulid()` otomatis saat `creating`.
  - Gunakan `getRouteKeyName()` atau route binding `{meeting:uid}`.
  - Cast `status` -> `MeetingStatus`, `starts_at`/`ends_at`/`published_at`/`closed_at` -> `datetime`.
  - Relasi `group()`, `meetingType()`, `creator()` (`created_by`), `agendas()`, `meetingParticipants()`, `attendances()`, `auditLogs()`.
- [x] **`MeetingAgenda`**
  - Relasi `meeting()`.
- [x] **`MeetingParticipant`**
  - Cast `level` -> `GroupLevel`.
  - Relasi `meeting()`, `participant()`, `attendance()` (`hasOne`).
- [x] **`Attendance`**
  - Cast `status` -> `AttendanceStatus`, `source` -> `AttendanceSource`, `scanned_at` -> `datetime`.
  - Relasi `meeting()`, `meetingParticipant()`, `recorder()` (`recorded_by`).
- [x] **`AuditLog`**
  - Cast `action` -> `AuditAction`, `meta` -> `array`.
  - Relasi `user()`, `meeting()`.

---

## 5. `GroupScope` Terpusat & Policy Dasar

Sesuai prinsip arsitektur ([PRD.md 5.2](../PRD.md#L299)) dan daftar pantau ([NEXT.md bagian 6](../NEXT.md#L231)):

- [x] **Buat `App\Models\Scopes\GroupScope`**
  - Membatasi query model ber-`group_id` hanya ke `group_id` milik user yang sedang login beserta seluruh grup turunannya (`daerah` > `desa` > `kelompok`).
  - Saat tidak ada user login (misal CLI/seeder/job tanpa konteks user), jangan memblokir query secara tidak sengaja, atau sediakan method eksplisit `forUser(User $user)`.
  - Pastikan pemanggilan `Auth::user()` di dalam scope tidak memicu infinite loop saat query `users`.
- [x] **Pasang `GroupScope`** pada model yang berada di lingkup grup: `Participant`, `MeetingType`, `Meeting` (dan `User` bila dikelola per lingkup grup, dengan perhatian agar proses login tidak terhambat).
- [x] **Buat Policy Dasar** di `app/Policies/`:
  - Pastikan `admin` hanya mengelola data dalam lingkup grupnya dan turunannya, serta `scanner` tidak memiliki akses mutasi data admin.
  - `MeetingPolicy::delete`: hanya mengizinkan penghapusan jika `meeting->status === MeetingStatus::Draft` dan berada dalam lingkup grup user.
- [x] **Buat `App\Services\AuditLogger` dasar**
  - Method ringkas untuk menulis `audit_logs` dengan `user_id`, `meeting_id`, `action`, `subject_type`, `subject_id`, `reason`, dan `meta`.

---

## 6. Autentikasi, Panel Filament, dan Routing Fondasi

Sesuai [PRD.md 5.4](../PRD.md#L319-L334) dan NFR-07:

- [x] **Konfigurasi Rate Limiting berbasis `user_id`** di `AppServiceProvider`:
  - Definisikan named rate limiter (misal untuk endpoint `/api/*` dan presensi nanti) menggunakan `$request->user()?->id ?: $request->ip()`, bukan IP semata.
- [x] **Route & Autentikasi Bahasa Indonesia**:
  - `GET /` -> redirect ke `/login`.
  - `GET /login` & `POST /login` -> form login sederhana (teks Bahasa Indonesia, tanpa registrasi publik).
  - Validasi login menolak user dengan `is_active === false` dengan pesan yang jelas.
  - Pengalihan pasca-login:
    - `admin` -> `/admin`
    - `scanner` -> `/scan`
  - `POST /logout` mengakhiri sesi dan mengarahkan ke `/login`.
- [x] **Konfigurasi Panel Filament (`/admin`)**:
  - Bahasa antarmuka/locale Bahasa Indonesia, judul aplikasi `Musy`, tanpa halaman registrasi publik.
  - Gunakan custom login atau arahkan alur login terpusat ke `/login` agar konsisten untuk `admin` dan `scanner`.
  - Buat middleware/guard agar `scanner` yang mengakses `/admin` langsung ditolak (403) atau diarahkan ke `/scan`.
- [x] **Halaman Placeholder `/scan` & Endpoint `/api/ping` awal**:
  - Route `GET /scan` dilindungi `auth` + cek `is_active` + role (`scanner` atau `admin`), menampilkan halaman Blade minimal "Pilih Pertemuan" (akan diisi penuh pada Tahap 6).
  - Route `GET /api/ping` dilindungi `auth` + `throttle` berbasis `user_id`, mengembalikan JSON ringan `{"ok": true}`.

---

## 7. Seeder & Factory untuk Pengembangan Awal

- [x] **Buat Factory** untuk `Group`, `Position`, `User`, `Participant`, `MeetingType`, `Meeting` agar pengujian otomatis mudah ditulis.
- [x] **Buat `DatabaseSeeder` dev minimal** (hanya untuk lokal/uji fondasi, terpisah dari seeder `.json` produksi di Tahap 2):
  - 1 grup `daerah`, minimal 1 `desa` dan 1 `kelompok` di bawahnya (untuk menguji `GroupScope` 3 level sejak awal).
  - 1 akun `admin` dan 1 akun `scanner` pada level `daerah`.

---

## 8. Pengujian Otomatis & Pemeriksaan Kualitas

Sesuai [PRD.md 9.2](../PRD.md#L610-L615) dan [NEXT.md bagian 6](../NEXT.md#L231):

- [x] **Feature Test — Autentikasi & Role**:
  - `GET /` redirect ke `/login`.
  - Login `admin` diarahkan ke `/admin` dan dapat mengakses panel Filament.
  - Login `scanner` diarahkan ke `/scan` dan ditolak saat mengakses `/admin`.
  - User dengan `is_active = false` gagal login / ditolak aksesnya.
  - `GET /api/ping` membutuhkan login dan mengembalikan status `200`.
- [x] **Feature/Unit Test — `GroupScope` (3 Level)**:
  - User `daerah` melihat data grup daerah, desa, dan kelompok turunannya.
  - User `desa` hanya melihat data desanya dan kelompok di bawahnya, tidak melihat desa/daerah lain.
  - User `kelompok` hanya melihat data kelompoknya sendiri.
- [x] **Unit/Feature Test — Invarians Model & Policy**:
  - `Participant` otomatis menghasilkan `member_code` 8 karakter yang unik dan tidak berubah saat model di-update.
  - `Meeting` otomatis mengisi `uid` ULID 26 karakter saat dibuat.
  - `MeetingPolicy` mengizinkan delete hanya saat status `draft`, dan menolak saat `published` atau `closed`.
- [x] **Kualitas Kode & Build**:
  - Jalankan `vendor/bin/pint --test` (perbaiki formatting jika ada).
  - Jalankan `php artisan test` dan pastikan seluruh test lulus.
  - Jalankan `npm run build` dan pastikan build Vite + Tailwind v4 sukses tanpa error.

---

## 9. Definisi Selesai (DoD) Tahap 1

Tahap 1 dinyatakan selesai jika seluruh poin berikut terpenuhi:
1. Seluruh 11 tabel Phase 1 termigrasi bersih di MySQL/SQLite uji tanpa tabel P2.
2. `admin` dapat login lewat `/login` dan masuk ke `/admin`; `scanner` masuk ke `/scan` dan tidak bisa masuk ke `/admin`.
3. `GroupScope` teruji otomatis pada hierarki 3 level (`daerah` > `desa` > `kelompok`).
4. Seluruh test (`php artisan test`), `vendor/bin/pint --test`, dan `npm run build` lulus.
5. Belum ada fitur Tahap 2–10 atau fitur P2+ yang dikerjakan di luar cakupan fondasi.
