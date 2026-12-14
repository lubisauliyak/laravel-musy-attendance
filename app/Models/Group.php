<?php

namespace App\Models;

use App\Enums\GroupLevel;
use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Group extends Model
{
    use HasFactory, HasUid;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'parent_id',
        'level',
        'name',
        'is_active',
        'is_calendar_public',
        'calendar_preview_password',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'calendar_preview_password',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'level' => GroupLevel::class,
            'is_active' => 'boolean',
            'is_calendar_public' => 'boolean',
        ];
    }

    public function calendarPreviewToken(): ?string
    {
        if (! $this->calendar_preview_password) {
            return null;
        }

        return substr(
            hash_hmac('sha256', $this->uid.'|'.$this->calendar_preview_password, (string) config('app.key')),
            0,
            24
        );
    }

    public function verifyCalendarPreviewToken(?string $token): bool
    {
        $expected = $this->calendarPreviewToken();

        if ($expected === null || $token === null || $token === '') {
            return false;
        }

        return hash_equals($expected, $token);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function participants(): HasMany
    {
        return $this->hasMany(Participant::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function meetingTypes(): HasMany
    {
        return $this->hasMany(MeetingType::class);
    }

    public function meetings(): HasMany
    {
        return $this->hasMany(Meeting::class);
    }

    /**
     * Collect this group's ID and all descendant group IDs.
     *
     * @return list<int>
     */
    public function descendantIdsIncludingSelf(): array
    {
        return self::descendantIdsFor((int) $this->getKey());
    }

    /**
     * Collect a group's ID and all descendant group IDs.
     *
     * @return list<int>
     */
    public static function descendantIdsFor(int $groupId): array
    {
        $allIds = [$groupId];
        $frontier = [$groupId];

        while ($frontier !== []) {
            $childIds = self::query()
                ->whereIn('parent_id', $frontier)
                ->pluck('id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->all();

            $frontier = array_values(array_diff($childIds, $allIds));

            if ($frontier !== []) {
                array_push($allIds, ...$frontier);
            }
        }

        return $allIds;
    }
}
