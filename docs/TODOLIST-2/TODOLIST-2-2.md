# TODOLIST-2-2 — Phase 2 Tahap B: Lampiran Notulensi, Kalender Bulanan, & Cek Bentrok Jadwal

Dokumen eksekusi untuk **Sub-Milestone P2-B** sesuai [PRD-v2.md](../PRD-v2.md) (mengikuti baseline arsitektur P1 + REV-1).

---

## 0. Prasyarat & Keputusan Teknis

- [x] **Disk Privat & Kompresi Gambar (`2.4`):**
  - Pastikan disk `private` (`storage/app/private`) aktif dan dapat ditulis di server shared hosting.
  - Pastikan ekstensi PHP `gd` atau `imagick` tersedia di server untuk kompresi gambar otomatis di sisi server (tanpa binary eksternal).
- [x] **Pendekatan Kalender (`2.5`):**
  - Menggunakan halaman Blade native (Tailwind + Alpine, tanpa dependency kalender eksternal) di route `/calendar/{group:uid}`, disertai pintasan menu di panel Filament.

---

## 1. Lampiran Notulensi Privat (`2.4`)

- [x] **Migration & Model `MeetingAttachment`:**
  - Buat migration `create_meeting_attachments_table` sesuai delta ERD pada [PRD-v2.md](../PRD-v2.md#L120-L134) (`id`, `uid` `char(26)` unique, `meeting_id`, `uploaded_by`, `disk`, `path`, `original_name`, `mime_type`, `size_bytes`, `timestamps`).
  - Buat model `MeetingAttachment` dengan trait `HasUid` (`getRouteKeyName()` = `uid`), relasi `meeting(): BelongsTo`, dan `uploader(): BelongsTo`.
  - Tambahkan relasi `attachments(): HasMany` pada model [Meeting.php](../../app/Models/Meeting.php).
- [x] **Service Upload & Kompresi (`app/Services/MeetingAttachmentService.php`):**
  - Validasi batas **maksimal 3 MB per file**, **5–10 file per pertemuan**, dan tipe MIME yang diizinkan (`jpg`, `jpeg`, `png`, `webp`, `pdf`, `doc`, `docx`, `xls`, `xlsx`).
  - Kompresi otomatis gambar (`jpg`/`png`/`webp`) sebelum disimpan ke disk privat.
  - Catat setiap unggah dan hapus lampiran ke `audit_logs` (`AuditAction::AttachmentUploaded`, `AuditAction::AttachmentDeleted` dengan `HasColor`).
- [x] **Route Unduh Terproteksi:**
  - Tambahkan route `GET /attachments/{attachment:uid}` di [web.php](../../routes/web.php) (middleware `auth`, `EnsureUserIsActive`).
  - Periksa hak akses & `GroupScope` (`$user->isSuperadmin()` atau `meeting->group_id` termasuk `$user->accessibleGroupIds()`); kembalikan `403`/`404` jika tidak berhak.
- [x] **UI Filament pada `ViewMeeting`:**
  - Tambahkan section `Lampiran Notulensi` di bawah section `Notulensi` pada [ViewMeeting.php](../../app/Filament/Resources/Meetings/Pages/ViewMeeting.php) dengan aksi `Unggah Lampiran`, `Unduh` (mengarah ke `/attachments/{attachment:uid}`), dan `Hapus` (dengan konfirmasi).

---

## 2. Kalender Pertemuan Bulanan & Pengaturan Preview Grup (`2.5`)

- [x] **Migration & Model `Group`:**
  - Tambahkan kolom `is_calendar_public` (`boolean`, default `true`) dan `calendar_preview_password` (`varchar(255)`, nullable) pada tabel `groups`.
  - Pastikan `calendar_preview_password` di-cast/disimpan sebagai hash (`Hash::make`) dan tersembunyi (`$hidden`) pada serialisasi model `Group`.
- [x] **Tab `Pengaturan Grup` pada `ViewGroup`:**
  - Tambahkan tab paling akhir **`Pengaturan Grup`** pada [ViewGroup.php](../../app/Filament/Resources/Groups/Pages/ViewGroup.php) (sejajar setelah `Informasi Umum` dan `Peserta`) berisi 1 section:
    - Toggle on/off `Aktifkan Preview Kalender Publik` (`is_calendar_public`).
    - Pengaturan `Password Preview Lengkap` (status terpasang/belum, aksi atur/ubah password ter-hash, hapus password) untuk membuka notulensi & lampiran tanpa login admin.
    - Tombol salin **Link Dasar** (`/calendar/{group:uid}`) dan **Link Lengkap** (`/calendar/{group:uid}?k=...` dengan token HMAC).
- [x] **Halaman Kalender Native (`/calendar/{group:uid}`):**
  - Buat controller & view Blade native (Tailwind + Alpine: *month grid* di desktop + *agenda list* di mobile) dengan proteksi `X-Robots-Tag: noindex, nofollow`, `Referrer-Policy: no-referrer`, dan `throttle`.
  - **Mode Login (`auth` + berhak dalam `GroupScope`):** tampilkan `Draft`, `Published`, `Closed` untuk grup sendiri & turunannya, serta hanya `Published` milik grup induk (`parent`). Klik pertemuan milik grup dalam `GroupScope` mengarahkan ke `ViewMeeting` (`/admin/meetings/{uid}`).
  - **Mode Preview Tanpa Login (jika `is_calendar_public` aktif):** tampilkan jadwal dasar (`Published` & `Closed` grup + turunan, serta `Published` induk). Pengunjung dapat membuka akses lengkap (melihat **notulensi** dan **mengunduh lampiran** grup + turunan, bukan induk) lewat parameter `?k=` yang valid atau popup password (opsional, dapat ditutup). Jika `?k=` tidak cocok atau belum terbuka, tetap tampilkan Basic Preview dengan *placeholder* blur (tanpa mengirim data asli ke DOM).
  - Tambahkan menu pintasan `Kalender Pertemuan` di grup navigasi `Pertemuan` yang mengarahkan ke `/calendar/{group:uid}` milik grup user (atau pemilih grup untuk `Superadmin`).

---

## 3. Cek Bentrok Jadwal (`2.6`)

- [x] **Logika Deteksi Bentrok (`MeetingService` / `MeetingForm`):**
  - Tambahkan method pengecekan irisan rentang waktu (`starts_at`–`ends_at`) dengan pertemuan lain pada `group_id` yang sama (mengecualikan `id` pertemuan yang sedang diedit).
- [x] **Peringatan Non-Blocking di Form:**
  - Saat admin mengisi/mengubah jadwal pada `MeetingForm`, tampilkan **peringatan (warning banner / notification)** jika ada pertemuan lain yang beririsan waktunya (menyebutkan judul & jam pertemuan yang bentrok).
  - Peringatan bersifat informatif dan **tetap mengizinkan admin menyimpan** pertemuan.

---

## 4. Pengujian Otomatis & Verifikasi

- [ ] **Feature Tests:**
  - [x] `MeetingAttachmentTest`: upload file valid, tolak file > 3 MB / MIME terlarang, unduh via `/attachments/{uid}` sesuai `GroupScope` (tolak lintas daerah), dan tercatat di `audit_logs`.
  - [x] `MeetingScheduleConflictTest`: deteksi irisan jadwal di grup yang sama, tidak terpicu untuk grup lain, dan admin tetap bisa menyimpan meski ada warning.
  - [x] `MeetingCalendarTest`: uji mode auth (lihat `Draft` sendiri/children & hanya `Published` parent + link `ViewMeeting`), uji preview publik (toggle on/off, tanpa password hanya jadwal dasar tanpa notulensi/lampiran, dengan password bisa lihat notulensi & unduh lampiran grup sendiri/children, tidak membuka induk).
- [x] **Kualitas Kode & Suite Lengkap:**
  - Jalankan `vendor/bin/pint --dirty --format agent`.
  - Jalankan `php artisan test --compact` dan pastikan 100% lulus.

---

## 5. Definisi Selesai (DoD) TODOLIST-2-2

1. Lampiran notulensi tersimpan aman di disk privat, gambar terkompresi, dan hanya dapat diunduh melalui `/attachments/{attachment:uid}` oleh pengguna berhak dalam `GroupScope`.
2. Kalender bulanan menampilkan pertemuan dengan warna status yang jelas dan mengarah ke `ViewMeeting` (`uid`).
3. Admin mendapat peringatan yang jelas saat membuat/mengubah jadwal yang beririsan, tanpa menghalangi penyimpanan jika memang disengaja.
