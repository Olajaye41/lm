<?php

namespace App\Controllers;

use App\Auth;

abstract class BaseController
{
    protected function jsonResponse(array $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        exit;
    }

    protected function getAuthenticatedUser(): ?\App\Models\User
    {
        return Auth::user();
    }

    protected function requireAuth(): \App\Models\User
    {
        $user = Auth::user();
        if (!$user) {
            if ($this->isJsonRequest()) {
                $this->jsonResponse(['error' => 'Unauthorized: Session login required'], 401);
            }
            header('Location: /login');
            exit;
        }
        return $user;
    }

    protected function requireAdmin(): \App\Models\User
    {
        $user = $this->requireAuth();
        if (!Auth::isAdmin($user)) {
            if ($this->isJsonRequest()) {
                $this->jsonResponse(['error' => 'Forbidden: Admin access required'], 403);
            }
            header('Location: /?error=admin_required');
            exit;
        }
        return $user;
    }

    protected function verifyCsrf(): void
    {
        if (!Auth::verifyCsrfToken()) {
            if ($this->isJsonRequest()) {
                $this->jsonResponse(['error' => 'Invalid or missing CSRF token'], 403);
            }
            http_response_code(403);
            echo "<h1>403 Forbidden</h1><p>CSRF token validation failed.</p>";
            exit;
        }
    }

    protected function isJsonRequest(): bool
    {
        $contentType = $_SERVER['CONTENT_TYPE'] ?? $_SERVER['HTTP_ACCEPT'] ?? '';
        return str_contains($contentType, 'application/json') || str_starts_with($_SERVER['REQUEST_URI'] ?? '', '/api/');
    }
}
