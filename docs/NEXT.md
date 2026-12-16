# NEXT: Musy

Backlog setelah Phase 1, catatan keputusan, dan hal yang perlu diselesaikan sebelum coding.

Acuan: `PRD.md` (produk dan fitur) dan `ERD.md` (skema). Jika berbeda, PRD.md dan ERD.md yang menang, dokumen ini diperbaiki.

---

## 1. Sebelum mulai coding Phase 1

### 1.1 Keputusan yang masih terbuka

| # | Pertanyaan | Usul | Berpengaruh ke |
|---|---|---|---|
| 1 | Peserta sah yang terlewat saat publish: boleh ditambahkan ke snapshot oleh `admin`? | Boleh, hanya `admin`, dengan konfirmasi dan log `meeting.participant_added`. | Tahap 5 (pertemuan). Skema tidak berubah. |
| 2 | Siapa yang boleh mengoreksi kehadiran setelah `closed`? | Semua `admin` dalam grup pertemuan, alasan wajib, tercatat di log. | Policy `AttendanceService`. |
| 3 | Berapa lama data pertemuan dan log disimpan? | Tidak dibatasi di P1. Bahas di P4. | Kemungkinan kolom `archived_at` nanti. |

Poin 1 dan 2 sebaiknya diputuskan sebelum tahap pertemuan dikerjakan. Poin 3 boleh menunggu.

### 1.2 Persiapan non-kode

- [ ] Pastikan hosting mendukung **HTTPS**, PHP versi yang dibutuhkan Laravel terbaru, dan ekstensi yang diperlukan (`gd` atau `imagick` untuk PNG QR, `zip` untuk unduh massal).
- [ ] Verifikasi **kompatibilitas versi Laravel dan Filament** saat inisialisasi repo. Pilih pasangan versi yang sama-sama stabil, jangan memaksa versi terbaru salah satunya.
- [ ] Kumpulkan **data awal** (grup, dapukan, peserta) dalam format `.json` yang disepakati. Cek duplikat nama + dapukan + grup sebelum seeding.
- [ ] Tentukan **lokasi uji pertama** dan cek sinyalnya (uji dari titik duduk petugas dan di pintu masuk, bukan hanya di luar gedung). Karena P1 mengunci layar saat putus, ini syarat hari-H.
- [ ] Siapkan **perangkat uji**: minimal satu tablet dan satu HP yang akan dipakai petugas sungguhan, bukan hanya laptop developer.
- [ ] Cek ketersediaan **domain** dan nama untuk "Musy". Nama pendek hampir pasti ada yang serupa.
- [ ] Tentukan siapa yang memegang **akun admin awal** dan siapa yang menjadi penguji lapangan.

### 1.3 Aturan kerja selama Phase 1

- Fitur di luar PRD bagian 3 tidak dikerjakan sebelum MVP dipakai di lapangan. Ide baru masuk dokumen ini, bukan kode.
- Setiap keputusan yang menyimpang dari PRD/ERD dicatat di bagian 5 (Log keputusan).

---

## 2. Backlog Phase 2: Penyempurnaan Daerah

Tujuan: aplikasi tahan kondisi lapangan dan melengkapi kebutuhan satu tahun musyawarah daerah.

Urutan pengerjaan yang disarankan (item bawah boleh mulai setelah item atas stabil):

| Urut | Item | Ketergantungan | Perubahan skema |
|---|---|---|---|
| 2.0 | **Role `superadmin`** (lintas daerah & manajemen global) | P1 stabil | Penambahan nilai enum `UserRole::Superadmin` |
| 2.1 | **Mode offline** (IndexedDB, antrean, sinkron) | P1 stabil | Tidak ada tabel baru. Lihat catatan 2.1.1. |
| 2.2 | **Resolusi konflik multi-scanner** | 2.1 | Pakai `audit_logs` (action baru). |
| 2.3 | **QR Auth Link scanner** | 2.1 | `scanner_sessions` |
| 2.4 | **Lampiran notulensi** | P1 stabil | `meeting_attachments` |
| 2.5 | **Kalender pertemuan bulanan** | P1 stabil | Kolom `is_calendar_public` & `calendar_preview_password` di `groups` |
| 2.6 | **Cek bentrok jadwal** | P1 stabil | Tidak ada |
| 2.7 | **Auto-refresh layar presensi** | 2.1 | Tidak ada |
| 2.8 | **Rekap tahunan dan tren** | P1 stabil | Tidak ada (memakai `meeting_participants.level`) |
| 2.9 | **Ekspor Excel dan PDF** | 2.8 | Tidak ada |

