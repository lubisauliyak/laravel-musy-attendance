<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'uid',
    'meeting_id',
    'uploaded_by',
    'disk',
    'path',
    'original_name',
    'mime_type',
    'size_bytes',
])]
class MeetingAttachment extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
        ];
    }

    public function meeting(): BelongsTo
    {
        return $this->belongsTo(Meeting::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
