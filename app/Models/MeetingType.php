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

#[ScopedBy([GroupScope::class])]
class MeetingType extends Model
{
    use HasFactory, HasUid;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'group_id',
        'name',
        'default_title',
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

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    public function participants(): BelongsToMany
    {
        return $this->belongsToMany(Participant::class, 'meeting_type_participant');
    }

    public function meetings(): HasMany
    {
        return $this->hasMany(Meeting::class);
    }
}