### 2.1 Mode offline

Cakupan:
- Tombol "Unduh data pertemuan": snapshot peserta disimpan di IndexedDB (`idb`).
- Pencarian manual berjalan dari data lokal.
- Scan dan input manual saat offline masuk **antrean lokal** (berisi `client_uuid`, `scanned_at`, `member_code`/`meeting_participant_id`, `status`, `source`, `represented_by`).
- Indikator di layar: `Online`/`Offline` dan jumlah "menunggu sinkron".
- Saat online: antrean dikirim lebih dulu sampai kosong, baru scan baru diproses.
- Tombol "Segarkan Data" tidak boleh menghapus antrean.
- Overlay "Sinyal terputus" dari P1 **diganti** indikator pasif ketika data pertemuan sudah diunduh. Jika belum diunduh, overlay tetap berlaku.

Batasan yang diterima: peserta yang ditambahkan setelah data diunduh tidak muncul di mode offline sampai data disegarkan.

#### 2.1.1 Hal yang harus diperbaiki dari desain P1 sebelum offline

Desain P1 menyimpan satu `client_uuid` per baris `attendances` (uuid aksi terakhir). Dengan antrean offline, aksi lama bisa terkirim ulang setelah aksi yang lebih baru sudah diterima, dan uuid lama itu tidak lagi ada di baris tersebut, sehingga lolos dari pengecekan duplikat.

Rencana: cek duplikat berdasarkan **riwayat uuid yang sudah diproses**, bukan hanya kolom di `attendances`. Pilihannya:
- Mencari `client_uuid` di `audit_logs.meta` (perlu index JSON atau kolom virtual), atau
- Menambah tabel kecil `attendance_actions` (`client_uuid` unik, `meeting_id`, `processed_at`, `result`).

Usul: tabel `attendance_actions`, karena lebih sederhana dan cepat. Keputusan diambil saat P2 dimulai. Kolom `attendances.client_uuid` tetap dipertahankan agar tidak ada migrasi data besar.

#### 2.1.2 Jam perangkat

Aturan konflik P2 memakai `scanned_at` (jam perangkat). Jam perangkat bisa salah. Mitigasi yang direncanakan:
- Saat sinkron, klien mengirim jam perangkat saat itu. Server menghitung selisih (`skew`) dan mengoreksi `scanned_at` sebelum dibandingkan.
- Jika selisih terlalu besar, aksi tetap diproses tetapi ditandai di log untuk ditinjau admin.

### 2.2 Resolusi konflik multi-scanner

- Aturan: perubahan dengan `scanned_at` (terkoreksi) paling akhir menang, tetap berlaku untuk status berbeda.
- Setiap konflik dicatat di `audit_logs` (`attendance.conflict`) dengan kedua status dan waktunya, menempel ke `meeting_id`.
- Admin dapat memfilter log konflik per pertemuan.

### 2.3 QR Auth Link scanner

- Admin membuat tautan sekali klaim untuk pasangan `(meeting_id, user_id)`, ditampilkan sebagai QR.
- Scanner membuka tautan dan langsung memperoleh sesi terbatas ke pertemuan itu.
- Saat pertemuan `closed`: sesi masuk mode `sync_only` (hanya boleh mengirim antrean yang tertunda).
- `hard revoke` oleh admin: sesi langsung mati. Antrean lokal yang belum terkirim bisa diekspor sebagai cadangan JSON.
- Aksi tercatat di log (klaim, cabut, sinkron akhir).

