# TODOLIST-3-1 — Phase 3 Tahap A: Mewakili Terstruktur

Dokumen eksekusi untuk **Sub-Milestone P3-A** sesuai [PRD-v3.md](../PRD-v3.md) (mengikuti baseline arsitektur P1 + REV-1 + P2).

---

## 0. Prasyarat & Penguncian Aturan

- [x] **Verifikasi Kompatibilitas P1 (`represented_by`):**
  - Kolom teks bebas `attendances.represented_by` tetap dipertahankan tanpa migrasi atau perubahan arti untuk data lama dan utusan non-peserta.
  - Kolom baru `represented_participant_id` bersifat nullable dan terpisah secara eksplisit.

---

## 1. Skema Database & Model (`attendances`)

- [x] **Migration Penambahan Kolom:**
  - Edit langsung [2026_12_11_063614_create_attendances_table.php](../../database/migrations/2026_12_11_063614_create_attendances_table.php) (untuk `migrate:fresh`), tambahkan `represented_participant_id` (`foreignId('represented_participant_id')->nullable()->constrained('meeting_participants')->nullOnDelete()`).
- [x] **Model [Attendance.php](../../app/Models/Attendance.php):**
  - Tambahkan `'represented_participant_id'` ke `$fillable`.
  - Tambahkan relasi `representedParticipant(): BelongsTo` ke `MeetingParticipant::class` (`'represented_participant_id'`).
  - Tambahkan helper tampilan (mis. `getDelegateDisplayAttribute()` / `delegateLabel()`) yang mengembalikan nama + dapukan `representedParticipant` jika terisi, atau jatuh kembali ke `represented_by`.

---

## 2. Backend Service, Validasi, & Audit (`AttendanceService`)

- [x] **Perbarui [AttendanceService.php](../../app/Services/AttendanceService.php):**
  - Terima parameter opsional `?int $representedParticipantId = null` pada `record()` dan proses koreksi/update.
  - **Validasi Integritas:** Pastikan bila `$representedParticipantId !== null`, baris `MeetingParticipant` tersebut berada pada `meeting_id` yang sama dan `!== $meetingParticipant->id` (tolak dengan validation error bila melanggar).
  - **Auto-Reset Utusan:** Jika target hadir langsung (`source = qr` atau manual hadir tanpa mengisi `represented_participant_id` maupun `represented_by`), otomatis kosongkan `represented_participant_id` dan `represented_by` (`null`) bila sebelumnya terisi.
  - **Idempotensi & Konflik (`attendance_actions`):** Pastikan pembaruan `represented_participant_id` tunduk pada aturan `scanned_at` terkoreksi paling akhir menang.
  - **Audit Log:** Sertakan `represented_participant_id` (dan nama snapshot utusannya) pada `meta` `audit_logs` saat dibuat, berubah, atau dikoreksi.
- [x] **Perbarui API Presensi ([MeetingAttendanceController.php](../../app/Http/Controllers/Api/MeetingAttendanceController.php)):**
  - Validasi `represented_participant_id` (nullable, integer) pada payload endpoint presensi maupun sinkronisasi antrean offline.
  - Kembalikan data `represented_participant_id` dan label utusan dalam payload data peserta pertemuan yang diunduh oleh `/scan/{meeting:uid}` maupun `/meetings/{meeting:uid}/live`.
  - **Deteksi QR Non-Target (Online Only):** Saat `member_code` tidak ada di `meeting_participants`, cek tabel `participants` (aktif, dalam cakupan pertemuan); jika ditemukan & ada target pada `group_id` (+ `level`) yang sama, kembalikan info peserta non-target beserta daftar target grup tsb (sudah hadir vs belum hadir).

---

## 3. UI Layar Presensi (`/scan/{meeting:uid}`), Live View, & Panel Admin

