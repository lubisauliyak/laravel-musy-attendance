# DESIGN.md — Panduan UI/UX Halaman Non-Filament Musy

Dokumen ini menjadi acuan tunggal (*single source of truth*) untuk seluruh halaman non-Filament di **Musy** (Landing Page, Kalender Musyawarah, Layar Scanner Presensi, Daftar Hadir Live, dan Matriks Kehadiran Tahunan) agar tampil seragam dengan panel admin Filament yang memakai **Emerald** sebagai warna utama.

---

## 1. Karakter & Prinsip Desain

Musy dipakai langsung di lapangan saat musyawarah berlangsung—oleh petugas presensi di pintu masuk (HP/tablet), notulis dan pimpinan rapat di ruang sidang (laptop/proyektor), serta peserta yang mengecek jadwal lewat tautan grup.

1. **Jelas dalam sekali lihat** — Informasi utama (nama pertemuan, status koneksi, jumlah hadir/izin, tombol aksi) langsung terbaca tanpa harus menebak ikon atau membuka menu tersembunyi.
2. **Fungsional, bukan pamer visual** — Hindari dekorasi berlebihan seperti gradien mencolok, *glassmorphism* berat, atau ilustrasi abstrak yang memakan tempat. Gunakan ruang kosong (*whitespace*), garis batas tipis (*hairline border*), dan kontras teks yang tegas.
3. **Siap dipakai di kondisi lapangan** — Layar presensi sering dipakai sambil berdiri dengan satu tangan dan pencahayaan ruangan yang bervariasi. Gunakan mode terang (*light mode*) dengan kontras tinggi dan area sentuh yang lega.
4. **Selaras dengan panel admin** — Warna aksen utama memakai **Emerald** mengikuti tema Filament Admin (`Color::Emerald`), dipadukan dengan netral **Slate** agar transisi dari halaman publik, scanner, hingga admin terasa satu aplikasi.

---

## 2. Sistem Warna (Color Tokens)

Gunakan token warna Tailwind CSS v4 berikut secara konsisten di semua halaman non-Filament:

### A. Warna Utama & Netral
| Peran | Token Tailwind | Hex Referensi | Pemakaian |
| :--- | :--- | :--- | :--- |
| **Primary (Brand)** | `emerald-600` / `emerald-700` | `#059669` / `#047857` | Tombol aksi utama (CTA), link aktif, penanda tanggal hari ini, fokus input. |
| **Primary Soft** | `emerald-50` / `emerald-100` | `#ecfdf5` / `#d1fae5` | Latar badge grup, highlight lembut, hover item kalender. |
| **Canvas (Background)** | `slate-50` | `#f8fafc` | Latar belakang utama halaman agar mata tidak lelah. |
| **Surface (Card/Header)** | `white` | `#ffffff` | Kartu, header, modal, tabel. |
| **Surface Muted** | `slate-100` | `#f1f5f9` | Sel kalender di luar bulan aktif, header tabel, chip netral. |
| **Border** | `slate-200` / `slate-300` | `#e2e8f0` / `#cbd5e1` | Garis pemisah kartu, tabel (`slate-200`), dan tepi input/tombol sekunder (`slate-300`). |
| **Text Primary** | `slate-900` | `#0f172a` | Judul, nama peserta, angka ringkasan, isi utama. |
| **Text Secondary** | `slate-600` | `#475569` | Metadata (grup, jam, lokasi, dapukan). |
| **Text Muted** | `slate-500` | `#64748b` | Placeholder, label kolom tabel, keterangan ringan. |

### B. Warna Semantik Status (Wajib Konsisten)
Jangan menukar makna warna status antarhalaman:
- **Hadir / Published / Online:** `emerald-700` (tombol/teks kuat), `emerald-100` + `emerald-800` (badge), `emerald-50` + `emerald-200` (banner/kartu).
- **Izin / Closed / Menunggu Sinkron:** `amber-600` (tombol), `amber-100` + `amber-800` (badge), `amber-50` + `amber-200` (banner peringatan/izin).
- **Offline / Error / Gagal:** `red-700` (tombol/teks), `red-100` + `red-800` (badge), `red-50` + `red-200` (banner error), `slate-900/95` (overlay layar penuh saat sinyal terputus).
- **Agenda Induk (Referensi Kalender):** `sky-50` + `sky-800` + `sky-200`.
- **Draft / Belum Tercatat / Tidak Hadir:** `slate-100` + `slate-700` + `slate-200`.

