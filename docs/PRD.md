# PRD: Musy

Presensi dan notulensi musyawarah berbasis QR code.

Versi: 1.0 (final untuk Phase 1)

Label fase dipakai di seluruh dokumen: **[P1]** MVP Daerah, **[P2]** Penyempurnaan Daerah, **[P3]** Multi-Level, **[P4]** Lanjutan. Fitur tanpa label berlaku sejak P1.

---

## 1. Overview

### 1.1 Latar belakang

Musyawarah diadakan di tiga tingkat: daerah, desa, dan kelompok. Pesertanya bisa mencapai 500 orang di tingkat daerah. Pencatatan kehadiran manual lambat, sulit direkap, dan rawan salah, terutama karena nama lengkap belum tentu menunjukkan orang yang sama. Musy mencatat kehadiran dengan cepat (scan QR atau cari manual) dan menyimpan notulensi di satu tempat.

### 1.2 Tujuan MVP (Phase 1)

- Satu siklus musyawarah daerah berjalan nyata: cetak QR, buat pertemuan, presensi, tutup, lihat rekap H/I/TH, isi notulensi.
- Skema data sudah mendukung 3 level (daerah, desa, kelompok), tetapi UI hanya mengaktifkan level daerah.
- Sederhana dan cepat diuji di lapangan, tanpa fitur yang belum dibutuhkan.

### 1.3 Bukan tujuan Phase 1

- Mode offline dengan antrean (P2). Di P1 koneksi terputus mengunci layar presensi.
- Lampiran file pada notulensi (P2).
- QR Auth Link untuk scanner (P2).
- Rekap tahunan, ekspor Excel/PDF, kalender (P2).
- UI admin desa dan kelompok, impor CSV lewat UI (P3).
- Desain kartu QR kustom, QR bertanda tangan, fitur mewakili terstruktur, penyimpanan cloud (P4).
- Tampilan modern atau dekoratif.

### 1.4 Pengguna

| Peran | Keterangan | Fase |
|---|---|---|
| `admin` | Mengelola data master, Jenis Musy, pertemuan, notulensi, dan mengoreksi kehadiran dalam lingkup grupnya. | P1 |
| `scanner` | Petugas presensi. Hanya mencatat kehadiran dan melihat Daftar Hadir Live. | P1 |
| `viewer` / `notulis` | Peran baca saja atau hanya notulensi. | P3 (opsional) |

Setiap pengguna terikat ke satu grup dan hanya mengakses data grup itu beserta turunannya.

### 1.5 Perangkat

- Admin: desktop.
- Layar presensi: tablet dan HP (PWA), ramah sentuh.
- Server wajib HTTPS (syarat akses kamera dan service worker).

---

## 2. Requirements

### 2.1 Kebutuhan fungsional Phase 1

**Data master**
- FR-01: Grup berhierarki 3 level (`daerah` > `desa` > `kelompok`). UI P1 hanya mengelola level daerah.
- FR-02: Dapukan adalah daftar datar (tanpa parent), terikat ke satu level. Tersedia tombol tambah cepat (`+`) dari form peserta.
- FR-03: Peserta dimiliki satu grup dan memiliki satu dapukan. Setiap peserta punya `member_code` unik dan tidak berubah.
- FR-04: Data awal dimasukkan lewat seeder `.json` dan form CRUD Filament.

**QR code**
- FR-05: Unduh QR polos `.png` per peserta, atau massal untuk peserta terpilih. Isi QR hanya `member_code`.
- FR-06: Nama file: `grup_dapukan_nama.png`. Jika bentrok, otomatis diberi akhiran `_2`, `_3`, dan daftar bentrok ditampilkan setelah unduh.

**Jenis Musy dan pertemuan**
- FR-07: Jenis Musy (`meeting_types`) menentukan daftar peserta target. Satu peserta bisa masuk banyak Jenis Musy.
- FR-08: Pengisian peserta ke Jenis Musy memakai tabel dengan filter dan checkbox massal, serta layar konfirmasi sebelum disimpan.
- FR-09: Pertemuan memilih satu Jenis Musy. Status: `draft` > `published` > `closed`.
- FR-10: Saat `published`, sistem membuat snapshot daftar peserta ke `meeting_participants`. Peserta nonaktif tidak ikut dan jumlahnya ditampilkan sebagai peringatan.
- FR-11: Duplikat (clone) pertemuan menggantikan template terpisah.
- FR-12: Agenda per pertemuan: urutan, judul, keterangan.
- FR-13: Notulensi berupa teks polos. Tanpa lampiran di P1.
- FR-14: Hanya pertemuan `draft` yang boleh dihapus.

