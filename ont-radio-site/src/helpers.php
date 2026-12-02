<?php
declare(strict_types=1);

/** HTML kaçışı. */
function e(?string $s): string { return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

/** URL-encoded. */
function u(?string $s): string { return rawurlencode((string) $s); }

/** JSON çıktısı. */
function json_out(mixed $data, int $status = 200, array $headers = []): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, must-revalidate');
    foreach ($headers as $k => $v) header($k . ': ' . $v);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function json_error(string $message, int $status = 400, array $extra = []): never
{
    json_out(array_merge(['ok' => false, 'error' => $message], $extra), $status);
}

function redirect(string $url, int $status = 302): never
{
    header('Location: ' . $url, true, $status);
    exit;
}

/** İstek gövdesi (JSON veya form). */
function request_body(): array
{
    $ct = $_SERVER['CONTENT_TYPE'] ?? '';
    if (str_contains($ct, 'application/json')) {
        $raw = file_get_contents('php://input');
        if (strlen($raw) > 2 * 1024 * 1024) json_error('İstek çok büyük', 413);
        $data = json_decode($raw ?: '{}', true);
        return is_array($data) ? $data : [];
    }
    return $_POST;
}

/** Güvenli iç yönlendirme hedefi (open redirect koruması). */
function safe_redirect_url(?string $url, string $default = '/'): string
{
    if (!$url) return $default;
    if (preg_match('#^https?://#i', $url)) return $default; // harici URL'ye yönlendirme yok
    if (str_starts_with($url, '//')) return $default;
    if (!str_starts_with($url, '/')) return $default;
    return $url;
}

function current_url(): string
{
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $uri = $_SERVER['REQUEST_URI'] ?? '/';
    return $scheme . '://' . $host . $uri;
}

function base_url(): string
{
    $cfg = (string) Config::get('site.base_url', '');
    if ($cfg !== '') return rtrim($cfg, '/');
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return $scheme . '://' . $host;
}

function h(?string $s): string { return e($s); }

function tr_date(int $ts): string
{
    $tz = new DateTimeZone(Settings::get('timezone', 'Europe/Istanbul'));
    $d = (new DateTimeImmutable('@' . $ts))->setTimezone($tz);
    return $d->format('d.m.Y H:i');
}

function fmt_duration(int $seconds): string
{
    $seconds = max(0, $seconds);
    $h = intdiv($seconds, 3600);
    $m = intdiv($seconds % 3600, 60);
    $s = $seconds % 60;
    if ($h > 0) return sprintf('%d:%02d:%02d', $h, $m, $s);
    return sprintf('%d:%02d', $m, $s);
}

function fmt_number(int $n): string { return number_format($n, 0, ',', '.'); }

/** Benzersiz rastgele token. */
function random_token(int $bytes = 32): string { return bin2hex(random_bytes($bytes)); }

/** Slug. */
function slugify(string $s): string
{
    $s = mb_strtolower(trim($s), 'UTF-8');
    $map = ['ç'=>'c','ğ'=>'g','ı'=>'i','i'=>'i','ö'=>'o','ş'=>'s','ü'=>'u','â'=>'a','î'=>'i','û'=>'u'];
    $s = strtr($s, $map);
    $s = preg_replace('/[^a-z0-9]+/', '-', $s) ?? $s;
    $s = trim($s, '-');
    return $s === '' ? 'kayit-' . substr(random_token(4), 0, 8) : $s;
}

/** Kullanıcı adı normalizasyonu. */
function normalize_username(string $s): string
{
    $s = mb_strtolower(trim($s), 'UTF-8');
    $map = ['ç'=>'c','ğ'=>'g','ı'=>'i','ö'=>'o','ş'=>'s','ü'=>'u'];
    $s = strtr($s, $map);
    return $s;
}

function client_ip(): string
{
    // Güvenli proxy başlıklarını körü körüne güvenme; REMOTE_ADDR birincil.
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

function is_json_request(): bool
{
    return str_contains($_SERVER['CONTENT_TYPE'] ?? '', 'application/json')
        || strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest'
        || str_starts_with($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
}

/** Flash mesaj. */
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function take_flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

/** Türkçe tarih günü adı. */
function tr_day_name(int $day): string
{
    return ['Pazartesi','Salı','Çarşamba','Perşembe','Cuma','Cumartesi','Pazar'][$day] ?? '';
}

/** Flash mesajları HTML. */
function render_flashes(): string
{
    $html = '';
    foreach (take_flashes() as $f) {
        $cls = match ($f['type']) { 'success' => 'ok', 'error' => 'err', 'warning' => 'warn', default => 'info' };
        $html .= '<div class="flash flash-' . $cls . '">' . e($f['message']) . '</div>';
    }
    return $html;
}
