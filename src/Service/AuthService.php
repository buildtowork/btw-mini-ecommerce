<?php

declare(strict_types=1);

namespace Btw\Ecommerce\Service;

use Btw\Ecommerce\Repository\AdminUserRepository;
use Btw\Ecommerce\Support\Session;

/**
 * Admin authentication with password hashing and basic login throttling.
 */
final class AuthService
{
    private const SESSION_KEY = 'admin_id';
    private const MAX_ATTEMPTS = 5;
    private const LOCK_SECONDS = 60;

    public function __construct(private readonly AdminUserRepository $users)
    {
    }

    public function attempt(string $email, string $password): bool
    {
        $attempts = (int) ($_SESSION['_login_attempts'] ?? 0);
        $lastAttempt = (int) ($_SESSION['_login_last_attempt'] ?? 0);
        if ($attempts >= self::MAX_ATTEMPTS && time() - $lastAttempt < self::LOCK_SECONDS) {
            return false;
        }
        if ($attempts >= self::MAX_ATTEMPTS) {
            $attempts = 0;
        }

        $user = $this->users->findByEmail(strtolower(trim($email)));
        if ($user === null || !password_verify($password, (string) $user['password_hash'])) {
            $_SESSION['_login_attempts'] = $attempts + 1;
            $_SESSION['_login_last_attempt'] = time();

            return false;
        }

        if (password_needs_rehash((string) $user['password_hash'], PASSWORD_DEFAULT)) {
            $this->users->updatePassword((int) $user['id'], password_hash($password, PASSWORD_DEFAULT));
        }

        Session::regenerate();
        $_SESSION[self::SESSION_KEY] = (int) $user['id'];
        unset($_SESSION['_login_attempts'], $_SESSION['_login_last_attempt']);

        return true;
    }

    public function check(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function user(): ?array
    {
        $id = $_SESSION[self::SESSION_KEY] ?? null;
        if (!is_int($id)) {
            return null;
        }

        $user = $this->users->findById($id);
        if ($user === null) {
            unset($_SESSION[self::SESSION_KEY]);

            return null;
        }
        unset($user['password_hash']);

        return $user;
    }

    public function logout(): void
    {
        unset($_SESSION[self::SESSION_KEY]);
        Session::regenerate();
    }
}
