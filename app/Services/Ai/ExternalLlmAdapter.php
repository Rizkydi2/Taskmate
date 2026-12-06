<?php

namespace App\Services\Ai;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class ExternalLlmAdapter implements LlmClientInterface
{
    public function suggestTaskAttributes(array $payload): array
    {
        $apiUrl = (string) config('services.llm.api_url');
        $apiKey = (string) config('services.llm.api_key');
        $model = (string) config('services.llm.model', 'gpt-4o-mini');
        $timeout = max(1, (int) config('services.llm.timeout', 10));

        if ($apiUrl === '' || $apiKey === '') {
            throw new RuntimeException('LLM_NOT_CONFIGURED');
        }

        // Payload minimal sesuai FR-05 AC3: 0 nama pengguna, email, ID akun, atau password
        $minimalPayload = array_filter([
            'title' => $payload['title'],
            'course_name' => $payload['course_name'],
            'deadline' => $payload['deadline'],
            'description' => $payload['description'] ?? null,
        ], fn ($v) => $v !== null && $v !== '');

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
                            'content' => 'Kembalikan JSON valid dengan field: tags (array 1-5 string maks 30 karakter), priority ("High"|"Medium"|"Low"), reason (string bahasa Indonesia maks 200 karakter).',
                        ],
                        [
                            'role' => 'user',
                            'content' => json_encode($minimalPayload, JSON_UNESCAPED_UNICODE),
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

        return [
            'tags' => is_array($decoded['tags'] ?? null) ? $decoded['tags'] : [],
            'priority' => (string) ($decoded['priority'] ?? ''),
            'reason' => (string) ($decoded['reason'] ?? ''),
            'latency_ms' => $latencyMs,
        ];
    }
}
