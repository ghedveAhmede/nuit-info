<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Session;
use App\Core\View;

class AuthController extends Controller
{
    public function showLogin(): void
    {
        if (Auth::check()) {
            redirect('/');
        }
        $formState = Session::pullFormState();
        echo View::render('auth/login', [
            'pageTitle' => 'Connexion',
            'email'   => $formState['old']['email'] ?? '',
            'error'   => $formState['errors']['login'] ?? null,
        ], 'layouts/plain');
    }

    public function login(): void
    {
        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        if ($email === '' || $password === '' || !Auth::attempt($email, $password)) {
            // Same message in every case: do not reveal whether the account exists.
            Session::keepFormState(['email' => $email], ['login' => 'E-mail ou mot de passe incorrect.']);
            redirect('/login');
        }

        redirect('/');
    }

    public function logout(): void
    {
        Auth::logout();
        redirect('/login');
    }
}
