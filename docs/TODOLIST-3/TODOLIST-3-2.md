# TODOLIST-3-2 — Phase 3 Tahap B: Matriks Kehadiran Tahunan per Jenis Musyawarah (Blade Non-Filament)

Dokumen eksekusi untuk **Sub-Milestone P3-B** sesuai [PRD-v3.md](../PRD-v3.md), [DESIGN.md](../DESIGN.md), dan [CONTENT.md](../CONTENT.md).

---

## 0. Prasyarat & Penguncian Ruang Lingkup

- [x] **Kunci Aturan Hitung & Snapshot:**
  - Seluruh kalkulasi matriks tetap menggunakan aturan terkunci [AttendanceReportService.php](../../app/Services/AttendanceReportService.php) (`Closed` saja, `Hadir / Total Pertemuan Closed yang diikuti × 100%`, `Izin` dipisah, pertemuan `0` snapshot dilewati).
  - Kolom matriks dibentuk secara dinamis dari pertemuan `Closed` aktual pada **Jenis Musyawarah** & **Tahun** terpilih dengan label `Bulan (Tanggal)` (mis. `Jan (12)`, `Feb (10)`, `Feb (24)`).
  - Akses **wajib login** (`auth`, `EnsureUserIsActive`) untuk `admin` (terikat `GroupScope`) dan `Superadmin`.

---

## 1. Service Data Matriks (`AttendanceReportService`)

- [x] **Perluas [AttendanceReportService.php](../../app/Services/AttendanceReportService.php):**
  - Tambahkan method terstruktur (mis. `getAnnualMatrix(int $year, int $meetingTypeId, ?int $groupId = null, ?int $positionId = null, ?string $search = null): array`) yang mengembalikan:
    1. **Daftar Pertemuan Kolom:** Pertemuan `Closed` pada `year` & `meeting_type_id` terpilih (terikat `GroupScope`), urut kronologis `starts_at`, memuat `id`, `uid`, `title`, `starts_at`, label `Bulan (Tanggal)`, serta rekap total kolom (`hadir`, `izin`, `tidak_hadir`, `percentage`).
    2. **Daftar Baris Peserta:** Peserta unik yang muncul pada minimal satu snapshot `meeting_participants` pertemuan tersebut, urut `positions.sort_order` lalu `name`, dilengkapi map sel per `meeting_id` (`status`: `hadir` | `izin` | `tidak_hadir` | `not_invited`, flag `is_represented`, dan teks tooltip `delegate_label`), serta ringkasan baris (`hadir`, `izin`, `tidak_hadir`, `percentage`).
  - Pastikan query bebas N+1 (mengambil snapshot dan `attendances` + `representedParticipant` secara *eager/batch* berdasarkan `$meetingIds`) agar ringan di `QUEUE_CONNECTION=sync`.

---

## 2. Controller, Route, & Pintasan Navigasi Filament

- [x] **Controller & Route Terproteksi ([routes/web.php](../../routes/web.php)):**
  - Buat controller khusus (mis. `app/Http/Controllers/AttendanceMatrixController.php`) di bawah middleware `['auth', EnsureUserIsActive::class]`.
  - Periksa izin akses (`$user->isAdmin() || $user->isSuperadmin()`), serta kunci `GroupScope` agar `admin` daerah hanya bisa memilih `MeetingType` dan `Group` dalam daerahnya sendiri (`403` jika memanipulasi parameter di luar scope).
- [x] **Pintasan Menu di Filament:**
  - Buat/tambahkan halaman pintasan navigasi di grup `Pertemuan` (mengikuti pola `MeetingCalendarPage`) dengan label **`Matriks Kehadiran`** yang mengarahkan ke route matriks Blade non-Filament.
  - Integrasikan tombol/pintasan **Ekspor Excel (`.xlsx`)** di header halaman matriks agar terhubung ke [ReportExportService.php](../../app/Services/ReportExportService.php) sesuai filter `year`, `meeting_type_id`, dan `group_id` aktif.

---

## 3. UI Blade Non-Filament (`DESIGN.md` & `CONTENT.md`)

- [x] **Buat View Blade (mis. `resources/views/reports/attendance-matrix.blade.php`):**
  - Gunakan palet warna `Emerald` + `Slate`, font `Instrument Sans`, dan `tabular-nums` sesuai [DESIGN.md](../DESIGN.md) serta struktur naskah [CONTENT.md](../CONTENT.md#L186-L216).
  - **Header & Toolbar:** Judul + metadata daerah/jenis musyawarah/tahun + tombol `Ekspor Excel`, `Cetak`, dan `Kembali ke Admin` (`print:hidden`).
  - **Filter:** Dropdown `Jenis Musyawarah` (wajib), `Tahun` (wajib), pemilih `Daerah / Grup` (khusus `Superadmin`), serta filter cepat `Grup`, `Dapukan`, dan `Cari nama peserta...`.
  - **Tabel Matriks:**
    - Wrapper *horizontal scroll* dengan **sticky header** (`sticky top-0`) dan **sticky kolom kiri** (`No`, `Nama Peserta`, `Dapukan`).
    - Badge sel ringkas (`H` Emerald + tanda mikro bila mewakili, `I` Amber, `TH` Red/Slate, `—` netral pudar) dengan detail/tooltip saat hover/klik.
    - Kolom ringkasan kanan (`H`, `I`, `TH`, `% Hadir`) dan baris footer total per pertemuan bulanan.
    - Dukungan mode cetak (`print:`) yang rapi dan menyembunyikan toolbar/filter.
    - *Empty state* yang jelas jika belum ada pertemuan `Closed` pada filter terpilih.

---

## 4. Pengujian Otomatis & Verifikasi

- [x] **Feature & Service Tests:**
  - `AttendanceMatrixTest`:
    - Verifikasi akses (`guest` diarahkan ke login, `scanner` ditolak `403`, `admin` daerah hanya melihat `MeetingType` & data daerahnya, `Superadmin` dapat memilih daerah).
    - Verifikasi akurasi kolom pertemuan `Closed` (termasuk kasus >1 pertemuan dalam bulan yang sama, pertemuan `Published`/`Draft` dikecualikan).
    - Verifikasi sel `H` (termasuk indikator utusan dari `P3-A`), `I`, `TH`, dan `—` (peserta yang tidak masuk snapshot pertemuan tertentu tidak dihitung sebagai pembagi `% Hadir`).
    - Verifikasi halaman merender filter, baris peserta urut `sort_order`, dan footer ringkasan tanpa error/N+1 berlebih.
- [x] **Kualitas Kode & Suite Lengkap:**
  - Jalankan `vendor/bin/pint --dirty --format agent`.
  - Jalankan `php artisan test --compact` dan pastikan 100% lulus.

---

## 5. Definisi Selesai (DoD) TODOLIST-3-2

1. Admin daerah (dan `Superadmin`) dapat membuka halaman **Matriks Kehadiran** non-Filament dari menu Filament, memfilter berdasarkan **Jenis Musyawarah** dan **Tahun**, dan melihat rekap matriks lintas pelaksanaan bulanan dengan *sticky* kolom & header.
2. Seluruh kalkulasi konsisten dengan snapshot historis `AttendanceReportService`, mendukung mode cetak (`print:`) dan ekspor Excel, terisolasi `GroupScope`, serta lulus seluruh automated tests dan Pint.
