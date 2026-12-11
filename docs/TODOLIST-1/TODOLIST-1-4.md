# TODOLIST 1.4 — Jenis Musy & Pemilihan Peserta Massal (Phase 1: MVP Daerah)

Tahap 4 dari 8 dokumen todolist Phase 1 (Tahap 4 di [PRD.md bagian 9.1](../PRD.md#L600)).  
Acuan: [PRD.md](../PRD.md) (FR-07, FR-08, bagian 3.5, 4.2, 5.3, 8.4, 9.5) dan [NEXT.md](../NEXT.md) (bagian 5 & 6).

**Target hasil tahap ini:** Admin dapat membuat Jenis Musy dan mengisi daftar peserta target secara massal dengan pemisahan jelas antara "pilih halaman ini" vs "pilih semua hasil filter", lengkap dengan layar konfirmasi rincian sebelum disimpan.

---

## 1. `MeetingTypeService` (`app/Services/MeetingTypeService.php`)

Sesuai [PRD.md 3.5 & 5.2 & 5.3](../PRD.md#L151-L163) serta [ERD.md bagian 8](../ERD.md#L396):

- [x] **Hitung ringkasan pratinjau (`buildSelectionSummary`)** sebelum simpan massal:
  - Total peserta yang akan disimpan ke Jenis Musy.
  - Rincian jumlah peserta per grup (`group_name`) dan per dapukan (`position_name`).
  - Jumlah peserta nonaktif (`is_active = false`) yang dikecualikan/ditandai agar admin sadar sebelum menyimpan (FR-08, PRD 3.5).
- [x] **Simpan pilihan peserta (`syncParticipants` / `attachParticipants` / `replaceParticipants`)**:
  - Jalankan seluruhnya dalam `DB::transaction()`.
  - Validasi bahwa seluruh `participant_id` berada dalam `GroupScope` milik `MeetingType` / aktor.
  - Gunakan operasi bulk (`insertOrIgnore` / `upsert` / `sync` yang efisien) ke tabel pivot `meeting_type_participant` tanpa loop `create()` satu per satu (aman untuk 500+ peserta di `QUEUE_CONNECTION=sync`).
  - Pastikan peserta baru yang dibuat di master setelah ini **tidak** otomatis masuk ke Jenis Musy yang sudah ada (perilaku disengaja, PRD 2.3).

---

## 2. Resource & Halaman Pemilihan Peserta di Filament

Sesuai [PRD.md 3.5 & 8.4](../PRD.md#L574-L575) serta risiko di [NEXT.md bagian 6](../NEXT.md#L228):

- [x] **`MeetingTypeResource`** (`app/Filament/Resources/MeetingTypeResource.php`):
  - Form CRUD: `group_id` (dalam `GroupScope`, di P1 level daerah), `name` (misal *"Musy Pengurus Daerah"*), `default_title` (opsional, judul bawaan pertemuan), `is_active` (toggle).
  - Tabel: nama Jenis Musy, grup pemilik, judul bawaan, jumlah peserta terhubung, status aktif.
  - Catatan: Jenis Musy tidak dihapus keras jika sudah dipakai pertemuan (atau nonaktifkan lewat `is_active`; jika dihapus pastikan FK `meetings.meeting_type_id` `set null` tetap aman).
- [x] **Antarmuka Pemilihan Peserta Massal** (halaman khusus di `MeetingTypeResource` / relation manager terarah):
  - Tabel daftar peserta dengan filter **Grup**, **Dapukan**, **Status aktif**, dan pencarian **Nama / `member_code`**.
  - Checkbox per baris.
  - Pemisahan yang **sangat jelas** dan menampilkan jumlah eksak:
    - **"Pilih halaman ini (N peserta)"**
    - **"Pilih semua hasil filter (M peserta)"**
  - Tersedia juga aksi untuk melihat / menghapus peserta yang sudah tergabung di Jenis Musy tersebut (satu peserta bisa masuk banyak Jenis Musy).
- [x] **Layar / Modal Konfirmasi Sebelum Simpan**:
  - Menampilkan total peserta yang akan ditambahkan/disimpan, rincian per grup dan per dapukan, serta jumlah peserta nonaktif yang dikecualikan.
  - Tombol konfirmasi eksplisit: **"Yakin, simpan"** (PRD 3.5 & 8.2).

---

## 3. Pengujian Otomatis & Pemeriksaan Kualitas

- [x] **Unit/Feature Test — `MeetingTypeService`**:
  - Menyimpan ratusan peserta (~500) dalam satu transaksi berjalan bersih tanpa duplikat di `meeting_type_participant`.
  - Ringkasan konfirmasi menghitung total, rincian per grup & dapukan, serta jumlah peserta nonaktif secara akurat.
  - Peserta baru yang ditambahkan ke `participants` setelah Jenis Musy disimpan tidak otomatis terhubung ke Jenis Musy tersebut.
  - Peserta di luar `GroupScope` ditolak saat disinkronkan.
- [x] **Feature Test — Halaman Pemilihan Peserta Filament**:
  - Filter grup/dapukan/nama memfilter kandidat dengan benar.
  - Aksi "pilih halaman ini" vs "pilih semua hasil filter" menghasilkan jumlah dan target peserta yang sesuai.
- [x] **Kualitas Kode**:
  - Jalankan `vendor/bin/pint --test` dan `php artisan test`.

---

## 4. Definisi Selesai (DoD) Tahap 4

1. Admin dapat membuat & mengelola Jenis Musy dan memetakan satu peserta ke banyak Jenis Musy.
2. Pemilih peserta membedakan jelas "pilih halaman ini" dan "pilih semua hasil filter" beserta jumlahnya.
3. Sebelum disimpan, tampil layar konfirmasi dengan total, rincian grup/dapukan, dan jumlah nonaktif, serta tombol "Yakin, simpan".
4. Operasi berjalan dalam satu transaksi melalui `MeetingTypeService` dan seluruh test lulus.
