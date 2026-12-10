<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->aktif) {
            Log::warning('Sesi dihentikan karena akun nonaktif.', [
                'user_id' => $user->id,
                'role' => $user->role,
                'path' => $request->path(),
                'ip' => $request->ip(),
            ]);

            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                abort(403, 'Akun Anda telah dinonaktifkan.');
            }

            return redirect()
                ->route('login')
                ->withErrors(['username' => 'Akun Anda telah dinonaktifkan.']);
        }

        return $next($request);
    }
}
