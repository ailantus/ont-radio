<?php
declare(strict_types=1);

/** Üyelik, oturum, CSRF, roller. */
final class Auth
{
    public const ROLE_USER = 'user';
    public const ROLE_DJ = 'dj';
    public const ROLE_ADMIN = 'admin';

    private static ?array $user = null;
    private static bool $resolved = false;

    public static function boot(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
                || (bool) Config::get('site.https', false);
            session_name('ont_sid');
            session_set_cookie_params([
                'lifetime' => 0,
                'path' => '/',
                'secure' => $secure,
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
            session_start();
        }
        // CSRF token
        if (empty($_SESSION['csrf'])) {
            $_SESSION['csrf'] = random_token(24);
        }
        // anonim dinleyici kimliği
        if (empty($_SESSION['listener_id'])) {
            $_SESSION['listener_id'] = random_token(12);
        }
    }

    public static function csrf(): string { return $_SESSION['csrf'] ?? ''; }

    public static function listenerId(): string { return $_SESSION['listener_id'] ?? ''; }

    /** CSRF doğrula; POST/PUT/DELETE için. */
    public static function verifyCsrf(): void
    {
        if (in_array($_SERVER['REQUEST_METHOD'], ['GET', 'HEAD', 'OPTIONS'], true)) return;

        // Origin/Host eşleşmesi
        $host = $_SERVER['HTTP_HOST'] ?? '';
        foreach (['HTTP_ORIGIN', 'HTTP_REFERER'] as $hdr) {
            $val = $_SERVER[$hdr] ?? '';
            if ($val !== '') {
                $parts = parse_url($val);
                $oh = $parts['host'] ?? '';
                if ($oh !== '' && $host !== '' && !self::sameHost($oh, $host)) {
                    self::csrfFail();
                }
            }
        }

        $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? $_POST['_csrf'] ?? null;
        if ($token === null && str_contains($_SERVER['CONTENT_TYPE'] ?? '', 'application/json')) {
            $body = json_decode((string) file_get_contents('php://input'), true);
            $token = is_array($body) ? ($body['_csrf'] ?? null) : null;
        }
        if (!is_string($token) || !hash_equals(self::csrf(), $token)) {
            self::csrfFail();
        }
    }

    private static function sameHost(string $a, string $b): bool
    {
        $a = preg_replace('/:\d+$/', '', strtolower($a));
        $b = preg_replace('/:\d+$/', '', strtolower($b));
        return $a === $b;
    }

    private static function csrfFail(): never
    {
        if (is_json_request()) json_error('CSRF doğrulaması başarısız. Sayfayı yenileyin.', 419);
        http_response_code(419);
        exit('CSRF doğrulaması başarısız. Sayfayı yenileyip tekrar deneyin.');
    }

    // ---------------- Üyelik ----------------

    public static function user(): ?array
    {
        if (self::$resolved) return self::$user;
        self::$resolved = true;
        self::$user = null;

        $uid = $_SESSION['user_id'] ?? null;
        if (!$uid) return null;

        $user = Db::one('SELECT * FROM `users` WHERE `id` = ?', [(int) $uid]);
        if (!$user || (int) $user['banned'] === 1) {
            unset($_SESSION['user_id']);
            return null;
        }
        // oturum çerez doğrulama (session fixation sonrası)
        self::$user = $user;
        return $user;
    }

    public static function id(): ?int { $u = self::user(); return $u ? (int) $u['id'] : null; }

    public static function check(): bool { return self::user() !== null; }

    public static function role(): string { $u = self::user(); return $u['role'] ?? self::ROLE_USER; }

    public static function isAdmin(): bool { return self::role() === self::ROLE_ADMIN; }

    public static function isDj(): bool { $r = self::role(); return $r === self::ROLE_ADMIN || $r === self::ROLE_DJ; }

    public static function reload(): void { self::$resolved = false; self::$user = null; self::user(); }

    public static function attempt(string $login, string $password): bool
    {
        $login = trim($login);
        $user = Db::one('SELECT * FROM `users` WHERE `email` = ? OR `username` = ?', [$login, normalize_username($login)]);
        if (!$user) return false;
        if (!password_verify($password, $user['password_hash'])) return false;
        if ((int) $user['banned'] === 1) return false;
        self::login((int) $user['id']);
        return true;
    }

    public static function login(int $userId): void
    {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $userId;
        // CSRF yenile
        $_SESSION['csrf'] = random_token(24);
        Db::run('UPDATE `users` SET `last_seen_at` = ? WHERE `id` = ?', [time(), $userId]);
        self::$resolved = false; self::$user = null;
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'] ?? '', $p['secure'], $p['httponly']);
        }
        session_destroy();
        self::$resolved = false; self::$user = null;
    }

