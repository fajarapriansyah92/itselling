<?php

namespace App\Http\Controllers;

use App\Services\WebServiceClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use PHPOpenSourceSaver\JWTAuth\JWTGuard;

class AuthenticatedSessionController extends Controller
{
    public function __construct(private readonly WebServiceClient $webService) {}

    public function create(): View|RedirectResponse
    {
        if (Auth::user()?->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withErrors(['email' => 'Email atau kata sandi tidak valid.'])->onlyInput('email');
        }

        if (! Auth::user()->isAdmin()) {
            Auth::logout();

            return back()->withErrors(['email' => 'Akun ini tidak memiliki akses administrator.'])->onlyInput('email');
        }

        $request->session()->regenerate();

        // Ambil JWT Bearer Token resmi dari Web Service (/api/v1/auth/login)
        if ($this->webService->isRemoteEnabled()) {
            $response = $this->webService->post('/auth/login', [
                'email' => $credentials['email'],
                'password' => $credentials['password'],
                'device_name' => 'Web Control Panel (Admin)',
            ]);

            if ($response->successful() && is_string($response->json('token'))) {
                $this->webService->setToken($response->json('token'));
            }
        } else {
            /** @var JWTGuard $jwtGuard */
            $jwtGuard = auth('api');
            $this->webService->setToken($jwtGuard->claims(['device' => 'Web Control Panel (Admin)'])->login(Auth::user()));
        }

        return redirect()->intended(route('admin.dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        if ($this->webService->isRemoteEnabled() && $this->webService->token() !== null) {
            try {
                $this->webService->post('/auth/logout');
            } catch (\Throwable) {
                // Abaikan jika server remote tidak terjangkau saat logout
            }
        }

        $this->webService->setToken(null);
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
