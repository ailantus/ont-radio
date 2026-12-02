<?php
declare(strict_types=1);

/** Basit katmanlı yapılandırma. */
final class Config
{
    private static array $cfg = [];
    private static bool $loaded = false;

    public static function load(string $root): void
    {
        if (self::$loaded) return;
        $defaultsFile = __DIR__ . '/../config.example.php';
        if (!is_file($defaultsFile)) $defaultsFile = __DIR__ . '/config.example.php';
        $defaults = is_file($defaultsFile) ? require $defaultsFile : self::fallbackDefaults();
        $user = [];
        // config konumları: kök, src/ (InfinityFree kökü yazılamaz), docroot
        $candidates = [$root . '/config.php', $root . '/src/config.php'];
        if (defined('ONT_DOCROOT')) $candidates[] = ONT_DOCROOT . '/config.php';
        foreach ($candidates as $file) {
            if (is_file($file)) { $loaded = require $file; if (is_array($loaded)) $user = $loaded; break; }
        }
        self::$cfg = self::merge($defaults, $user);
        self::$cfg['root'] = $root;
        self::$loaded = true;
    }

    private static function fallbackDefaults(): array
    {
        return ['db'=>['driver'=>'sqlite','host'=>'','name'=>'','user'=>'','pass'=>'','charset'=>'utf8mb4','sqlite_path'=>__DIR__.'/../data/ont-radio.sqlite'],'site'=>['name'=>'ONT RADIO','base_url'=>'','secret'=>'','debug'=>false],'admin'=>['email'=>'admin@example.com','username'=>'admin','password'=>''],'telegram'=>['bot_token'=>'','api_url'=>'https://api.telegram.org','api_ip'=>'','playlist_url'=>''],'stream_url'=>'','uploads'=>['audio_max_bytes'=>52428800,'image_max_bytes'=>5242880]];
    }

    private static function merge(array $a, array $b): array
    {
        foreach ($b as $k => $v) {
            if (is_array($v) && isset($a[$k]) && is_array($a[$k])) {
                $a[$k] = self::merge($a[$k], $v);
            } else {
                $a[$k] = $v;
            }
        }
        return $a;
    }

    /** Noktalı erişim: Config::get('db.host') */
    public static function get(string $key, mixed $default = null): mixed
    {
        $cur = self::$cfg;
        foreach (explode('.', $key) as $part) {
            if (is_array($cur) && array_key_exists($part, $cur)) {
                $cur = $cur[$part];
            } else {
                return $default;
            }
        }
        return $cur;
    }

    public static function root(): string { return (string) self::$cfg['root']; }

    public static function docroot(): string { return (string) (self::$cfg['docroot'] ?? (self::root() . '/public_html')); }

    public static function setDocroot(string $dir): void { self::$cfg['docroot'] = rtrim($dir, '/'); }
}