---

## 3. Tipografi & Keterbacaan

- **Font Family:** `Instrument Sans`, sans-serif (mengikuti konfigurasi Vite & `resources/css/app.css`).
- **Angka Sejajar:** Gunakan `tabular-nums` untuk jam (`19:30 WIB`), tanggal kalender, jumlah peserta, dan nomor urut tabel.
- **Skala Tipografi:**
  - **Hero Title (Landing Page):** `text-3xl sm:text-4xl font-bold tracking-tight text-slate-900`
  - **Page Title (Aplikasi):** `text-lg sm:text-xl font-bold text-slate-900`
  - **Section / Card Title:** `text-base font-semibold text-slate-900`
  - **Body & Input:** `text-sm` (`14px`) atau `text-base` (`16px` khusus input mobile agar browser HP tidak melakukan auto-zoom).
  - **Metadata & Tombol:** `text-xs` (`12px`) atau `text-sm` (`14px`).
  - **Badge & Label Mikro:** Minimal `text-xs` (`12px`) atau `text-[11px]` — hindari ukuran di bawah `11px` agar tetap terbaca nyaman.

---

## 4. Layout, Spacing, Radius & Touch Target

- **Lebar Kontainer Standar:**
  - Landing Page: `max-w-6xl mx-auto px-4 sm:px-6`
  - Kalender Musyawarah: `max-w-6xl mx-auto px-4 sm:px-6 py-6`
  - Daftar Hadir Live: `max-w-5xl mx-auto px-4 py-5`
  - Matriks Kehadiran Tahunan: `max-w-7xl mx-auto px-4 sm:px-6 py-6` (tabel matriks menggunakan wrapper *horizontal scroll* dengan kolom identitas *sticky* di kiri)
  - Layar Scanner (`/scan` & `/scan/{meeting}`): `max-w-xl mx-auto px-4 py-4` (fokus 1 kolom ergonomis untuk genggaman HP)
- **Border Radius:**
  - Tombol, input, banner dalam kartu: `rounded-lg` (`8px`)
  - Kartu utama, tabel, kontainer kalender: `rounded-xl` (`12px`)
  - Modal / bottom-sheet drawer: `rounded-2xl` (`16px`)
  - Badge status / pill: `rounded-full` (untuk pill status/grup) atau `rounded-md` (untuk tag kecil di kalender)
- **Shadow:** Gunakan sangat hemat—cukup `shadow-sm` pada kartu interaktif/toolbar dan `shadow-xl` pada modal. Selebihnya andalkan `border border-slate-200`.
- **Standar Area Sentuh (Wajib untuk Mobile & Scanner):** Semua tombol dan input interaktif pada layar mobile wajib memiliki tinggi minimal `44px` (`min-h-11`).

---

## 5. Pola Komponen Bersama

1. **Header Bar (Non-Landing):**
   - Latar `bg-white border-b border-slate-200`.
   - Kiri: Tombol *icon-only* `arrow_back` (bila halaman memiliki aksi kembali) diikuti judul halaman/pertemuan + sub-info singkat (nama grup / status online / nama user).
   - Kanan: Tombol aksi halaman (`Ekspor Excel`, `Cetak`, `Unduh Data`, `Segarkan Data`) tersusun rapi dan tidak menumpuk sempit di layar kecil (`flex-wrap gap-2`).
2. **Tombol (3 Tipe Standar):**
   - **Icon-Only Button (Ikon saja + `title` tooltip + `aria-label`):** Untuk aksi navigasi/utilitas universal di ruang sempit (`chevron_left`, `chevron_right`, `close`, `refresh`, `arrow_back` di header). Wajib menggunakan `Material Symbols Outlined` dan ukuran sentuh minimal `min-h-10 min-w-10` (atau `min-h-11 min-w-11` di mobile/scanner).
   - **Icon + Label Button:** Untuk aksi utama/ekspor/fitur penting di header (`Ekspor Excel` `table_view`, `Cetak` `print`, `Masukkan Password Preview` `lock`, `Unduh Data` `download`).
   - **Label-Only Button:** Untuk aksi formulir & keputusan cepat di dalam kartu/tabel (`Hadir`, `Izin`, `Wakili`, `Terapkan Filter`, `Reset`, `Buka`, `Batal`).
   - **Warna Tombol:** Primary `bg-emerald-600 text-white hover:bg-emerald-700 font-semibold rounded-lg`; Secondary `bg-white border border-slate-300 text-slate-700 hover:bg-slate-50 font-medium rounded-lg`; Semantic Scanner Hadir = `bg-emerald-700 text-white`, Izin = `bg-amber-600 text-white`.
