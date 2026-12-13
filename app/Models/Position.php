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
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'level' => GroupLevel::class,
            'is_active' => 'boolean',
        ];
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
