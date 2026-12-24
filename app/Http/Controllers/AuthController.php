<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use App\Services\Api\DeveloperTrialToken;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('login');
    }

    private function redirectDeveloper(Request $request)
    {
        DeveloperTrialToken::issue($request);
        return redirect()->route('docs.panel');
    }

    public function login(Request $request)
    {
        $request->validate([
            'name' => 'required|string',
            'password' => 'required|string',
        ]);

        $name = $request->input('name');
        $password = $request->input('password');
        $throttleKey = mb_strtolower($name) . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            throw ValidationException::withMessages([
                'name' => 'Terlalu banyak percobaan login. Silakan coba beberapa saat lagi.',
            ]);
        }

        $users = User::where('name', $name)
            ->orderBy('id')
            ->get();

        $userLogin = null;

        foreach ($users as $user) {
            if (Hash::check($password, $user->password)) {
                $userLogin = $user;
                break;
            }
        }

        if (! $userLogin) {
            RateLimiter::hit($throttleKey, 60);

            return back()->withErrors([
                'name' => 'Nama atau password salah.',
            ])->onlyInput('name');
        }

        if (!$userLogin->aktif) {
            return back()->withErrors([
                'name' => 'Akun Anda sudah dinonaktifkan.',
            ])->onlyInput('name');
        }

        Auth::login($userLogin);
        $request->session()->regenerate();
        RateLimiter::clear($throttleKey);
        $user = Auth::user();

        if ($user->platform === 'marketplace') {
            return match ($user->role) {
                'packing' => redirect()->route('packing.pesanan'),
                'manager', 'pegawai' => redirect()->intended('/dashboard'),
                'gudang' => redirect()->intended('/gudang'),
                'editor' => redirect()->route('editor.index'),
                'produksi' => redirect()->route('produksi.index'),
                'developer' => $this->redirectDeveloper($request),
                default => abort(403),
            };
        }

        if ($user->platform === 'meta') {
            return match ($user->role) {
                'pegawai' => redirect()->intended('/meta'),
                'advertiser' => redirect()->route('advertiser.dashboard'),
                'developer' => $this->redirectDeveloper($request),
                'editor' => redirect()->route('meta.editor.ambilPekerjaan'),
                default => abort(403),
            };
        }

        abort(403);

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->withErrors([
                'name' => 'Role pengguna tidak dikenali.',
            ]);
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }
}
