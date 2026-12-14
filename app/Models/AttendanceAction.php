<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'client_uuid',
    'meeting_id',
    'result',
    'processed_at',
])]
class AttendanceAction extends Model
{
    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'processed_at' => 'datetime',
        ];
    }

    public function meeting(): BelongsTo
    {
        return $this->belongsTo(Meeting::class);
    }
}
