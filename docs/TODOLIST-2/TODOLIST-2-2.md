# TODOLIST-2-2 — Phase 2 Tahap B: Lampiran Notulensi, Kalender Bulanan, & Cek Bentrok Jadwal

Dokumen eksekusi untuk **Sub-Milestone P2-B** sesuai [PRD-v2.md](../PRD-v2.md) (mengikuti baseline arsitektur P1 + REV-1).

---

## 0. Prasyarat & Keputusan Teknis

- [ ] **Disk Privat & Kompresi Gambar (`2.4`):**
  - Pastikan disk `private` (`storage/app/private`) aktif dan dapat ditulis di server shared hosting.
  - Pastikan ekstensi PHP `gd` atau `imagick` tersedia di server untuk kompresi gambar otomatis di sisi server (tanpa binary eksternal).
- [ ] **Paket Kalender (`2.5`):**
  - Tentukan apakah menggunakan komponen kalender Filament/Livewire (mis. `saade/filament-fullcalendar`) atau komponen kalender Blade/Alpine ringan tanpa dependency tambahan. *(Konfirmasi sebelum mengubah `composer.json`.)*

---

## 1. Lampiran Notulensi Privat (`2.4`)

- [ ] **Migration & Model `MeetingAttachment`:**
  - Buat migration `create_meeting_attachments_table` sesuai delta ERD pada [PRD-v2.md](../PRD-v2.md#L120-L134) (`id`, `uid` `char(26)` unique, `meeting_id`, `uploaded_by`, `disk`, `path`, `original_name`, `mime_type`, `size_bytes`, `timestamps`).
  - Buat model `MeetingAttachment` dengan trait `HasUid` (`getRouteKeyName()` = `uid`), relasi `meeting(): BelongsTo`, dan `uploader(): BelongsTo`.
  - Tambahkan relasi `attachments(): HasMany` pada model [Meeting.php](../../app/Models/Meeting.php).
- [ ] **Service Upload & Kompresi (`app/Services/MeetingAttachmentService.php`):**
  - Validasi batas **maksimal 3 MB per file**, **5–10 file per pertemuan**, dan tipe MIME yang diizinkan (`jpg`, `jpeg`, `png`, `webp`, `pdf`, `doc`, `docx`, `xls`, `xlsx`).
  - Kompresi otomatis gambar (`jpg`/`png`/`webp`) sebelum disimpan ke disk privat.
  - Catat setiap unggah dan hapus lampiran ke `audit_logs` (`AuditAction::AttachmentUploaded`, `AuditAction::AttachmentDeleted` dengan `HasColor`).
- [ ] **Route Unduh Terproteksi:**
  - Tambahkan route `GET /attachments/{attachment:uid}` di [web.php](../../routes/web.php) (middleware `auth`, `EnsureUserIsActive`).
  - Periksa hak akses & `GroupScope` (`$user->isSuperadmin()` atau `meeting->group_id` termasuk `$user->accessibleGroupIds()`); kembalikan `403`/`404` jika tidak berhak.
- [ ] **UI Filament pada `ViewMeeting`:**
  - Tambahkan Tab `Lampiran` (`?relation=attachments`, badge jumlah file) atau section lampiran pada [ViewMeeting.php](../../app/Filament/Resources/Meetings/Pages/ViewMeeting.php) dengan aksi `Unggah Lampiran`, `Unduh` (mengarah ke `/attachments/{attachment:uid}`), dan `Hapus` (dengan konfirmasi).

---

## 2. Kalender Pertemuan Bulanan (`2.5`)

- [ ] **Halaman / Widget Kalender Bulanan:**
  - Buat halaman/widget kalender di grup navigasi `Pertemuan` (mis. `Kalender Pertemuan`, URL `/admin/meeting-calendar`) yang menampilkan seluruh pertemuan dalam `GroupScope`.
  - Bedakan warna event berdasarkan `MeetingStatus::getColor()` (`Draft`: abu-abu, `Published`: hijau, `Closed`: kuning/amber).
  - Klik event pada kalender langsung mengarahkan ke halaman detail `ViewMeeting` (`/admin/meetings/{uid}`).

---

## 3. Cek Bentrok Jadwal (`2.6`)

- [ ] **Logika Deteksi Bentrok (`MeetingService` / `MeetingForm`):**
  - Tambahkan method pengecekan irisan rentang waktu (`starts_at`–`ends_at`) dengan pertemuan lain pada `group_id` yang sama (mengecualikan `id` pertemuan yang sedang diedit).
- [ ] **Peringatan Non-Blocking di Form:**
  - Saat admin mengisi/mengubah jadwal pada `MeetingForm`, tampilkan **peringatan (warning banner / notification)** jika ada pertemuan lain yang beririsan waktunya (menyebutkan judul & jam pertemuan yang bentrok).
  - Peringatan bersifat informatif dan **tetap mengizinkan admin menyimpan** pertemuan.

---

## 4. Pengujian Otomatis & Verifikasi

- [ ] **Feature Tests:**
  - `MeetingAttachmentTest`: upload file valid, tolak file > 3 MB / MIME terlarang, unduh via `/attachments/{uid}` sesuai `GroupScope` (tolak lintas daerah), dan tercatat di `audit_logs`.
  - `MeetingScheduleConflictTest`: deteksi irisan jadwal di grup yang sama, tidak terpicu untuk grup lain, dan admin tetap bisa menyimpan meski ada warning.
  - `MeetingCalendarTest`: halaman kalender dapat diakses dan hanya menampilkan pertemuan dalam `GroupScope`.
- [ ] **Kualitas Kode & Suite Lengkap:**
  - Jalankan `vendor/bin/pint --dirty --format agent`.
  - Jalankan `php artisan test --compact` dan pastikan 100% lulus.

---

## 5. Definisi Selesai (DoD) TODOLIST-2-2

1. Lampiran notulensi tersimpan aman di disk privat, gambar terkompresi, dan hanya dapat diunduh melalui `/attachments/{attachment:uid}` oleh pengguna berhak dalam `GroupScope`.
2. Kalender bulanan menampilkan pertemuan dengan warna status yang jelas dan mengarah ke `ViewMeeting` (`uid`).
3. Admin mendapat peringatan yang jelas saat membuat/mengubah jadwal yang beririsan, tanpa menghalangi penyimpanan jika memang disengaja.
