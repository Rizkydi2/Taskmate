<?php

namespace App\Services\Ai;

use App\Models\Task;
use Carbon\Carbon;
use Illuminate\Support\Collection;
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
     * TM-10, TM-12, TM-13, TM-14, TM-15:
     * Menghasilkan saran tag & prioritas untuk pratinjau form tugas tanpa menyimpan ke DB.
     *
     * @param  array<int, string>  $loggedFeatures
     * @return array{ai: bool, source: string, g: array<int, string>, p: string, ct: bool, cp: bool, r: string}
     */
    public function suggestForTask(
        int $userId,
        string $title,
        string $courseName,
        Carbon $deadline,
        ?string $description = null,
        bool $simulateFailure = false,
        array $loggedFeatures = ['tagging', 'priority']
    ): array {
        if ($simulateFailure) {
            return $this->fallbackTaskResponse($userId, $courseName, $deadline, 'gagal', 'SIMULATED_FAIL', $loggedFeatures);
        }

        if ($this->isLlmConfigured()) {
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

                // Validasi ketat response AI sesuai FR-05 AC1 & FR-07 AC1 (TM-13)
                if (
                    empty($validTags)
                    || count($validTags) > 5
                    || ! in_array($priority, Task::PRIORITIES, true)
                    || $reason === ''
                ) {
                    throw new \RuntimeException('BAD_JSON');
                }

                $latency = $result['latency_ms'] ?? null;
                foreach ($loggedFeatures as $feature) {
                    $this->logService->record($userId, $feature, 'sukses', $latency, false);
                }

                return [
                    'ai' => true,
                    'source' => 'AI',
                    'g' => $validTags,
                    'p' => $priority,
                    'ct' => true,
                    'cp' => true,
                    'r' => $reason,
                ];
            } catch (Throwable $e) {
                $code = $e->getMessage() ?: 'LLM_ERROR';
                $status = $this->mapErrorStatus($code);

                return $this->fallbackTaskResponse($userId, $courseName, $deadline, $status, $code, $loggedFeatures);
            }
        }

        return $this->fallbackTaskResponse($userId, $courseName, $deadline, 'gagal', 'LLM_NOT_CONFIGURED', $loggedFeatures);
    }

    /**
     * TM-10 (khusus Auto-Tagging).
     *
     * @return array{ai: bool, source: string, tags: array<int, string>}
     */
    public function suggestTags(
        int $userId,
        string $title,
        string $courseName,
        Carbon $deadline,
        ?string $description = null,
        bool $simulateFailure = false
    ): array {
        $result = $this->suggestForTask($userId, $title, $courseName, $deadline, $description, $simulateFailure, ['tagging']);

        return [
            'ai' => $result['ai'],
            'source' => $result['source'],
            'tags' => $result['g'],
        ];
    }

    /**
     * TM-10 (khusus Rekomendasi Prioritas).
     *
     * @return array{ai: bool, source: string, priority: string, reason: string}
     */
    public function suggestPriority(
        int $userId,
        string $title,
        string $courseName,
        Carbon $deadline,
        ?string $description = null,
        bool $simulateFailure = false
    ): array {
        $result = $this->suggestForTask($userId, $title, $courseName, $deadline, $description, $simulateFailure, ['priority']);

        return [
            'ai' => $result['ai'],
            'source' => $result['source'],
            'priority' => $result['p'],
            'reason' => $result['r'],
        ];
    }

    /**
     * TM-11, TM-12, TM-13, TM-15 (FR-05 AC2-AC3, FR-07, FR-08):
     * Ringkasan tugas mingguan untuk tugas belum selesai dengan deadline 7 hari ke depan.
     * Bila kosong, tampilkan pesan tanpa memanggil AI dan tanpa mencatat log gagal.
     *
     * @param  Collection<int, Task>  $weeklyTasks
     * @return array{empty: bool, ai: bool, source: ?string, summary: string, items: array<int, array<string, string>>}
     */
    public function generateWeeklySummary(
        int $userId,
        Collection $weeklyTasks,
        bool $simulateFailure = false
    ): array {
        $ordered = $weeklyTasks->sortBy('deadline')->values();

        if ($ordered->isEmpty()) {
            return [
                'empty' => true,
                'ai' => false,
                'source' => null,
                'summary' => 'Tidak ada tugas belum selesai dengan deadline dalam 7 hari ke depan.',
                'items' => [],
            ];
        }

        $items = $ordered->map(fn (Task $task) => [
            'judul' => $task->title,
            'matkul' => $task->course_name,
            'deadline' => $task->deadline->copy()->timezone('Asia/Jakarta')->translatedFormat('d M Y H:i').' WIB',
        ])->all();

        if ($simulateFailure) {
            return $this->fallbackSummaryResponse($userId, $ordered, $items, 'gagal', 'SIMULATED_FAIL');
        }

        if ($this->isLlmConfigured()) {
            try {
                // TM-12: hanya kirim field minimal (title, course_name, deadline, description opsional)
                $minimalTasks = $ordered->map(fn (Task $task) => [
                    'title' => $task->title,
                    'course_name' => $task->course_name,
                    'deadline' => $task->deadline->copy()->timezone('Asia/Jakarta')->toIso8601String(),
                    'description' => $task->description,
                ])->all();

                $result = $this->llmClient->generateWeeklySummary($minimalTasks);
                $summary = trim((string) ($result['summary'] ?? ''));

                if ($summary === '') {
                    throw new \RuntimeException('BAD_JSON');
                }

                $this->logService->record($userId, 'summary', 'sukses', $result['latency_ms'] ?? null, false);

                return [
                    'empty' => false,
                    'ai' => true,
                    'source' => 'AI',
                    'summary' => $summary,
                    'items' => $items,
                ];
            } catch (Throwable $e) {
                $code = $e->getMessage() ?: 'LLM_ERROR';

                return $this->fallbackSummaryResponse($userId, $ordered, $items, $this->mapErrorStatus($code), $code);
            }
        }

        return $this->fallbackSummaryResponse($userId, $ordered, $items, 'gagal', 'LLM_NOT_CONFIGURED');
    }

    private function isLlmConfigured(): bool
    {
        return filled(config('services.llm.api_url')) && filled(config('services.llm.api_key'));
    }

    private function mapErrorStatus(string $code): string
    {
        return match (true) {
            str_contains($code, 'TIMEOUT') => 'timeout',
            $code === 'BAD_JSON' => 'tidak_valid',
            default => 'gagal',
        };
    }

    /**
     * @param  array<int, string>  $loggedFeatures
     * @return array{ai: bool, source: string, g: array<int, string>, p: string, ct: bool, cp: bool, r: string}
     */
    private function fallbackTaskResponse(
        int $userId,
        string $courseName,
        Carbon $deadline,
        string $logStatus,
        string $errorCode,
        array $loggedFeatures
    ): array {
        $fallback = $this->fallbackService->suggestTaskAttributes($courseName, $deadline);

        foreach ($loggedFeatures as $feature) {
            $this->logService->record($userId, $feature, $logStatus, null, true, $errorCode);
        }

        return [
            'ai' => false,
            'source' => 'Fallback',
            'g' => $fallback['tags'],
            'p' => $fallback['priority'],
            'ct' => true,
            'cp' => true,
            'r' => $fallback['reason'],
        ];
    }

    /**
     * @param  Collection<int, Task>  $ordered
     * @param  array<int, array<string, string>>  $items
     * @return array{empty: bool, ai: bool, source: string, summary: string, items: array<int, array<string, string>>}
     */
    private function fallbackSummaryResponse(
        int $userId,
        Collection $ordered,
        array $items,
        string $logStatus,
        string $errorCode
    ): array {
        $summary = $this->fallbackService->buildWeeklySummary($ordered);
        $this->logService->record($userId, 'summary', $logStatus, null, true, $errorCode);

        return [
            'empty' => false,
            'ai' => false,
            'source' => 'Fallback',
            'summary' => $summary,
            'items' => $items,
        ];
    }

    /**
     * @param  array<int, mixed>  $tags
     * @return array<int, string>
     */
    private function sanitizeTags(array $tags): array
    {
        return collect($tags)
            ->filter(fn ($tag) => is_string($tag))
            ->map(fn (string $tag) => mb_substr(trim(Str::lower($tag)), 0, 30))
            ->filter(fn (string $tag) => $tag !== '')
            ->unique()
            ->take(5)
            ->values()
            ->all();
    }
}