**Presensi**
- FR-15: Presensi lewat scan QR (kamera browser) dan lewat pencarian manual.
- FR-16: Pencarian manual: filter Grup + Dapukan, input Nama opsional.
- FR-17: Status yang dicatat: `hadir` (H) dan `izin` (I). `tidak_hadir` (TH) tidak disimpan, tetapi dihitung saat pertemuan `closed`.
- FR-18: Catatan utusan: kolom teks bebas `represented_by`, diisi petugas saat mencatat peserta yang diwakili.
- FR-19: QR yang tidak ada pada snapshot pertemuan ditolak. Tidak ada input peserta ad-hoc di layar presensi.
- FR-20: Aturan perubahan: **perubahan terakhir menang**. Setiap perubahan, termasuk yang tidak mengubah status, dicatat di log pertemuan.
- FR-21: Jika peserta berstatus I lalu di-scan, sistem meminta konfirmasi 1 ketuk untuk mengubah ke H.
- FR-22: Setelah scan berhasil, layar menampilkan "Sugeng rawuh, [nama]".
- FR-23: Daftar Hadir Live menampilkan status H / I / TH, bisa dipantau dan dicetak lewat browser.
- FR-24: Pertemuan `closed` mengunci scanner. `admin` tetap boleh mengoreksi status kehadiran dan notulensi tanpa membuka kembali, dengan alasan wajib.

**Koneksi**
- FR-25: Layar presensi selalu memantau koneksi. Jika terputus, tampil overlay "Sinyal terputus" yang mengunci scan dan input manual sampai koneksi pulih.

**Log**
- FR-26: `audit_logs` mencatat publish, close, setiap perubahan presensi, koreksi pasca-`closed`, dan scan yang ditolak. Setiap baris menempel ke pertemuan (`meeting_id`) agar mudah difilter.

### 2.2 Kebutuhan non-fungsional

- NFR-01: Pencarian peserta pada 500 data terasa instan.
- NFR-02: Pengiriman presensi idempoten lewat `client_uuid`. Mengirim ulang aksi yang sama tidak membuat duplikat.
- NFR-03: Laporan lama tidak berubah walau data master berubah (snapshot).
- NFR-04: Semua query dibatasi ke grup pengguna lewat satu mekanisme terpusat (`GroupScope` dan policy).
- NFR-05: Ramah shared hosting: `QUEUE_CONNECTION=sync`, tanpa WebSocket, tanpa CDN (aset dibundel lokal lewat Vite).
- NFR-06: Teks antarmuka bahasa Indonesia. Kode, tabel, dan kolom bahasa Inggris yang sederhana.
- NFR-07: Rate limit berdasarkan `user_id`, bukan IP, karena banyak pengguna bisa berbagi jaringan yang sama.

### 2.3 Keputusan yang dikunci

| Topik | Keputusan |
|---|---|
| Target peserta | Ditentukan per Jenis Musy, bukan aturan dinamis. Tidak ada `meeting_rules`. |
| Template | Tidak ada tabel template. Cukup clone pertemuan. |
| Mode presensi | Tidak ada `attendance_mode`. Semua pertemuan bisa QR dan manual. |
| Status | `hadir`, `izin`. `tidak_hadir` dihitung, tidak disimpan. |
| Konflik status | Perubahan terakhir menang, berdasar waktu terima server. Semua perubahan tercatat di log. |
| Peserta di luar daftar | QR ditolak. Jika ada yang mewakili, petugas mencari peserta yang diwakili secara manual dan mengisi `represented_by`. |
| Setelah `closed` | Scanner terkunci. Admin boleh mengoreksi dengan alasan wajib. |
| Offline | Ditunda ke P2. Di P1 koneksi putus mengunci layar presensi. |
| Notulensi | Teks polos, tanpa styling, tanpa Markdown. |
| Peserta baru | Tidak otomatis masuk Jenis Musy yang sudah ada. Disengaja. |
| Peserta nonaktif | Tidak ikut snapshot saat publish. |

### 2.4 Asumsi

- Satu peserta hanya punya satu grup dan satu dapukan.
- Di lokasi musyawarah daerah, sinyal cukup stabil. Lokasi uji P1 diperiksa dulu sebelum hari-H.
- Data awal sekitar 500 peserta dimasukkan lewat seeder.
- Presensi tidak membutuhkan bukti lokasi atau foto.

---

## 3. Core Features

### 3.1 Grup

Satu tabel `groups` dengan `parent_id` dan `level`. Skema 3 level siap sejak awal. P1 hanya menampilkan pengelolaan level daerah. Grup tidak dihapus, hanya dinonaktifkan (`is_active`).

### 3.2 Dapukan

Tabel `positions` sederhana (`name`, `level`, `is_active`). Tanpa hierarki. Tombol tambah cepat di form peserta agar admin tidak berpindah halaman.

### 3.3 Peserta dan `member_code`

- `member_code`: 8 karakter terakhir dari ULID (`substr((string) Str::ulid(), -8)`), karakter Crockford Base32 (tanpa I, L, O, U). Tidak berubah setelah dibuat.
- Kolom dibuat unik. Jika terjadi bentrok saat pembuatan, sistem mengulang pembuatan kode.
- Penghapusan memakai `SoftDeletes`. Untuk menonaktifkan sementara, pakai `is_active`.

### 3.4 Kartu QR polos

- Berisi QR saja, tanpa template desain.
- Unduh satuan, atau massal untuk peserta terpilih (bulk action Filament).
- Unduh massal dipecah per batch (misal maksimal 100 file per ZIP) agar aman di shared hosting.
- Nama file `grup_dapukan_nama.png`: karakter terlarang dibersihkan, panjang dibatasi, dan bentrok diberi akhiran `_2`, `_3`.

### 3.5 Jenis Musy

