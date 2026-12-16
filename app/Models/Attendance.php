<?php

namespace App\Models;

use App\Enums\AttendanceSource;
use App\Enums\AttendanceStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attendance extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'meeting_id',
        'meeting_participant_id',
        'status',
        'source',
        'client_uuid',
        'scanned_at',
        'represented_by',
        'represented_participant_id',
        'recorded_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => AttendanceStatus::class,
            'source' => AttendanceSource::class,
            'scanned_at' => 'datetime',
        ];
    }

    public function meeting(): BelongsTo
    {
        return $this->belongsTo(Meeting::class);
    }

    public function meetingParticipant(): BelongsTo
    {
        return $this->belongsTo(MeetingParticipant::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function representedParticipant(): BelongsTo
    {
        return $this->belongsTo(MeetingParticipant::class, 'represented_participant_id');
    }

    public function delegateLabel(): ?string
    {
        $delegate = $this->representedParticipant;
        if ($delegate !== null) {
            return "{$delegate->name} ({$delegate->position_name})";
        }

        return $this->represented_by;
    }
}
