# TODOLIST 1.3 — Kartu QR Polos & Unduh Massal (Phase 1: MVP Daerah)

Tahap 3 dari 8 dokumen todolist Phase 1 (Tahap 3 di [PRD.md bagian 9.1](../PRD.md#L599)).  
Acuan: [PRD.md](../PRD.md) (FR-05, FR-06, bagian 3.4, 5.3, 5.6, 7, 9.5) dan [NEXT.md](../NEXT.md) (bagian 1.2, 5, 6).

**Target hasil tahap ini:** Admin dapat mengunduh PNG QR polos per peserta maupun massal (terpecah per batch ZIP agar aman di shared hosting), dengan penamaan `grup_dapukan_nama.png` dan penanganan bentrok `_2`, `_3`.

---

## 1. Pustaka QR Sisi Server

- [x] **Verifikasi & pasang pustaka QR PHP** (misal `simplesoftwareio/simple-qrcode` atau pustaka QR PHP murni yang kompatibel Laravel 13 & PHP `^8.3`):
  - Pastikan output format **PNG** bekerja memakai ekstensi PHP `gd` atau `imagick` tanpa butuh binary eksternal (ramah shared hosting).
  - Pastikan ekstensi `zip` (`ZipArchive`) tersedia dan bekerja untuk pengemasan unduh massal.

---

## 2. `QrCardService` (`app/Services/QrCardService.php`)

Sesuai [PRD.md 3.4 & 5.3 & 5.6](../PRD.md#L144-L150):

- [x] **Generate PNG QR polos**:
  - Isi payload QR **hanya `member_code`** (8 karakter). Tanpa data pribadi (nama/dapukan/grup) di dalam QR, dan tanpa desain kartu kustom.
  - Ukuran & margin QR memadai agar mudah dipindai kamera HP/tablet dari kartu cetak.
- [x] **Penamaan file & sanitasi**:
  - Format wajib: `grup_dapukan_nama.png` (tanpa `member_code`, sesuai keputusan di [NEXT.md bagian 5](../NEXT.md#L212)).
  - Bersihkan karakter terlarang path/filesystem (spasi/simbol dinormalisasi, hapus `/`, `\`, `:`, `*`, `?`, `"`, `<`, `>`, `|`), dan batasi panjang total nama file agar aman di Windows/Linux/ZIP.
- [x] **Penanganan bentrok nama file**:
  - Jika dalam satu batch unduhan terjadi nama file yang sama, beri akhiran berurutan `_2`, `_3`, dst. (`grup_dapukan_nama_2.png`).
  - Kembalikan daftar bentrok (nama asli, nama hasil penomoran, `member_code` terkait) agar UI bisa menampilkannya setelah unduhan (FR-06).
- [x] **Unduh massal per batch**:
  - Pecah daftar peserta menjadi batch berukuran aman untuk shared hosting dengan `QUEUE_CONNECTION=sync` (misal maksimal **100 file per ZIP**, PRD 3.4).
  - Buat arsip `.zip` di direktori temporer yang dibersihkan setelah terkirim (`deleteFileAfterSend(true)`), dan hindari kebocoran memori saat membuat 100+ PNG.

---

## 3. Integrasi Filament di `ParticipantResource`

- [x] **Action unduh satuan** pada tabel `ParticipantResource`:
  - Mengunduh langsung 1 file `grup_dapukan_nama.png` untuk peserta tersebut.
  - Dilindungi policy & `GroupScope` (hanya `admin` pada grupnya).
- [x] **Bulk action unduh QR massal**:
  - Admin memilih peserta melalui checkbox tabel -> klik **"Unduh QR terpilih"**.
  - Jika jumlah peserta `<= 100`: langsung unduh 1 file `.zip` dan tampilkan notifikasi jika ada bentrok nama file (`_2`, `_3`).
  - Jika jumlah peserta `> 100`: tampilkan daftar batch unduhan (misal Batch 1: peserta 1–100, Batch 2: peserta 101–200, dst.) atau mekanisme unduh per batch yang jelas beserta laporan daftar bentrok nama file agar tidak timeout di shared hosting.
- [x] **Bersihkan file temporer** bila proses gagal atau selesai.

---

## 4. Pengujian Otomatis & Pemeriksaan Kualitas

- [x] **Unit/Feature Test — `QrCardService`**:
  - PNG yang dihasilkan valid (header PNG & ukuran > 0) dan berisi `member_code` yang benar.
  - Sanitasi karakter terlarang dan pembatasan panjang nama file berjalan benar.
  - Penanganan bentrok: dua/tiga peserta dengan kombinasi `grup + dapukan + nama` yang identik menghasilkan `...png`, `..._2.png`, `..._3.png`, dan daftar bentrok tercatat akurat.
  - Pemecahan batch (misal 250 peserta dengan ukuran batch 100 menghasilkan 3 batch: 100, 100, 50).
- [x] **Feature Test — Endpoint/Action Unduh QR**:
  - `admin` dapat mengunduh QR satuan & ZIP massal untuk peserta dalam `GroupScope`-nya.
  - `admin` grup lain atau `scanner` ditolak saat mencoba mengunduh QR peserta di luar wewenangnya.
- [x] **Kualitas Kode**:
  - Jalankan `vendor/bin/pint --test` dan `php artisan test`.

---

## 5. Definisi Selesai (DoD) Tahap 3

1. Admin bisa mengunduh PNG QR polos per peserta maupun massal dalam ZIP per batch (maksimal 100 file per ZIP).
2. Nama file mengikuti format `grup_dapukan_nama.png`, karakter terlarang bersih, dan bentrok otomatis menjadi `_2`, `_3` serta dilaporkan ke admin.
3. Payload QR hanya memuat `member_code`.
4. Seluruh pengujian otomatis dan Laravel Pint lulus.
