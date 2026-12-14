# PRD v2: Musy — Phase 2 (Penyempurnaan Daerah)

**Status:** Draft Siap Review (Lanjutan [PRD.md](PRD.md) pasca-REV-1)  
**Target Fase:** Phase 2 (`2.0` – `2.9`)  
**Prinsip Dokumen:** Dokumen ini adalah spesifikasi delta untuk Phase 2. Fitur inti Phase 1 beserta perbaikan pasca-deploy pada [REV-1/TODOLIST.md](REV-1/TODOLIST.md) dianggap sudah menjadi baseline aktif dan tidak diulang sebagai backlog.

---

## 1. Overview & Baseline Arsitektur

### 1.1 Tujuan Phase 2
Menjadikan Musy tangguh di kondisi lapangan (sinyal tidak stabil, multi-scanner bersamaan) serta melengkapi siklus operasional musyawarah daerah selama satu tahun penuh (kalender, lampiran notulensi, rekap tahunan, dan ekspor).

### 1.2 Baseline Teknis (P1 + REV-1) yang Wajib Dipertahankan
Seluruh fitur Phase 2 wajib mematuhi fondasi arsitektur yang sudah terkunci di P1 + REV-1:
1. **Keamanan Route & Multi-Daerah (`HasUid`):** Seluruh resource strategis memakai `uid` (ULID `char(26)`) di URL (`Group`, `Position`, `Participant`, `MeetingType`, `Meeting`, `User`, dan tabel baru P2 seperti `meeting_attachments`).
2. **Isolasi Data (`GroupScope` & Policy):** Data antar-daerah terisolasi otomatis oleh `GroupScope` (kecuali `Superadmin` pada P2-2.0). Setiap endpoint privat baru wajib memeriksa hak akses dan `GroupScope`.
3. **Autentikasi Satu Pintu:** Seluruh login (`admin`, `scanner`, dan nantinya `superadmin`) melewati `/admin/login` (Filament) dan diarahkan berdasarkan peran (`LoginResponse`), kecuali alur klaim *QR Auth Link* terbatas di P2-2.3.
4. **Standar UI/UX Filament:** Tema `Color::Emerald`, grup navigasi `Data Master` / `Pertemuan` / `Pengaturan`, tabel memakai `ActionGroup` & tab filter ber-badge, halaman `View` memakai Tab View (`?relation=...`), breadcrumb max 30 karakter (`HasResourceBreadcrumbs`), serta warna badge konsisten lewat `HasColor` pada Enum.
5. **Integritas Data & Hierarki:** Snapshot `meeting_participants` (termasuk `level`) dan `positions.sort_order` menjadi sumber acuan baku untuk rekap dan urutan hierarki pada ekspor laporan.
6. **Kendala Shared Hosting:** Aplikasi tetap harus berjalan mulus di shared hosting (`QUEUE_CONNECTION=sync`, tanpa binary eksternal/headless browser).

### 1.3 Bukan Tujuan Phase 2 (Ditunda ke Phase 3 / Phase 4)
- Impor massal peserta via CSV dengan pencocokan `member_code` / kombinasi nama+dapukan+grup (Phase 3).
- Aktivasi penuh presensi mandiri level desa & kelompok beserta pencatatan mutasi peserta antar-grup (Phase 3).
- Notifikasi WhatsApp/Email otomatis dan multi-tenant subdomain terpisah (Phase 4).

---

## 2. Milestone Phase 2

Agar implementasi aman dan bisa di-deploy bertahap tanpa mengganggu musyawarah yang sedang berjalan, Phase 2 dibagi menjadi 3 sub-milestone:

| Sub-Milestone | Cakupan | Ketergantungan |
|---|---|---|
| **P2-A: Tata Kelola & Analitik** | `2.0` Role `Superadmin`, `2.8` Rekap Tahunan & Tab `Kehadiran Musyawarah`, `2.9` Ekspor Excel & PDF | P1 + REV-1 stabil |
| **P2-B: Operasional & Dokumen** | `2.4` Lampiran Notulensi Privat, `2.5` Kalender Bulanan, `2.6` Cek Bentrok Jadwal | P1 + REV-1 stabil |
| **P2-C: Ketahanan Lapangan** | `2.1` Mode Offline + `attendance_actions`, `2.2` Resolusi Konflik Multi-Scanner, `2.3` QR Auth Link, `2.7` Auto-Refresh Presensi | P2-A/B stabil |

