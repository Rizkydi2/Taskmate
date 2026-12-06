<?php

namespace App\Services\Ai;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class RuleBasedFallbackService
{
    /**
     * Fallback deterministik <= 1 detik sesuai FR-07 AC3:
     * - Sisa waktu <= 2 hari atau terlambat => High
     * - 3 sampai 7 hari => Medium
     * - > 7 hari => Low
     * - Tag berasal dari nama mata kuliah
     *
     * @return array{tags: array<int, string>, priority: string, reason: string}
     */
    public function suggestTaskAttributes(string $courseName, Carbon $deadline): array
    {
        $now = now('Asia/Jakarta');
        $remainingDays = ($deadline->copy()->timezone('Asia/Jakarta')->getTimestamp() - $now->getTimestamp()) / 86400;

        $priority = match (true) {
            $remainingDays <= 2 => 'High',
            $remainingDays <= 7 => 'Medium',
            default => 'Low',
        };

        $slug = mb_substr(Str::slug($courseName ?: 'umum'), 0, 30);
        $tags = [$slug !== '' ? $slug : 'umum'];

        $reason = 'Dihitung dari sisa waktu: 2 hari atau kurang atau terlambat High, 3 sampai 7 hari Medium, lebih dari 7 hari Low.';

        return [
            'tags' => $tags,
            'priority' => $priority,
            'reason' => mb_substr($reason, 0, 200),
        ];
    }

    /**
     * Ringkasan fallback berupa daftar tugas terurut deadline (FR-07 AC3).
     *
     * @param  Collection<int, \App\Models\Task>  $tasks
     */
    public function buildWeeklySummary(Collection $tasks): string
    {
        if ($tasks->isEmpty()) {
            return 'Tidak ada tugas belum selesai dengan deadline dalam 7 hari ke depan.';
        }

        return $tasks
            ->sortBy('deadline')
            ->values()
            ->map(fn ($t, int $idx) => ($idx + 1).". {$t->title} ({$t->course_name}) - {$t->deadline->timezone('Asia/Jakarta')->translatedFormat('d M Y H:i')} WIB")
            ->implode("\n");
    }
}