Jenis Musy adalah kumpulan peserta target, misalnya "Musy Pengurus Daerah" atau "Musy Ketua Desa". Isinya: nama, grup pemilik, judul bawaan, dan daftar peserta.

Mengisi peserta:

1. Admin membuka tabel peserta dengan filter (grup, dapukan, nama).
2. Memilih lewat checkbox. Pilihan jelas dibedakan: **"pilih halaman ini"** atau **"pilih semua hasil filter"** (beserta jumlahnya).
3. Sebelum disimpan, layar konfirmasi menampilkan total, rincian per grup dan dapukan, dan jumlah peserta nonaktif yang dikecualikan.
4. Admin menekan "Yakin, simpan". Pemilihan dikerjakan dalam satu transaksi.

Satu peserta bisa ada di banyak Jenis Musy, sehingga satu QR cukup untuk semua. Peserta baru tidak masuk otomatis ke Jenis Musy yang sudah ada.

### 3.6 Pertemuan

Alur status:

1. `draft`: bebas diedit, belum ada snapshot. Boleh dihapus.
2. `published`: sistem menyalin peserta aktif dari Jenis Musy ke `meeting_participants` (nama, dapukan, grup, level, `member_code`). Presensi dimulai.
3. `closed`: scanner terkunci. TH dihitung dari peserta yang tidak punya catatan H atau I.

Aturan lain:

- Pertemuan wajib punya minimal satu peserta saat publish.
- Setelah `published`, daftar peserta pertemuan tidak berubah dari Jenis Musy (snapshot).
- **Clone pertemuan:** menyalin judul, lokasi, Jenis Musy, dan agenda. Tidak menyalin snapshot, presensi, atau notulensi. Hasilnya `draft` dan waktu wajib diisi ulang.
- Setiap pertemuan punya `uid` (ULID) untuk dipakai di URL.

### 3.7 Agenda dan notulensi

- Agenda: daftar berurutan, boleh diubah selama pertemuan belum `closed`.
- Notulensi: teks polos. Tampil dengan escape dan baris baru dipertahankan. Boleh diedit admin setelah `closed`.
- Lampiran file: P2.

### 3.8 Presensi

**Scan QR**
- Kamera membaca `member_code` lalu dicocokkan ke snapshot pertemuan.
- QR yang sama dalam 3 detik diabaikan di sisi klien agar tidak memenuhi log.
- Hasil: nama, dapukan, grup besar di layar, plus "Sugeng rawuh, [nama]".

**Pencarian manual**
- Filter Grup dan Dapukan, input Nama opsional. Pencarian hanya pada snapshot pertemuan itu.
- Petugas memilih peserta, lalu status H atau I.

**QR yang ditolak**
- QR tidak dikenal: "QR tidak dikenal."
- Peserta ada di master tetapi tidak di snapshot: "Peserta tidak terdaftar pada pertemuan ini."
- Keduanya tidak mencatat kehadiran, tetapi tercatat di log pertemuan.
- Jika yang datang mewakili peserta lain, petugas mencari peserta yang diwakili lewat pencarian manual, mencatat H, dan mengisi `represented_by` (misal "diwakili Bpk. X").

**Perubahan status**
- Satu baris per peserta per pertemuan.
- Perubahan terakhir menang. Log menyimpan status lama, status baru, pelaku, sumber (`qr`/`manual`), dan hasil (`created`, `changed`, `unchanged`).
- Jika peserta berstatus I lalu di-scan, muncul konfirmasi 1 ketuk untuk mengubah ke H.

### 3.9 Daftar Hadir Live

- Tabel seluruh peserta snapshot dengan status H / I / TH (TH sebagai "belum tercatat" selama pertemuan berjalan, menjadi TH saat `closed`).
- Ringkasan jumlah H, I, dan belum tercatat.
- Filter grup dan dapukan.
- Bisa dicetak lewat browser. Tanpa ekspor PDF atau Excel di P1.
- Dibuka oleh admin dan scanner (scanner hanya melihat).

### 3.10 Koneksi terputus (P1)

- Selama di layar presensi, aplikasi memanggil endpoint ping ringan tiap beberapa detik.
- Setelah dua kegagalan berturut-turut, tampil **overlay "Sinyal terputus"**. Kamera dijeda, input manual terkunci.
- Overlay tertutup saat ping berhasil, lalu data dimuat ulang otomatis.
- `navigator.onLine` tidak dijadikan satu-satunya sumber, karena bisa menyesatkan.
- Jika pengiriman presensi gagal di tengah jalan, tampil "Gagal, ulangi". Tidak ditampilkan seolah berhasil. Karena `client_uuid` dipakai, mengirim ulang aman walau request pertama ternyata sudah sampai.
- Di P2, overlay ini diganti indikator saat mode offline dengan antrean aktif.

### 3.11 Koreksi setelah `closed`

- Scanner tidak bisa mencatat.
- Admin dapat mengubah status kehadiran. **Alasan wajib diisi**, dan koreksi masuk log.
- Notulensi boleh diedit tanpa alasan khusus.

### 3.12 Log pertemuan