---

## 3. Kebutuhan Fungsional & Non-Fungsional Phase 2

### 3.1 P2-2.0 — Role `Superadmin` (Lintas Daerah)
- **FR-2.0.1:** Menambahkan nilai enum `UserRole::Superadmin` (`superadmin`, label `Superadmin`, warna badge `danger`/`warning`).
- **FR-2.0.2:** `Superadmin` dapat melihat dan mengelola seluruh daerah (`GroupScope` dan `UserPolicy` dilewati khusus untuk `Superadmin`, sedangkan `admin` daerah tetap terisolasi di daerahnya sendiri).
- **FR-2.0.3:** Hanya `Superadmin` yang dapat membuat akun `admin` level `daerah` baru atau berpindah konteks inspeksi antar-daerah.

### 3.2 P2-2.8 — Rekap Tahunan, Tren, & Tab Kehadiran Peserta
- **FR-2.8.1 (Aturan Hitung Baku):** Sebelum implementasi, definisi metrik dikunci (apakah `Izin` dihitung dalam persentase kehadiran atau dipisah, perlakuan peserta yang bergabung di tengah tahun, serta pengecualian pertemuan tanpa peserta).
- **FR-2.8.2 (Rekap Tahunan & Tren):**
  - Dihitung dari snapshot `meeting_participants` (termasuk `level`) dan `attendances`, **bukan** dari data master `participants` saat ini, agar riwayat historis tidak berubah saat peserta pindah/nonaktif.
  - Filter per tahun, per `Jenis Musyawarah`, per `Grup`, dan per `Tingkat` (`daerah` / `desa` / `kelompok`).
  - Urutan daftar peserta pada rekap mengikuti hierarki `positions.sort_order` lalu nama.
- **FR-2.8.3 (Tab `Kehadiran Musyawarah` pada `ViewParticipant`):**
  - Menambahkan tab baru `Kehadiran Musyawarah` (`?relation=attendances` atau tab analitik) pada halaman detail `Peserta` dengan komponen:
    - Card **Persentase Kehadiran** keseluruhan peserta.
    - Ringkasan rasio **Kehadiran Daerah / Jumlah Musyawarah Daerah**.
    - Ringkasan rasio **Kehadiran Desa / Jumlah Musyawarah Desa**.
    - Ringkasan jumlah **Izin** dan **Tidak Hadir**, dilengkapi daftar riwayat pertemuan yang diikuti.

### 3.3 P2-2.9 — Ekspor Excel dan PDF
- **FR-2.9.1:** Ekspor daftar hadir per pertemuan (format baku: header pertemuan, rekap H/I/TH, daftar peserta urut `sort_order` dapukan + status + catatan utusan).
- **FR-2.9.2:** Ekspor rekap tahunan satu daerah dalam format **Excel (`.xlsx`)** dan **PDF (`.pdf`)**.
- **NFR-2.9.1:** Pembuatan PDF wajib menggunakan library PHP murni yang berjalan di shared hosting (tanpa Chromium/Node binary) dan proses ekspor besar dioptimasi agar tidak timeout di `QUEUE_CONNECTION=sync`.

### 3.4 P2-2.4 — Lampiran Notulensi (`meeting_attachments`)
- **FR-2.4.1:** Admin dapat mengunggah beberapa file lampiran pada halaman `ViewMeeting` (Tab `Informasi Umum` atau Tab `Lampiran`), maksimal **3 MB per file**, batas 5–10 file per pertemuan.
- **FR-2.4.2:** Tipe file dibatasi ke gambar (`jpg`, `jpeg`, `png`, `webp`), `pdf`, dan dokumen kantor umum (`doc`, `docx`, `xls`, `xlsx`). File gambar dikompresi otomatis di server.
- **FR-2.4.3:** Penyimpanan menggunakan disk privat (`storage/app/private`). Akses unduh hanya melalui route terproteksi `/attachments/{attachment:uid}` yang memeriksa login aktif + `GroupScope`.
- **FR-2.4.4:** Unggah dan hapus lampiran dicatat ke `audit_logs`.