### 2.4 Lampiran notulensi

- Beberapa file per pertemuan, maksimal **3 MB per file**, 5 sampai 10 file per pertemuan.
- Gambar dikompresi otomatis di server. Tipe file dibatasi (gambar, PDF, dokumen kantor umum).
- Penyimpanan di disk privat lewat abstraksi storage Laravel. Akses hanya lewat route `/attachments/{attachment:uid}` yang memeriksa hak akses dan `GroupScope`.
- Mengunggah dan menghapus lampiran dicatat di log.

### 2.5 Kalender pertemuan bulanan

- Halaman native `/calendar/{group:uid}` (tampilan bulan desktop + agenda list mobile), plus pintasan menu dari panel admin.
- Pertemuan `closed`, `published`, dan `draft` dibedakan dengan jelas.
- Akses login (`auth`): melihat `draft`/`published`/`closed` grup sendiri + turunan, plus `published` grup induk; klik event membuka detail `ViewMeeting`.
- Preview tanpa login (dapat di-toggle on/off di Tab `Pengaturan Grup`): preview jadwal dasar `published`/`closed`, dan preview lengkap (notulensi + unduh lampiran) jika memasukkan `calendar_preview_password`.

### 2.6 Cek bentrok jadwal

- Saat menyimpan pertemuan, sistem memeriksa pertemuan lain di grup yang sama dengan rentang waktu yang beririsan.
- Bentrok berupa **peringatan** yang bisa dilewati admin, bukan penghalang.

### 2.7 Auto-refresh layar presensi

- Muat ulang data ringan tiap 60 sampai 90 detik dan saat tab kembali aktif (`visibilitychange`).
- Tidak boleh mengganggu antrean offline atau kamera yang sedang aktif.

### 2.8 Rekap tahunan dan tren

- Rekap per tahun (sekitar 12 pertemuan per tahun), per Jenis Musy, per grup, dan per peserta.
- Persentase kehadiran, tren antar pertemuan, dan persentase wajib hadir per level dan grup.
- Tab `Kehadiran Musyawarah` pada detail `Peserta` (`ViewParticipant`): kartu persentase kehadiran, rasio kehadiran daerah / jumlah musyawarah daerah, rasio kehadiran desa / jumlah musyawarah desa, serta ringkasan izin / tidak hadir.
- Dihitung dari `meeting_participants` (termasuk kolom `level`) dan `attendances`, tidak dari data master.
- Aturan penghitungan dituliskan di dokumen terpisah sebelum dikerjakan: apakah `izin` dihitung hadir atau tidak, bagaimana peserta yang masuk di tengah tahun dihitung, dan bagaimana pertemuan tanpa peserta dilewati.

### 2.9 Ekspor Excel dan PDF

- Format baku: daftar hadir per pertemuan dan rekap tahunan.
- PDF dibuat dengan pustaka yang jalan di shared hosting tanpa binary tambahan. Hindari solusi yang butuh headless browser.
- Ekspor besar dipecah atau dibatasi agar tidak timeout dengan `QUEUE_CONNECTION=sync`.

### 2.10 Kriteria selesai Phase 2

- Pertemuan berjalan penuh dengan sinyal naik-turun tanpa data hilang dan tanpa duplikat.
- Dua scanner mencatat peserta yang sama secara bersamaan, hasil akhirnya konsisten dan konfliknya terlihat di log.
- Admin bisa mengunduh rekap tahunan satu daerah dalam format Excel dan PDF.

---

## 3. Backlog Phase 3: Aktivasi Multi-Level (Ditunda oleh `PRD-v3.md`)

> **Keputusan Edisi Daerah (`PRD-v3.md`):** Karena kebutuhan pengguna **admin desa/kelompok** belum ada, seluruh aktivasi multi-level di bawah ini **ditunda**. Sebagai gantinya, Phase 3 difokuskan khusus untuk **Admin Daerah** pada [PRD-v3.md](PRD-v3.md) (`P3-A`: Mewakili Terstruktur dan `P3-B`: Matriks Kehadiran Tahunan Non-Filament). Impor CSV/Excel via UI dan peran tambahan `viewer`/`notulis` ikut dilewati pada `PRD-v3.md`.

