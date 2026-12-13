<?php

namespace App\Models;

use App\Enums\GroupLevel;
use App\Models\Concerns\HasUid;
use App\Models\Scopes\GroupScope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[ScopedBy([GroupScope::class])]
class Position extends Model
{
    use HasFactory, HasUid;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'group_id',
        'name',
        'level',
        'sort_order',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'level' => GroupLevel::class,
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Position $position): void {
            if (empty($position->sort_order) || $position->sort_order < 1) {
                $maxOrder = static::withoutGlobalScopes()
                    ->where('group_id', $position->group_id)
                    ->where('level', $position->level)
                    ->max('sort_order');

                $position->sort_order = ((int) $maxOrder) + 1;
            }
        });
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    public function participants(): HasMany
    {
        return $this->hasMany(Participant::class);
    }
}