    /** @return array{ok:bool,error?:string,id?:int} */
    public static function register(string $email, string $username, string $password, string $displayName = ''): array
    {
        $email = trim(mb_strtolower($email, 'UTF-8'));
        $username = normalize_username($username);
        $displayName = trim($displayName) !== '' ? trim($displayName) : $username;

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return ['ok' => false, 'error' => 'Geçerli bir e-posta adresi girin.'];
        if (strlen($username) < 3 || strlen($username) > 24) return ['ok' => false, 'error' => 'Kullanıcı adı 3-24 karakter olmalı.'];
        if (!preg_match('/^[a-z0-9_.-]+$/', $username)) return ['ok' => false, 'error' => 'Kullanıcı adında yalnızca harf, rakam, nokta, tire, alt çizgi olabilir.'];
        if (strlen($password) < 8) return ['ok' => false, 'error' => 'Şifre en az 8 karakter olmalı.'];
        if (strlen($password) > 200) return ['ok' => false, 'error' => 'Şifre çok uzun.'];

        if (Db::value('SELECT COUNT(*) FROM `users` WHERE `email` = ?', [$email], 0)) return ['ok' => false, 'error' => 'Bu e-posta zaten kayıtlı.'];
        if (Db::value('SELECT COUNT(*) FROM `users` WHERE `username` = ?', [$username], 0)) return ['ok' => false, 'error' => 'Bu kullanıcı adı alınmış.'];

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $id = Db::insert('users', [
            'email' => $email,
            'username' => $username,
            'password_hash' => $hash,
            'role' => self::ROLE_USER,
            'display_name' => $displayName,
            'created_at' => time(),
            'last_seen_at' => time(),
        ]);
        return ['ok' => true, 'id' => $id];
    }

    public static function requireLogin(): void
    {
        if (!self::check()) {
            if (is_json_request()) json_error('Giriş yapmalısınız.', 401);
            flash('warning', 'Bu sayfa için giriş yapmalısınız.');
            redirect('/giris?next=' . u(safe_redirect_url($_SERVER['REQUEST_URI'] ?? '/', '/')));
        }
    }

    public static function requireAdmin(): void
    {
        self::requireLogin();
        if (!self::isAdmin()) {
            if (is_json_request()) json_error('Yönetici yetkisi gerekli.', 403);
            http_response_code(403);
            exit(View::render('error', ['title' => 'Yetki yok', 'message' => 'Bu sayfa yalnızca yöneticiler içindir.'], 'layout'));
        }
    }

    public static function requireDj(): void
    {
        self::requireLogin();
        if (!self::isDj()) {
            if (is_json_request()) json_error('DJ veya yönetici yetkisi gerekli.', 403);
            http_response_code(403);
            exit(View::render('error', ['title' => 'Yetki yok', 'message' => 'Radyo kontrolü için DJ veya yönetici olmalısınız.'], 'layout'));
        }
    }

    public static function touch(): void
    {
        if (self::check()) {
            // seyrek güncelleme
        }
    }
}
