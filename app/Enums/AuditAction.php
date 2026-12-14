<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum AuditAction: string implements HasColor, HasLabel
{
    case MeetingPublished = 'meeting.published';
    case MeetingClosed = 'meeting.closed';
    case MeetingParticipantAdded = 'meeting.participant_added';
    case AttendanceCreated = 'attendance.created';
    case AttendanceChanged = 'attendance.changed';
    case AttendanceUnchanged = 'attendance.unchanged';
    case AttendanceRejected = 'attendance.rejected';
    case AttendanceCorrected = 'attendance.corrected';
    case AttendanceConflict = 'attendance.conflict';
    case AttachmentUploaded = 'attachment.uploaded';
    case AttachmentDeleted = 'attachment.deleted';
    case ScannerSessionClaimed = 'scanner_session.claimed';
    case ScannerSessionRevoked = 'scanner_session.revoked';
    case ScannerSessionSynced = 'scanner_session.synced';

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::MeetingPublished, self::AttendanceCreated => 'success',
            self::MeetingParticipantAdded, self::AttachmentUploaded, self::ScannerSessionClaimed, self::ScannerSessionSynced => 'info',
            self::AttendanceChanged, self::AttendanceCorrected, self::MeetingClosed, self::AttendanceConflict => 'warning',
            self::AttendanceRejected, self::AttachmentDeleted, self::ScannerSessionRevoked => 'danger',
            self::AttendanceUnchanged => 'gray',
        };
    }

    public function getLabel(): string
    {
        return $this->label();
    }

    public function label(): string
    {
        return match ($this) {
            self::MeetingPublished => 'Pertemuan dipublikasikan',
            self::MeetingClosed => 'Pertemuan ditutup',
            self::MeetingParticipantAdded => 'Peserta ditambahkan ke pertemuan',
            self::AttendanceCreated => 'Presensi dicatat',
            self::AttendanceChanged => 'Status presensi diubah',
            self::AttendanceUnchanged => 'Presensi dicatat ulang',
            self::AttendanceRejected => 'QR ditolak',
            self::AttendanceCorrected => 'Koreksi pasca-tutup',
            self::AttendanceConflict => 'Konflik presensi',
            self::AttachmentUploaded => 'Lampiran diunggah',
            self::AttachmentDeleted => 'Lampiran dihapus',
            self::ScannerSessionClaimed => 'Sesi scanner diklaim',
            self::ScannerSessionRevoked => 'Sesi scanner dicabut',
            self::ScannerSessionSynced => 'Sinkron akhir sesi scanner',
        };
    }
}
