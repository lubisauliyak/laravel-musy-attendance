<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class CreateSuperadminCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'musy:create-superadmin
                            {--name=Superadmin : Nama pengguna}
                            {--email= : Email login superadmin}
                            {--password= : Password login superadmin}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Buat atau perbarui akun Superadmin secara idempoten';

    public function handle(): int
    {
        $email = (string) ($this->option('email') ?: $this->ask('Email Superadmin'));
        $name = (string) $this->option('name');
        $password = (string) ($this->option('password') ?: $this->secret('Password Superadmin'));

        if ($email === '' || $password === '') {
            $this->error('Email dan password wajib diisi.');

            return self::FAILURE;
        }

        $user = User::withoutGlobalScopes()->updateOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => Hash::make($password),
                'role' => UserRole::Superadmin,
                'group_id' => null,
                'is_active' => true,
            ]
        );

        $this->info("Akun Superadmin [{$user->email}] siap digunakan.");

        return self::SUCCESS;
    }
}
