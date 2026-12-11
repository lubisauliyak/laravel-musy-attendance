# TODOLIST 1.5 — Pertemuan, Agenda, Publish Snapshot, & Clone (Phase 1: MVP Daerah)

Tahap 5 dari 8 dokumen todolist Phase 1 (Tahap 5 di [PRD.md bagian 9.1](../PRD.md#L601)).  
Acuan: [PRD.md](../PRD.md) (FR-09–FR-14, bagian 3.6, 3.7, 4.3, 5.3, 6.7–6.9, 9.6 #1), [ERD.md](../ERD.md) (bagian 6.1, 6.5, 9), dan [NEXT.md](../NEXT.md) (bagian 1.1 #1 & 5).

**Target hasil tahap ini:** Admin dapat membuat pertemuan `draft`, menyusun agenda, menduplikat pertemuan lama, menghapus `draft`, dan memublikasikan pertemuan (`published`) sehingga snapshot peserta aktif terbentuk secara permanen.

---

## 0. Keputusan Pra-Tahap (Wajib Diputuskan Sebelum Coding Tahap 5)

Sesuai [NEXT.md bagian 1.1 #1](../NEXT.md#L15) dan [ERD.md bagian 9](../ERD.md#L407):

- [x] **Putuskan penanganan peserta sah yang terlewat saat publish**:
  - Pilihan usulan: pada pertemuan `published`, `admin` (bukan `scanner`) boleh menambahkan peserta dari master ke `meeting_participants` dengan konfirmasi dan tercatat di `audit_logs` (`meeting.participant_added`).
  - Jika disetujui: catat keputusan di [NEXT.md bagian 5](../NEXT.md#L196) dan implementasikan methodnya di `MeetingService` (skema DB tidak berubah). Jika ditolak: pastikan tetap tidak ada penambahan pasca-publish.

---

## 1. `MeetingService` (`app/Services/MeetingService.php`)

Satu-satunya tempat logika pivot menjadi snapshot dan transisi lifecycle pertemuan ([PRD.md 5.3](../PRD.md#L307), [ERD.md 6.1 & 6.5](../ERD.md#L290-L310)):

- [x] **Pembuatan & pembaruan pertemuan (`draft`)**:
  - Jika `meeting_type_id` dipilih dan judul masih kosong, bantu isi dari `meeting_types.default_title`.
  - Validasi pertemuan tidak boleh mengubah `meeting_type_id` atau detail inti secara merusak setelah `published`/`closed`.
- [x] **`publish(Meeting $meeting, User $actor)`**:
  - Pastikan status saat ini adalah `draft` dan user berhak (`GroupScope` & `admin`).
  - Jalankan dalam `DB::transaction()`:
    - Hitung kandidat aktif (`participants.is_active = 1` dan `participants.deleted_at IS NULL`) dari `meeting_type_participant`.
    - **Tolak publish** dengan pesan jelas jika jumlah peserta aktif `0` (`ERD.md` bagian 6.5).
    - Salin snapshot ke `meeting_participants` secara bulk (`INSERT INTO meeting_participants ... SELECT ...` atau bulk insert terukur): `meeting_id`, `participant_id`, `group_id`, `level`, `member_code`, `name`, `position_name`, `group_name`.
    - Hitung jumlah peserta nonaktif / terhapus yang dikecualikan.
    - Ubah `status = MeetingStatus::Published`, `published_at = now()`.
    - Catat `audit_logs` via `AuditLogger` dengan action `meeting.published` (`meta`: `snapshot_count`, `excluded_inactive_count`).
  - Kembalikan ringkasan hasil publish (jumlah snapshot & jumlah nonaktif yang dikecualikan) untuk peringatan UI.
- [x] **`clone(Meeting $source, User $actor)`**:
  - Salin `group_id`, `meeting_type_id`, `title`, `location`, serta daftar `meeting_agendas` (`sort_order`, `title`, `description`) dalam `DB::transaction()`.
  - **Jangan** menyalin `meeting_participants`, `attendances`, `minutes`, `published_at`, atau `closed_at`.
  - Set `status = MeetingStatus::Draft`, `uid` ULID baru, `created_by = $actor->id`, dan kosongkan/wajibkan pengisian ulang `starts_at` & `ends_at` (FR-11, PRD 3.6).
- [x] **Penghapusan `draft`**:
  - Pastikan hanya `draft` yang bisa dihapus (terjaga di `MeetingPolicy` dan service).

---

## 2. Resource & UI Pertemuan di Filament (`MeetingResource`)

- [x] **Form Pertemuan**:
  - `meeting_type_id` (Jenis Musy aktif dalam `GroupScope`), `title`, `location`, `starts_at`, `ends_at` (opsional), `group_id` (dalam `GroupScope`).
  - Form tetap bebas diedit selama `draft`; batasi perubahan field struktural setelah `published`/`closed`.
- [x] **Pengelolaan Agenda (`meeting_agendas`)**:
  - Repeater atau RelationManager dengan kolom `sort_order`, `title`, `description`.
  - Boleh ditambah/diubah/dihapus selama status pertemuan **belum `closed`** (PRD 3.7); terkunci saat `closed`.
- [x] **Aksi Pertemuan pada Tabel / Halaman Detail**:
  - **"Publikasikan"** (hanya saat `draft`): tampilkan modal konfirmasi singkat berisi perkiraan jumlah peserta aktif yang akan di-snapshot dan peringatan bila ada peserta nonaktif yang dikecualikan; tampilkan notifikasi hasil setelah publish.
  - **"Duplikat"** (clone): membuat `draft` baru lalu arahkan ke halaman edit `draft` baru agar admin langsung mengisi jadwal `starts_at` / `ends_at`.
  - **"Hapus"**: hanya aktif/tampil untuk status `draft` (FR-14).
- [x] **Halaman Detail Pertemuan (Tahap Awal)**:
  - Tampilkan informasi pertemuan, status (`draft`/`published`/`closed`), jumlah peserta snapshot, daftar agenda, dan tautan ke Daftar Hadir Live (`/meetings/{meeting:uid}/live` — diaktifkan penuh di Tahap 7).

---

## 3. Pengujian Otomatis & Pemeriksaan Kualitas

- [x] **Unit/Feature Test — `MeetingService` (Inti Risiko Tahap 5)**:
  - `publish()` menyalin hanya peserta aktif & tidak terhapus ke `meeting_participants`, mencatat `meeting.published` beserta `excluded_inactive_count` di `audit_logs`, dan mengubah status + `published_at`.
  - `publish()` gagal/ditolak jika Jenis Musy tidak memiliki peserta aktif.
  - Mengubah nama, grup, dapukan, atau menonaktifkan/menghapus peserta di tabel master **tidak mengubah** data di `meeting_participants` pertemuan yang sudah `published` (NFR-03, PRD 9.3).
  - `clone()` menyalin judul, lokasi, Jenis Musy, dan agenda secara berurutan, namun menghasilkan `draft` baru tanpa snapshot, presensi, atau notulensi, dan `uid` baru.
  - Penghapusan pertemuan berhasil saat `draft` dan ditolak oleh policy saat `published` atau `closed`.
  - Agenda dapat diubah saat `draft` dan `published`, serta terkunci saat `closed`.
- [x] **Kualitas Kode**:
  - Jalankan `vendor/bin/pint --test` dan `php artisan test`.

---

## 4. Definisi Selesai (DoD) Tahap 5

1. Admin dapat membuat pertemuan `draft`, menyusun agenda berurutan, menduplikat pertemuan lama, dan menghapus pertemuan `draft`.
2. Aksi "Publikasikan" membuat snapshot permanen peserta aktif ke `meeting_participants`, menampilkan peringatan jumlah peserta nonaktif, dan mencatat `audit_logs`.
3. Perubahan data master tidak memengaruhi snapshot pertemuan yang sudah dipublikasikan.
4. Seluruh pengujian otomatis (termasuk uji snapshot dan clone) dan Laravel Pint lulus.
