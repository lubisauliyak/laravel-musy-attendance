<?php

namespace App\Models;

use App\Enums\GroupLevel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class MeetingParticipant extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'meeting_id',
        'participant_id',
        'group_id',
        'level',
        'member_code',
        'name',
        'position_name',
        'group_name',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'level' => GroupLevel::class,
        ];
    }

    public function meeting(): BelongsTo
    {
        return $this->belongsTo(Meeting::class);
    }

    public function participant(): BelongsTo
    {
        return $this->belongsTo(Participant::class);
    }

    public function attendance(): HasOne
    {
        return $this->hasOne(Attendance::class);
    }
}