Tujuan awal (saat multi-level diaktifkan nanti): desa dan kelompok mulai memakai Musy.

| Item | Keterangan |
|---|---|
| UI desa dan kelompok | Menu dan layar untuk admin dan scanner level desa dan kelompok. Skema sudah siap, yang bertambah hanya layar dan hak akses. |
| `GroupScope` penuh | Admin desa hanya melihat grupnya dan kelompok di bawahnya. Diuji dengan data tiga level sebelum dibuka. |
| Pertemuan parent mengundang child | Admin child hanya melihat detail pertemuan dan peserta milik grupnya sendiri. Perlu aturan rinci: apakah admin child boleh mencatat presensi untuk pertemuan milik parent? |
| Impor CSV/Excel via UI | `ParticipantCsvImporter` untuk peserta, dapukan, dan grup. Lihat 3.1. |
| Peran `viewer` / `notulis` | Opsional. Baca saja, atau hanya boleh mengisi notulensi. |

### 3.1 Impor CSV

Persyaratan awal:
- Langkah **pratinjau** sebelum menyimpan: jumlah baris baru, baris yang akan diperbarui, dan baris bermasalah.
- **Laporan baris gagal** yang bisa diunduh.
- Pencocokan data lama memakai `member_code` jika ada di file. Jika tidak ada, pencocokan memakai kombinasi nama + dapukan + grup, dan kecocokan ganda ditandai untuk keputusan manual. **Nama saja tidak pernah dipakai** untuk mencocokkan.
- `member_code` untuk peserta baru dibuat otomatis. File ekspor peserta sebaiknya menyertakan `member_code` supaya bisa diimpor ulang tanpa risiko ganda.
- Pembuatan dapukan dan grup baru dari impor meminta konfirmasi.
- Dijalankan dalam transaksi dan dipecah per batch untuk shared hosting.

### 3.2 Hal yang perlu diputuskan sebelum P3

- Bagaimana peserta pindah grup antar level ditangani (misal dari kelompok A ke kelompok B). Skema sudah aman karena ada snapshot, tetapi perlu alur di UI dan catatan riwayat.
- Siapa yang membuat Jenis Musy di level desa dan kelompok, dan apakah Jenis Musy bisa dibagi (read-only) ke grup di bawahnya.
- Apakah dapukan boleh dibuat oleh admin desa, atau hanya admin daerah.

### 3.3 Kriteria selesai Phase 3

- Satu desa dan satu kelompok berjalan penuh dengan admin masing-masing, tanpa bisa melihat data grup lain.
- Impor satu file peserta dengan baris bermasalah berakhir dengan laporan yang jelas, bukan data separuh jadi.

---

## 4. Backlog Phase 4: Lanjutan

Diurutkan menurut kebutuhan yang kemungkinan muncul, bukan komitmen jadwal.

