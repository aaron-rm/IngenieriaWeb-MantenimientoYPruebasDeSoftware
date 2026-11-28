<?php
declare(strict_types=1);

namespace MiPedido\Controllers;

use MiPedido\Core\Auth;
use MiPedido\Core\View;

final class AuthController
{
    public static function login(): void
    {
        Auth::requireGuest();

        $error = null;

        if (is_post()) {
            verify_csrf();

            $email = trim((string) input('email'));
            $password = (string) input('password');
            $recordar = input('recordarme') !== null;

            if ($email === '' || $password === '') {
                $error = 'Completa el correo y la contraseña.';
                $_SESSION['old'] = ['email' => $email];
            } elseif (Auth::attempt($email, $password, $recordar)) {
                flash('success', 'Bienvenido de nuevo.');
                redirect_to(Auth::roleHome());
            } else {
                $error = 'Correo o contraseña incorrectos.';
                $_SESSION['old'] = ['email' => $email];
            }
        }

        View::render('login', [
            'title' => 'Iniciar sesión',
            'styles' => ['login.css'],
            'publicPage' => true,
            'error' => $error,
        ]);
    }

    public static function logout(): void
    {
        Auth::requireLogin();
        Auth::logout();
        redirect_to('login.php?cerrado=1');
    }
}
