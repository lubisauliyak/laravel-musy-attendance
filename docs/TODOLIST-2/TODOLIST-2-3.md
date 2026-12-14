# TODOLIST-2-3 — Phase 2 Tahap C: Ketahanan Lapangan (Offline, Multi-Scanner, & QR Auth Link)

Dokumen eksekusi untuk **Sub-Milestone P2-C** sesuai [PRD-v2.md](../PRD-v2.md) (mengikuti baseline arsitektur P1 + REV-1).

---

## 0. Prasyarat & Keputusan Teknis

- [x] **Library IndexedDB (`2.1`):**
  - Gunakan wrapper ringan `idb` (via npm/Vite, sudah tersedia di build pipeline) untuk menyimpan snapshot peserta dan antrean offline di browser scanner.
- [x] **Batas Toleransi *Clock Skew* (`2.1.2`):**
  - Tetapkan ambang batas selisih jam perangkat vs server (`> 5 menit` / `300 detik`) untuk ditandai di `audit_logs` agar dapat ditinjau admin.

---

## 1. Idempotensi Riwayat `client_uuid` & Koreksi Jam (`2.1.1`, `2.1.2`)

- [x] **Migration & Model `AttendanceAction`:**
  - Buat migration `create_attendance_actions_table` (`id`, `client_uuid` `char(36)` unique, `meeting_id` FK, `result` `varchar(30)`, `processed_at` timestamp, `created_at` timestamp) sesuai [PRD-v2.md](../PRD-v2.md#L108-L119).
  - Buat model `AttendanceAction` dengan relasi `meeting(): BelongsTo`.
- [x] **Perbarui `AttendanceService::record()`:**
  - Cek `AttendanceAction::where('client_uuid', $clientUuid)->exists()` sebelum memproses aksi; jika sudah pernah diproses, langsung kembalikan hasil idempoten tanpa mengubah baris `attendances` yang lebih baru.
  - Hitung selisih waktu (*clock skew*) antara `device_now` dari klien dan `now()` server untuk mengoreksi `scanned_at`; catat flag di `audit_logs` jika selisih melebihi ambang batas.
  - Simpan setiap `client_uuid` yang berhasil diproses ke `attendance_actions` (kolom `attendances.client_uuid` tetap dipertahankan).

---

## 2. Resolusi Konflik Multi-Scanner (`2.2`)

- [x] **Enum & Aturan Konflik:**
  - Tambahkan `case AttendanceConflict = 'attendance.conflict';` pada [AuditAction.php](../../app/Enums/AuditAction.php) (`getLabel()`: `'Konflik presensi'`, `getColor()`: `'warning'`).
  - Pada `AttendanceService`: jika baris `attendances` sudah ada dan menerima aksi baru dengan status berbeda:
    - Bandingkan `scanned_at` (terkoreksi): yang paling akhir menang.
    - Jika aksi yang masuk lebih lama daripada `scanned_at` yang sudah tersimpan, abaikan pembaruan status namun tetap catat ke `attendance_actions` dan log konflik.
    - Catat konflik ke `audit_logs` (`meta` berisi status sebelum, status sesudah, kedua `scanned_at`, dan kedua `recorded_by`).
- [x] **Filter Konflik di Tab `Log` (`ViewMeeting`):**
  - Pastikan admin dapat memfilter `AuditAction::AttendanceConflict` pada [AuditLogsRelationManager.php](../../app/Filament/Resources/Meetings/RelationManagers/AuditLogsRelationManager.php).

---

## 3. Mode Offline & Auto-Refresh Layar Presensi (`2.1`, `2.7`)

- [x] **Penyimpanan Lokal & Antrean Offline (`/scan/{meeting:uid}`):**
  - Tambahkan tombol **"Unduh data pertemuan"** yang menyimpan snapshot `meeting_participants` ke IndexedDB (`idb`).
  - Pastikan pencarian manual dan validasi QR berjalan dari data lokal saat offline.
  - Simpan setiap scan/input offline ke antrean lokal (`client_uuid`, `scanned_at`, `device_now`, `member_code`/`meeting_participant_id`, `status`, `source`, `represented_by`).
  - Tampilkan indikator `Online` / `Offline` dan badge jumlah **"Menunggu sinkron"**; ganti overlay "Sinyal terputus" menjadi indikator pasif jika data pertemuan sudah diunduh.
  - Saat kembali online, kirim antrean berurutan sampai kosong sebelum memproses scan baru. Pastikan tombol "Segarkan Data" **tidak** menghapus antrean lokal.
- [x] **Auto-Refresh Ringan (`2.7`):**
  - Pada `/scan/{meeting:uid}` dan `/meetings/{meeting:uid}/live`, muat ulang data ringan tiap 60–90 detik dan saat tab aktif kembali (`visibilitychange`), tanpa mengganggu kamera aktif atau antrean offline.

---

## 4. *QR Auth Link* Scanner (`2.3`)

- [x] **Migration & Model `ScannerSession`:**
  - Buat migration `create_scanner_sessions_table` sesuai [PRD-v2.md](../PRD-v2.md#L136-L148) (`id`, `uid` `char(26)` unique, `meeting_id` FK, `user_id` FK, `token_hash` `varchar(64)` unique, `mode` `active|sync_only|revoked`, `claimed_at`, `expires_at`, `revoked_at`, `timestamps`).
  - Buat model `ScannerSession` dengan trait `HasUid`.
- [x] **Alur Klaim, `sync_only`, & *Graceful Revoke*:**
  - Admin dapat membuat tautan/QR sekali klaim untuk pasangan `(meeting_id, user_id)` dari `ViewMeeting`.
  - Scanner yang membuka tautan memperoleh sesi terbatas untuk pertemuan tersebut.
  - Saat pertemuan `Closed`, sesi otomatis masuk mode `sync_only` (hanya boleh mengirim antrean tertunda).
  - Admin dapat melakukan *revoke* (kunci tampilan, sinkronkan sisa antrean, lalu putus sesi via `/api/scan-session/finalize-revoke`); sediakan tombol **Ekspor Cadangan JSON** pada layar scanner untuk antrean lokal yang belum terkirim.
  - Catat klaim, cabut, dan sinkron akhir di `audit_logs`.

---

## 5. Pengujian Otomatis & Verifikasi

- [x] **Feature Tests:**
  - `AttendanceIdempotencyAndClockSkewTest`: pengiriman ulang `client_uuid` lama tidak menimpa data yang lebih baru, dan koreksi *clock skew* berjalan.
  - `AttendanceConflictResolutionTest`: dua scanner mengirim status berbeda secara bersamaan/berurutan, `scanned_at` terbaru menang, dan `AuditAction::AttendanceConflict` tercatat.
  - `ScannerSessionTest`: klaim *QR Auth Link* sekali pakai, mode `sync_only` saat pertemuan `Closed`, dan *graceful revoke* bekerja aman.
- [x] **Kualitas Kode & Suite Lengkap:**
  - Jalankan `npm run build` (jika ada perubahan JS/Vite).
  - Jalankan `vendor/bin/pint --dirty --format agent`.
  - Jalankan `php artisan test --compact` dan pastikan 100% lulus.

---

## 6. Definisi Selesai (DoD) TODOLIST-2-3

1. Presensi di lapangan dengan koneksi naik-turun berjalan tanpa kehilangan data dan tanpa duplikat.
2. Konflik dua scanner terselesaikan konsisten (`scanned_at` terkoreksi terbaru menang) dan dapat difilter di Tab `Log`.
3. *QR Auth Link* sekali klaim, mode `sync_only`, dan *hard revoke* berfungsi aman serta terverifikasi oleh automated test + UAT.
