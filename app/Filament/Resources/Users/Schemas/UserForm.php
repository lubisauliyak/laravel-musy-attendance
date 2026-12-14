<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Enums\UserRole;
use App\Models\User;
use Closure;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Nama')
                    ->required()
                    ->maxLength(150),
                TextInput::make('email')
                    ->label('Email')
                    ->email()
                    ->required()
                    ->maxLength(190)
                    ->unique(ignoreRecord: true),
                TextInput::make('password')
                    ->label('Kata Sandi')
                    ->password()
                    ->revealable()
                    ->visibleOn('create')
                    ->required(fn (string $operation): bool => $operation === 'create')
                    ->dehydrated(fn (?string $state): bool => filled($state)),
                Select::make('group_id')
                    ->label('Grup')
                    ->relationship(
                        name: 'group',
                        titleAttribute: 'name',
                        modifyQueryUsing: function (Builder $query): Builder {
                            $user = Auth::user();
                            $ids = $user !== null && method_exists($user, 'accessibleGroupIds')
                                ? $user->accessibleGroupIds()
                                : [];

                            return $query
                                ->where('is_active', true)
                                ->when($ids !== [], fn (Builder $q): Builder => $q->whereIn('id', $ids));
                        }
                    )
                    ->searchable()
                    ->preload()
                    ->required(),
                Select::make('role')
                    ->label('Peran')
                    ->options(function (): array {
                        $roles = UserRole::cases();

                        if (! Auth::user()?->isSuperadmin()) {
                            $roles = array_filter(
                                $roles,
                                fn (UserRole $role): bool => $role !== UserRole::Superadmin
                            );
                        }

                        $options = [];
                        foreach ($roles as $role) {
                            $options[$role->value] = $role->getLabel();
                        }

                        return $options;
                    })
                    ->default(UserRole::Scanner)
                    ->required(),
                Toggle::make('is_active')
                    ->label('Aktif')
                    ->inline(false)
                    ->default(true)
                    ->rules([
                        fn (?User $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($record): void {
                            if ($record !== null && (int) $record->getKey() === (int) Auth::id() && ! (bool) $value) {
                                $fail('Anda tidak dapat menonaktifkan akun Anda sendiri.');
                            }
                        },
                    ]),
            ]);
    }
}