| Item | Keterangan | Skema | Status di `PRD-v3` |
|---|---|---|---|
| **Mewakili terstruktur** | Jika peserta yang datang masih dalam grup target, layar presensi menawarkan "mewakili siapa" sehingga tidak perlu menunggu admin. | Kolom baru di `attendances` (`represented_participant_id`). `represented_by` dari P1 tetap teks bebas. | **Dipindah ke `PRD-v3` (`P3-A`)** |
| **Kartu QR kustom** | Desain latar dan elemen kartu per grup, mirip `CardTemplate`. | Tabel template kartu. | **Dilewati di v3** |
| **QR bertanda tangan / berputar** | Mencegah QR difoto dan dipakai orang lain. | Kolom atau tabel token. | **Ditolak** (kartu QR cetak statis) |
| **Dapukan ganda per peserta** | Hanya jika kebutuhan nyata muncul. | Tabel pivot `participant_position`. Mengubah cara snapshot dibuat. | Tetap di backlog |
| **Penyimpanan cloud** | Lampiran ke S3/R2. | Tidak ada, cukup konfigurasi disk. | **Dilewati di v3** (disk privat hosting) |
| **Retensi dan arsip** | Memindahkan pertemuan lama ke arsip. | Kemungkinan `archived_at`. | **Dilewati di v3** |
| **Notifikasi undangan** | WhatsApp atau email. Butuh antrean sungguhan, sehingga `QUEUE_CONNECTION=sync` perlu ditinjau ulang. | Tabel notifikasi. | Tetap di backlog |
| **Token API multi-client** | Jika ada klien selain web. | Token. | Tetap di backlog |
| **Kegiatan selain musyawarah** | Pengajian, latihan, kerja bakti. Perlu keputusan apakah nama Musy tetap dipakai. | Kemungkinan jenis kegiatan. | Tetap di backlog |
| **Peninjauan Filament** | Jika panel admin terasa membatasi, ganti UI-nya. Logika di service class dipakai ulang. | Tidak ada | Tetap di backlog |

---

## 5. Log keputusan

Hal yang sengaja ditunda atau ditolak, supaya tidak dibahas ulang tanpa alasan baru.

| Keputusan | Alasan | Ditinjau ulang |
|---|---|---|
| Tanpa `meeting_rules` dan `meeting_templates`. Target peserta lewat Jenis Musy, pertemuan baru lewat clone. | Aturan dinamis dan template terpisah menambah banyak tabel dan logika, sedangkan kebutuhan nyata P1 sudah tertutup. | Jika Jenis Musy ternyata terlalu kaku di lapangan. |
| Tanpa `attendance_mode`. | Semua pertemuan boleh QR dan manual. Tidak ada kasus yang butuh dibedakan. | Tidak direncanakan. |
| `alfa` diganti `tidak_hadir` (TH) dan tidak disimpan. | Menghindari baris massal. Keputusan "tutup pertemuan" menjadi titik yang jelas. | Tidak direncanakan. |
| Perubahan terakhir menang untuk status presensi, dengan log lengkap. | Sederhana dan bisa dijelaskan ke petugas. Jejak tetap ada. | P2: ukuran "terakhir" berpindah ke `scanned_at` terkoreksi. |
| QR di luar snapshot ditolak. Tidak ada input peserta ad-hoc. | Mencegah data liar di lapangan. Kasus mewakili ditangani petugas lewat pencarian manual. | P4: fitur mewakili terstruktur. |
| Offline ditunda ke P2. P1 mengunci layar saat putus. | Menghemat kompleksitas besar di MVP. Sinyal lokasi uji cukup stabil. | Awal P2, atau lebih awal jika uji lapangan menunjukkan sinyal buruk. |
| Notulensi teks polos. | Tidak perlu styling. Menghindari sanitasi Markdown. | Jika ada kebutuhan format di P2/P3. |
| Lampiran notulensi ditunda ke P2. | Bukan inti presensi. | P2. |
| `audit_logs` masuk P1 (versi minimal). | Koreksi pasca-`closed` dan aturan "terakhir menang" butuh jejak. | Perluasan di P2. |
| Cek bentrok jadwal dan auto-refresh dipindah ke P2. | Meringankan P1. | P2. |
| Nama file QR `grup_dapukan_nama.png` tanpa `member_code`. | Permintaan produk. Bentrok ditangani dengan akhiran `_2`, `_3`. | Jika bentrok terlalu sering. |
| Peserta baru tidak otomatis masuk Jenis Musy lama. | Perilaku yang disengaja, agar snapshot dan target tidak berubah tanpa disadari. | Jika admin sering lupa menambahkan. |
| Peserta nonaktif tidak ikut snapshot. | Peserta tidak aktif tidak seharusnya diundang. Peringatan jumlahnya ditampilkan saat publish. | Tidak direncanakan. |
| Skema 3 level dibangun penuh, UI hanya daerah. | Menghindari perombakan saat desa dan kelompok diaktifkan. | P3. |
| Filament sebagai lapisan tipis, layar presensi di luar Filament. | Menghemat waktu CRUD, tetapi tetap bisa diganti. | P4 (peninjauan Filament). |
| Tambah peserta terlewat pasca-`published` | `admin` (bukan `scanner`) boleh menambahkan peserta aktif dari master ke snapshot pertemuan `published` dengan log `meeting.participant_added`. | Jika ada kebutuhan pembatasan lebih lanjut di P3. |
| Koreksi kehadiran pasca-`closed` | Semua `admin` dalam `GroupScope` pertemuan boleh mengoreksi status kehadiran setelah `closed` dengan alasan wajib (`attendance.corrected`). | Jika perlu pembatasan tingkat admin tertentu di P3. |
| Penundaan aktivasi Admin Desa & Kelompok, Impor CSV, dan peran `viewer`/`notulis` (`PRD-v3`) | Kebutuhan admin desa/kelompok belum ada saat ini; Phase 3 difokuskan pada edisi Admin Daerah (`P3-A` & `P3-B`). | Saat kebutuhan admin desa nyata muncul di lapangan. |
| Melewati Template Kartu QR kustom, Arsip pertemuan (`archived_at`), & Cloud S3/R2 (`PRD-v3`) | Kebutuhan daerah saat ini sudah tercukupi dengan kartu standar, daftar pertemuan utuh, dan disk privat shared hosting. | Jika kapasitas/kebutuhan operasional berubah. |
| Menolak QR bertanda tangan / berputar (`PRD-v3`) | Kartu QR peserta dicetak fisik (statis) untuk pemakaian ulang lintas pertemuan sehingga QR berputar tidak kompatibel. | Tidak direncanakan. |
| Matriks kehadiran bulanan per Jenis Musyawarah dibangun sebagai Blade non-Filament (`PRD-v3`) | Tabel matriks lintas kolom pertemuan bulanan + *sticky* kolom/header lebih ergonomis dan ramah cetak dibanding tabel Filament standar. | Tidak direncanakan. |

