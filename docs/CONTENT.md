# CONTENT.md — Inventaris Konten & Komponen Real per Halaman

Dokumen ini berisi naskah asli (*copywriting*), struktur blok, dan data contoh nyata untuk setiap halaman non-Filament di **Musy**. Tujuannya agar desain yang dibuat di Google Stitch sesuai persis dengan fitur yang berjalan di kode aplikasi.

---

## 1. Landing Page (`/`) — *Halaman Baru*

**Tujuan:** Menjelaskan fungsi Musy secara ringkas kepada pengurus dan petugas, serta mengarahkan pengguna yang berwenang untuk masuk ke sistem.

### A. Navbar
- **Logo / Brand:** `Musy` (dengan ikon kecil kalender/QR atau badge minimalis bertema Emerald)
- **Menu Navigasi (maksimal 3 tautan agar ringkas):**
  - `Fitur` (scroll ke `#fitur`)
  - `Alur Kerja` (scroll ke `#alur`)
  - `Tentang` (scroll ke `#cakupan`)
- **Tombol CTA Kanan:** `Masuk` (mengarah ke `/login`)

### B. Hero Section
- **Badge kecil di atas judul:** `Presensi & Notulensi Musyawarah`
- **Headline (H1):** `Catat kehadiran dan notulensi musyawarah tanpa antre dan salah data.`
- **Sub-headline:** `Dirancang untuk musyawarah berskala puluhan hingga ratusan peserta di tingkat daerah, desa, dan kelompok. Scan QR cepat, tetap aman saat sinyal putus, dan rekap langsung siap cetak.`
- **CTA Utama:** `Masuk ke Sistem` (tombol Emerald menuju `/login`)
- **CTA Sekunder (opsional):** `Lihat Alur Kerja` (anchor ke `#alur`)
- **Visual Pendamping (Kanan/Bawah Hero):** Mockup sederhana berbasis UI nyata Musy (pratinjau ringkas kartu Daftar Hadir Live: Total `120`, Hadir `98`, Izin `12`, Belum tercatat `10` + kartu Scan QR berhasil). *Catatan: jangan buat grafik fiktif.*

### C. Seksi Fitur Utama (`#fitur`) — 4 Kartu
1. **Scan QR & Pencarian Manual**
   - *Deskripsi:* `Catat kehadiran lewat kamera HP atau cari nama peserta berdasarkan grup dan dapukan. Mendukung catatan utusan jika peserta berhalangan dan diwakilkan.`
2. **Tetap Jalan Saat Sinyal Putus**
   - *Deskripsi:* `Petugas bisa mengunduh daftar peserta sebelum acara dimulai. Data scan tetap tersimpan aman di perangkat dan otomatis disinkronkan saat koneksi kembali stabil.`
3. **Daftar Hadir Live & Siap Cetak**
   - *Deskripsi:* `Pantau jumlah Hadir, Izin, dan Belum Tercatat secara langsung selama musyawarah berlangsung, lengkap dengan filter grup, dapukan, dan mode cetak bersih.`
4. **Kalender Grup & Arsip Notulensi**
   - *Deskripsi:* `Setiap grup memiliki tautan kalender bulanan tersendiri. Jadwal dapat dibuka umum, sementara notulensi dan file lampiran dapat dikunci dengan password grup.`

### D. Seksi Alur Kerja (`#alur`) — 4 Langkah Singkat
- **Judul Seksi:** `Alur dari persiapan sampai rekap`
1. **1. Buat Pertemuan & Tentukan Peserta** — `Admin mengatur jadwal, grup peserta, dan menerbitkan pertemuan agar siap dipindai.`
2. **2. Scan QR di Pintu Masuk** — `Petugas membuka layar scanner dari HP/tablet, memindai kartu QR peserta, atau mencatat izin dan utusan.`
3. **3. Pantau Kehadiran Secara Live** — `Pimpinan rapat dan panitia memantau persentase kehadiran serta komposisi dapukan langsung dari layar monitor.`
4. **4. Tutup Rapat & Bagikan Notulensi** — `Setelah selesai, status peserta yang belum hadir otomatis tercatat, notulensi diisi, dan arsipnya tampil di kalender grup.`

