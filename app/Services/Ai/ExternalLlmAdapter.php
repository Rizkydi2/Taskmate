<?php

namespace App\Services\Ai;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class ExternalLlmAdapter implements LlmClientInterface
{
    public function suggestTaskAttributes(array $payload): array
    {
        // TM-12 / FR-05 AC3: Strict whitelist — 0 nama pengguna, email, phone, ID akun, atau password
        $minimalPayload = $this->whitelistTaskPayload($payload);

        $nowWib = now('Asia/Jakarta')->format('Y-m-d H:i');

        [$decoded, $latencyMs] = $this->callLlm(
            systemPrompt: "Waktu saat ini (WIB): {$nowWib}. Kembalikan JSON valid dengan field: tags (array 1-5 string maks 30 karakter), priority (\"High\"|\"Medium\"|\"Low\"; jika deadline sudah lewat atau <=2 hari pilih High, 3-7 hari Medium, >7 hari Low), reason (string bahasa Indonesia maks 200 karakter).",
            userPayload: $minimalPayload,
        );

        return [
            'tags' => is_array($decoded['tags'] ?? null) ? $decoded['tags'] : [],
            'priority' => (string) ($decoded['priority'] ?? ''),
            'reason' => (string) ($decoded['reason'] ?? ''),
            'latency_ms' => $latencyMs,
        ];
    }

    public function generateWeeklySummary(array $tasks): array
    {
        // TM-12 / FR-05 AC3: Strict whitelist untuk setiap item tugas
        $minimalTasks = array_values(array_map(
            fn (array $item) => $this->whitelistTaskPayload($item),
            $tasks
        ));

        $nowWib = now('Asia/Jakarta')->format('Y-m-d H:i');

        [$decoded, $latencyMs] = $this->callLlm(
            systemPrompt: "Waktu saat ini (WIB): {$nowWib}. Buat ringkasan tugas kuliah mingguan singkat (2-3 kalimat) dalam bahasa Indonesia berdasarkan daftar tugas 7 hari ke depan, sebutkan tugas mana yang paling mendesak terlebih dahulu. Kembalikan JSON valid dengan field: summary (string).",
            userPayload: ['tasks' => $minimalTasks],
        );

        return [
            'summary' => (string) ($decoded['summary'] ?? ''),
            'latency_ms' => $latencyMs,
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, string>
     */
    private function whitelistTaskPayload(array $payload): array
    {
        $clean = [
            'title' => (string) ($payload['title'] ?? ''),
            'course_name' => (string) ($payload['course_name'] ?? ''),
            'deadline' => (string) ($payload['deadline'] ?? ''),
        ];

        $description = isset($payload['description']) ? trim((string) $payload['description']) : '';
        if ($description !== '') {
            $clean['description'] = mb_substr($description, 0, 500);
        }

        return $clean;
    }

    /**
     * @param  array<string, mixed>  $userPayload
     * @return array{0: array<string, mixed>, 1: int}
     */
    private function callLlm(string $systemPrompt, array $userPayload): array
    {
        $apiUrl = (string) config('services.llm.api_url');
        $apiKey = (string) config('services.llm.api_key');
        $model = (string) config('services.llm.model', 'gpt-4o-mini');
        $timeout = max(1, (int) config('services.llm.timeout', 10));

        if ($apiUrl === '' || $apiKey === '') {
            throw new RuntimeException('LLM_NOT_CONFIGURED');
        }

        $start = microtime(true);

        try {
            $response = Http::withToken($apiKey)
                ->timeout($timeout)
                ->acceptJson()
                ->post($apiUrl, [
                    'model' => $model,
                    'messages' => [
                        [
                            'role' => 'system',
                            'content' => $systemPrompt,
                        ],
                        [
                            'role' => 'user',
                            'content' => json_encode($userPayload, JSON_UNESCAPED_UNICODE),
                        ],
                    ],
                    'response_format' => ['type' => 'json_object'],
                ]);
        } catch (ConnectionException $e) {
            throw new RuntimeException('ERR_TIMEOUT', 0, $e);
        }

        $latencyMs = (int) round((microtime(true) - $start) * 1000);

        if (! $response->successful()) {
            throw new RuntimeException('HTTP_'.$response->status());
        }

        $content = data_get($response->json(), 'choices.0.message.content');
        $decoded = is_string($content) ? json_decode($content, true) : $response->json();

        if (! is_array($decoded)) {
            throw new RuntimeException('BAD_JSON');
        }

        return [$decoded, $latencyMs];
    }
}
