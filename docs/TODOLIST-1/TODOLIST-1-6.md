# TODOLIST 1.6 — Presensi, Layar `/scan`, & Log Presensi (Phase 1: MVP Daerah)

Tahap 6 dari 8 dokumen todolist Phase 1 (Tahap 6 di [PRD.md bagian 9.1](../PRD.md#L602)).  
Acuan: [PRD.md](../PRD.md) (FR-15–FR-22, FR-25, FR-26, bagian 3.8, 3.10, 4.4, 5.3–5.6, 6.10–6.11, 8.2–8.3, 8.6), [ERD.md](../ERD.md) (bagian 4, 6.3, 6.5), dan [NEXT.md](../NEXT.md) (bagian 6).

**Target hasil tahap ini:** Alur presensi end-to-end berjalan stabil melalui `AttendanceService` dan layar `/scan` (Blade + Alpine.js + `html5-qrcode`), mencakup scan QR, pencarian manual, konfirmasi I->H, penolakan QR di luar snapshot, idempotensi `client_uuid`, overlay koneksi terputus, dan pencatatan `audit_logs`.

---

## 1. `AttendanceService` (`app/Services/AttendanceService.php`) — Bangun & Uji Sebelum UI

Sesuai [PRD.md 5.5 & 9.2](../PRD.md#L335-L343) dan [ERD.md 6.3 & 6.5](../ERD.md#L331-L369):

- [ ] **Validasi akses & status pertemuan**:
  - Periksa hak akses user (`GroupScope` terhadap pertemuan).
  - Untuk perekaman presensi reguler (`scanner` maupun layar `/scan`), pertemuan **wajib** berstatus `published`. Jika `closed` atau `draft`, tolak permintaan dengan status/pesan jelas.
  - Pastikan `attendances.meeting_id` selalu konsisten dengan `meeting_participants.meeting_id`.
- [ ] **Pencocokan peserta hanya pada snapshot (`meeting_participants`)**:
  - Jika `source = qr`: cari berdasar `(meeting_id, member_code)`.
  - Jika `source = manual`: cari berdasar `(meeting_id, id)` (`meeting_participant_id`).
  - **Jika tidak ditemukan di snapshot**:
    - Periksa apakah `member_code` ada di master `participants` (`not_in_meeting` -> *"Peserta tidak terdaftar pada pertemuan ini."*) atau tidak ada sama sekali (`unknown_code` -> *"QR tidak dikenal."*).
    - Jangan buat baris `attendances`, catat ke `audit_logs` dengan action `attendance.rejected` (`meta`: `member_code`, alasan), lalu kembalikan hasil `rejected`.
- [ ] **Idempotensi `client_uuid`**:
  - Cek apakah `client_uuid` sudah tersimpan di `attendances` untuk baris pertemuan & peserta yang sama.
  - Jika sudah ada, **jangan** ubah data dan **jangan** tambah duplikat; kembalikan hasil sebelumnya.
- [ ] **Aturan "perubahan terakhir menang" (waktu terima server) & pencatatan**:
  - Jalankan dalam `DB::transaction()` (pertimbangkan lock baris peserta `lockForUpdate()` bila perlu agar aman saat multi-request bersamaan).
  - Jika belum ada baris `attendances`: `INSERT` (`status`, `source`, `client_uuid`, `scanned_at`, `represented_by`, `recorded_by`), catat `audit_logs` `attendance.created`, hasil `created`.
  - Jika sudah ada baris:
    - Bandingkan status lama vs baru (serta `represented_by` jika diperbarui).
    - `UPDATE` baris (`status`, `source`, `client_uuid`, `scanned_at`, `represented_by`, `recorded_by`).
    - Jika status berubah: catat `audit_logs` `attendance.changed` (simpan status lama, status baru, `source`, `client_uuid` di `meta`), hasil `changed`.
    - Jika status tidak berubah: catat `audit_logs` `attendance.unchanged`, hasil `unchanged`.

---

## 2. Endpoint API & Route Layar Presensi

Sesuai [PRD.md 5.4](../PRD.md#L319-L334) (semua dilindungi login, `is_active`, `GroupScope`, dan `throttle` berbasis `user_id`):

- [ ] **`GET /scan`**:
  - Menampilkan daftar pertemuan berstatus `published` dalam `GroupScope` user (judul, waktu, lokasi, jumlah peserta, tautan masuk ke `/scan/{meeting:uid}` dan `/meetings/{meeting:uid}/live`).
- [ ] **`GET /scan/{meeting:uid}`**:
  - Pastikan pertemuan dalam `GroupScope`. Jika `closed`, tampilkan pesan bahwa presensi sudah ditutup (terkunci) + tautan ke Daftar Hadir Live.
  - Render halaman Blade + Alpine.js tanpa menu admin.
- [ ] **`GET /api/ping`**:
  - Endpoint ringan untuk pemantauan koneksi oleh layar `/scan`.
- [ ] **`GET /api/meetings/{meeting:uid}/participants`**:
  - Mengembalikan data snapshot `meeting_participants` + status kehadiran terkini (`attendances.status`, `represented_by`) untuk pertemuan tersebut.
  - Mendukung filter `group_id`, `position_name`, dan pencarian `q` (nama/`member_code`), sekaligus daftar grup & dapukan unik di snapshot untuk dropdown filter.
- [ ] **`POST /api/meetings/{meeting:uid}/attendances`**:
  - Validasi input: `client_uuid` (UUID v4 wajib), `status` (`hadir`|`izin`), `source` (`qr`|`manual`), `member_code` (wajib bila `qr`), `meeting_participant_id` (wajib bila `manual`), `scanned_at` (opsional), `represented_by` (opsional, maks 255).
  - Memanggil `AttendanceService` dan mengembalikan JSON terstruktur (`outcome`: `created`/`changed`/`unchanged`/`rejected`, pesan Bahasa Indonesia, dan data peserta/status).

---

## 3. UI Layar Presensi `/scan/{meeting:uid}` (Blade + Alpine.js + `html5-qrcode`)

Sesuai [PRD.md 3.8, 3.10, 8.2, 8.3, 8.6](../PRD.md#L561-L588):

- [ ] **Bundel `html5-qrcode` & Alpine.js lokal via Vite**:
  - Pasang paket via `npm install` dan impor melalui `resources/js/`, tanpa CDN.
- [ ] **Kepala Layar & Kontrol**:
  - Nama pertemuan, tombol **"Segarkan Data"**, tautan ke Daftar Hadir Live, dan indikator status koneksi (`Online` / `Offline` dengan **teks dan warna**).
- [ ] **Pemindai Kamera QR**:
  - Inisialisasi `html5-qrcode`; tampilkan pesan Bahasa Indonesia yang jelas jika izin kamera ditolak atau perangkat tidak punya kamera.
  - Terapkan **jeda 3 detik di sisi klien** untuk `member_code` yang sama agar scan ulang tak disengaja tidak membanjiri server dan `audit_logs`.
  - Tampilan hasil scan besar & jelas: nama, dapukan, grup, serta ucapan **"Sugeng rawuh, [nama]"**; bertahan sebentar lalu siap untuk scan berikutnya tanpa langkah tambahan.
  - **Konfirmasi 1 ketuk I -> H**: jika peserta diketahui berstatus `izin` (dari data snapshot lokal/respons server) lalu di-scan QR, tampilkan prompt konfirmasi 1 ketuk untuk mengubah ke `hadir` (FR-21).
  - Tampilkan peringatan jelas untuk status sudah tercatat (`unchanged`) dan QR ditolak (`unknown_code` / `not_in_meeting`).
- [ ] **Pencarian Manual (di bawah kamera pada layar yang sama)**:
  - Filter **Grup** + **Dapukan** + input **Nama** opsional (pencarian responsif pada data snapshot pertemuan).
  - Pilihan aksi per peserta: tombol besar **"Hadir"** dan **"Izin"** (area sentuh minimal ~44 px), serta input opsional catatan utusan **`represented_by`** (misal *"diwakili Bpk. X"*).
- [ ] **Pemantauan Koneksi & Penanganan Gagal Kirim (P1)**:
  - Panggil `GET /api/ping` tiap beberapa detik (tidak hanya mengandalkan `navigator.onLine`).
  - Setelah **2 kegagalan berturut-turut**, tampilkan **overlay "Sinyal terputus"** yang menutup seluruh layar (tanpa tombol lewati), menjeda kamera, dan mengunci input manual; hanya ada teks singkat dan tombol **"Coba lagi"**.
  - Saat ping kembali berhasil: tutup overlay otomatis, muat ulang data peserta snapshot, dan aktifkan kamera kembali.
  - Jika `POST /api/meetings/{meeting:uid}/attendances` gagal di tengah jalan: tampilkan **"Gagal, ulangi"** (jangan tampilkan sukses palsu) dan sediakan ulangi dengan `client_uuid` yang sama.

---

## 4. Pengujian Otomatis & Pemeriksaan Kualitas

- [ ] **Unit/Feature Test — `AttendanceService` (Wajib sesuai PRD 9.2)**:
  - Scan QR valid mencatat `hadir` (`created`) + menulis `audit_logs` `attendance.created`.
  - Input manual (`hadir` / `izin`) + `represented_by` tersimpan benar.
  - Perubahan status (`izin` -> `hadir`, `hadir` -> `izin`) memperbarui baris yang sama dan menulis `attendance.changed` dengan status lama & baru di `meta`.
  - Scan ulang status sama menulis `attendance.unchanged`.
  - Pengiriman ulang dengan `client_uuid` yang sama bersifat idempoten (tidak menggandakan presensi atau mengubah hasil).
  - QR tidak dikenal (`unknown_code`) dan peserta master di luar snapshot (`not_in_meeting`) mengembalikan `rejected`, tidak membuat baris `attendances`, dan menulis `attendance.rejected`.
  - Pertemuan `draft` atau `closed` menolak presensi dari `scanner` dan `admin` di endpoint reguler.
  - User dari grup di luar `GroupScope` ditolak.
- [ ] **Feature Test — Route & API `/scan`**:
  - Uji `/scan`, `/scan/{meeting:uid}`, `/api/meetings/{meeting:uid}/participants` (filter grup/dapukan/nama), dan `/api/meetings/{meeting:uid}/attendances` (validasi & rate limiter berbasis `user_id`).
- [ ] **Kualitas & Build**:
  - Jalankan `vendor/bin/pint --test`, `php artisan test`, dan `npm run build`.

---

## 5. Definisi Selesai (DoD) Tahap 6

1. `AttendanceService` teruji menyeluruh untuk `created`, `changed`, `unchanged`, `rejected`, dan idempotensi `client_uuid`.
2. Layar `/scan/{meeting:uid}` dapat memindai QR, menampilkan "Sugeng rawuh, [nama]", menangani konfirmasi 1 ketuk I->H, menolak QR di luar snapshot, dan mencatat presensi manual + `represented_by`.
3. Overlay "Sinyal terputus" mengunci layar setelah 2x gagal ping dan pulih otomatis tanpa duplikat data.
4. Seluruh pengujian otomatis, Laravel Pint, dan `npm run build` lulus.