### E. Seksi Cakupan / CTA Penutup (`#cakupan`)
- **Judul:** `Terstruktur untuk tingkat daerah, desa, hingga kelompok.`
- **Sub-teks:** `Hak akses setiap pengurus dan petugas presensi dibatasi sesuai lingkup grupnya masing-masing agar data tetap tertib.`
- **Tombol CTA:** `Masuk Sebagai Admin / Petugas` (menuju `/login`)

### F. Footer
- **Kiri:** `Musy — Sistem Presensi & Notulensi Musyawarah`
- **Kanan:** `Akses internal pengurus dan petugas presensi.` (dan tautan `Masuk` ke `/login`)

---

## 2. Kalender Musyawarah (`/calendar/{group:uid}`)

**Referensi implementasi:** `resources/views/calendar/show.blade.php`  
**Target perangkat:** Desktop (grid kalender) & Mobile (daftar agenda).

### A. Header & Toolbar
- **Judul:** `Kalender Musyawarah` + pill nama grup (contoh: `Daerah Selatan 1`)
- **Subjudul Mode (salah satu dari 3 kondisi):**
  - `Mode Admin (akses penuh grup & turunan)`
  - `Mode Preview Lengkap (notulensi & lampiran terbuka)`
  - `Mode Preview Dasar (jadwal musyawarah)`
- **Aksi Kanan:**
  - Tombol `Masukkan Password Preview` (tampil jika grup punya password dan belum dibuka)
  - Navigasi bulan: `←` | `Desember 2026` | `→`

### B. Banner Notifikasi & Legenda Status
- **Banner opsional:** Sukses buka password (Emerald) atau error password salah (Amber).
- **Legenda Status:**
  - Titik Emerald: `Published`
  - Titik Amber: `Closed`
  - Titik Slate (khusus Admin): `Draft`
  - Titik Sky (khusus grup turunan): `Agenda Induk`

### C. Konten Utama Kalender
- **Desktop (`md:block`):** Grid 7 kolom (`Sen`, `Sel`, `Rab`, `Kam`, `Jum`, `Sab`, `Min`). Tanggal hari ini ditandai lingkaran Emerald. Tiap acara tampil sebagai tombol ringkas berisi jam + judul (contoh: `19:30 Musyawarah Daerah Rutin`).
- **Mobile (`md:hidden`):** Daftar kartu agenda per item berisi tanggal & jam, badge status/Agenda Induk, judul pertemuan, nama grup & lokasi.
- **Empty State (Mobile):** `Belum ada jadwal musyawarah pada bulan ini.`

### D. Modal 1 — Detail Pertemuan
- Pill status (`Published` / `Closed` / `Agenda Induk (Referensi)`), Judul, Nama Grup, tombol tutup (`×`).
- Info detail: `Waktu` (`Minggu, 20 Des 2026 (19:30 WIB)`) dan `Lokasi` (`Aula Masjid Agung`).
- Bagian Notulensi & Lampiran (khusus bukan Agenda Induk):
  - **Jika terbuka:** Teks `Notulensi` + daftar `Lampiran (N)` berisi nama file, ukuran, dan tautan `Unduh`.
  - **Jika terkunci:** Kotak pratinjau ter-blur bertuliskan `Notulensi / lampiran terkunci.` + tombol `Buka dengan Password`.
- Footer Modal: Tombol `Buka Detail di Admin` (jika admin) dan `Tutup`.

### E. Modal 2 — Password Preview
- Judul: `Buka Preview Lengkap`
- Keterangan: `Masukkan password grup untuk melihat notulensi dan mengunduh lampiran, atau tutup untuk tetap melihat preview dasar.`
- Input password (`Placeholder: Password preview...`)
- Tombol: `Tutup (Preview Dasar)` dan `Buka`.

---

## 3. Pilih Pertemuan Scanner (`/scan`)

**Referensi implementasi:** `resources/views/scan/index.blade.php`  
**Target perangkat:** Mobile-first (HP/tablet petugas).

### A. Header
- Kiri: `Musy` + nama petugas yang login (contoh: `Ahmad Fauzi`)
- Kanan: Tombol `Keluar` (`min-h-11`)

