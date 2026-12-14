<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Pastikan pengguna terautentikasi memiliki role yang sesuai (user / admin).
     */
    public function handle(Request $request, Closure $next, string $role): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('masuk');
        }

        // Sinkronkan session('role') & session('nama') agar sidebar & topbar Blade tetap akurat tanpa ubah UI
        if (session('role') !== $user->role || session('nama') !== $user->name) {
            session([
                'role' => $user->role,
                'nama' => $user->name,
            ]);
        }

        if ($user->role !== $role) {
            $message = $role === 'admin'
                ? 'Halaman Log AI hanya untuk Admin.'
                : 'Akun Admin tidak memiliki akses ke halaman tugas pengguna.';

            abort(403, $message);
        }

        return $next($request);
    }
}
