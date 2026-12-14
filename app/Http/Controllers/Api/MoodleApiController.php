<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\MoodleConnectRequest;
use App\Http\Requests\MoodleLoginRequest;
use App\Services\Moodle\MoodleApiException;
use App\Services\Moodle\MoodleClientInterface;
use App\Services\Moodle\MoodleSyncService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MoodleApiController extends Controller
{
    public function __construct(
        private readonly MoodleClientInterface $client,
        private readonly MoodleSyncService $syncService,
    ) {}

    /**
     * GET /api/moodle/status
     * Mengecek konfigurasi Moodle & (opsional jika wstoken dikirim/terisi di .env) uji koneksi ke Moodle.
     */
    public function status(Request $request): JsonResponse
    {
        $url = (string) config('services.moodle.url', '');
        $service = (string) config('services.moodle.service', 'moodle_mobile_app');
        $token = (string) ($request->query('wstoken') ?: $request->header('X-Moodle-Token') ?: config('services.moodle.token', ''));

        if ($url === '') {
            return response()->json([
                'configured' => false,
                'connected' => false,
                'message' => 'MOODLE_URL belum diisi di .env.',
            ], 200);
        }

        if ($token === '') {
            return response()->json([
                'configured' => true,
                'connected' => null,
                'moodle_url' => $url,
                'service' => $service,
                'message' => 'MOODLE_URL terkonfigurasi. Kirim wstoken via query ?wstoken=... atau gunakan POST /api/moodle/auth untuk login & sinkronisasi.',
            ], 200);
        }

        try {
            $siteInfo = $this->client->getSiteInfo($token);

            return response()->json([
                'configured' => true,
                'connected' => true,
                'moodle_url' => $url,
                'service' => $service,
                'site_info' => $siteInfo,
            ], 200);
        } catch (MoodleApiException $e) {
            return response()->json([
                'configured' => true,
                'connected' => false,
                'moodle_url' => $url,
                'error_code' => $e->errorCode,
                'message' => $e->getMessage(),
            ], $e->httpStatus);
        }
    }

    /**
     * POST /api/moodle/auth
     * Autentikasi akun mahasiswa Moodle -> otomatis buat/sinkron akun TaskMate + tarik tugas + terbitkan Sanctum token.
     */
    public function authenticate(MoodleLoginRequest $request): JsonResponse
    {
        try {
            $result = $this->syncService->authenticateAndSyncUser(
                $request->validated('username'),
                $request->validated('password'),
            );
        } catch (MoodleApiException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'error_code' => $e->errorCode,
            ], $e->httpStatus);
        }

        $user = $result['user'];
        $sanctumToken = $user->createToken('moodle-api')->plainTextToken;

        return response()->json([
            'message' => 'Autentikasi Moodle & sinkronisasi akun TaskMate berhasil.',
            'token' => $sanctumToken,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'moodle_user_id' => $user->moodle_user_id,
                'moodle_username' => $user->moodle_username,
                'moodle_synced_at' => $user->moodle_synced_at?->toIso8601String(),
            ],
            'synced' => $result['synced'],
        ], 200);
    }

    /**
     * POST /api/moodle/connect (Bearer Sanctum token)
     * Menghubungkan user TaskMate terautentikasi dengan Moodle via username+password atau wstoken.
     */
    public function connect(MoodleConnectRequest $request): JsonResponse
    {
        $data = $request->validated();

        try {
            $result = filled($data['token'] ?? null)
                ? $this->syncService->connectUserWithToken($request->user(), (string) $data['token'])
                : $this->syncService->connectUserWithCredentials(
                    $request->user(),
                    (string) $data['username'],
                    (string) $data['password']
                );
        } catch (MoodleApiException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'error_code' => $e->errorCode,
            ], $e->httpStatus);
        }

        return response()->json([
            'message' => 'Akun Moodle berhasil dihubungkan dan tugas disinkronkan.',
            'synced' => $result['synced'],
        ], 200);
    }

    /**
     * POST /api/moodle/sync (Bearer Sanctum token)
     * Menarik ulang seluruh tugas dari Moodle ke tabel tasks milik user yang sedang login.
     */
    public function sync(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $user || ! $user->isUser()) {
            return response()->json([
                'message' => 'Hanya akun Pengguna (Mahasiswa) yang dapat menyinkronkan tugas Moodle.',
            ], 403);
        }

        $overrideToken = $request->input('token') ? (string) $request->input('token') : null;

        try {
            $synced = $this->syncService->syncTasksForUser($user, $overrideToken);
        } catch (MoodleApiException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'error_code' => $e->errorCode,
            ], $e->httpStatus);
        }

        return response()->json([
            'message' => 'Sinkronisasi tugas dari Moodle berhasil.',
            'synced' => $synced,
        ], 200);
    }

    /**
     * GET /api/moodle/tasks (Bearer Sanctum token)
     * Menampilkan daftar tugas milik pengguna yang sedang login (termasuk sumber manual / moodle).
     */
    public function tasks(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $user || ! $user->isUser()) {
            return response()->json([
                'message' => 'Akun Admin tidak memiliki akses ke tugas pengguna.',
            ], 403);
        }

        $tasks = $user->tasks()
            ->with('tags')
            ->when($request->filled('source'), fn ($q) => $q->where('source', $request->input('source')))
            ->orderBy('deadline')
            ->get()
            ->map(fn ($t) => [
                'id' => $t->id,
                'title' => $t->title,
                'course_name' => $t->course_name,
                'deadline' => $t->deadline->copy()->timezone('Asia/Jakarta')->toIso8601String(),
                'status' => $t->status,
                'priority' => $t->priority,
                'description' => $t->description,
                'tags' => $t->tags->pluck('name')->values()->all(),
                'source' => $t->source,
                'moodle_assignment_id' => $t->moodle_assignment_id,
                'moodle_course_id' => $t->moodle_course_id,
                'is_overdue' => $t->terlambat,
            ]);

        return response()->json([
            'total' => $tasks->count(),
            'data' => $tasks,
        ], 200);
    }
}
