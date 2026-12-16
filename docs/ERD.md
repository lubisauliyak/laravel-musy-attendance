# ERD: Musy

Pelengkap `PRD.md` bagian 6. Jika ada perbedaan, PRD.md menjadi acuan dan dokumen ini diperbaiki.

Label fase: **[P1]** MVP Daerah, **[P2]** Penyempurnaan Daerah, **[P4]** Lanjutan.

---

## 1. Diagram Phase 1

Semua tabel di bawah dibuat sejak migration pertama. Skema sudah mendukung 3 level grup walau UI hanya mengaktifkan daerah.

```mermaid
erDiagram
    groups ||--o{ groups : "parent_id"
    groups ||--o{ participants : "group_id"
    groups ||--o{ users : "group_id"
    groups ||--o{ meeting_types : "group_id"
    groups ||--o{ meetings : "group_id"
    positions ||--o{ participants : "position_id"
    meeting_types ||--o{ meeting_type_participant : ""
    participants ||--o{ meeting_type_participant : ""
    meeting_types ||--o{ meetings : "meeting_type_id"
    users ||--o{ meetings : "created_by"
    meetings ||--o{ meeting_agendas : "meeting_id"
    meetings ||--o{ meeting_participants : "meeting_id"
    participants ||--o{ meeting_participants : "participant_id"
    meeting_participants ||--o| attendances : "meeting_participant_id"
    meetings ||--o{ attendances : "meeting_id"
    users ||--o{ attendances : "recorded_by"
    meetings ||--o{ audit_logs : "meeting_id"
    users ||--o{ audit_logs : "user_id"

    groups {
        bigint id PK
        char26 uid UK "ULID, dipakai di URL"
        bigint parent_id FK "null untuk daerah"
        varchar30 level "daerah, desa, kelompok"
        varchar150 name
        boolean is_active
        timestamp created_at
        timestamp updated_at
    }

    positions {
        bigint id PK
        char26 uid UK "ULID, dipakai di URL"
        varchar100 name
        varchar30 level "level grup tempat berlaku"
        smallint sort_order
        boolean is_active
        timestamp created_at
        timestamp updated_at
    }

    participants {
        bigint id PK
        char26 uid UK "ULID, dipakai di URL"
        bigint group_id FK
        bigint position_id FK
        varchar8 member_code UK "immutable"
        varchar150 name
        boolean is_active
        timestamp deleted_at "SoftDeletes"
        timestamp created_at
        timestamp updated_at
    }

    users {
        bigint id PK
        char26 uid UK "ULID, dipakai di URL"
        bigint group_id FK
        varchar150 name
        varchar190 email UK
        varchar255 password
        varchar30 role "admin, scanner"
        boolean is_active
        timestamp created_at
        timestamp updated_at
    }

    meeting_types {
        bigint id PK
        char26 uid UK "ULID, dipakai di URL"
        bigint group_id FK
        varchar150 name
        varchar200 default_title "null"
        boolean is_active
        timestamp created_at
        timestamp updated_at
    }

    meeting_type_participant {
        bigint meeting_type_id FK
        bigint participant_id FK
    }

    meetings {
        bigint id PK
        char26 uid UK "ULID, dipakai di URL"
        bigint group_id FK "penyelenggara"
        bigint meeting_type_id FK "null"
        varchar200 title
        varchar200 location "null"
        datetime starts_at
        datetime ends_at "null"
        varchar30 status "draft, published, closed"
        text minutes "null, teks polos"
        datetime published_at "null"
        datetime closed_at "null"
        bigint created_by FK
        timestamp deleted_at "SoftDeletes, hanya draft"
        timestamp created_at
        timestamp updated_at
    }

    meeting_agendas {
        bigint id PK
        bigint meeting_id FK
        smallint sort_order
        varchar200 title
        text description "null"
        timestamp created_at
        timestamp updated_at
    }

    meeting_participants {
        bigint id PK
        bigint meeting_id FK
        bigint participant_id FK
        bigint group_id "snapshot"
        varchar30 level "snapshot"
        varchar8 member_code "snapshot"
        varchar150 name "snapshot"
        varchar100 position_name "snapshot"
        varchar150 group_name "snapshot"
        timestamp created_at
        timestamp updated_at
    }

    attendances {
        bigint id PK
        bigint meeting_id FK
        bigint meeting_participant_id FK "unik"
        varchar30 status "hadir, izin"
        varchar30 source "qr, manual"
        char36 client_uuid UK
        datetime scanned_at "null, jam perangkat"
        varchar255 represented_by "null"
        bigint recorded_by FK
        timestamp created_at
        timestamp updated_at
    }

    audit_logs {
        bigint id PK
        bigint user_id FK "null"
        bigint meeting_id FK "null, indexed"
        varchar60 action
        varchar100 subject_type "null"
        bigint subject_id "null"
        varchar255 reason "null"
        json meta "null"
        timestamp created_at
        timestamp updated_at
    }
```

