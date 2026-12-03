<?php

namespace App\Standards\LtiAdvantage;

use App\Config;

class LtiService
{
    private static string $keyFile = __DIR__ . '/../../../storage/lti_keys.json';

    public static function getKeys(): array
    {
        // 1. Env override option
        $envKey = getenv('LTI_PRIVATE_KEY') ?: Config::get('LTI_PRIVATE_KEY');
        if (!empty($envKey)) {
            $res = openssl_pkey_get_private($envKey);
            if ($res !== false) {
                $pubDetails = openssl_pkey_get_details($res);
                return [
                    'kid' => 'moodle-lti-key-env',
                    'private_key' => $envKey,
                    'public_key' => $pubDetails['key'],
                    'n' => rtrim(strtr(base64_encode($pubDetails['rsa']['n']), '+/', '-_'), '='),
                    'e' => rtrim(strtr(base64_encode($pubDetails['rsa']['e']), '+/', '-_'), '='),
                ];
            }
        }

        $dir = dirname(self::$keyFile);
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }

        if (file_exists(self::$keyFile)) {
            $data = json_decode(file_get_contents(self::$keyFile), true);
            if (!empty($data['private_key']) && !empty($data['public_key'])) {
                return $data;
            }
        }

        // Generate new 2048-bit RSA key pair
        $config = [
            "digest_alg" => "sha256",
            "private_key_bits" => 2048,
            "private_key_type" => OPENSSL_KEYTYPE_RSA,
        ];
        $res = openssl_pkey_new($config);
        openssl_pkey_export($res, $privateKey);
        $pubDetails = openssl_pkey_get_details($res);
        $publicKey = $pubDetails['key'];

        $keyData = [
            'kid' => 'moodle-lti-key-' . substr(md5($publicKey), 0, 8),
            'private_key' => $privateKey,
            'public_key' => $publicKey,
            'n' => rtrim(strtr(base64_encode($pubDetails['rsa']['n']), '+/', '-_'), '='),
            'e' => rtrim(strtr(base64_encode($pubDetails['rsa']['e']), '+/', '-_'), '='),
        ];

        file_put_contents(self::$keyFile, json_encode($keyData, JSON_PRETTY_PRINT));
        @chmod(self::$keyFile, 0600); // Enforce strict 0600 file permissions (I5)

        return $keyData;
    }

    public static function getJwks(): array
    {
        $keys = self::getKeys();
        return [
            'keys' => [
                [
                    'kty' => 'RSA',
                    'alg' => 'RS256',
                    'use' => 'sig',
                    'kid' => $keys['kid'],
                    'n' => $keys['n'],
                    'e' => $keys['e'],
                ]
            ]
        ];
    }

    public static function signJwt(array $payload): string
    {
        $keys = self::getKeys();
        $header = [
            'typ' => 'JWT',
            'alg' => 'RS256',
            'kid' => $keys['kid'],
        ];

        $segments = [
            self::base64UrlEncode(json_encode($header)),
            self::base64UrlEncode(json_encode($payload)),
        ];

        $signingInput = implode('.', $segments);
        $signature = '';
        openssl_sign($signingInput, $signature, $keys['private_key'], OPENSSL_ALGO_SHA256);
        $segments[] = self::base64UrlEncode($signature);

        return implode('.', $segments);
    }

    public static function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    public static function base64UrlDecode(string $data): string
    {
        $remainder = strlen($data) % 4;
        if ($remainder) {
            $data .= str_repeat('=', 4 - $remainder);
        }
        return base64_decode(strtr($data, '-_', '+/'));
    }
}
