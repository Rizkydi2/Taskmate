<?php

namespace App\Services\Ai;

interface LlmClientInterface
{
    /**
     * Meminta saran tag & prioritas ke layanan LLM eksternal dengan payload minimal
     * (hanya title, course_name, deadline, dan description opsional sesuai FR-05 AC3 / TM-12).
     *
     * @param  array{title: string, course_name: string, deadline: string, description?: string|null}  $payload
     * @return array{tags: array<int, string>, priority: string, reason: string, latency_ms: int}
     */
    public function suggestTaskAttributes(array $payload): array;

    /**
     * Meminta ringkasan tugas mingguan (7 hari ke depan) dengan payload minimal
     * (hanya daftar title, course_name, deadline, description opsional sesuai FR-05 AC2-AC3 / TM-11, TM-12).
     *
     * @param  array<int, array{title: string, course_name: string, deadline: string, description?: string|null}>  $tasks
     * @return array{summary: string, latency_ms: int}
     */
    public function generateWeeklySummary(array $tasks): array;
}