Catatan membaca diagram:

- `meeting_type_participant` adalah tabel pivot murni: dua kolom, tanpa `id` dan timestamp.
- `attendances` berhubungan ke `meeting_participants` (bukan langsung ke `participants`). Ini yang membuat laporan lama tidak berubah saat data master berubah.
- Kolom bertanda "snapshot" disalin saat pertemuan dipublikasikan dan tidak diperbarui lagi.

---

## 2. Diagram tabel yang ditunda

Tabel di bawah **tidak dibuat di Phase 1**. Disiapkan di dokumen ini agar rancangan P1 tidak bertabrakan dengan kebutuhan berikutnya.

```mermaid
erDiagram
    meetings ||--o{ meeting_attachments : "meeting_id"
    users ||--o{ meeting_attachments : "uploaded_by"
    meetings ||--o{ scanner_sessions : "meeting_id"
    users ||--o{ scanner_sessions : "user_id"

    meeting_attachments {
        bigint id PK
        char26 uid UK "P2"
        bigint meeting_id FK
        varchar30 disk
        varchar255 path
        varchar200 original_name
        varchar100 mime_type
        bigint size "byte, maks 3 MB"
        bigint uploaded_by FK
        timestamp created_at
        timestamp updated_at
    }

    scanner_sessions {
        bigint id PK
        char26 uid UK "P2"
        bigint meeting_id FK
        bigint user_id FK
        varchar255 token_hash
        varchar30 status "pending, claimed, sync_only, revoked"
        datetime claimed_at "null"
        datetime expires_at
        datetime revoked_at "null"
        timestamp created_at
        timestamp updated_at
    }
```

