# TODOLIST 1.2 — Data Master & Seeder JSON (Phase 1: MVP Daerah)

Tahap 2 dari 8 dokumen todolist Phase 1 (Tahap 2 di [PRD.md bagian 9.1](../PRD.md#L598)).  
Acuan: [PRD.md](../PRD.md) (FR-01–FR-04, bagian 3.1–3.3, 4.1, 8.4, 9.5), [ERD.md](../ERD.md) (bagian 6.5 & 8), dan [NEXT.md](../NEXT.md) (bagian 1.2 & 6).

**Target hasil tahap ini:** Data master (`groups`, `positions`, `participants`, `users`) dapat dikelola lewat Filament dengan ringan, tombol tambah cepat dapukan berfungsi di form peserta, dan data awal (~500 peserta) dapat dimuat via seeder `.json`.

---

## 1. Resource Filament Data Master (Ringan & Fokus Desktop)

Sesuai [PRD.md 8.4](../PRD.md#L571-L576) dan [NEXT.md bagian 6](../NEXT.md#L226): hindari widget yang tidak perlu, batasi kolom tabel seperlunya, dan gunakan pagination sederhana agar tetap cepat pada 500+ data. Seluruh teks UI berbahasa Indonesia.

- [ ] **`GroupResource`** (`app/Filament/Resources/GroupResource.php`)
  - UI Phase 1 **hanya mengelola level `daerah`** (FR-01): batasi query/form resource ke `level = daerah` (skema tetap siap 3 level untuk P3).
  - Kolom form: `name` (wajib, maks 150), `is_active` (toggle, default `true`), `level` otomatis `daerah` (`parent_id = null`).
  - Kolom tabel: nama grup, status aktif, jumlah peserta aktif (opsional jika ringan).
  - **Tanpa aksi hapus** (grup tidak dihapus, hanya dinonaktifkan via `is_active`, PRD 3.1).
- [ ] **`PositionResource`** (Dapukan — `app/Filament/Resources/PositionResource.php`)
  - Daftar datar tanpa parent (FR-02).
  - Form: `name` (wajib, maks 100), `level` (`GroupLevel`, di P1 default/fokus `daerah`), `is_active` (toggle).
  - Tabel: nama dapukan, level, status aktif, filter level & status.
- [ ] **`ParticipantResource`** (Peserta — `app/Filament/Resources/ParticipantResource.php`)
  - Form:
    - `group_id` (Select grup aktif dalam `GroupScope`; di UI P1 opsi level daerah, tetap kompatibel untuk hierarki).
    - `position_id` (Select dapukan aktif) + **tombol tambah cepat (`+`)** modal `createOptionForm` langsung dari form peserta untuk membuat dapukan baru tanpa pindah halaman (FR-02).
    - Tampilkan **peringatan non-blokir** (helper text/notifikasi) apabila `level` dapukan tidak sama dengan `level` grup peserta (`ERD.md` bagian 6.5).
    - `name` (wajib, maks 150).
    - `member_code`: tampilkan read-only/disabled pada halaman edit (immutable, tidak boleh diubah setelah dibuat); pada create terisi otomatis oleh model.
    - `is_active` (toggle, default `true`).
  - Tabel: kolom ringkas (`member_code`, `name`, `group.name`, `position.name`, `is_active`), pencarian nama/`member_code`, filter Grup & Dapukan & Status aktif + SoftDeletes (`TrashedFilter`).
  - Aksi hapus memakai `SoftDeletes`; untuk nonaktif sementara gunakan `is_active` (PRD 3.3).
- [ ] **`UserResource`** (Pengguna — `app/Filament/Resources/UserResource.php`)
  - Form: `name`, `email` (unique), `password` (wajib saat create, opsional saat edit), `group_id` (dalam `GroupScope`), `role` (`admin` atau `scanner`), `is_active` (toggle).
  - Tabel: nama, email, grup, peran (`admin`/`scanner`), status aktif.
  - Pastikan admin tidak bisa mengunci/menonaktifkan dirinya sendiri secara tidak sengaja, dan selalu terikat `GroupScope`.

---

## 2. Seeder `.json` Data Awal (~500 Peserta)

Sesuai [PRD.md 2.1 (FR-04) & 4.1](../PRD.md#L240-L246) serta [ERD.md bagian 8](../ERD.md#L399):

- [ ] **Siapkan struktur & gitignore data sensitif**:
  - Tambahkan folder/pola file data seeder `.json` produksi ke `.gitignore` (misal `database/seeders/data/*.json`) agar data peserta nyata tidak masuk repository.
  - Sediakan file contoh non-sensitif (misal `database/seeders/data/initial.example.json`) sebagai acuan struktur JSON untuk `groups`, `positions`, dan `participants`.
- [ ] **Buat `InitialDataSeeder`** (`database/seeders/InitialDataSeeder.php`) atau command seeder terstruktur:
  - Membaca file `.json` berurutan sesuai ketergantungan FK: `groups` -> `positions` -> `participants` -> (opsional akun `users` awal jika disertakan).
  - Jalankan dalam `DB::transaction()`.
  - Validasi data sebelum/saat seeding: tolak atau laporkan dengan jelas bila ada referensi grup/dapukan tidak ditemukan atau indikasi duplikat (`name + position + group`, sesuai `NEXT.md` 1.2).
  - Pastikan `member_code` otomatis ter-generate unik untuk setiap peserta baru dan proses untuk ~500 peserta cepat dengan `QUEUE_CONNECTION=sync`.

---

## 3. Pengujian Otomatis & Pemeriksaan Kualitas

- [ ] **Feature Test — Resource & Aturan Data Master**:
  - `admin` dapat membuat, mengedit, menonaktifkan (`is_active`), dan me-soft-delete peserta dalam grupnya, serta membuat dapukan via form tambah cepat.
  - `Group` tidak memiliki aksi delete permanen di resource/policy.
  - `member_code` tetap tidak berubah ketika data peserta diedit.
  - `admin` dari grup lain tidak dapat melihat atau mengubah peserta/user di luar `GroupScope`.
  - `scanner` tetap tidak dapat mengakses resource data master (`/admin`).
- [ ] **Feature Test — `InitialDataSeeder`**:
  - Uji seeding menggunakan file contoh JSON (termasuk simulasi ~500 peserta): seluruh grup, dapukan, dan peserta tersimpan lengkap dengan `member_code` unik.
  - Uji validasi gagal bersih (rollback) jika struktur JSON rusak atau referensi tidak valid.
- [ ] **Kualitas Kode**:
  - Jalankan `vendor/bin/pint --test` dan `php artisan test`.

---

## 4. Definisi Selesai (DoD) Tahap 2

1. Admin dapat mengelola grup daerah, dapukan (termasuk tombol `+` dari form peserta), peserta, dan akun `admin`/`scanner` melalui `/admin`.
2. File `.json` produksi terlindungi `.gitignore` dan tersedia contoh formatnya.
3. Seeder `.json` berhasil memuat contoh ~500 peserta dengan aman dalam satu transaksi.
4. Seluruh pengujian otomatis dan Laravel Pint lulus.
