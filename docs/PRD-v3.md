# PRD v3: Musy — Phase 3 (Edisi Khusus Admin Daerah)

**Status:** Draft Siap Review (Lanjutan [PRD-v2.md](PRD-v2.md))  
**Target Fase:** Phase 3 — Edisi Daerah (`P3-A` & `P3-B`)  
**Prinsip Dokumen:** Dokumen ini adalah spesifikasi delta untuk Phase 3 yang difokuskan **hanya pada kebutuhan operasional Admin Daerah** (serta `Superadmin` lintas daerah). Seluruh fitur Phase 1 ([PRD.md](PRD.md)), perbaikan pasca-deploy ([REV-1/TODOLIST.md](REV-1/TODOLIST.md)), dan Phase 2 ([PRD-v2.md](PRD-v2.md)) dianggap sudah menjadi baseline aktif dan tidak diulang sebagai backlog.

---

## 1. Overview & Penguncian Ruang Lingkup (*Scope Lock*)

### 1.1 Tujuan Phase 3 (Edisi Daerah)
Menutup dua kebutuhan operasional nyata tingkat daerah pasca-Phase 2 tanpa menambah kerumitan *multi-level* yang belum dipakai:
1. **Mewakili Terstruktur (`P3-A`):** Mempercepat pencatatan perwakilan antarpeserta terdaftar langsung di layar presensi melalui relasi terstruktur, tanpa mengubah arti catatan utusan teks bebas dari Phase 1.
2. **Matriks Kehadiran Tahunan per Jenis Musyawarah (`P3-B`):** Menyediakan halaman Blade custom non-Filament untuk memantau kehadiran seluruh peserta dalam satu tabel matriks lintas pelaksanaan bulanan dengan filter Jenis Musyawarah dan Tahun.

### 1.2 Baseline Teknis (P1 + REV-1 + P2) yang Wajib Dipertahankan
Seluruh implementasi Phase 3 wajib mematuhi fondasi arsitektur yang sudah terkunci:
1. **Keamanan Route & Multi-Daerah (`HasUid`):** Seluruh resource dan halaman strategis memakai `uid` (ULID `char(26)`) pada URL.
2. **Isolasi Data (`GroupScope` & Policy):** Data antar-daerah terisolasi otomatis oleh `GroupScope` (kecuali `Superadmin`). Admin daerah hanya mengakses grup daerahnya beserta data turunan dalam cakupan daerah tersebut.
3. **Autentikasi Terproteksi:** Login tetap melalui `/admin/login` (atau *QR Auth Link* khusus scanner dari P2-2.3).
4. **Standar UI/UX:**
   - Panel admin tetap memakai Filament v5 bertema `Color::Emerald` dengan `HasResourceBreadcrumbs`.
   - Halaman non-Filament wajib mengikuti [DESIGN.md](DESIGN.md) (`Emerald` + `Slate`, `Instrument Sans`, `tabular-nums`, dan dukungan mode cetak `print:`).
5. **Integritas Snapshot & Aturan Hitung Baku:**
   - Seluruh laporan historis wajib membaca snapshot `meeting_participants` (termasuk `level`, `group_id`, `position_name`) dan `attendances`, **bukan** data master `participants` saat ini.
   - Rumus persentase kehadiran tetap mengacu pada aturan terkunci `AttendanceReportService`: `Hadir / Total Pertemuan Closed yang diikuti × 100%` (`Izin` dipisah; pertemuan `Closed` dengan `0` snapshot dilewati).
6. **Kendala Shared Hosting & Offline:** Tetap berjalan mulus pada `QUEUE_CONNECTION=sync` tanpa binary eksternal, serta menjaga idempotensi `attendance_actions` (`client_uuid`) dan antrean offline IndexedDB pada layar presensi.

### 1.3 Fitur yang Sengaja Dilewati & Dikunci (*Out of Scope*)
Untuk menjaga fokus rilis dan menghindari *over-engineering*, item berikut **secara eksplisit dikunci di luar lingkup PRD v3**:

| Item yang Dilewati | Sumber Awal | Status Kunci | Alasan |
|---|---|---|---|
| **UI Admin Desa & Kelompok, `GroupScope` Penuh 3 Level, Aturan Parent-Child, & Mutasi Antar-Level** | Phase 3 ([NEXT.md](NEXT.md#L146-L177)) | **Ditunda** | Kebutuhan pengguna admin desa/kelompok belum ada saat ini; skema DB 3 level tetap aman untuk diaktifkan di masa depan. |
| **Impor CSV/Excel via UI (`ParticipantCsvImporter`)** | Phase 3 ([NEXT.md](NEXT.md#L155-L166)) | **Dilewati** | Input master daerah tetap menggunakan seeder `.json` dan CRUD Filament. |
| **Peran Tambahan (`viewer` / `notulis`)** | Phase 3 ([NEXT.md](NEXT.md#L156)) | **Dilewati** | Peran aktif tetap `Superadmin`, `admin`, dan `scanner`. |
| **Template Kartu QR Kustom (`CardTemplate`)** | Phase 4 ([NEXT.md](NEXT.md#L188)) | **Dilewati** | Generator kartu QR standar sudah mencukupi kebutuhan operasional daerah. |
| **QR Bertanda Tangan / Berputar** | Phase 4 ([NEXT.md](NEXT.md#L189)) | **Ditolak** | Kartu QR peserta dicetak fisik (statis) agar dapat dipakai ulang lintas pertemuan; token dinamis/berputar tidak kompatibel dengan kartu cetak. |
| **Retensi & Arsip Pertemuan (`archived_at`)** | Phase 4 ([NEXT.md](NEXT.md#L192)) | **Dilewati** | Daftar pertemuan aktif dibiarkan tampil utuh tanpa mekanisme penyembunyian/arsip. |
| **Penyimpanan Cloud (S3/R2)** | Phase 4 ([NEXT.md](NEXT.md#L191)) | **Dilewati** | Lampiran notulensi (maks 3 MB terkompresi) tetap disimpan di disk `private` shared hosting. |
| **Backlog Lanjutan Lainnya** | Phase 4 ([NEXT.md](NEXT.md#L190-L196)) | **Tetap di Backlog** | Dapukan ganda, notifikasi WhatsApp/Email (`QUEUE_CONNECTION` async), token API multi-client, kegiatan selain musyawarah, dan peninjauan ulang Filament tidak dikerjakan di v3. |

---

## 2. Milestone Phase 3 (Edisi Daerah)

| Sub-Milestone | Cakupan | Ketergantungan |
|---|---|---|
| **P3-A: Mewakili Terstruktur** | Kolom & relasi `represented_participant_id`, alur UI presensi `/scan/{meeting:uid}`, dukungan antrean offline IndexedDB, dan tampilan Live/Ekspor | Baseline P1 + P2 (`attendance_actions`) |
| **P3-B: Matriks Kehadiran Tahunan** | Perluasan `AttendanceReportService`, halaman Blade custom non-Filament (tabel matriks Jenis Musyawarah per pelaksanaan bulan & filter tahun), pintasan menu Filament, dan dukungan cetak | Baseline P2-A (`AttendanceReportService`, `ReportExportService`) & [DESIGN.md](DESIGN.md) |

---

## 3. Kebutuhan Fungsional & Non-Fungsional

### 3.1 P3-A — Mewakili Terstruktur (`represented_participant_id`)
- **FR-3.1.1 (Relasi Terstruktur & Kompatibilitas Mundur):**
  - Menambah kolom nullable `represented_participant_id` (`bigint unsigned`, FK ke `meeting_participants.id` dengan `nullOnDelete`) pada tabel `attendances`.
  - Kolom `represented_by` (`varchar(255)`, nullable) dari Phase 1 **tetap dipertahankan** dan tidak berubah maknanya untuk menampung catatan utusan teks bebas (misalnya jika utusan berasal dari luar daftar target pertemuan).
- **FR-3.1.2 (Validasi Integritas Data):**
  - Jika `represented_participant_id` diisi, nilainya **wajib** merujuk ke baris `meeting_participants` pada `meeting_id` yang sama dan **tidak boleh** sama dengan `meeting_participant_id` yang dicatat (`represented_participant_id != meeting_participant_id`).
  - Status yang menggunakan perwakilan tetap tercatat sebagai status kehadiran pertemuan (`hadir` atau sesuai pilihan petugas) pada peserta yang diwakili, dengan penanda utusan terstruktur.
- **FR-3.1.3 (Alur UX di Layar Presensi `/scan/{meeting:uid}`):**
  - **Alur 1 — Dari Peserta yang Datang (Scan QR / Pencarian Peserta Utusan):** Setelah petugas memindai atau mencatat kehadiran peserta yang datang (mis. Peserta B), tersedia aksi cepat **"Catat Mewakili Peserta Lain"** langsung di layar feedback/presensi agar petugas dapat memilih peserta yang diwakili (mis. Peserta A dari daftar snapshot target pertemuan) dan langsung menyimpan kehadirannya (`represented_participant_id = B`, status `hadir`) tanpa mengganggu status hadir B sendiri.
  - **Alur 2 — Dari Pencarian Manual Peserta yang Diwakili (Peserta A):** Pada form input/ubah manual peserta A, petugas dapat memilih **Utusan dari Daftar Peserta (`represented_participant_id`)** melalui pencarian cepat, atau mengisi **Catatan Utusan Bebas (`represented_by`)** bila utusannya tidak masuk snapshot pertemuan.
  - **Alur 3 — Deteksi QR Non-Target Satu Grup (Online Only):** Jika QR yang dipindai bukan bagian dari `meeting_participants`, **saat online** server mengecek tabel `participants` (aktif & dalam cakupan pertemuan). Jika ditemukan dan memiliki target pertemuan pada `group_id` (+ `level`) yang sama:
    - Sistem **tidak melakukan auto-insert** sepihak; jika seluruh target di grup tersebut sudah hadir/izin, tampilkan info bahwa grup sudah lengkap sehingga petugas dapat mengabaikan.
    - Jika masih ada target yang belum hadir, petugas dapat memilih target tersebut dengan 1 ketuk untuk dicatat `hadir` dengan `represented_by` otomatis terisi `"{Nama} ({Dapukan})"`.
    - Saat **offline**, IndexedDB tetap hanya menyimpan `meeting_participants` (tidak mengunduh master peserta).
  - **Alur 4 — Auto-Reset Utusan Saat Target Hadir Langsung:** Jika peserta target yang sebelumnya tercatat melalui perwakilan ternyata datang sendiri (scan QR miliknya atau dicatat hadir langsung tanpa utusan), `represented_participant_id` dan `represented_by` otomatis dikosongkan (`null`) dan dicatat ke `audit_logs`.
  - **Alur 5 — Panel Preview Status Satu Grup Semi-Realtime:** Setiap kali scan QR berhasil (maupun deteksi non-target), di bawah banner umpan balik tampil panel ringkas **Status Grup [Nama Grup]** yang memperlihatkan target lain pada `group_id` yang sama (*Sudah Hadir/Izin* vs *Belum Datang*), diperbarui langsung saat scan serta ikut segar melalui auto-refresh 60–90 detik (`P2-2.7`).
- **FR-3.1.4 (Tampilan di `ViewMeeting`, Live View, & Ekspor):**
  - Pada tabel kehadiran `ViewMeeting`, halaman `/meetings/{meeting:uid}/live`, serta ekspor Excel Daftar Hadir (`ReportExportService`), kolom utusan menampilkan nama + dapukan peserta dari relasi `representedParticipant` (jika ada), atau jatuh kembali ke teks `represented_by` (jika hanya teks bebas yang diisi).
  - Perubahan `represented_participant_id` tercatat di `audit_logs` bersama `represented_by` agar jejak koreksi/konflik tetap lengkap.
- **NFR-3.1.1 (Kompatibilitas Offline & Multi-Scanner):**
  - Payload antrean lokal IndexedDB di `/scan/{meeting:uid}` wajib menyertakan `represented_participant_id` (nullable).
  - Pencarian pilihan "mewakili siapa" saat mode offline membaca snapshot `meeting_participants` lokal di IndexedDB tanpa membutuhkan koneksi server.
  - `AttendanceService::record()` memproses `represented_participant_id` secara konsisten dalam aturan idempotensi `attendance_actions` dan resolusi konflik `scanned_at` terkoreksi.

### 3.2 P3-B — Halaman Matriks Kehadiran Tahunan per Jenis Musyawarah (Blade Non-Filament)
- **FR-3.2.1 (Route, Akses, & Navigasi):**
  - Menyediakan halaman Blade custom non-Filament terproteksi login (`auth`, `EnsureUserIsActive`) — misalnya di `/reports/attendance-matrix` (atau `/admin` pintasan menuju halaman native tersebut) yang hanya dapat diakses oleh `admin` (terikat `GroupScope` daerahnya) dan `Superadmin`.
  - Tidak dibuka untuk akses publik tanpa login guna menjaga privasi data kehadiran per individu.
  - Menambahkan pintasan menu **`Matriks Kehadiran`** di grup navigasi `Pertemuan` pada panel Filament yang membuka halaman tersebut (halaman `AttendanceReportPage` bawaan P2 tetap dapat disembunyikan atau diarahkan agar tidak terjadi duplikasi fungsi).
- **FR-3.2.2 (Filter Utama & Sekunder):**
  - **Filter Wajib:** **Jenis Musyawarah** (`meeting_type_id`, terikat `GroupScope`) dan **Tahun** (`year`, default tahun berjalan). Untuk `Superadmin`, tersedia pula pemilih **Daerah / Grup** agar konteks tetap terarah.
  - **Filter Pendukung:** Filter cepat berdasarkan **Grup/Tingkat**, **Dapukan**, serta **pencarian nama peserta** langsung di halaman tanpa memuat ulang struktur dasar secara berat.
- **FR-3.2.3 (Struktur Kolom Pelaksanaan Bulanan & Baris Peserta):**
  - **Kolom Pelaksanaan (Horizontal):** Kolom dibentuk dari **daftar pertemuan berstatus `Closed` aktual** pada Jenis Musyawarah dan Tahun terpilih, diurutkan kronologis berdasarkan `starts_at`. Setiap kolom menampilkan label **Bulan + Tanggal singkat** (contoh: `Jan (12)`, `Feb (10)`, `Feb (24)`), sehingga jika dalam satu bulan ada lebih dari satu pertemuan (atau ada bulan tanpa pertemuan), seluruh pelaksanaan tetap tampil presisi tanpa menumpuk sel.
  - **Baris Peserta (Vertikal):** Seluruh peserta unik yang muncul pada minimal satu snapshot `meeting_participants` dari daftar pertemuan di atas, diurutkan berdasarkan `positions.sort_order` lalu `name` (konsisten dengan aturan P2-2.8).
- **FR-3.2.4 (Isi Sel Matriks, Ringkasan, & Interaksi Detail):**
  - Setiap sel persimpangan peserta × pertemuan menampilkan status ringkas berbasis token warna [DESIGN.md](DESIGN.md):
    - **`H`** (Emerald) = `Hadir` (disertai ikon/tanda mikro jika dicatat melalui perwakilan).
    - **`I`** (Amber) = `Izin`.
    - **`TH`** (Slate/Merah lembut) = `Tidak Hadir` (masuk snapshot pertemuan tsb namun tidak ada baris `attendances`).
    - **`—`** (Netral pudar) = Peserta tidak masuk dalam snapshot pertemuan tsb (mis. baru bergabung di bulan berikutnya atau nonaktif).
  - Mengklik atau mengarahkan kursor pada sel menampilkan ringkasan detail pertemuan (judul, tanggal, dan catatan utusan `representedParticipant` / `represented_by` bila ada).
  - **Kolom Ringkasan Kanan:** Menampilkan total **`H`**, **`I`**, **`TH`**, dan **`% Hadir`** per peserta sesuai rumus terkunci `AttendanceReportService` (pertemuan dengan sel `—` tidak ikut menjadi pembagi).
  - **Baris Ringkasan Bawah (Footer Tabel):** Menampilkan total `H / I / TH` serta `% Hadir` untuk masing-masing kolom pertemuan bulanan.
- **FR-3.2.5 (Tata Letak Ergonomis & Mode Cetak):**
  - Tabel menggunakan **sticky header** (judul bulan/tanggal tetap terlihat saat scroll vertikal) dan **sticky kolom kiri** (Nomor, Nama Peserta, Dapukan tetap terlihat saat scroll horizontal).
  - Header kolom pertemuan menyediakan tautan langsung ke detail pertemuan (`ViewMeeting` / `/meetings/{meeting:uid}/live`) bagi admin.
  - Menyediakan tombol **Cetak (`window.print()`)** dengan aturan `print:` (menyembunyikan toolbar filter dan tombol aksi) serta tombol pintasan **Ekspor Excel (`.xlsx`)** yang memanfaatkan `ReportExportService`.
- **NFR-3.2.1 (Performa Shared Hosting):**
  - Query matriks pada `AttendanceReportService` menggunakan agregasi/query terstruktur berbasis ID pertemuan `Closed` dalam 1 tahun (~12–30 pertemuan, ratusan peserta) agar tidak terjadi masalah N+1 dan tetap ringan di `QUEUE_CONNECTION=sync`.

---

## 4. Perubahan Skema Database (Delta ERD Phase 3)

Phase 3 hanya membutuhkan **1 penambahan kolom** pada tabel `attendances` di atas skema P1 + REV-1 + P2 (tanpa tabel baru untuk `P3-B`):

```mermaid
erDiagram
    meeting_participants ||--o{ attendances : "meeting_participant_id"
    meeting_participants ||--o{ attendances : "represented_participant_id"

    attendances {
        bigint id PK
        bigint meeting_participant_id FK "UK"
        varchar20 status "hadir, izin"
        varchar20 source "qr, manual"
        varchar255 represented_by "null, teks bebas P1"
        bigint represented_participant_id FK "null, P3-A"
        bigint recorded_by FK
        char36 client_uuid
        datetime scanned_at
        timestamp created_at
        timestamp updated_at
    }
```

**Catatan Migration:**
- `attendances.represented_participant_id`: `foreignId('represented_participant_id')->nullable()->after('represented_by')->constrained('meeting_participants')->nullOnDelete()`.
- Tidak ada perubahan kolom atau enum lain untuk `P3-B` karena seluruh data matriks dibaca dari tabel `meetings`, `meeting_types`, `meeting_participants`, dan `attendances`.

---

## 5. Kriteria Selesai (DoD) Phase 3

1. **P3-A Selesai:**
   - Petugas di `/scan/{meeting:uid}` (baik mode online maupun antrean offline IndexedDB) dapat mencatat peserta yang mewakili peserta lain dari daftar snapshot target pertemuan melalui `represented_participant_id`, tanpa merusak perilaku teks bebas `represented_by`.
   - Validasi menolak `represented_participant_id` di luar `meeting_id` yang sama atau yang menunjuk ke dirinya sendiri.
   - Informasi perwakilan terstruktur tampil konsisten pada `ViewMeeting`, `/meetings/{meeting:uid}/live`, `audit_logs`, dan ekspor Excel Daftar Hadir.
2. **P3-B Selesai:**
   - Admin daerah (dan `Superadmin`) dapat mengakses halaman Blade custom **Matriks Kehadiran** untuk memilih **Jenis Musyawarah** dan **Tahun**, melihat tabel kehadiran per pelaksanaan bulan dengan kolom nama/dapukan *sticky*, ringkasan `% Hadir` per peserta dan per pertemuan, serta melakukan cetak (`print:`) dan ekspor Excel.
   - Akses halaman terproteksi `auth` + `GroupScope`, akurat membaca data snapshot historis (tidak berubah saat master peserta berubah), serta terverifikasi oleh automated test (`php artisan test --compact`) dan formatter (`vendor/bin/pint --dirty --format agent`).