- Satu tabel `audit_logs` dengan kolom `meeting_id` (indexed).
- Tampilan log per pertemuan di halaman detail pertemuan (admin), dengan filter pelaku dan jenis aksi.
- Mencatat: publish, close, presensi (created/changed/unchanged), koreksi pasca-closed, scan ditolak.

---

## 4. User Flow

### 4.1 Persiapan (sekali di awal)

1. Developer menyiapkan file seeder `.json` (grup, dapukan, peserta). File ini tidak masuk repository.
2. Menjalankan seeder.
3. Admin membuat akun `admin` dan `scanner`.
4. Admin mengunduh QR peserta (massal per batch) dan mencetaknya.

### 4.2 Menyiapkan Jenis Musy

1. Admin membuka menu Jenis Musy, membuat Jenis Musy baru.
2. Admin memilih peserta lewat tabel filter dan checkbox.
3. Layar konfirmasi menampilkan total dan rincian. Admin menekan "Yakin, simpan".

### 4.3 Membuat pertemuan

1. Admin memilih "Buat pertemuan" (atau "Duplikat" dari pertemuan sebelumnya).
2. Mengisi judul, waktu, lokasi, Jenis Musy, dan agenda.
3. Menyimpan sebagai `draft`.
4. Memeriksa jumlah peserta, lalu menekan "Publikasikan". Peringatan jika ada peserta nonaktif yang dikecualikan.
5. Snapshot dibuat. Pertemuan siap dipresensi.

### 4.4 Presensi saat acara

1. Scanner membuka `/login`, lalu otomatis menuju `/scan`, dan memilih pertemuan.
2. Peserta menunjukkan QR. Petugas scan. Layar menampilkan "Sugeng rawuh, [nama]".
3. Jika QR tidak terbaca atau tidak dibawa: petugas mencari manual lewat filter Grup + Dapukan + Nama.
4. Jika QR ditolak: petugas membaca pesan. Bila yang datang mewakili, petugas mencari peserta yang diwakili secara manual dan mengisi catatan utusan.
5. Jika sinyal putus: overlay mengunci layar. Setelah sinyal pulih, overlay menutup dan data dimuat ulang.
6. Admin atau petugas memantau Daftar Hadir Live.

### 4.5 Menutup pertemuan

1. Admin melihat ringkasan H, I, belum tercatat.
2. Menekan "Tutup pertemuan". Scanner terkunci, TH dihitung.
3. Admin mengisi notulensi.
4. Jika ada kekeliruan, admin mengoreksi status dengan alasan wajib.

### 4.6 Melihat hasil

Admin membuka detail pertemuan: rekap H / I / TH, daftar peserta dan statusnya, catatan utusan, agenda, notulensi, dan log pertemuan.

---

## 5. Architecture

### 5.1 Gambaran

```
[Admin desktop] --> Filament panel ---------+
                                            |--> Service classes --> MySQL
[Tablet/HP] --> Blade + Alpine (PWA /scan) -+            |
                                                         +--> Storage lokal (P2: lampiran)
```

### 5.2 Prinsip

1. **UI tipis, logika di service.** Filament dan layar scan hanya memanggil service class. Aturan bisnis tidak ditulis di Resource Filament atau controller.
2. **Skema 3 level sejak awal.** Semua data memakai `group_id`. UI desa dan kelompok menyusul.
3. **Snapshot, bukan referensi hidup.** Kehadiran dihitung dari `meeting_participants`, bukan dari `participants`.
4. **Pembatasan akses terpusat.** `GroupScope` dan policy, bukan filter di tiap query.
5. **Idempoten.** `client_uuid` dan unique key mencegah duplikat.
6. **Ramah shared hosting.** Tanpa queue worker, tanpa WebSocket, tanpa CDN.

### 5.3 Komponen

| Komponen | Tanggung jawab |
|---|---|
| `MeetingService` | Membuat, clone, publish (membuat snapshot), dan menutup pertemuan. Satu-satunya tempat logika pivot menjadi snapshot. |
| `MeetingTypeService` | Menyimpan pilihan peserta massal ke Jenis Musy dalam satu transaksi. |
| `AttendanceService` | Mencatat dan mengubah presensi, menolak QR di luar snapshot, menulis log. |
| `QrCardService` | Membuat PNG QR dan nama file dengan penanganan bentrok. |
| `GroupScope` | Membatasi query ke grup pengguna dan turunannya. |
| `AuditLogger` | Menulis `audit_logs` dengan `meeting_id`. |
| Filament Resources | CRUD grup, dapukan, peserta, pengguna, Jenis Musy, pertemuan, agenda. |
| Halaman scan (Blade + Alpine) | Kamera, pencarian manual, overlay koneksi, PWA. |
| Halaman Daftar Hadir Live | Tabel status dan ringkasan, tampilan cetak. |

Catatan: `InviteeResolver` tidak dipakai lagi karena aturan dinamis diganti Jenis Musy.

### 5.4 Route dan endpoint

