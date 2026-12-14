<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\Moodle\MoodleApiException;
use App\Services\Moodle\MoodleSyncService;
use Illuminate\Console\Command;

class SyncMoodleCommand extends Command
{
    protected $signature = 'moodle:sync
        {email? : Email pengguna TaskMate yang akan disinkronkan (kosongkan untuk semua pengguna yang terhubung Moodle)}
        {--token= : Opsional wstoken Moodle khusus untuk pengujian}';

    protected $description = 'Menyinkronkan tugas kuliah (assignments) dari Moodle LMS ke database TaskMate';

    public function handle(MoodleSyncService $syncService): int
    {
        $email = $this->argument('email');
        $overrideToken = $this->option('token') ? (string) $this->option('token') : null;

        $query = User::where('role', User::ROLE_USER);

        if ($email) {
            $query->where('email', strtolower(trim((string) $email)));
        } else {
            $query->whereNotNull('moodle_token');
        }

        $users = $query->get();

        if ($users->isEmpty()) {
            $this->warn('Tidak ada akun Pengguna yang ditemukan untuk disinkronkan.');

            return self::SUCCESS;
        }

        $hasError = false;

        foreach ($users as $user) {
            try {
                $result = $syncService->syncTasksForUser($user, $overrideToken);
                $this->info(
                    "[OK] {$user->email}: {$result['created']} baru, {$result['updated']} diperbarui ({$result['courses_count']} mata kuliah)."
                );
            } catch (MoodleApiException $e) {
                $hasError = true;
                $this->error("[GAGAL] {$user->email}: {$e->getMessage()} ({$e->errorCode})");
            }
        }

        return $hasError ? self::FAILURE : self::SUCCESS;
    }
}