**[P3-A / PRD-v3] Fitur "mewakili" terstruktur:** menambah kolom nullable `represented_participant_id` (`bigint unsigned`, FK ke `meeting_participants.id`, `nullOnDelete`) pada tabel `attendances` di atas skema P1–P2 (lihat [PRD-v3.md](PRD-v3.md#L97-L115)). Kolom `represented_by` dari P1 tetap berupa teks bebas dan tidak berubah artinya.

**[P2] Perluasan `groups` (Kalender & Preview Publik):** menambah kolom `is_calendar_public` (`boolean`, default `true`) dan `calendar_preview_password` (`varchar(255)`, nullable, hash password) pada tabel `groups`.

**[P2] Perluasan `audit_logs`:** tidak perlu kolom baru. Konflik offline dan sesi scanner cukup memakai nilai `action` baru dan isi `meta`.

---

## 3. Nilai enum

Di MySQL semua berupa `varchar(30)`. Di aplikasi di-cast ke PHP Backed Enum.

| Enum | Kolom | Nilai |
|---|---|---|
| `GroupLevel` | `groups.level`, `positions.level`, `meeting_participants.level` | `daerah`, `desa`, `kelompok` |
| `UserRole` | `users.role` | `admin`, `scanner`, `superadmin` *(P2-2.0; `viewer` dan `notulis` tetap ditunda per `PRD-v3`)* |
| `MeetingStatus` | `meetings.status` | `draft`, `published`, `closed` |
| `AttendanceStatus` | `attendances.status` | `hadir`, `izin` |
| `AttendanceSource` | `attendances.source` | `qr`, `manual` |
| `AuditAction` | `audit_logs.action` | lihat bagian 4 |

`tidak_hadir` **bukan** nilai enum yang disimpan. Nilainya dihitung (lihat bagian 6).

---

## 4. Nilai `audit_logs.action`

| Action | Kapan dicatat | Isi `meta` |
|---|---|---|
| `meeting.published` | Pertemuan dipublikasikan | jumlah peserta di snapshot, jumlah nonaktif yang dikecualikan |
| `meeting.closed` | Pertemuan ditutup | jumlah H, I, TH |
| `attendance.created` | Presensi baru | status, source, `client_uuid` |
| `attendance.changed` | Status berubah | status lama, status baru, source, `client_uuid` |
| `attendance.unchanged` | Scan ulang tanpa perubahan | status, source, `client_uuid` |
| `attendance.rejected` | QR ditolak | `member_code`, alasan (`unknown_code` atau `not_in_meeting`) |
| `attendance.corrected` | Koreksi admin setelah `closed` | status lama, status baru. Kolom `reason` wajib terisi |

Catatan: `attendance.unchanged` dan `attendance.rejected` dibatasi oleh jeda 3 detik di sisi klien agar log tidak penuh oleh scan berulang yang tidak disengaja.

---

## 5. Index dan constraint

| Tabel | Constraint / index | Tujuan |
|---|---|---|
| `groups` | index `parent_id`, `level` | Menelusuri turunan grup, filter level. |
| `positions` | index `level` | Filter dapukan per level. |
| `participants` | **unique** `member_code` | Identitas QR. |
| `participants` | index `group_id`, `position_id`, `name` | Filter dan pencarian. |
| `users` | **unique** `email`; index `group_id` | Login dan `GroupScope`. |
| `meeting_type_participant` | **unique** `(meeting_type_id, participant_id)` | Satu peserta tidak ganda di satu Jenis Musy. |
| `meeting_type_participant` | index `participant_id` | Melihat Jenis Musy milik peserta. |
| `meetings` | **unique** `uid`; index `group_id`, `status`, `starts_at` | URL dan daftar pertemuan. |
| `meeting_agendas` | index `(meeting_id, sort_order)` | Urutan agenda. |
| `meeting_participants` | **unique** `(meeting_id, participant_id)` | Satu peserta satu kali per pertemuan. |
| `meeting_participants` | index `(meeting_id, member_code)` | Pencocokan hasil scan QR. |
| `meeting_participants` | index `(meeting_id, name)` | Pencarian manual. |
| `meeting_participants` | index `(meeting_id, group_id, position_name)` | Filter Grup + Dapukan di layar presensi. |
| `attendances` | **unique** `meeting_participant_id` | Satu baris presensi per peserta per pertemuan. |
| `attendances` | **unique** `client_uuid` | Idempotensi pengiriman. |
| `attendances` | index `meeting_id` | Hitung rekap. |
| `audit_logs` | index `(meeting_id, created_at)`, `action` | Filter log per pertemuan. |

Kunci asing dan perilaku hapus:

| Relasi | Perilaku |
|---|---|
| `groups.parent_id` | `restrict` (grup tidak dihapus, dinonaktifkan) |
| `participants.group_id`, `participants.position_id` | `restrict` |
| `meeting_type_participant.*` | `cascade` dari `meeting_types`, `restrict` dari `participants` (peserta di-soft-delete) |
| `meetings.meeting_type_id` | `set null` |
| `meeting_agendas.meeting_id` | `cascade` |
| `meeting_participants.meeting_id` | `cascade` (praktis hanya terjadi pada force delete `draft`, yang belum punya snapshot) |
| `meeting_participants.participant_id` | `restrict` |
| `attendances.meeting_id`, `attendances.meeting_participant_id` | `cascade` dari pertemuan, `restrict` dari snapshot |
| `audit_logs.meeting_id` | `set null` (log tidak ikut hilang) |

---

## 6. Aturan data dan kueri penting

### 6.1 Snapshot saat publish

Dikerjakan `MeetingService::publish()` dalam satu transaksi:

```sql
INSERT INTO meeting_participants
    (meeting_id, participant_id, group_id, level, member_code, name,
     position_name, group_name, created_at, updated_at)
SELECT :meeting_id, p.id, p.group_id, pos.level, p.member_code, p.name,
       pos.name, g.name, NOW(), NOW()
FROM meeting_type_participant mtp
JOIN participants p   ON p.id  = mtp.participant_id
JOIN positions pos    ON pos.id = p.position_id
JOIN `groups` g       ON g.id  = p.group_id
WHERE mtp.meeting_type_id = :meeting_type_id
  AND p.is_active = 1
  AND p.deleted_at IS NULL;
```

Peserta nonaktif atau terhapus tidak ikut. Jumlahnya dihitung dengan kueri serupa (kebalikan kondisi) dan disimpan di `meta` log `meeting.published`.

### 6.2 Menghitung status kehadiran

Status tampilan per peserta di satu pertemuan:

```sql
SELECT mp.id, mp.name, mp.position_name, mp.group_name,
       a.status,
       CASE
         WHEN a.status IS NOT NULL THEN a.status
         WHEN m.status = 'closed'  THEN 'tidak_hadir'
         ELSE 'belum_tercatat'
       END AS display_status
FROM meeting_participants mp
JOIN meetings m          ON m.id = mp.meeting_id
LEFT JOIN attendances a  ON a.meeting_participant_id = mp.id
WHERE mp.meeting_id = :meeting_id;
```

`belum_tercatat` hanya label tampilan selama pertemuan berjalan. Saat `closed`, nilai itu menjadi `tidak_hadir` (TH). Tidak ada baris `attendances` yang dibuat untuk TH.

### 6.3 Mencatat presensi

Urutan di `AttendanceService` (detail di PRD bagian 5.5):

1. Cari `meeting_participants` dengan `(meeting_id, member_code)` atau `id`. Tidak ketemu: tolak dan catat `attendance.rejected`.
2. Jika `client_uuid` sudah ada di `attendances` dan menunjuk baris yang sama: kembalikan hasil sebelumnya.
3. Jika belum ada baris: `INSERT`. Jika sudah ada: `UPDATE` status, `source`, `represented_by`, `recorded_by`, `client_uuid`, `scanned_at`.
4. Tulis `audit_logs` (`created`, `changed`, atau `unchanged`).

Urutan "perubahan terakhir" ditentukan oleh waktu server (`updated_at`), bukan `scanned_at`.

### 6.4 Rekap sederhana

```sql
SELECT
  COUNT(*)                                        AS total,
  SUM(a.status = 'hadir')                         AS hadir,
  SUM(a.status = 'izin')                          AS izin,
  SUM(a.id IS NULL)                               AS belum_atau_tidak_hadir
FROM meeting_participants mp
LEFT JOIN attendances a ON a.meeting_participant_id = mp.id
WHERE mp.meeting_id = :meeting_id;
```

### 6.5 Aturan integritas yang dijaga aplikasi

Hal berikut tidak bisa dijamin oleh constraint database, jadi dijaga di service class dan diuji:

| Aturan | Dijaga di |
|---|---|
| `attendances.meeting_id` harus sama dengan `meeting_id` milik `meeting_participants` yang dirujuk | `AttendanceService` |
| Presensi dari `scanner` hanya diterima jika pertemuan `published` | `AttendanceService` |
| Koreksi pasca-`closed` hanya oleh `admin` dan wajib punya `reason` | `AttendanceService` + policy |
| Pertemuan hanya boleh dipublikasikan jika punya minimal satu peserta di snapshot | `MeetingService` |
| Hanya pertemuan `draft` yang boleh dihapus | policy |
| `member_code` tidak boleh berubah setelah dibuat | model (`$guarded`/observer) |
| `participants.position_id` sebaiknya bertingkat sama dengan level grup peserta | validasi form (peringatan, bukan penghalang keras) |
| Pengguna hanya melihat data di grupnya dan turunannya | `GroupScope` |

---

## 7. Urutan migration

Urutan ini mengikuti ketergantungan kunci asing.

1. `groups`
2. `positions`
3. `users` (tambah `group_id`, `role`, `is_active` pada tabel `users` bawaan Laravel)
4. `participants`
5. `meeting_types`
6. `meeting_type_participant`
7. `meetings`
8. `meeting_agendas`
9. `meeting_participants`
10. `attendances`
11. `audit_logs`

Tabel P2 (`meeting_attachments`, `scanner_sessions`) ditambah lewat migration baru saat P2 dikerjakan.

---

## 8. Catatan implementasi

- **ULID:** gunakan trait `HasUlids` hanya untuk kolom `uid` (bukan primary key), atau isi manual lewat `Str::ulid()` pada event `creating`. Primary key tetap `bigint` auto increment agar join dan index ringan.
- **`member_code`:** `substr((string) Str::ulid(), -8)`. Jika insert gagal karena unique, ulangi pembuatan kode.
- **Bulk insert:** snapshot dan pengisian Jenis Musy memakai `insert`/`upsert` dalam `DB::transaction()`, bukan loop `create()`. Dengan `QUEUE_CONNECTION=sync`, operasi ini berjalan di request yang sama, jadi untuk 500 baris tetap ringan.
- **Collation:** pakai `utf8mb4_unicode_ci` agar pencarian nama tidak sensitif huruf besar-kecil.
- **Zona waktu:** simpan `datetime` dalam satu zona yang konsisten (misal UTC di database, `Asia/Jakarta` di konfigurasi tampilan).
- **Seeder:** file `.json` untuk grup, dapukan, dan peserta berada di luar repository atau di folder yang di-`.gitignore`. Urutan seeder mengikuti urutan migration.

---

## 9. Yang belum diputuskan

Dari PRD bagian 9.6, berpengaruh ke skema:

1. **Menambah peserta ke snapshot setelah publish.** Jika diizinkan (usul: hanya `admin`, dengan konfirmasi dan log), skema P1 tidak perlu berubah. Cukup `INSERT` baris baru ke `meeting_participants` dan log `meeting.participant_added`. Perlu diputuskan sebelum tahap 5 pengerjaan.
2. **Retensi data dan log.** Tidak memengaruhi skema P1. Jika nanti ada arsip, kemungkinan menambah kolom `archived_at` pada `meetings`.