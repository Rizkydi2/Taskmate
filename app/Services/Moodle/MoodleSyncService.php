<?php

namespace App\Services\Moodle;

use App\Models\Task;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Str;

class MoodleSyncService
{
    public function __construct(
        private readonly MoodleClientInterface $client,
    ) {}

    /**
     * Alur Mahasiswa Moodle -> TaskMate:
     * 1. Autentikasi username & password ke Moodle untuk mendapatkan wstoken.
     * 2. Ambil profil Moodle (userid, username, fullname, email bila tersedia).
     * 3. Sinkronkan/buat otomatis akun TaskMate berperan Pengguna (role='user').
     * 4. Tarik seluruh assignment mata kuliah dari Moodle ke tabel tasks.
     *
     * @return array{user: User, synced: array{created: int, updated: int, total: int, courses_count: int}}
     */
    public function authenticateAndSyncUser(string $username, string $password): array
    {
        $token = $this->client->requestToken($username, $password);
        $siteInfo = $this->client->getSiteInfo($token);
        $moodleProfile = $this->client->getUserById($token, $siteInfo['userid']);

        $email = $this->resolveMoodleEmail($siteInfo['username'], $moodleProfile);
        $fullName = trim($siteInfo['fullname']) !== '' ? $siteInfo['fullname'] : $siteInfo['username'];

        $user = User::where('moodle_user_id', $siteInfo['userid'])
            ->orWhere('moodle_username', $siteInfo['username'])
            ->orWhere('email', $email)
            ->first();

        if ($user) {
            // Jangan pernah menimpa akun admin melalui sinkronisasi Moodle
            if ($user->isAdmin()) {
                throw new MoodleApiException(
                    'Email Moodle bentrok dengan akun Admin TaskMate.',
                    'ROLE_CONFLICT',
                    403
                );
            }

            $user->update([
                'name' => $fullName,
                'moodle_user_id' => $siteInfo['userid'],
                'moodle_username' => $siteInfo['username'],
                'moodle_token' => $token,
            ]);
        } else {
            $user = User::create([
                'name' => $fullName,
                'email' => $email,
                'password' => $password,
                'role' => User::ROLE_USER,
                'moodle_user_id' => $siteInfo['userid'],
                'moodle_username' => $siteInfo['username'],
                'moodle_token' => $token,
            ]);
        }

        $synced = $this->syncTasksForUser($user, $token);

        return [
            'user' => $user->fresh(),
            'synced' => $synced,
        ];
    }

    /**
     * Menghubungkan akun TaskMate yang sudah login dengan kredensial Moodle lalu sinkron tugas.
     *
     * @return array{user: User, synced: array{created: int, updated: int, total: int, courses_count: int}}
     */
    public function connectUserWithCredentials(User $user, string $username, string $password): array
    {
        $token = $this->client->requestToken($username, $password);

        return $this->connectUserWithToken($user, $token);
    }

    /**
     * Menghubungkan akun TaskMate yang sudah login menggunakan wstoken Moodle lalu sinkron tugas.
     *
     * @return array{user: User, synced: array{created: int, updated: int, total: int, courses_count: int}}
     */
    public function connectUserWithToken(User $user, string $token): array
    {
        if (! $user->isUser()) {
            throw new MoodleApiException('Hanya akun Pengguna (Mahasiswa) yang dapat disinkronkan dengan Moodle.', 'FORBIDDEN_ROLE', 403);
        }

        $siteInfo = $this->client->getSiteInfo($token);

        $existingOwner = User::where('moodle_user_id', $siteInfo['userid'])
            ->where('id', '!=', $user->id)
            ->first();

        if ($existingOwner) {
            throw new MoodleApiException(
                'Akun Moodle ini sudah terhubung dengan akun TaskMate lain.',
                'MOODLE_ACCOUNT_ALREADY_LINKED',
                409
            );
        }

        $user->update([
            'moodle_user_id' => $siteInfo['userid'],
            'moodle_username' => $siteInfo['username'],
            'moodle_token' => $token,
        ]);

        $synced = $this->syncTasksForUser($user, $token);

        return [
            'user' => $user->fresh(),
            'synced' => $synced,
        ];
    }

