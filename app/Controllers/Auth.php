<?php

namespace App\Controllers;

use App\Models\UserModel;
use Config\Services;

class Auth extends BaseController
{
    private const MAX_LOGIN_ATTEMPTS = 5;
    private const LOGIN_WINDOW_SECONDS = 300;

    public function login()
    {
        if (session()->get('isLoggedIn')) {
            return redirect()->to('/dashboard');
        }

        return view('auth/login');
    }

    public function attempt()
    {
        $throttler = Services::throttler();
        $throttleKey = $this->loginThrottleKey();

        if (!$throttler->check($throttleKey, self::MAX_LOGIN_ATTEMPTS, self::LOGIN_WINDOW_SECONDS, 0)) {
            $waitSeconds = max(1, $throttler->getTokenTime());
            return redirect()->back()->withInput()->with(
                'error',
                "Terlalu banyak percobaan login gagal. Silakan coba lagi dalam {$waitSeconds} detik."
            );
        }

        $rules = [
            'username' => 'required|max_length[100]',
            'password' => 'required|max_length[255]',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $username = trim((string) $this->request->getPost('username'));
        $password = (string) $this->request->getPost('password');
        $user = (new UserModel())->where('username', $username)->where('is_active', 1)->first();

        if ($user === null || !password_verify($password, $user['password_hash'])) {
            $throttler->check($throttleKey, self::MAX_LOGIN_ATTEMPTS, self::LOGIN_WINDOW_SECONDS, 1);
            return redirect()->back()->withInput()->with('error', 'Username atau password tidak valid.');
        }

        $throttler->remove($throttleKey);

        session()->regenerate();
        session()->set([
            'isLoggedIn' => true,
            'userId' => (int) $user['id'],
            'username' => $user['username'],
            'displayName' => $user['display_name'] ?: $user['username'],
        ]);

        return redirect()->to('/dashboard');
    }

    private function loginThrottleKey(): string
    {
        return 'login_' . hash('sha256', $this->request->getIPAddress());
    }

    public function logout()
    {
        session()->destroy();
        return redirect()->to('/login')->with('success', 'Anda telah logout.');
    }
}