| Method | Path | Fungsi |
|---|---|---|
| GET | `/` | Redirect ke `/login`. |
| GET | `/login` | Login. `admin` ke `/admin`, `scanner` ke `/scan`. |
| GET | `/admin` | Panel Filament. |
| GET | `/scan` | Daftar pertemuan `published` untuk dipresensi. |
| GET | `/scan/{meeting:uid}` | Layar presensi. |
| GET | `/meetings/{meeting:uid}/live` | Daftar Hadir Live. |
| GET | `/api/ping` | Cek koneksi ringan. |
| GET | `/api/meetings/{meeting:uid}/participants` | Data snapshot untuk pencarian manual (dengan filter). |
| POST | `/api/meetings/{meeting:uid}/attendances` | Catat atau ubah presensi (QR atau manual). |

Semua endpoint di atas dilindungi login, `GroupScope`, dan `throttle` per `user_id`.

### 5.5 Alur satu presensi

1. Klien membuat `client_uuid`, mengirim `member_code` (QR) atau `meeting_participant_id` (manual), `status`, `source`, `represented_by` (opsional).
2. Server memeriksa: pertemuan `published`, pengguna berhak, peserta ada di snapshot.
3. Jika peserta tidak ada di snapshot: tolak, catat log.
4. Jika `client_uuid` sudah dipakai oleh aksi yang sama: kembalikan hasil sebelumnya, tanpa perubahan.
5. Jika belum ada presensi: buat baris. Jika sudah ada: perbarui (perubahan terakhir menang). Catat log dengan status lama dan baru.
6. Kembalikan hasil (`created`, `changed`, `unchanged`, `rejected`).

### 5.6 Keamanan

- QR hanya berisi `member_code`. Tidak ada data pribadi di dalamnya.
- QR yang difoto dan dipakai orang lain dicegah secara visual: petugas selalu melihat nama dan dapukan hasil scan. QR bertanda tangan masuk P4.
- Tidak ada portal publik dan tidak ada akses mandiri peserta.
- URL pertemuan memakai `uid` ULID, bukan ID berurutan.
- Konten notulensi selalu di-escape saat tampil.

---

## 6. Database Schema

Konvensi:

- Semua tabel punya `id` (bigint, primary key), `created_at`, `updated_at`, kecuali dinyatakan lain.
- Kolom status, level, role, dan source bertipe `varchar(30)` di MySQL dan di-cast ke PHP Backed Enum di model.
- `uid` bertipe `char(26)` (ULID), hanya untuk tabel yang muncul di URL.
- `SoftDeletes` hanya pada `meetings` dan `participants`. Tabel lain memakai `is_active`. `meeting_participants` dan `attendances` tanpa `SoftDeletes` agar constraint unik aman.

### 6.1 `groups` [P1]

| Kolom | Tipe | Keterangan |
|---|---|---|
| `parent_id` | bigint null | FK ke `groups.id`. Null untuk daerah. |
| `level` | varchar(30) | `daerah`, `desa`, `kelompok`. |
| `name` | varchar(150) | |
| `is_active` | boolean | Default true. |

Index: `parent_id`, `level`.

### 6.2 `positions` [P1]

| Kolom | Tipe | Keterangan |
|---|---|---|
| `name` | varchar(100) | |
| `level` | varchar(30) | Level grup tempat dapukan berlaku. |
| `is_active` | boolean | |

### 6.3 `participants` [P1]

| Kolom | Tipe | Keterangan |
|---|---|---|
| `group_id` | bigint | FK ke `groups.id`. |
| `position_id` | bigint | FK ke `positions.id`. |
| `member_code` | varchar(8) | Unik. Tidak berubah. |
| `name` | varchar(150) | |
| `is_active` | boolean | |
| `deleted_at` | timestamp null | SoftDeletes. |

Index: unique `member_code`; index `group_id`, `position_id`, `name`.

### 6.4 `users` [P1]

| Kolom | Tipe | Keterangan |
|---|---|---|
| `group_id` | bigint | FK. Lingkup akses. |
| `name` | varchar(150) | |
| `email` | varchar(190) | Unik. |
| `password` | varchar(255) | |
| `role` | varchar(30) | `admin`, `scanner`. |
| `is_active` | boolean | |

### 6.5 `meeting_types` [P1]

| Kolom | Tipe | Keterangan |
|---|---|---|
| `group_id` | bigint | Grup pemilik. |
| `name` | varchar(150) | |
| `default_title` | varchar(200) null | Judul bawaan pertemuan. |
| `is_active` | boolean | |

### 6.6 `meeting_type_participant` [P1]

| Kolom | Tipe | Keterangan |
|---|---|---|
| `meeting_type_id` | bigint | FK. |
| `participant_id` | bigint | FK. |

Index: unique `(meeting_type_id, participant_id)`. Tabel pivot, tidak perlu `id` dan timestamp.

### 6.7 `meetings` [P1]

| Kolom | Tipe | Keterangan |
|---|---|---|
| `uid` | char(26) | Unik. Dipakai di URL. |
| `group_id` | bigint | Grup penyelenggara. |
| `meeting_type_id` | bigint null | FK. Dikosongkan jika Jenis Musy dihapus/dinonaktifkan di kemudian hari. |
| `title` | varchar(200) | |
| `location` | varchar(200) null | |
| `starts_at` | datetime | |
| `ends_at` | datetime null | |
| `status` | varchar(30) | `draft`, `published`, `closed`. |
| `minutes` | text null | Notulensi teks polos. |
| `published_at` | datetime null | |
| `closed_at` | datetime null | |
| `created_by` | bigint | FK ke `users.id`. |
| `deleted_at` | timestamp null | SoftDeletes. Hanya `draft` yang boleh dihapus. |