3. **Kartu (Card):** `bg-white border border-slate-200 rounded-xl p-4 sm:p-5`.
4. **Input & Select:** `border border-slate-300 bg-white rounded-lg px-3 py-2 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none`.
5. **Mode Cetak (`print:`):** Khusus halaman Daftar Hadir Live dan Matriks Kehadiran Tahunan, tombol navigasi, kotak filter, dan latar abu-abu wajib disembunyikan saat dicetak (`print:hidden`, `print:bg-white`, `print:border-slate-300`).
6. **Tabel Matriks Kehadiran (`P3-B`):** Header kolom pelaksanaan bulan menggunakan `sticky top-0 z-10 bg-slate-100`; kolom identitas kiri (`No`, `Nama`, `Dapukan`) menggunakan `sticky left-0 z-10 bg-white`; sel status memakai badge ringkas `tabular-nums` (`H` Emerald, `I` Amber, `TH` `red-100`/`red-800` atau `slate-100`/`slate-700`, `—` netral `text-slate-400`).

---

## 6. Batasan Teknis untuk Generator UI (Google Stitch)

Saat membuat desain per halaman di Google Stitch:
- Gunakan murni utilitas **Tailwind CSS** (tanpa library komponen eksternal seperti MUI/Bootstrap).
- Jangan tambahkan elemen fiktif (seperti kolom pencarian global di navbar, notifikasi lonceng, toggle dark mode, atau grafik analitik) yang tidak tercantum di `docs/CONTENT.md`.
- Pastikan teks dan tombol tetap menggunakan **Bahasa Indonesia** sesuai naskah di `docs/CONTENT.md`.

---

## 7. Konvensi Panel Admin Filament (Native Filament)

Seluruh halaman dan komponen di Panel Admin (`/admin`) wajib dikembangkan **100% menggunakan komponen native Filament** (tanpa custom Blade/HTML yang meniru komponen Filament agar konsisten di light/dark mode dan setiap rilis Filament):

- **Tab View Infolist:** Halaman detail resource dengan multi-tab (`ViewGroup`, `ViewPosition`, `ViewParticipant`, `ViewMeetingType`, `ViewMeeting`) diseragamkan menggunakan `Tabs::make()->persistTabInQueryString('tab')` di dalam Infolist (bukan campuran tab mengambang dan section tabs). Relasi dirender di dalam `Tab` via `Livewire::make(...RelationManager::class)`.
- **Struktur Section `Informasi Umum`:** Resource Data Master (`Grup`, `Dapukan`, `Peserta`, `Jenis Musyawarah`, `Pengguna`) memisahkan field ke dalam dua section yang konsisten:
  - **Informasi Utama:** Identitas inti entitas (nama, kode/urutan, judul bawaan, jumlah peserta).
  - **Status & Lingkup:** Lingkup hierarki (`Tingkat`, `Induk`/`Grup`, `Dapukan`), status aktif (`Aktif`), serta timestamp (`Dibuat Pada` / `Dihapus Pada` dalam zona waktu `Asia/Jakarta`).
- **Aksi Kontekstual & Link URL:** Aksi pengaturan diletakkan kontekstual pada entry terkait (mis. `belowContent`) agar tidak menumpuk di header section; link URL publik yang bisa diklik memakai warna semantik `info` (biru) disertai ikon URL dan aksi salin terpisah.
- **Aksi Laporan Eksternal (Non-Filament):** Tautan dari tab resource ke halaman laporan non-Filament (seperti `Rekap Kehadiran` → `Buka Matriks Kehadiran` pada tab `Musyawarah` di `ViewMeetingType`) menggunakan `Section` header-only native Filament (`heading`, `description`, `headerActions`), bukan diletakkan di header tabel relasi dan bukan custom Blade.