### B. Daftar Pertemuan
- **Judul Seksi:** `Pilih Pertemuan`
- **Kartu Pertemuan (hanya status Published):**
  - Judul: contoh `Musyawarah Daerah Bulan Desember`
  - Metadata: `Daerah Selatan 1 · 14 Des 2026 19:30 WIB · 145 peserta`
  - Tombol aksi: `Presensi` (`min-h-11`, mengarah ke `/scan/{meeting}`)
- **Empty State:** `Belum ada pertemuan yang sedang dipublikasikan.`

---

## 4. Layar Presensi / Scanner (`/scan/{meeting:uid}`)

**Referensi implementasi:** `resources/views/scan/show.blade.php`  
**Target perangkat:** Mobile-first PWA, semua tombol & input `min-h-11`.

### A. State Terkunci (Jika status bukan Published)
- Header: Judul pertemuan, nama grup, tombol `Kembali`.
- Banner Amber: `Pertemuan ini berstatus Draft/Closed. Layar presensi terkunci.`

### B. Overlay Sinyal Terputus (Jika offline total & belum siap)
- Layar penuh gelap (`slate-900/95`):
  - Judul: `Sinyal terputus`
  - Deskripsi: `Koneksi ke server terputus. Kamera dan input manual dikunci sementara sampai sinyal pulih.`
  - Tombol: `Coba lagi`

### C. Header Scanner Aktif
- Kiri: Judul pertemuan + Nama grup + Badge `Online` (Emerald) / `Offline` (Red) + Badge opsional `Menunggu sinkron (3)` (Amber).
- Kanan (tombol aksi):
  - `Ekspor Cadangan JSON` (muncul hanya jika ada antrean pending)
  - `Unduh Data` (unduh snapshot offline peserta)
  - `Segarkan Data`
  - `Kembali`

### D. Banner Umpan Balik (Muncul Dinamis Setelah Scan/Input)
- **Banner Hasil Scan:** Sukses (Emerald), Info/Sudah Tercatat (Amber), atau Error (Red) + nama dapukan & grup peserta + tombol `Ulangi Kirim` jika gagal kirim + aksi cepat **`Catat Mewakili Peserta Lain`** (`P3-A`, memilih peserta target dari snapshot pertemuan yang sama).
- **Banner QR Non-Target Satu Grup (`P3-A`, Online Only):** Info jika QR milik peserta aktif satu grup/level yang bukan target pertemuan — menampilkan status target grup tsb (abaikan bila semua sudah hadir, atau tombol 1-ketuk **`Wakili`** pada target yang belum hadir dengan mengisi `represented_by`).
- **Panel Preview Status Grup (`P3-A`, Semi-Realtime):** Kartu ringkas tepat di bawah banner setelah scan QR berisi `Status Grup [Nama Grup]` (`Hadir X · Izin Y · Belum Z`) serta daftar ringkas **Belum Datang** dan **Sudah Hadir / Izin** (ikut segar lewat auto-refresh 60–90 detik).
- **Konfirmasi 1 Ketuk (Izin → Hadir):** Banner Amber: `[Nama Peserta] saat ini berstatus Izin. Ubah menjadi Hadir?` + tombol `Ya, Ubah ke Hadir` dan `Batal`.

### E. Area Kamera & Pencarian Manual
1. **Kartu Scan QR Peserta:** Judul `Scan QR Peserta`, kotak viewport kamera `#qr-reader`, teks error kamera (jika izin ditolak).
2. **Kartu Pencarian Manual:**
   - Judul: `Pencarian Manual`
   - 2 Dropdown filter sejajar: `Semua Grup` dan `Semua Dapukan`
   - Input 1: `Cari nama atau kode peserta (opsional)`
   - Pemilih utusan terstruktur (`P3-A`, opsional): `Diwakili oleh peserta terdaftar (opsional)` (pencarian dari snapshot pertemuan)
   - Input 2: `Catatan utusan bebas (opsional, misal: diwakili Bpk. X)`
   - Daftar peserta scrollable (`max-h-96`): tiap baris berisi Nama, Dapukan · Grup, badge status saat ini (`Hadir` / `Izin` jika sudah ada), serta 2 tombol sejajar: `Hadir` (Emerald) dan `Izin` (Amber).

---

## 5. Daftar Hadir Live (`/meetings/{meeting:uid}/live`)

