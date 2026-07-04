<?php

namespace App\Filament\Pages\Auth;

use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Pages\Auth\Login as BaseLogin;
use Illuminate\Validation\ValidationException;

class Login extends BaseLogin
{
    // Usa la vista personalizada
    protected static string $view = 'filament.pages.auth.login';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                // Campo: nombre de usuario O email
                TextInput::make('login')
                    ->label('Usuario o correo')
                    ->placeholder('Tu nombre de usuario o email')
                    ->required()
                    ->autocomplete('username')
                    ->autofocus()
                    ->extraInputAttributes(['tabindex' => 1]),

                TextInput::make('password')
                    ->label('Contraseña')
                    ->placeholder('Tu contraseña')
                    ->password()
                    ->revealable()
                    ->required()
                    ->autocomplete('current-password')
                    ->extraInputAttributes(['tabindex' => 2, 'id' => 'password-input']),

                Checkbox::make('remember')
                    ->label('Recordarme')
                    ->extraInputAttributes(['tabindex' => 3]),
            ])
            ->statePath('data');
    }

    /**
     * Sobreescribe la autenticación para aceptar name o email.
     */
    protected function getCredentialsFromFormData(array $data): array
    {
        $login = $data['login'];

        // Detectar si es email o nombre de usuario
        $field = filter_var($login, FILTER_VALIDATE_EMAIL) ? 'email' : 'name';

        return [
            $field     => $login,
            'password' => $data['password'],
        ];
    }

    protected function throwFailureValidationException(): never
    {
        throw ValidationException::withMessages([
            'data.login' => __('Usuario o contraseña incorrectos. Verifica tus datos e intenta de nuevo.'),
        ]);
    }
}