### 3.5 P2-2.5 & P2-2.6 — Kalender Bulanan & Cek Bentrok Jadwal
- **FR-2.5.1 (Kalender Native & Scope URL):** Halaman kalender pertemuan bulanan dibangun sebagai halaman Blade native (Tailwind + Alpine, desktop *month grid* + mobile *agenda list*) di `/calendar/{group:uid}` (dengan pintasan menu dari panel admin) yang membedakan warna status (`Draft`, `Published`, `Closed` mengikuti `MeetingStatus::getColor()`).
- **FR-2.5.2 (Aturan Akses & Preview Berpassword):**
  - **Mode Terautentikasi (`auth`):** User yang berhak pada `GroupScope` grup dapat melihat `Draft`, `Published`, dan `Closed` untuk grup tersebut dan turunannya (`children`), serta melihat pertemuan **`Published` saja** dari grup induk (`parent`) sebagai referensi read-only. Klik pertemuan milik grup dalam `GroupScope` mengarahkan ke `ViewMeeting` (`/admin/meetings/{uid}`).
  - **Mode Preview Tanpa Login:** Jika `groups.is_calendar_public` aktif (`true`), URL `/calendar/{group:uid}` dapat diakses tanpa login hanya untuk preview jadwal dasar (`Published` & `Closed` grup tersebut + turunannya, serta `Published` induknya; tanpa `Draft`, notulensi, lampiran, atau data peserta).
  - **Preview Lengkap Berpassword (`?k=` atau Popup):** Admin dapat mengatur `calendar_preview_password` (di-hash) dan toggle `is_calendar_public` pada Tab `Pengaturan Grup` (tab paling akhir di `ViewGroup`), serta menyalin Link Dasar (`/calendar/{uid}`) maupun Link Lengkap (`/calendar/{uid}?k=...` berisi token HMAC dari password). Pengunjung tanpa login yang membuka link dengan `?k=` valid atau memasukkan password pada popup (opsional/dapat ditutup) memperoleh akses sementara (berbasis session, dibatasi *rate limit*) untuk melihat **notulensi** dan **mengunduh lampiran** milik grup tersebut & turunannya (tidak membuka notulensi/lampiran grup induk). Jika `?k=` tidak sesuai atau belum terbuka, sistem tetap menampilkan Basic Preview dengan *placeholder* blur (data asli tidak dikirim ke DOM).
  - **Proteksi URL Preview:** Halaman kalender menyertakan `X-Robots-Tag: noindex, nofollow`, `Referrer-Policy: no-referrer`, dan *rate limiting* (`throttle`).
- **FR-2.6.1:** Saat membuat/mengubah `Meeting`, sistem mengecek irisan waktu (`starts_at`–`ends_at`) dengan pertemuan lain di `group_id` yang sama. Jika bentrok, tampilkan **peringatan (warning)** yang tetap dapat dilewati admin (bukan hard block).

### 3.6 P2-2.1 — Mode Offline & Idempotensi Riwayat (`attendance_actions`)
- **FR-2.1.1 (Pre-requisite Skema):** Menambahkan tabel `attendance_actions` (`client_uuid` unik, `meeting_id`, `processed_at`, `result`) untuk memeriksa duplikasi berdasarkan riwayat UUID yang pernah diproses (memperbaiki keterbatasan P1 yang hanya menyimpan `client_uuid` terakhir di `attendances`).
- **FR-2.1.2 (Penyimpanan Lokal):** Pada halaman `/scan/{meeting:uid}`, tombol **"Unduh data pertemuan"** menyimpan snapshot `meeting_participants` ke IndexedDB sehingga pencarian manual dan validasi QR berjalan offline.
- **FR-2.1.3 (Antrean Offline):** Scan/input saat offline masuk ke antrean lokal (`client_uuid`, `scanned_at`, `device_now`, `member_code`/`meeting_participant_id`, `status`, `source`, `represented_by`).
- **FR-2.1.4 (Indikator & Sinkron):** Tampilkan status `Online`/`Offline` dan jumlah "menunggu sinkron". Saat kembali online, antrean dikirim berurutan sampai habis sebelum scan baru diproses. Tombol segarkan data tidak boleh menghapus antrean lokal.
- **FR-2.1.5 (Koreksi Jam Perangkat):** Klien mengirim `device_now` saat sinkron; server menghitung selisih waktu (*clock skew*) untuk mengoreksi `scanned_at` dan menandai di log jika selisihnya ekstrem.

