<?php

namespace App\Http\Controllers;

use App\Http\Requests\MoodleConnectRequest;
use App\Http\Requests\MoodleLoginRequest;
use App\Services\Moodle\MoodleApiException;
use App\Services\Moodle\MoodleSyncService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MoodleController extends Controller
{
    public function __construct(
        private readonly MoodleSyncService $syncService,
    ) {}

    /**
     * Login menggunakan akun mahasiswa Moodle -> otomatis sinkron akun TaskMate + tarik tugas.
     */
    public function loginWithMoodle(MoodleLoginRequest $request): RedirectResponse
    {
        try {
            $result = $this->syncService->authenticateAndSyncUser(
                $request->validated('username'),
                $request->validated('password'),
            );
        } catch (MoodleApiException $e) {
            return back()
                ->withErrors(['moodle' => $e->getMessage()])
                ->onlyInput('username', '_moodle_form');
        }

        $user = $result['user'];
        $synced = $result['synced'];

        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->put([
            'role' => $user->role,
            'nama' => $user->name,
        ]);

        return redirect()
            ->route('dashboard')
            ->with('status', "Berhasil masuk & sinkron dari Moodle ({$synced['created']} tugas baru, {$synced['updated']} diperbarui).");
    }

    /**
     * Menghubungkan akun TaskMate yang sedang login dengan Moodle (pakai username+password atau wstoken).
     */
    public function connect(MoodleConnectRequest $request): RedirectResponse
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
            return back()->withErrors(['moodle' => $e->getMessage()]);
        }

        $synced = $result['synced'];

        return back()->with(
            'status',
            "Akun Moodle berhasil dihubungkan ({$synced['created']} tugas baru, {$synced['updated']} diperbarui)."
        );
    }

    /**
     * Menyinkronkan ulang daftar tugas Moodle ke tabel tasks milik pengguna yang sedang login.
     */
    public function sync(Request $request): RedirectResponse
    {
        try {
            $synced = $this->syncService->syncTasksForUser($request->user());
        } catch (MoodleApiException $e) {
            return back()->withErrors(['moodle' => $e->getMessage()]);
        }

        return back()->with(
            'status',
            "Sinkronisasi Moodle berhasil: {$synced['created']} tugas baru, {$synced['updated']} diperbarui dari {$synced['courses_count']} mata kuliah."
        );
    }
}
