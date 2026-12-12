<?php

namespace App\Filament\Pages\Auth;

use Filament\Actions\Action;
use Filament\Auth\Pages\Login as BaseLogin;

class Login extends BaseLogin
{
    /**
     * @return array<Action>
     */
    protected function getFormActions(): array
    {
        $actions = parent::getFormActions();

        if (!config('app.demo_mode')) {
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
