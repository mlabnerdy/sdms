<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\View;

/**
 * AuthController - login page and logout.
 *
 *   GET/POST login.php   -> views/auth/login.php
 *   GET      logout.php  -> ends the session
 */
final class AuthController
{
    public function login(): void
    {
        // Already signed in? Go straight to the dashboard.
        if (Auth::check()) {
            redirect('index.php');
        }

        $error = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Trim the username only; passwords must be kept exactly as typed.
            $username = trim((string) ($_POST['username'] ?? ''));
            $password = (string) ($_POST['password'] ?? '');

            if ($username === '' || $password === '' || mb_strlen($username) > 80 || strlen($password) > 1024) {
                $error = 'Invalid username or password.';
            } else {
                $error = Auth::attempt($username, $password) ?? '';

                if ($error === '') {
                    redirect('index.php');
                }
            }
        }

        View::render('auth/login', [
            'error'   => $error,
            'timeout' => isset($_GET['timeout']),
        ]);
    }

    public function logout(): void
    {
        Auth::logout();
        redirect('login.php');
    }
}
