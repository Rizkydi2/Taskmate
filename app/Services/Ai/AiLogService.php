<?php

namespace App\Services\Ai;

use App\Models\AiLog;

class AiLogService
{
    /**
     * Mencatat 1 baris log metadata pemanggilan AI tanpa menyimpan password,
     * API key, judul, maupun deskripsi tugas (FR-08 AC1, NFR-04).
     */
    public function record(
        int $userId,
        string $feature,
        string $status,
        ?int $latencyMs,
        bool $usedFallback,
        ?string $errorCode = null
    ): AiLog {
        return AiLog::create([
            'user_id' => $userId,
            'feature' => $feature,
            'status' => $status,
            'latency_ms' => $latencyMs,
            'used_fallback' => $usedFallback,
            'error_code' => $errorCode ? mb_substr($errorCode, 0, 50) : null,
            'created_at' => now('Asia/Jakarta'),
        ]);
    }
}
