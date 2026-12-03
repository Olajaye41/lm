<?php

namespace App\Integrations;

use Closure;
use JsonException;
use RuntimeException;

final class CourseRegistrationApiClient
{
    private ?Closure $transport;

    public function __construct(
        private readonly string $endpoint,
        private readonly string $token,
        ?callable $transport = null
    ) {
        if (!str_starts_with($this->endpoint, 'https://')) {
            throw new RuntimeException('The course registration API must use HTTPS.');
        }
        if (trim($this->token) === '') {
            throw new RuntimeException('COURSE_REGISTRATIONS_API_TOKEN is not configured.');
        }
        $this->transport = $transport ? Closure::fromCallable($transport) : null;
    }

    /** @return array<int, array<string, mixed>> */
    public function fetchRegistrations(string $course): array
    {
        $separator = str_contains($this->endpoint, '?') ? '&' : '?';
        $url = $this->endpoint . $separator . http_build_query(['course' => $course], '', '&', PHP_QUERY_RFC3986);
        $headers = [
            'Authorization: Bearer ' . $this->token,
            'Accept: application/json',
            'User-Agent: Mane-LMS-Registration-Sync/1.0',
        ];

        [$status, $body] = $this->transport
            ? ($this->transport)($url, $headers)
            : $this->request($url, $headers);

        if ($status < 200 || $status >= 300) {
            throw new RuntimeException("Course registration API returned HTTP {$status}.");
        }

        try {
            $payload = json_decode((string)$body, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new RuntimeException('Course registration API returned invalid JSON.', 0, $exception);
        }

        if (!is_array($payload) || !isset($payload['registrations']) || !is_array($payload['registrations'])) {
            throw new RuntimeException('Course registration API response is missing the registrations array.');
        }

        return array_values(array_filter($payload['registrations'], 'is_array'));
    }

    /** @return array{0:int,1:string} */
    private function request(string $url, array $headers): array
    {
        if (function_exists('curl_init')) {
            $handle = curl_init($url);
            curl_setopt_array($handle, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPHEADER => $headers,
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_TIMEOUT => 30,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
            ]);
            $body = curl_exec($handle);
            if ($body === false) {
                $message = curl_error($handle);
                curl_close($handle);
                throw new RuntimeException('Course registration API request failed: ' . $message);
            }
            $status = (int)curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
            curl_close($handle);
            return [$status, (string)$body];
        }

        $context = stream_context_create(['http' => [
            'method' => 'GET',
            'header' => implode("\r\n", $headers),
            'timeout' => 30,
            'ignore_errors' => true,
        ]]);
        $body = file_get_contents($url, false, $context);
        $responseHeaders = $http_response_header ?? [];
        $status = isset($responseHeaders[0]) && preg_match('/\s(\d{3})\s/', $responseHeaders[0], $matches)
            ? (int)$matches[1]
            : 0;
        if ($body === false && $status === 0) {
            throw new RuntimeException('Course registration API request failed.');
        }
        return [$status, (string)$body];
    }
}
