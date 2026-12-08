<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLogin()
    {
        // CRIT-01: generate Math captcha di server, simpan jawaban di session
        $num1 = rand(2, 9);
        $num2 = rand(1, $num1 - 1); // num2 selalu < num1 agar hasil positif
        $op   = ['+', '-', '×'][rand(0, 2)];
        $answer = match ($op) {
            '+'  => $num1 + $num2,
            '-'  => $num1 - $num2,
            '×'  => $num1 * $num2,
        };
        session(['captcha_answer' => $answer, 'captcha_at' => now()->timestamp]);

        return view('auth.login', [
            'captcha_question' => "{$num1} {$op} {$num2} = ?",
        ]);
    }

    public function login(Request $request)
    {
        $request->validate([
            'login'    => 'required',
            'password' => 'required',
            'captcha'  => 'required|numeric',
        ]);

        // CRIT-01: validasi captcha di server (session-based), expire 5 menit
        $captchaAt     = session('captcha_at', 0);
        $captchaAnswer = session('captcha_answer');
        session()->forget(['captcha_answer', 'captcha_at']); // hapus segera setelah dipakai (one-time)

        if (!$captchaAnswer || (now()->timestamp - $captchaAt) > 300) {
            return back()->withInput()->with('error', 'Sesi verifikasi kedaluwarsa. Muat ulang halaman.');
        }

        if ((int) $request->captcha !== $captchaAnswer) {
            return back()->withInput()->with('error', 'Jawaban verifikasi salah. Silakan coba lagi.');
        }

        $user = User::where('email', $request->login)
                    ->orWhere('username', $request->login)
                    ->first();

        // LOW-01: pesan generik agar tidak bisa enumerate user
        if (!$user || !Hash::check($request->password, $user->password)) {
            return back()->withInput()->with('error', 'Kredensial yang Anda masukkan tidak valid.');
        }

        // CRIT-03: blokir akun non-active
        if ($user->status !== 'active') {
            return back()->withInput()->with('error', 'Akun Anda tidak aktif. Hubungi administrator.');
        }

        $remember = $request->has('remember');
        Auth::login($user, $remember);

        return redirect()->intended('dashboard');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}