**Referensi implementasi:** `resources/views/meetings/live.blade.php`  
**Target perangkat:** Desktop / Proyektor + Print-friendly.

### A. Header Pertemuan
- Kiri: Judul pertemuan, metadata (`Grup · Lokasi · Tanggal WIB`), badge `Status: Published` / `Closed`.
- Kanan (disembunyikan saat print): Tombol `Cetak` dan `Kembali`.

### B. 4 Kartu Ringkasan (Grid 2 kolom HP, 4 kolom Desktop/Print)
1. `Total Peserta` — contoh: `145` (Netral Slate)
2. `Hadir` — contoh: `112` (Emerald)
3. `Izin` — contoh: `14` (Amber)
4. `Belum tercatat` (atau `Tidak hadir` jika status Closed) — contoh: `19` (Netral Slate)

### C. Bar Filter (Disembunyikan saat print)
- Dropdown `Semua Grup`
- Dropdown `Semua Dapukan`
- Input teks `Cari nama peserta...`
- Tombol `Terapkan Filter`

### D. Tabel Daftar Hadir (6 Kolom)
- Kolom: `No` | `Nama` | `Dapukan` | `Grup` | `Status` | `Catatan Utusan`
- Contoh baris:
  - `1` | `H. Abdullah` | `Pengurus Daerah` | `Daerah Selatan 1` | Badge `Hadir` (Emerald) | `-`
  - `2` | `Siti Aminah` | `Ketua Keputrian` | `Desa Sukamaju` | Badge `Izin` (Amber) | `Diwakili Ibu Fatimah`
  - `3` | `Budi Santoso` | `Sekretaris` | `Kelompok Melati` | Badge `Belum tercatat` (Slate) | `-`
- **Empty State:** `Tidak ada peserta yang sesuai dengan filter.`

---

## 6. Matriks Kehadiran Tahunan per Jenis Musyawarah (`/reports/attendance-matrix`) — *Rencana `PRD-v3` (`P3-B`)*

**Target perangkat:** Desktop (tabel matriks lebar dengan *sticky* kolom & mode cetak) + Tablet. Wajib login (`admin` / `Superadmin`).

### A. Header & Aksi
- **Kiri:** Judul `Matriks Kehadiran Musyawarah` + subjudul nama grup/daerah, Jenis Musyawarah, dan Tahun terpilih (contoh: `Daerah Selatan 1 · Musyawarah Daerah · Tahun 2026`).
- **Kanan (disembunyikan saat print):** Tombol `Ekspor Excel`, `Cetak`, dan `Kembali ke Admin`.

### B. Bar Filter & Legenda Sel
- **Filter Utama (Wajib):** Dropdown `Jenis Musyawarah` dan Dropdown `Tahun` (misal `2026`). *(Khusus `Superadmin`, tersedia pemilih `Daerah / Grup`.)*
- **Filter Cepat (Opsional):** Dropdown `Semua Grup`, Dropdown `Semua Dapukan`, dan Input `Cari nama peserta...`.
- **Legenda Sel:**
  - `H` (Emerald): `Hadir` (plus tanda mikro `·U` atau ikon kecil jika dicatat melalui perwakilan)
  - `I` (Amber): `Izin`
  - `TH` (Red/Slate): `Tidak Hadir`
  - `—` (Netral pudar): `Tidak masuk daftar pertemuan`

### C. Tabel Matriks Kehadiran (Scroll Horizontal + Sticky)
- **Kolom Kiri (*Sticky*):** `No` | `Nama Peserta` | `Dapukan` (sub-teks grup bila perlu).
- **Kolom Pelaksanaan Bulanan (Dinamis dari Pertemuan `Closed` Tahun Terpilih):** Label `Bulan (Tanggal)` secara kronologis, contoh: `Jan (12)` | `Feb (10)` | `Feb (24)` | `Mar (15)` … (klik header menuju detail pertemuan).
- **Kolom Ringkasan Kanan:** `H` | `I` | `TH` | `% Hadir`.
- **Baris Footer Ringkasan:** Total `H / I / TH` serta `% Hadir` untuk setiap kolom pertemuan bulanan.
- **Empty State:** `Belum ada pertemuan berstatus Closed untuk Jenis Musyawarah dan tahun yang dipilih.`
