<?php

namespace App\Services\Ai;

use App\Models\Task;
use Carbon\Carbon;
use Illuminate\Support\Str;
use Throwable;

class AiOrchestratorService
{
    public function __construct(
        private readonly LlmClientInterface $llmClient,
        private readonly RuleBasedFallbackService $fallbackService,
        private readonly AiLogService $logService,
    ) {}

    /**
     * Menghasilkan saran tag & prioritas untuk pratinjau form tugas.
     * Menjalankan validasi response AI, pemicuan fallback otomatis, dan logging (FR-05 s.d. FR-08).
     *
     * @return array{ai: bool, g: array<int, string>, p: string, ct: bool, cp: bool, r: string}
     */
    public function suggestForTask(
        int $userId,
        string $title,
        string $courseName,
        Carbon $deadline,
        ?string $description = null,
        bool $simulateFailure = false
    ): array {
        if ($simulateFailure) {
            $fallback = $this->fallbackService->suggestTaskAttributes($courseName, $deadline);
            $this->logService->record($userId, 'tagging', 'gagal', null, true, 'SIMULATED_FAIL');
            $this->logService->record($userId, 'priority', 'gagal', null, true, 'SIMULATED_FAIL');

            return [
                'ai' => false,
                'g' => $fallback['tags'],
                'p' => $fallback['priority'],
                'ct' => true,
                'cp' => true,
                'r' => $fallback['reason'],
            ];
        }

        // Jika API key LLM dikonfigurasi, panggil layanan LLM eksternal
        if (filled(config('services.llm.api_url')) && filled(config('services.llm.api_key'))) {
            try {
                $result = $this->llmClient->suggestTaskAttributes([
                    'title' => $title,
                    'course_name' => $courseName,
                    'deadline' => $deadline->copy()->timezone('Asia/Jakarta')->toIso8601String(),
                    'description' => $description,
                ]);

                $validTags = $this->sanitizeTags($result['tags'] ?? []);
                $priority = (string) ($result['priority'] ?? '');
                $reason = mb_substr(trim((string) ($result['reason'] ?? '')), 0, 200);

                if (empty($validTags) || ! in_array($priority, Task::PRIORITIES, true) || $reason === '') {
                    throw new \RuntimeException('BAD_JSON');
                }

                $latency = $result['latency_ms'] ?? null;
                $this->logService->record($userId, 'tagging', 'sukses', $latency, false);
                $this->logService->record($userId, 'priority', 'sukses', $latency, false);

                return [
                    'ai' => true,
                    'g' => $validTags,
                    'p' => $priority,
                    'ct' => true,
                    'cp' => true,
                    'r' => $reason,
                ];
            } catch (Throwable $e) {
                $code = $e->getMessage() ?: 'LLM_ERROR';
                $status = match (true) {
                    str_contains($code, 'TIMEOUT') => 'timeout',
                    $code === 'BAD_JSON' => 'tidak_valid',
                    default => 'gagal',
                };

                $fallback = $this->fallbackService->suggestTaskAttributes($courseName, $deadline);
                $this->logService->record($userId, 'tagging', $status, null, true, $code);
                $this->logService->record($userId, 'priority', $status, null, true, $code);

                return [
                    'ai' => false,
                    'g' => $fallback['tags'],
                    'p' => $fallback['priority'],
                    'ct' => true,
                    'cp' => true,
                    'r' => $fallback['reason'],
                ];
            }
        }

        // Jika kredensial LLM belum diisi di .env, gunakan Fallback rule-based + catat log
        $fallback = $this->fallbackService->suggestTaskAttributes($courseName, $deadline);
        $this->logService->record($userId, 'tagging', 'gagal', null, true, 'LLM_NOT_CONFIGURED');
        $this->logService->record($userId, 'priority', 'gagal', null, true, 'LLM_NOT_CONFIGURED');

        return [
            'ai' => false,
            'g' => $fallback['tags'],
            'p' => $fallback['priority'],
            'ct' => true,
            'cp' => true,
            'r' => $fallback['reason'],
        ];
    }

    /**
     * @param  array<int, mixed>  $tags
     * @return array<int, string>
     */
    private function sanitizeTags(array $tags): array
    {
        return collect($tags)
            ->map(fn ($tag) => mb_substr(trim(Str::lower((string) $tag)), 0, 30))
            ->filter(fn (string $tag) => $tag !== '')
            ->unique()
            ->take(5)
            ->values()
            ->all();
    }
}