Index: unique `uid`; index `group_id`, `status`, `starts_at`.

### 6.8 `meeting_agendas` [P1]

| Kolom | Tipe | Keterangan |
|---|---|---|
| `meeting_id` | bigint | FK. |
| `sort_order` | smallint | |
| `title` | varchar(200) | |
| `description` | text null | |

### 6.9 `meeting_participants` (snapshot) [P1]

| Kolom | Tipe | Keterangan |
|---|---|---|
| `meeting_id` | bigint | FK. |
| `participant_id` | bigint | FK ke `participants.id`. |
| `group_id` | bigint | Grup peserta saat snapshot. |
| `level` | varchar(30) | Level dapukan saat snapshot. Disiapkan untuk rekap tahunan P2. |
| `member_code` | varchar(8) | Salinan. |
| `name` | varchar(150) | Salinan. |
| `position_name` | varchar(100) | Salinan. |
| `group_name` | varchar(150) | Salinan. |

Index: unique `(meeting_id, participant_id)`; index `(meeting_id, member_code)`, `(meeting_id, name)`.

### 6.10 `attendances` [P1]

| Kolom | Tipe | Keterangan |
|---|---|---|
| `meeting_id` | bigint | FK. |
| `meeting_participant_id` | bigint | FK ke `meeting_participants.id`. |
| `status` | varchar(30) | `hadir`, `izin`. |
| `source` | varchar(30) | `qr`, `manual`. |
| `client_uuid` | char(36) | Dibuat di perangkat. Unik. Id aksi terakhir yang memengaruhi baris ini. |
| `scanned_at` | datetime null | Jam perangkat. Informasi saja di P1, dipakai untuk konflik di P2. |
| `represented_by` | varchar(255) null | Catatan utusan (teks bebas). |
| `recorded_by` | bigint | FK ke `users.id`. Pelaku perubahan terakhir. |

Index: unique `meeting_participant_id`; unique `client_uuid`; index `meeting_id`.

Status `tidak_hadir` tidak disimpan. Nilainya dihitung dari baris `meeting_participants` yang tidak punya baris `attendances` setelah pertemuan `closed`.

Perubahan terakhir menang diukur dari waktu terima server (`updated_at`), bukan jam perangkat.

### 6.11 `audit_logs` [P1, versi minimal]

| Kolom | Tipe | Keterangan |
|---|---|---|
| `user_id` | bigint null | Pelaku. |
| `meeting_id` | bigint null | FK. Indexed, untuk filter per pertemuan. |
| `action` | varchar(60) | Misal `meeting.published`, `meeting.closed`, `attendance.created`, `attendance.changed`, `attendance.unchanged`, `attendance.rejected`, `attendance.corrected`. |
| `subject_type` | varchar(100) null | |
| `subject_id` | bigint null | |
| `reason` | varchar(255) null | Wajib untuk koreksi pasca-`closed`. |
| `meta` | json null | Status lama, status baru, sumber, `client_uuid`, hasil. |

Index: `(meeting_id, created_at)`, `action`.

### 6.12 Tabel yang ditunda [P2]

- `scanner_sessions`: `uid`, `meeting_id`, `user_id`, `token_hash`, `status`, `claimed_at`, `expires_at`, `revoked_at`.
- `meeting_attachments`: `uid`, `meeting_id`, `disk`, `path`, `original_name`, `mime_type`, `size`, `uploaded_by`.
- Perluasan `audit_logs` untuk konflik offline dan sesi scanner.

### 6.13 Relasi ringkas

```
groups 1---* groups (parent)
groups 1---* participants
groups 1---* users
groups 1---* meeting_types
positions 1---* participants
meeting_types *---* participants (meeting_type_participant)
meeting_types 1---* meetings
meetings 1---* meeting_agendas
meetings 1---* meeting_participants 1---0..1 attendances
meetings 1---* audit_logs
```

Diagram ERD lengkap ada di dokumen terpisah (`ERD.md`).

---

## 7. Tech Stack

| Lapisan | Pilihan | Catatan |
|---|---|---|
| Backend | Laravel (versi stabil terbaru) | Verifikasi kompatibilitas dengan versi Filament saat inisialisasi repo. |
| Database | MySQL | |
| Panel admin | Filament | CRUD data master, Jenis Musy, pertemuan. Lapisan tipis di atas service class. |
| Layar presensi | Blade + Alpine.js | Di luar Filament, agar kontrol kamera dan PWA penuh. |
| Frontend build | Vite + Tailwind v4 | Semua aset lokal, tanpa CDN. |
| Scan QR | `html5-qrcode` (dibundel lokal lewat Vite) | Pesan jelas jika izin kamera ditolak. |
| Pembuat QR | Pustaka QR sisi server (misal `simplesoftwareio/simple-qrcode`) | PNG polos. |
| PWA | Web manifest + service worker | `name`: "Musy", `short_name`: "Musy". Service worker hanya cache aset di P1. |
| Antrean | `QUEUE_CONNECTION=sync` | Operasi massal memakai `DB::transaction()` dan bulk `insert`/`upsert`. |
| Kualitas kode | Laravel Pint, PHPUnit | |
| Hosting | Shared hosting dengan HTTPS | Syarat kamera dan service worker. |

