<?php

namespace App\Services\Moodle;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class MoodleHttpClient implements MoodleClientInterface
{
    public function requestToken(string $username, string $password): string
    {
        $baseUrl = $this->requireBaseUrl();
        $service = (string) config('services.moodle.service', 'moodle_mobile_app');
        $timeout = max(3, (int) config('services.moodle.timeout', 15));

        try {
            // Moodle 5.3+ mewajibkan POST form parameters untuk /login/token.php
            $response = Http::asForm()
                ->timeout($timeout)
                ->acceptJson()
                ->post("{$baseUrl}/login/token.php", [
                    'username' => trim($username),
                    'password' => $password,
                    'service' => $service,
                ]);
        } catch (ConnectionException $e) {
            throw new MoodleApiException(
                'Server Moodle tidak dapat dijangkau. Pastikan Moodle sedang berjalan dan MOODLE_URL sudah benar.',
                'MOODLE_UNREACHABLE',
                503,
                $e
            );
        }

        if (! $response->successful()) {
            throw new MoodleApiException(
                'Gagal menghubungi endpoint login Moodle (HTTP '.$response->status().').',
                'HTTP_'.$response->status(),
                502
            );
        }

        $data = $response->json();

        if (! is_array($data)) {
            throw new MoodleApiException('Respons dari server Moodle tidak valid.', 'INVALID_JSON', 502);
        }

        if (isset($data['error']) || isset($data['errorcode'])) {
            $code = (string) ($data['errorcode'] ?? 'MOODLE_AUTH_ERROR');
            $message = match ($code) {
                'invalidlogin' => 'Username atau password Moodle tidak valid.',
                'servicenotavailable' => 'Layanan Web Service Moodle ("'.$service.'") belum aktif.',
                'enablewsdescription' => 'Fitur Web Services pada server Moodle belum diaktifkan.',
                default => (string) ($data['error'] ?? $data['message'] ?? 'Autentikasi Moodle gagal.'),
            };

            throw new MoodleApiException($message, $code, $code === 'invalidlogin' ? 401 : 400);
        }

        $token = (string) ($data['token'] ?? '');
        if ($token === '') {
            throw new MoodleApiException('Token Moodle tidak ditemukan pada respons server.', 'MISSING_TOKEN', 502);
        }

        return $token;
    }

    public function getSiteInfo(string $token): array
    {
        $data = $this->callFunction($token, 'core_webservice_get_site_info');

        if (! isset($data['userid'], $data['username'])) {
            throw new MoodleApiException(
                'Data profil pengguna dari Moodle tidak lengkap.',
                'INVALID_SITE_INFO',
                502
            );
        }

        return [
            'userid' => (int) $data['userid'],
            'username' => (string) $data['username'],
            'fullname' => (string) ($data['fullname'] ?? $data['username']),
            'firstname' => (string) ($data['firstname'] ?? ''),
            'lastname' => (string) ($data['lastname'] ?? ''),
            'sitename' => (string) ($data['sitename'] ?? 'Moodle LMS'),
        ];
    }

    public function getUserById(string $token, int $moodleUserId): ?array
    {
        try {
            $data = $this->callFunction($token, 'core_user_get_users_by_field', [
                'field' => 'id',
                'values[0]' => $moodleUserId,
            ]);

            if (is_array($data) && isset($data[0]) && is_array($data[0])) {
                return $data[0];
            }
        } catch (MoodleApiException) {
            // Tidak semua external service Moodle mengizinkan core_user_get_users_by_field; fallback aman.
        }

        return null;
    }

    public function getAssignments(string $token, array $courseIds = []): array
    {
        $params = [];
        foreach (array_values($courseIds) as $index => $courseId) {
            $params["courseids[{$index}]"] = (int) $courseId;
        }

        $data = $this->callFunction($token, 'mod_assign_get_assignments', $params);

        return [
            'courses' => is_array($data['courses'] ?? null) ? $data['courses'] : [],
            'warnings' => is_array($data['warnings'] ?? null) ? $data['warnings'] : [],
        ];
    }

    /**
     * Memanggil endpoint REST Web Service Moodle (/webservice/rest/server.php).
     *
     * @param  array<string, mixed>  $params
     * @return array<mixed>
     */
    private function callFunction(string $token, string $wsFunction, array $params = []): array
    {
        $baseUrl = $this->requireBaseUrl();
        $timeout = max(3, (int) config('services.moodle.timeout', 15));

        try {
            $response = Http::asForm()
                ->timeout($timeout)
                ->acceptJson()
                ->post("{$baseUrl}/webservice/rest/server.php", array_merge([
                    'wstoken' => $token,
                    'wsfunction' => $wsFunction,
                    'moodlewsrestformat' => 'json',
                ], $params));
        } catch (ConnectionException $e) {
            throw new MoodleApiException(
                'Server Moodle tidak dapat dijangkau saat memanggil '.$wsFunction.'.',
                'MOODLE_UNREACHABLE',
                503,
                $e
            );
        }

        if (! $response->successful()) {
            throw new MoodleApiException(
                'Permintaan ke Moodle gagal (HTTP '.$response->status().').',
                'HTTP_'.$response->status(),
                502
            );
        }

        $data = $response->json();

        if (! is_array($data)) {
            throw new MoodleApiException('Respons Web Service Moodle bukan JSON yang valid.', 'INVALID_JSON', 502);
        }

        if (isset($data['exception']) || isset($data['errorcode'])) {
            $code = (string) ($data['errorcode'] ?? 'MOODLE_WS_ERROR');
            $message = match ($code) {
                'invalidtoken' => 'Token Moodle tidak valid atau sudah kedaluwarsa.',
                'accessexception' => 'Token Moodle tidak memiliki izin untuk fungsi '.$wsFunction.'.',
                default => (string) ($data['message'] ?? 'Terjadi kesalahan pada Web Service Moodle.'),
            };

            throw new MoodleApiException($message, $code, $code === 'invalidtoken' ? 401 : 400);
        }

        return $data;
    }

    private function requireBaseUrl(): string
    {
        $baseUrl = rtrim((string) config('services.moodle.url', ''), '/');

        if ($baseUrl === '') {
            throw new MoodleApiException(
                'Konfigurasi MOODLE_URL belum diatur di file .env.',
                'MOODLE_NOT_CONFIGURED',
                500
            );
        }

        return $baseUrl;
    }
}
