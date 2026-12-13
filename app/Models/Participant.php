<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use App\Models\Scopes\GroupScope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use LogicException;
use RuntimeException;

#[ScopedBy([GroupScope::class])]
class Participant extends Model
{
    use HasFactory, HasUid, SoftDeletes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'group_id',
        'position_id',
        'name',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $participant): void {
            if (empty($participant->member_code)) {
                $participant->member_code = self::generateUniqueMemberCode();
            }
        });

        static::updating(function (self $participant): void {
            if ($participant->isDirty('member_code')) {
                throw new LogicException('Kode peserta (member_code) tidak dapat diubah setelah dibuat.');
            }
        });
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class);
    }

    public function meetingTypes(): BelongsToMany
    {
        return $this->belongsToMany(MeetingType::class, 'meeting_type_participant');
    }

    public function meetingParticipants(): HasMany
    {
        return $this->hasMany(MeetingParticipant::class);
    }

    public static function generateUniqueMemberCode(): string
    {
        for ($attempt = 0; $attempt < 10; $attempt++) {
            $code = substr((string) Str::ulid(), -8);

            $exists = self::withTrashed()
                ->withoutGlobalScope(GroupScope::class)
                ->where('member_code', $code)
                ->exists();

            if (! $exists) {
                return $code;
            }
        }

        throw new RuntimeException('Gagal membuat kode peserta (member_code) yang unik.');
    }
}