Library untuk offline (`idb` untuk IndexedDB) baru masuk di P2.

---

## 8. Design Guidelines

### 8.1 Umum

- Sederhana dan fungsional. Tidak ada animasi atau dekorasi yang tidak perlu.
- Panel admin fokus desktop.
- Layar presensi tetap ramah sentuh dan layar kecil sejak awal: tombol besar, satu aksi utama per layar.
- Tidak ada kesan generik atau teks pengisi yang tidak memberi informasi.

### 8.2 Bahasa

- Antarmuka: bahasa Indonesia yang singkat dan wajar. Contoh: "Hadir", "Izin", "Tidak hadir", "Publikasikan", "Tutup pertemuan", "Yakin, simpan".
- Kode, nama tabel, kolom, route, dan class: bahasa Inggris yang sederhana.
- Pesan setelah scan berhasil: "Sugeng rawuh, [nama]".

### 8.3 Layar presensi

- Kepala layar: nama pertemuan dan indikator koneksi (`Online` / `Offline`, dengan teks dan warna).
- Tombol "Segarkan Data" tersedia.
- Hasil scan tampil besar: nama, dapukan, grup. Bertahan sebentar, lalu kamera siap untuk scan berikutnya tanpa langkah tambahan.
- Pencarian manual berada di bawah kamera pada layar yang sama.
- Peringatan jelas untuk: sudah tercatat, QR ditolak, perubahan I menjadi H.
- **Overlay "Sinyal terputus"** menutup seluruh layar, tanpa tombol yang bisa dilewati. Berisi teks singkat dan tombol "Coba lagi".
- Layar presensi tidak mengandung menu admin.

### 8.4 Layar admin

- Tabel dengan kolom seperlunya, pencarian, filter grup dan dapukan, serta pagination sederhana. Hindari widget yang tidak perlu agar Filament tetap ringan.
- Tabel pemilihan peserta untuk Jenis Musy: checkbox per baris, dengan pilihan "pilih halaman ini" dan "pilih semua hasil filter" yang jelas dan menampilkan jumlah.
- Layar konfirmasi sebelum simpan massal: total, rincian per grup dan dapukan, jumlah yang dikecualikan.
- Tombol yang tidak bisa dibatalkan (publikasikan, tutup, koreksi) meminta konfirmasi singkat. Koreksi pasca-`closed` meminta alasan.

### 8.5 Daftar Hadir Live

- Tabel padat dan mudah dibaca, dengan status berwarna dan berteks.
- Ringkasan jumlah H, I, dan belum tercatat di bagian atas.
- Tampilan cetak: tanpa menu, tanpa warna latar yang memboroskan tinta.

### 8.6 Aksesibilitas dasar

- Kontras cukup, area sentuh minimal sekitar 44 px.
- Status tidak hanya dibedakan lewat warna.

---

## 9. Development Process Flow

### 9.1 Urutan pengerjaan Phase 1

| Tahap | Isi | Hasil |
|---|---|---|
| 1. Fondasi | Proyek Laravel, autentikasi, role, `GroupScope`, migration seluruh tabel P1, konfigurasi Vite dan Tailwind. | Skema lengkap, login berjalan. |
| 2. Data master | Resource Filament untuk grup, dapukan (dengan `+` cepat), peserta, pengguna. Seeder `.json`. | Data awal siap. |
| 3. QR polos | Unduh satuan dan massal per batch, penamaan file dengan penanganan bentrok. | Kartu QR siap cetak. |
| 4. Jenis Musy | CRUD, tabel pilihan peserta, checkbox massal, layar konfirmasi. | Target peserta bisa disiapkan. |
| 5. Pertemuan | Form, agenda, publish (snapshot), clone, hapus `draft`. | Pertemuan siap dipresensi. |
| 6. Presensi | Layar scan, pencarian manual, `AttendanceService`, konfirmasi I ke H, penolakan QR, overlay koneksi, `audit_logs`. | Presensi online berjalan. |
| 7. Daftar Hadir Live | Tabel status, ringkasan, tampilan cetak. | Pemantauan langsung. |
| 8. Penutupan | Close, hitung TH, notulensi teks, koreksi pasca-`closed` dengan alasan, tampilan log pertemuan. | Satu siklus lengkap. |
| 9. PWA | Manifest dan service worker untuk aset. | Bisa dipasang di tablet dan HP. |
| 10. Uji lapangan | Perangkat nyata, 500 peserta, sinyal nyata di lokasi. | Daftar perbaikan. |

Tahap 5 sampai 6 adalah inti risiko dan diuji lebih dulu dengan data contoh.

### 9.2 Prinsip pengerjaan

- Logika bisnis ditulis dan diuji di service class sebelum dihubungkan ke UI.
- Perubahan skema lewat migration baru setelah skema dipakai.
- Pengujian otomatis minimal untuk: snapshot saat publish (termasuk pengecualian peserta nonaktif), `AttendanceService` (created/changed/unchanged/rejected, idempotensi `client_uuid`), penghitungan TH, penguncian scanner saat `closed`, dan `GroupScope`.
- Fitur di luar P1 tidak dikerjakan sebelum MVP dipakai di lapangan.

