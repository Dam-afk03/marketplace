<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    // Masuk/Daftar berupa pop up. Alamat /login dan /register tetap ada (dipakai middleware auth)
    // dan akan membuka beranda dengan pop up yang sesuai.
    public function showLogin()
    {
        return redirect()->route('home', ['auth' => 'login']);
    }

    public function login(Request $request)
    {
        $credentials = $request->validate(
            ['email' => ['required', 'email'], 'password' => ['required', 'string']],
            ['email.required' => 'Email wajib diisi.', 'email.email' => 'Format email tidak valid.', 'password.required' => 'Password wajib diisi.']
        );

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withErrors(['email' => 'Email atau password salah.'])->onlyInput('email', '_auth_form', 'redirect_to');
        }

        $request->session()->regenerate();

        if ($request->user()->isAdmin()) {
            return redirect()->intended(route('admin.dashboard'));
        }

        return redirect()->intended($this->backTarget($request))->with('success', 'Berhasil masuk.');
    }

    public function showAdminLogin(Request $request)
    {
        if ($request->user()?->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        if ($request->user()) {
            abort(403, 'Halaman ini hanya untuk administrator.');
        }

        return view('admin.login');
    }

    public function adminLogin(Request $request)
    {
        $credentials = $request->validate(
            ['email' => ['required', 'email'], 'password' => ['required', 'string']],
            ['email.required' => 'Email admin wajib diisi.', 'email.email' => 'Format email tidak valid.', 'password.required' => 'Password wajib diisi.']
        );

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withErrors(['email' => 'Email atau password admin salah.'])->onlyInput('email');
        }

        if (! $request->user()->isAdmin()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()->withErrors(['email' => 'Akun ini tidak memiliki akses administrator.'])->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()->intended(route('admin.dashboard'));
    }

    public function showRegister()
    {
        return redirect()->route('home', ['auth' => 'register']);
    }

    public function register(RegisterRequest $request)
    {
        $data = $request->validated();
        $user = new User([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
        ]);
        $user->role = 'user';
        $user->save();

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended($this->backTarget($request))->with('success', 'Pendaftaran berhasil. Selamat datang!');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', 'Anda berhasil keluar.');
    }

    // Setelah masuk/daftar dari pop up, kembali ke halaman asal. Hanya alamat di situs ini yang diterima.
    private function backTarget(Request $request): string
    {
        $rawTo = $request->input('redirect_to');
        $to = is_string($rawTo) ? trim($rawTo) : '';
        $scheme = parse_url($to, PHP_URL_SCHEME);
        $host = parse_url($to, PHP_URL_HOST);

        if (
            $to !== ''
            && in_array($scheme, ['http', 'https'], true)
            && $host === $request->getHost()
            && ! str_contains($to, '?auth=')
        ) {
            return $to;
        }

        return route('home');
    }
}
