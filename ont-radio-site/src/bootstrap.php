<?php
declare(strict_types=1);

/** Uygulama önyükleme. */
$root = dirname(__DIR__);

// hata raporlama
$debug = false;

require __DIR__ . '/Config.php';
Config::load($root);
$debug = (bool) Config::get('site.debug', false);

if ($debug) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    error_reporting(E_ALL);
}

// zaman dilimi
$tz = 'Europe/Istanbul';
date_default_timezone_set($tz);

// otomatik yükleme (PSR-4'süz basit)
spl_autoload_register(function (string $class): void {
    $file = __DIR__ . '/' . $class . '.php';
    if (is_file($file)) require $file;
});

require __DIR__ . '/helpers.php';

// güvenlik başlıkları
if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
    header_remove('X-Powered-By');
    // CSP (inline script kullanılmıyor; varsa nonce gerekir) — stil için unsafe-inline gerekli
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data: https:; media-src 'self' https: data:; style-src 'self' 'unsafe-inline'; script-src 'self' 'unsafe-inline'; connect-src 'self'; font-src 'self'; frame-ancestors 'self'; base-uri 'self'; form-action 'self'");
}

// docroot
Config::setDocroot(defined('ONT_DOCROOT') ? ONT_DOCROOT : $root . '/public_html');

// veritabanı + şema + admin
try {
    Db::connect();
    Schema::migrate();
    Schema::seedAdmin($root);
} catch (Throwable $e) {
    if ($debug) throw $e;
    http_response_code(500);
    echo 'Veritabanı hatası. Lütfen yöneticiyle iletişime geçin.';
    exit;
}

// oturum + CSRF
Auth::boot();

// zaman dilimi (ayarlardan)
try { date_default_timezone_set(Settings::get('timezone', 'Europe/Istanbul') ?: 'Europe/Istanbul'); } catch (Throwable $e) {}

// görünüm
View::init(__DIR__ . '/views');

// orijinal PHP sayfa uyumluluğu için yol eşlemesi (stream.php vb. ayrı dosyada)