### 9.3 Kriteria selesai Phase 1

- Pertemuan daerah dengan sekitar 500 peserta bisa dibuat, dipublikasikan, dipresensi lewat QR dan manual, ditutup, dan diberi notulensi.
- QR di luar daftar ditolak dengan pesan jelas dan tercatat di log.
- Mengubah dapukan atau grup peserta tidak mengubah pertemuan yang sudah dipublikasikan.
- Koneksi terputus mengunci layar presensi dan pulih otomatis tanpa data ganda.
- Scanner tidak bisa mencatat setelah `closed`. Admin bisa mengoreksi dengan alasan dan tercatat di log.
- Admin dan scanner hanya melihat data sesuai grup dan perannya.

### 9.4 Roadmap 4 Phase

**Phase 1: MVP Daerah** (dibahas di atas)

**Phase 2: Penyempurnaan Daerah**
- Mode offline penuh: unduh snapshot ke IndexedDB (`idb`), antrean lokal dengan `client_uuid`, refresh tidak menghapus antrean, indikator jumlah menunggu sinkron. Overlay "Sinyal terputus" diganti indikator.
- Resolusi konflik multi-scanner: perubahan terakhir menang berdasarkan `scanned_at`, setiap konflik dicatat di log.
- QR Auth Link untuk scanner: sekali klaim per pasangan `(meeting_id, user_id)`, mode `sync_only` saat `closed`, dan `hard revoke` dengan ekspor cadangan JSON.
- Lampiran notulensi privat (`meeting_attachments`): maksimal 3 MB per file, 5 sampai 10 file per pertemuan, gambar dikompresi, akses lewat route yang memeriksa hak akses.
- Kalender pertemuan bulanan.
- Cek bentrok jadwal pada form pertemuan.
- Auto-refresh ringan pada layar presensi.
- Rekap tahunan, tren kehadiran, persentase per level dan grup.
- Ekspor Excel dan PDF format baku.

**Phase 3: Aktivasi Multi-Level**
- UI admin dan scanner untuk level `desa` dan `kelompok`, dengan `GroupScope` aktif penuh.
- Pertemuan parent mengundang child. Admin child hanya melihat detail pertemuan dan peserta grupnya.
- Impor CSV/Excel lewat UI (`ParticipantCsvImporter`) untuk peserta, dapukan, dan grup, dengan pratinjau dan laporan baris gagal.
- Peran `viewer` atau `notulis` (opsional).

**Phase 4: Lanjutan**
- Fitur **mewakili** terstruktur: bila peserta yang datang masih dalam grup target, tersedia pilihan "mewakili siapa" langsung dari layar presensi. Ini kolom dan relasi baru, tidak mengubah arti `represented_by` di P1.
- Desain kartu QR kustom per grup.
- QR bertanda tangan atau berputar.
- Penyimpanan cloud (S3/R2) untuk lampiran, retensi dan arsip pertemuan lama, notifikasi undangan (WhatsApp/email), token API multi-client.
- Peserta dengan lebih dari satu dapukan (tabel pivot), bila kebutuhan nyata muncul.
- Pemakaian untuk kegiatan selain musyawarah, bila diinginkan.

### 9.5 Risiko

| Risiko | Dampak | Penanganan |
|---|---|---|
| Sinyal buruk di lokasi | Presensi terkunci | Periksa sinyal lokasi uji sebelum hari-H. Offline penuh di P2. |
| Nama kembar | Salah catat | `member_code` di QR. Hasil scan dan pencarian menampilkan nama, dapukan, dan grup. |
| Peserta pindah grup atau dapukan | Laporan lama berubah | Snapshot saat publish. |
| Peserta nonaktif atau baru tidak ikut daftar | Peserta tidak bisa dicatat | Peringatan saat publish. Peserta baru tidak masuk Jenis Musy lama secara otomatis (disengaja). |
| Salah pilih massal peserta | Daftar peserta keliru | Pilihan "halaman ini" vs "semua hasil filter" dipisah jelas dan ada layar konfirmasi. |
| Unduh QR massal terlalu berat | Timeout di shared hosting | Dipecah per batch. |
| QR difoto dan dipakai orang lain | Presensi tidak valid | Verifikasi visual oleh petugas. QR bertanda tangan di P4. |
| Jam perangkat tidak akurat | Urutan perubahan keliru | P1 memakai waktu server. |

### 9.6 Pertanyaan terbuka

1. **Peserta yang terlewat saat publish.** Karena QR di luar daftar ditolak dan tidak ada input ad-hoc, peserta sah yang terlewat tidak bisa dicatat. Usul: pada pertemuan `published`, admin (bukan scanner) boleh menambahkan peserta dari master ke snapshot, dengan konfirmasi dan tercatat di log. Belum dimasukkan ke P1, perlu keputusan.
2. Berapa lama data pertemuan dan log disimpan sebelum diarsipkan? (Dibahas di P4.)
3. Siapa yang boleh mengoreksi kehadiran setelah `closed`: semua `admin` dalam grup, atau hanya admin tingkat tertentu?