### 3.7 P2-2.2 — Resolusi Konflik Multi-Scanner
- **FR-2.2.1:** Jika dua petugas memindai/menginput peserta yang sama, nilai dengan `scanned_at` (terkoreksi) paling akhir menang, termasuk untuk perubahan status berbeda.
- **FR-2.2.2:** Setiap konflik dicatat di `audit_logs` (`AuditAction::AttendanceConflict` / `'attendance.conflict'`, warna badge `warning`) dengan detail status sebelum, status sesudah, kedua `scanned_at`, dan kedua pelaku (`recorded_by`), agar dapat difilter pada Tab `Log` di `ViewMeeting`.

### 3.8 P2-2.3 & P2-2.7 — QR Auth Link Scanner & Auto-Refresh Presensi
- **FR-2.3.1:** Admin dapat membuat *QR Auth Link* sekali klaim untuk pasangan `(meeting_id, user_id)` yang disimpan di `scanner_sessions` (`uid`, token hash, status aktif/`sync_only`/revoked).
- **FR-2.3.2:** Saat pertemuan berstatus `Closed`, sesi otomatis turun ke mode `sync_only` (hanya boleh mengirim antrean tertunda). Admin dapat melakukan *hard revoke* kapan saja; antrean lokal yang gagal terkirim bisa diekspor sebagai cadangan JSON.
- **FR-2.7.1:** Layar `/scan/{meeting:uid}` dan `/meetings/{meeting:uid}/live` melakukan muat ulang data ringan tiap 60–90 detik dan saat tab aktif kembali (`visibilitychange`) tanpa mengganggu kamera atau antrean offline.

---

## 4. Perubahan Skema Database (Delta ERD Phase 2)

Menambah tabel/kolom berikut di atas skema P1 + REV-1 (lihat juga rancangan awal di [ERD.md](ERD.md#L177-L228)):

```mermaid
erDiagram
    meetings ||--o{ attendance_actions : "meeting_id"
    meetings ||--o{ meeting_attachments : "meeting_id"
    users ||--o{ meeting_attachments : "uploaded_by"
    meetings ||--o{ scanner_sessions : "meeting_id"
    users ||--o{ scanner_sessions : "user_id"

    attendance_actions {
        bigint id PK
        char36 client_uuid UK
        bigint meeting_id FK
        varchar30 result
        timestamp processed_at
        timestamp created_at
    }

    meeting_attachments {
        bigint id PK
        char26 uid UK "ULID, dipakai di URL"
        bigint meeting_id FK
        bigint uploaded_by FK
        varchar30 disk
        varchar255 path
        varchar200 original_name
        varchar100 mime_type
        bigint size_bytes
        timestamp created_at
        timestamp updated_at
    }

    scanner_sessions {
        bigint id PK
        char26 uid UK
        bigint meeting_id FK
        bigint user_id FK
        varchar64 token_hash UK
        varchar20 mode "active, sync_only, revoked"
        timestamp claimed_at
        timestamp expires_at
        timestamp revoked_at
        timestamp created_at
        timestamp updated_at
    }
```

**Penambahan Kolom pada Tabel `groups` (P2-2.5):**
- `is_calendar_public` (`boolean`, default `true`) — toggle on/off akses preview kalender tanpa login.
- `calendar_preview_password` (`varchar(255)`, nullable) — hash password untuk membuka preview lengkap (notulensi & unduh lampiran) tanpa login admin.

---

## 5. Kriteria Selesai (DoD) Phase 2

1. **P2-A Selesai:** `Superadmin` dapat mengelola lintas daerah; admin daerah dapat melihat rekap tahunan, Tab `Kehadiran Musyawarah` pada `ViewParticipant`, serta mengunduh laporan Excel dan PDF di shared hosting tanpa error/timeout.
2. **P2-B Selesai:** Lampiran notulensi tersimpan di disk privat dan hanya bisa diakses sesuai `GroupScope` lewat `/attachments/{attachment:uid}`; kalender bulanan dan peringatan bentrok jadwal berfungsi.
3. **P2-C Selesai:** Simulasi presensi dengan koneksi terputus dan dua scanner bersamaan berjalan tanpa kehilangan data maupun duplikat, konflik tercatat di Tab `Log`, dan *QR Auth Link* serta *hard revoke* terverifikasi oleh automated test + UAT.
