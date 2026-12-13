<?php

namespace App\Filament\Pages\Auth;

use App\Models\User;
use DanHarrin\LivewireRateLimiting\Exceptions\TooManyRequestsException;
use Filament\Actions\Action;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Facades\Filament;
use Illuminate\Validation\ValidationException;

class Login extends BaseLogin
{
    public function authenticate(): ?LoginResponse
    {
        try {
            $this->rateLimit(5);
        } catch (TooManyRequestsException $exception) {
            $this->getRateLimitedNotification($exception)?->send();

            return null;
        }

        $data = $this->form->getState();

        if (! Filament::auth()->attempt($this->getCredentialsFromFormData($data), $data['remember'] ?? false)) {
            $this->throwFailureValidationException();
        }

        $user = Filament::auth()->user();

        if (! $user instanceof User || ! $user->is_active) {
            Filament::auth()->logout();

            throw ValidationException::withMessages([
                'data.email' => 'Akun Anda tidak aktif. Hubungi admin.',
            ]);
        }

        session()->regenerate();

        return app(LoginResponse::class);
    }

    /**
     * @return array<Action>
     */
    protected function getFormActions(): array
    {
        $actions = parent::getFormActions();

        if (! config('app.demo_mode')) {
            return $actions;
        }

        return [
            ...$actions,
            Action::make('fillDemoAdmin')
                ->label('Isi Akun Demo (Admin)')
                ->color('gray')
                ->action(function (): void {
                    $this->form->fill([
                        'email' => 'admin@daerah-contoh.test',
                        'password' => 'GantiPasswordIni!',
                        'remember' => false,
                    ]);
                }),
            Action::make('fillDemoScanner')
                ->label('Isi Akun Demo (Scanner)')
                ->color('gray')
                ->action(function (): void {
                    $this->form->fill([
                        'email' => 'scanner@daerah-contoh.test',
                        'password' => 'GantiPasswordIni!',
                        'remember' => false,
                    ]);
                }),
        ];
    }
}