    /**
     * Menarik seluruh assignment Moodle ke tabel tasks milik user tanpa duplikasi
     * dan tanpa menimpa status/prioritas/tag lokal yang sudah diatur mahasiswa.
     *
     * @return array{created: int, updated: int, total: int, courses_count: int}
     */
    public function syncTasksForUser(User $user, ?string $overrideToken = null): array
    {
        if (! $user->isUser()) {
            throw new MoodleApiException('Hanya akun Pengguna (Mahasiswa) yang dapat menyinkronkan tugas Moodle.', 'FORBIDDEN_ROLE', 403);
        }

        $token = $overrideToken ?: $user->moodle_token ?: (string) config('services.moodle.token', '');

        if ($token === '') {
            throw new MoodleApiException(
                'Akun belum terhubung dengan Moodle. Hubungkan akun Moodle atau atur MOODLE_TOKEN terlebih dulu.',
                'MOODLE_TOKEN_MISSING',
                422
            );
        }

        $payload = $this->client->getAssignments($token);
        $courses = $payload['courses'] ?? [];

        $created = 0;
        $updated = 0;

        foreach ($courses as $course) {
            $courseId = isset($course['id']) ? (int) $course['id'] : null;
            $courseName = $this->cleanCourseName((string) ($course['fullname'] ?? $course['shortname'] ?? 'Moodle'));
            $assignments = is_array($course['assignments'] ?? null) ? $course['assignments'] : [];

            foreach ($assignments as $assignment) {
                $assignmentId = isset($assignment['id']) ? (int) $assignment['id'] : 0;
                if ($assignmentId <= 0) {
                    continue;
                }

                $title = mb_substr(trim((string) ($assignment['name'] ?? 'Tugas Moodle')), 0, 100);
                if ($title === '') {
                    $title = 'Tugas Moodle #'.$assignmentId;
                }

                $deadline = $this->parseMoodleDeadline($assignment['duedate'] ?? null);
                $description = $this->cleanDescription($assignment['intro'] ?? null);

                $existing = $user->tasks()
                    ->where('moodle_assignment_id', $assignmentId)
                    ->first();

                if ($existing) {
                    $existing->update([
                        'title' => $title,
                        'course_name' => $courseName,
                        'deadline' => $deadline,
                        'description' => $description,
                        'source' => Task::SOURCE_MOODLE,
                        'moodle_course_id' => $courseId,
                    ]);
                    $updated++;
                } else {
                    /** @var Task $task */
                    $task = $user->tasks()->create([
                        'title' => $title,
                        'course_name' => $courseName,
                        'deadline' => $deadline,
                        'description' => $description,
                        'status' => 'Belum Dikerjakan',
                        'priority' => 'Medium',
                        'completed_at' => null,
                        'source' => Task::SOURCE_MOODLE,
                        'moodle_assignment_id' => $assignmentId,
                        'moodle_course_id' => $courseId,
                    ]);

                    $task->syncTagNames(['moodle']);
                    $created++;
                }
            }
        }

        $user->forceFill([
            'moodle_synced_at' => now('Asia/Jakarta'),
        ])->save();

        return [
            'created' => $created,
            'updated' => $updated,
            'total' => $created + $updated,
            'courses_count' => count($courses),
        ];
    }

    /**
     * @param  array<string, mixed>|null  $moodleProfile
     */
    private function resolveMoodleEmail(string $moodleUsername, ?array $moodleProfile): string
    {
        $profileEmail = is_array($moodleProfile) ? trim((string) ($moodleProfile['email'] ?? '')) : '';
        if ($profileEmail !== '' && filter_var($profileEmail, FILTER_VALIDATE_EMAIL)) {
            return Str::lower($profileEmail);
        }

        $cleanUsername = Str::lower(trim($moodleUsername));
        if (filter_var($cleanUsername, FILTER_VALIDATE_EMAIL)) {
            return $cleanUsername;
        }

        $safeSlug = Str::slug($cleanUsername, '.');

        return ($safeSlug !== '' ? $safeSlug : 'mahasiswa').'@moodle.local';
    }

    private function cleanCourseName(string $name): string
    {
        $clean = trim(html_entity_decode(strip_tags($name), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $clean = preg_replace('/\s+/', ' ', $clean) ?? $clean;

        return mb_substr($clean !== '' ? $clean : 'Moodle', 0, 100);
    }

    private function cleanDescription(mixed $intro): ?string
    {
        if (! is_string($intro) || trim($intro) === '') {
            return null;
        }

        $plain = trim(html_entity_decode(strip_tags($intro), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $plain = preg_replace('/\s+/', ' ', $plain) ?? $plain;

        return $plain !== '' ? mb_substr($plain, 0, 500) : null;
    }

    private function parseMoodleDeadline(mixed $dueTimestamp): Carbon
    {
        $ts = is_numeric($dueTimestamp) ? (int) $dueTimestamp : 0;

        if ($ts > 0) {
            return Carbon::createFromTimestamp($ts, 'Asia/Jakarta');
        }

        // Jika dosen di Moodle tidak mengatur due date (0), beri default +7 hari 23:59 WIB
        return now('Asia/Jakarta')->addDays(7)->setTime(23, 59);
    }
}
