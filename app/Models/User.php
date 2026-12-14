<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Models\Concerns\HasUid;
use App\Models\Scopes\GroupScope;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[ScopedBy([GroupScope::class])]
#[Fillable(['group_id', 'name', 'email', 'password', 'role', 'is_active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasUid, Notifiable;

    /**
     * @var list<int>|null
     */
    protected ?array $cachedAccessibleGroupIds = null;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_active' => 'boolean',
        ];
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->is_active && ($this->isAdmin() || $this->isSuperadmin());
    }

    public function isSuperadmin(): bool
    {
        return $this->role === UserRole::Superadmin;
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function isScanner(): bool
    {
        return $this->role === UserRole::Scanner;
    }

    /**
     * @return list<int>
     */
    public function accessibleGroupIds(): array
    {
        if ($this->group_id === null) {
            return [];
        }

        if ($this->cachedAccessibleGroupIds === null) {
            $this->cachedAccessibleGroupIds = Group::descendantIdsFor((int) $this->group_id);
        }

        return $this->cachedAccessibleGroupIds;
    }
}
