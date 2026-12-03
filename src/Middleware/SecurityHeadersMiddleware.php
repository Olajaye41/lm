<?php

namespace App\Middleware;

class SecurityHeadersMiddleware
{
    private static ?string $nonce = null;

    public static function getNonce(): string
    {
        if (self::$nonce === null) {
            self::$nonce = base64_encode(random_bytes(16));
        }
        return self::$nonce;
    }

    public static function apply(): void
    {
        // Prevent MIME type sniffing
        header("X-Content-Type-Options: nosniff");

        // Restrict referrer information
        header("Referrer-Policy: strict-origin-when-cross-origin");

        // Legacy XSS filter protection
        header("X-XSS-Protection: 1; mode=block");

        // Frame options: Allow same origin so SCORM, H5P, and LTI runners can embed in frames
        header("X-Frame-Options: SAMEORIGIN");

        $nonce = self::getNonce();

        // Content Security Policy hardened: script-src uses cryptographic nonce, removes unsafe-inline and unsafe-eval
        header('Content-Security-Policy: ' . self::contentSecurityPolicy($nonce));

        // HSTS (HTTP Strict Transport Security) when over HTTPS
        if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
            header("Strict-Transport-Security: max-age=31536000; includeSubDomains; preload");
        }
    }

    public static function contentSecurityPolicy(string $nonce): string
    {
        return "default-src 'self' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com https://commondatastorage.googleapis.com; "
            . "script-src 'self' 'nonce-{$nonce}' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com; "
            . "style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com; "
            . "frame-src 'self' https://www.youtube.com https://www.youtube-nocookie.com https://commondatastorage.googleapis.com; "
            . "frame-ancestors 'self'; img-src 'self' data: https:;";
    }
}