---

## 6. Daftar pantau (risiko dan utang teknis)

| Item | Gejala yang perlu diwaspadai | Tindakan |
|---|---|---|
| Idempotensi saat offline | Aksi lama lolos sebagai duplikat setelah aksi baru. | Terapkan 2.1.1 sebelum P2 dirilis. |
| Jam perangkat | Urutan perubahan keliru pada konflik. | Koreksi selisih jam (2.1.2). |
| Performa Filament | Tabel peserta lambat dibuka. | Batasi kolom, filter, dan pagination. Jangan pasang widget. |
| Unduh QR massal | Timeout atau memori habis di shared hosting. | Batas per batch, turunkan ukuran batch jika perlu. |
| Pilihan massal peserta | Salah pilih "semua hasil filter". | Jaga pemisahan "halaman ini" dan "semua hasil filter" serta layar konfirmasi. |
| Log membesar | Tabel `audit_logs` besar karena scan ulang. | Jeda 3 detik di klien. Tinjau retensi di P4. |
| `QUEUE_CONNECTION=sync` | Operasi berat memblokir request. | Pecah per batch. Tinjau ulang saat notifikasi masuk (P4). |
| Konsistensi `GroupScope` | Kebocoran data antar grup saat P3. | Uji otomatis dengan data tiga level sebelum UI desa dibuka. |
| Rekap tahunan | Hasil berbeda antar laporan karena definisi tidak jelas. | Tulis aturan penghitungan sebelum mengerjakan 2.8. |

---

## 7. Cara memakai dokumen ini

- Saat uji lapangan P1 selesai, tinjau ulang urutan di bagian 2 berdasarkan temuan nyata. Urutan sekarang adalah dugaan, bukan janji.
- Ide atau permintaan baru ditulis di bagian yang sesuai (P2, P3, atau P4) dengan satu kalimat alasan, lalu dibahas saat peninjauan fase.
- Setiap item yang selesai dipindah ke catatan rilis (di luar dokumen ini), bukan dihapus diam-diam.