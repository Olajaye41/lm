<?php

namespace App\Controllers;

use App\Auth;
use App\Models\User;

class AuthController extends BaseController
{
    public function showLogin(): void
    {
        if (!headers_sent()) {
            header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
            header('Pragma: no-cache');
        }
        $currentUser = Auth::user();
        require __DIR__ . '/../../views/login.php';
    }

    public function login(): void
    {
        $this->verifyCsrf();
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        $user = User::findByUsername($username);

        if (!$user || !password_verify($password, $user->password_hash)) {
            if ($this->isJsonRequest()) {
                $this->jsonResponse(['error' => 'Invalid username or password'], 401);
            }
            header('Location: /login?error=invalid_credentials');
            exit;
        }

        Auth::login($user);

        if ($this->isJsonRequest()) {
            $this->jsonResponse([
                'status' => 'success',
                'user' => [
                    'id' => $user->id,
                    'fullname' => $user->fullname,
                    'is_admin' => Auth::isAdmin($user)
                ]
            ]);
        }

        $redirect = Auth::isAdmin($user) ? '/admin' : '/';
        header("Location: {$redirect}");
        exit;
    }

    public function logout(): void
    {
        Auth::logout();
        if ($this->isJsonRequest()) {
            $this->jsonResponse(['status' => 'success']);
        }
        header('Location: /login');
        exit;
    }
}