- [x] **Layar Presensi ([ScanController.php](../../app/Http/Controllers/ScanController.php) & [scan/show.blade.php](../../resources/views/scan/show.blade.php)):**
  - **Alur 1 (Dari Peserta Datang):** Pada banner hasil scan/input sukses, tambahkan tombol aksi cepat **`Catat Mewakili Peserta Lain`** untuk memilih peserta target dari snapshot pertemuan yang sama (`represented_participant_id` = peserta yang baru hadir).
  - **Alur 2 (Dari Pencarian Manual):** Tambahkan pemilih pencarian cepat **"Diwakili oleh peserta terdaftar (opsional)"** dari snapshot lokal, berdampingan dengan input fallback teks bebas `represented_by`.
  - **Alur 3 (QR Non-Target Online Only):** Tampilkan banner info jika QR milik peserta satu grup/level yang bukan target; bila ada target yang belum hadir, sediakan tombol 1-ketuk **`Wakili`** (mengisi `represented_by`), bila semua sudah hadir tampilkan info agar petugas dapat mengabaikan.
  - **Panel Preview Satu Grup Semi-Realtime:** Tampilkan status target lain pada `group_id` yang sama (*Sudah Hadir/Izin* vs *Belum Datang*) tepat di bawah banner setelah scan QR, diperbarui langsung saat scan dan saat auto-refresh 60–90 detik.
  - **Mode Offline (IndexedDB):** Simpan `represented_participant_id` pada item antrean offline dan lakukan pencarian peserta yang diwakili/mewakili langsung dari snapshot lokal di IndexedDB (tanpa mengunduh master `participants`).
- [x] **Tampilan Laporan & Admin:**
  - Perbarui [MeetingParticipantsRelationManager.php](../../app/Filament/Resources/Meetings/RelationManagers/MeetingParticipantsRelationManager.php) (termasuk form koreksi pasca-`closed` dan kolom utusan) agar mendukung pemilihan & tampilan `represented_participant_id`.
  - Perbarui [LiveAttendanceController.php](../../app/Http/Controllers/LiveAttendanceController.php), [meetings/live.blade.php](../../resources/views/meetings/live.blade.php), dan [ReportExportService.php](../../app/Services/ReportExportService.php) agar kolom catatan utusan menampilkan label terstruktur atau teks bebas secara konsisten.

---

## 4. Pengujian Otomatis & Verifikasi

- [x] **Feature Tests:**
  - Pencatatan `represented_participant_id` valid pada `meeting_id` yang sama berhasil tersimpan dan tercatat di `audit_logs`.
  - Penolakan jika `represented_participant_id` menunjuk diri sendiri atau berasal dari `meeting_id` lain.
  - Auto-reset `represented_participant_id` dan `represented_by` menjadi `null` saat peserta target hadir langsung (scan QR / manual tanpa utusan).
  - Deteksi QR non-target satu grup/level saat online mengembalikan info peserta + status target grup tsb tanpa auto-insert.
  - Sinkronisasi antrean offline (`client_uuid`) dengan `represented_participant_id` berjalan idempoten dan konsisten saat konflik multi-scanner.
  - Tampilan utusan terstruktur tampil pada `/meetings/{meeting:uid}/live` dan ekspor Excel Daftar Hadir.
- [x] **Kualitas Kode & Suite Lengkap:**
  - Jalankan `vendor/bin/pint --dirty --format agent`.
  - Jalankan `php artisan test --compact` dan pastikan 100% lulus.

---

## 5. Definisi Selesai (DoD) TODOLIST-3-1

1. Petugas di `/scan/{meeting:uid}` (online & offline) dapat mencatat perwakilan antarpeserta snapshot pertemuan melalui `represented_participant_id` tanpa merusak perilaku teks bebas `represented_by`.
2. Label utusan terstruktur tampil konsisten pada layar Live, `ViewMeeting`, `audit_logs`, dan ekspor Excel Daftar Hadir, serta seluruh tes lulus.
