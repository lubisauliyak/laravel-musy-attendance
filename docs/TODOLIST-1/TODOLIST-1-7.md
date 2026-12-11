# TODOLIST 1.7 — Daftar Hadir Live, Penutupan, Notulensi, Koreksi, & Log (Phase 1: MVP Daerah)

Tahap 7 dari 8 dokumen todolist Phase 1 (menggabungkan Tahap 7 & Tahap 8 di [PRD.md bagian 9.1](../PRD.md#L603-L604)).  
Acuan: [PRD.md](../PRD.md) (FR-13, FR-17, FR-23, FR-24, FR-26, bagian 3.7, 3.9, 3.11, 3.12, 4.5, 4.6, 8.5, 9.6 #3), [ERD.md](../ERD.md) (bagian 6.2, 6.4, 6.5), dan [NEXT.md](../NEXT.md) (bagian 1.1 #2).

**Target hasil tahap ini:** Daftar Hadir Live (termasuk tampilan cetak) berjalan, pertemuan dapat ditutup (`closed`) untuk menghitung TH dan mengunci scanner, notulensi teks polos dapat diisi, admin dapat mengoreksi kehadiran pasca-`closed` dengan alasan wajib, dan log pertemuan dapat dipantau di halaman detail pertemuan.

---

## 0. Keputusan Pra-Tahap

Sesuai [NEXT.md bagian 1.1 #2](../NEXT.md#L16):

- [ ] **Pastikan aturan hak koreksi pasca-`closed`**:
  - Konfirmasi keputusan apakah semua `admin` dalam lingkup grup pertemuan boleh mengoreksi kehadiran setelah `closed` (dengan alasan wajib dan tercatat di `audit_logs`), dan catat di [NEXT.md bagian 5](../NEXT.md#L196) jika diperlukan penyesuaian khusus.

---

## 1. Daftar Hadir Live (`GET /meetings/{meeting:uid}/live`)

Sesuai [PRD.md 3.9 & 8.5](../PRD.md#L207-L214) serta kueri di [ERD.md 6.2 & 6.4](../ERD.md#L311-L353):

- [ ] **Controller / Query Daftar Hadir Live**:
  - Dapat diakses `admin` dan `scanner` (hanya lihat) yang login, aktif, dan berada dalam `GroupScope` pertemuan.
  - Hitung ringkasan langsung dari `meeting_participants` LEFT JOIN `attendances`:
    - `total`, `hadir` (H), `izin` (I), dan `belum_tercatat` (saat `published`) / `tidak_hadir` (saat `closed`).
  - Mendukung filter **Grup** dan **Dapukan** (serta pencarian nama opsional).
- [ ] **Tampilan Blade `/meetings/{meeting:uid}/live`**:
  - Header: judul pertemuan, waktu, lokasi, dan status pertemuan (`published` / `closed`).
  - Kartu/bar ringkasan jumlah H, I, dan Belum tercatat / Tidak hadir di bagian atas.
  - Tabel padat dan mudah dibaca: Nama, Dapukan, Grup, Status (warna **dan teks** yang jelas: `Hadir`, `Izin`, `Belum tercatat` / `Tidak hadir`), serta catatan utusan (`represented_by`) bila ada.
  - **Tampilan cetak browser (`@media print`)**:
    - Tombol **"Cetak"** (`window.print()`).
    - Saat dicetak: sembunyikan tombol/filter/menu navigasi dan hindari warna latar belakang pekat agar hemat tinta (PRD 8.5). Tanpa ekspor PDF atau Excel di P1.

---

## 2. Penutupan Pertemuan (`MeetingService::close()`)

Sesuai [PRD.md 3.6 & 4.5](../PRD.md#L270-L276) dan [ERD.md 6.2 & 6.4](../ERD.md#L311-L353):

- [ ] **Implementasikan `MeetingService::close(Meeting $meeting, User $actor)`**:
  - Hanya `admin` dalam `GroupScope` dan hanya untuk pertemuan berstatus `published`.
  - Jalankan dalam `DB::transaction()`:
    - Ubah `status = MeetingStatus::Closed`, isi `closed_at = now()`.
    - Hitung rekap H, I, dan TH (peserta di `meeting_participants` yang tidak memiliki baris `attendances`). **Jangan** membuat baris baru di `attendances` untuk `tidak_hadir`.
    - Catat `audit_logs` action `meeting.closed` dengan ringkasan `hadir`, `izin`, `tidak_hadir` di `meta`.
- [ ] **Tombol "Tutup pertemuan" di Filament (`MeetingResource`)**:
  - Tampilkan ringkasan jumlah H, I, dan peserta yang akan menjadi TH pada modal konfirmasi singkat sebelum menutup (tindakan tidak bisa dibatalkan, PRD 8.4).
  - Setelah `closed`, pastikan scanner otomatis terkunci (di `/scan/{meeting:uid}` dan `/api/meetings/{meeting:uid}/attendances`).

---

## 3. Notulensi Teks Polos

Sesuai [PRD.md 3.7, 3.11, 5.6](../PRD.md#L179-L183):

- [ ] **Pengisian & Edit Notulensi (`meetings.minutes`)**:
  - Tersedia di halaman detail/edit pertemuan pada panel admin (`Textarea` teks polos, tanpa rich-text editor, tanpa Markdown, tanpa lampiran file di P1).
  - Boleh diisi saat `published` maupun diedit oleh `admin` setelah pertemuan `closed` tanpa alasan wajib (PRD 3.11).
- [ ] **Tampilan Notulensi yang Aman**:
  - Selalu escape HTML (`{{ ... }}` / `e()`) dan pertahankan baris baru (`whitespace-pre-line` atau `nl2br(e($meeting->minutes))`) agar tidak rentan XSS.

---

## 4. Koreksi Presensi Pasca-`closed`

Sesuai [PRD.md 3.11 & 8.4](../PRD.md#L224-L228) dan [ERD.md 6.5](../ERD.md#L363):

- [ ] **Method koreksi di `AttendanceService` (misal `correctAfterClosed(...)`)**:
  - Hanya boleh dipanggil oleh `admin` yang memenuhi policy & `GroupScope`, khusus pada pertemuan berstatus `closed` (tanpa membuka kembali status pertemuan).
  - Validasi **`reason` wajib diisi** (tidak boleh kosong/spasi saja).
  - Mendukung koreksi dari `hadir` <-> `izin`, pembaruan `represented_by`, maupun pengisian status `hadir`/`izin` bagi peserta yang sebelumnya belum tercatat (`tidak_hadir`).
  - Simpan status lama (atau `tidak_hadir` jika sebelumnya belum ada baris `attendances`) & status baru di `meta`, simpan `reason` di kolom `audit_logs.reason`, dan catat dengan action `attendance.corrected`.
- [ ] **UI Koreksi di Halaman Detail Pertemuan Admin (Filament)**:
  - Tabel daftar peserta snapshot beserta status akhir (H/I/TH) dan `represented_by`.
  - Action **"Koreksi status"** per baris (muncul saat pertemuan `closed`), meminta pilihan status baru (`Hadir`/`Izin`), catatan utusan opsional, dan input **`Alasan koreksi` wajib**, plus konfirmasi singkat.

---

## 5. Tampilan Log Pertemuan (`audit_logs`)

Sesuai [PRD.md 3.12 & 4.6](../PRD.md#L230-L235):

- [ ] **Tab / Bagian Log Pertemuan di Halaman Detail Pertemuan Admin**:
  - Query `audit_logs` terfilter berdasar `meeting_id` (memanfaatkan index `(meeting_id, created_at)`).
  - Tampilkan waktu (`Asia/Jakarta`), pelaku (`user.name`), jenis aksi (`action` dalam label yang mudah dipahami), target/ringkasan perubahan (`meta`: status lama -> baru, source, `member_code` ditolak, atau rekap publish/close), dan `reason` (untuk koreksi).
  - Sediakan filter **Pelaku** (`user_id`) dan **Jenis Aksi** (`action`).

---

## 6. Pengujian Otomatis & Pemeriksaan Kualitas

- [ ] **Unit/Feature Test — Penutupan & Status TH**:
  - Sebelum `closed`, peserta tanpa catatan dihitung sebagai `belum_tercatat`; setelah `closed`, otomatis menjadi `tidak_hadir` tanpa menambah baris di tabel `attendances`.
  - `MeetingService::close()` mencatat `meeting.closed` dengan jumlah H, I, TH yang akurat di `meta`.
  - `scanner` ditolak saat mencoba mencatat/mengubah presensi setelah `closed`.
- [ ] **Unit/Feature Test — Koreksi Pasca-`closed` & Notulensi**:
  - `admin` dapat mengoreksi status pada pertemuan `closed` dengan `reason` terisi dan tercatat di `audit_logs` (`attendance.corrected`).
  - Koreksi tanpa `reason` ditolak oleh validasi/service.
  - `scanner` dan `admin` luar `GroupScope` ditolak saat mencoba mengoreksi.
  - Notulensi boleh diedit `admin` setelah `closed`, dan tampilan melakukan escape terhadap tag HTML/script.
- [ ] **Feature Test — Daftar Hadir Live & Log Pertemuan**:
  - `admin` dan `scanner` dalam `GroupScope` dapat mengakses `/meetings/{meeting:uid}/live` serta memfilter grup/dapukan; user grup lain ditolak.
  - Halaman detail pertemuan menampilkan log terfilter `meeting_id`.
- [ ] **Kualitas Kode**:
  - Jalankan `vendor/bin/pint --test` dan `php artisan test`.

---

## 7. Definisi Selesai (DoD) Tahap 7

1. Daftar Hadir Live menampilkan ringkasan & tabel status H/I/TH dengan filter grup/dapukan dan tampilan cetak hemat tinta.
2. Admin dapat menutup pertemuan (`closed`), TH terhitung otomatis tanpa baris `attendances` baru, dan scanner terkunci.
3. Admin dapat mengisi/mengedit notulensi teks polos serta mengoreksi presensi pasca-`closed` dengan alasan wajib.
4. Seluruh kejadian tercatat dan dapat difilter di log pertemuan, serta seluruh pengujian otomatis dan Pint lulus.
