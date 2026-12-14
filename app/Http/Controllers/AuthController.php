<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function masuk(): View
    {
        return view('masuk');
    }

    /**
     * TM-02: Login & memulai sesi (FR-01 AC3).
     */
    public function masukProses(LoginRequest $request): RedirectResponse
    {
        $credentials = [
            'email' => Str::lower(trim($request->validated('email'))),
            'password' => $request->validated('password'),
        ];

        if (! Auth::attempt($credentials)) {
            return back()
                ->withErrors(['email' => 'Email atau password tidak valid.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        /** @var User $user */
        $user = Auth::user();
        $request->session()->put([
            'role' => $user->role,
            'nama' => $user->name,
        ]);

        if ($user->isAdmin()) {
            $request->session()->forget('url.intended');

            return redirect()->route('admin.log');
        }

        $intended = (string) $request->session()->get('url.intended', '');
        if (str_contains($intended, '/admin/')) {
            $request->session()->forget('url.intended');
        }

        return redirect()->intended(route('dashboard'));
    }

    public function daftar(): View
    {
        return view('daftar');
    }

    /**
     * TM-01: Registrasi akun Pengguna baru (FR-01 AC1, AC2 + keputusan PO langsung ke Dashboard).
     */
    public function daftarProses(RegisterRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $email = Str::lower(trim($data['email']));
        $nama = isset($data['nama']) && trim((string) $data['nama']) !== ''
            ? trim((string) $data['nama'])
            : (strstr($email, '@', true) ?: 'Pengguna');

        $user = User::create([
            'name' => $nama,
            'email' => $email,
            'phone' => isset($data['phone']) && trim((string) $data['phone']) !== '' ? trim((string) $data['phone']) : null,
            'password' => $data['password'],
            'role' => User::ROLE_USER,
        ]);

        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->put([
            'role' => $user->role,
            'nama' => $user->name,
        ]);

        return redirect()
            ->route('dashboard')
            ->with('status', 'Akun berhasil dibuat. Selamat datang di TaskMate!');
    }

    /**
     * TM-02: Logout dan akhiri sesi (FR-01 AC4).
     */
    public function keluar(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('masuk');
    }
}
