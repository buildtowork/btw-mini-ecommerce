<?php

declare(strict_types=1);

namespace Btw\Ecommerce\Controller\Admin;

use Btw\Ecommerce\Service\AuthService;
use Btw\Ecommerce\Support\Logger;
use Btw\Ecommerce\Support\Request;
use Btw\Ecommerce\Support\Response;
use Btw\Ecommerce\Support\Session;
use Btw\Ecommerce\Support\View;

final class AuthController
{
    public function __construct(
        private readonly AuthService $auth,
        private readonly View $view,
    ) {
    }

    public function showLogin(Request $request): Response
    {
        return $this->renderLogin('', null);
    }

    public function login(Request $request): Response
    {
        $email = strtolower($request->text('email'));
        $password = $request->post('password');
        $password = is_string($password) ? $password : '';

        if ($email === '' || $password === '' || mb_strlen($password) > 200) {
            return $this->renderLogin($email, 'Email dan password wajib diisi.', 422);
        }

        if (!$this->auth->attempt($email, $password)) {
            Logger::warning('Failed admin login attempt', ['email' => $email, 'ip' => $request->header('X-Forwarded-For', (string) ($request->server['REMOTE_ADDR'] ?? ''))]);

            return $this->renderLogin(
                $email,
                'Email atau password salah, atau terlalu banyak percobaan. Coba lagi dalam 1 menit.',
                422
            );
        }

        Session::flash('success', 'Selamat datang kembali.');

        return Response::redirect('/admin');
    }

    public function logout(Request $request): Response
    {
        $this->auth->logout();
        Session::flash('success', 'Anda telah keluar dari halaman admin.');

        return Response::redirect('/admin/login');
    }

    private function renderLogin(string $email, ?string $error, int $status = 200): Response
    {
        return Response::html($this->view->render('admin/login', [
            'title' => 'Masuk Admin',
            'email' => $email,
            'error' => $error,
        ], 'layouts/admin-auth'), $status);
    }
}
