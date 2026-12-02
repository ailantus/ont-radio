<?php
declare(strict_types=1);

/** Site ayarları (anahtar-değer) veritabanında. */
final class Settings
{
    private static array $cache = [];
    private static bool $loaded = false;

    public static function defaults(): array
    {
        return [
            'station_name'      => 'ONT RADIO',
            'tagline'           => 'Senin müziğin, senin radyon',
            'description'       => 'Üye olun, kontrol panelinden yönetin, şarkı isteyin, sohbet edin.',
            'logo_path'         => '',
            'accent_color'      => '#e11d48',
            'contact_email'     => '',
            'announcement'      => '',
            'registration_open' => '1',
            'shoutbox_enabled'  => '1',
            'requests_enabled'  => '1',
            'vote_to_skip'      => '1',
            'vote_skip_need'    => '2',
            'stream_url'        => '',
            'timezone'          => 'Europe/Istanbul',
            'footer_text'       => 'ONT RADIO',
            'shout_max_len'     => '200',
        ];
    }

    private static function load(): void
    {
        if (self::$loaded) return;
        self::$cache = self::defaults();
        try {
            foreach (Db::all('SELECT `key`,`value` FROM `settings`') as $row) {
                self::$cache[$row['key']] = $row['value'];
            }
        } catch (Throwable $e) { /* tablo henüz yok */ }
        // env/config ezmesi
        $stream = (string) Config::get('stream_url', '');
        if ($stream !== '' && self::$cache['stream_url'] === '') self::$cache['stream_url'] = $stream;
        self::$loaded = true;
    }

    public static function get(string $key, ?string $default = null): string
    {
        self::load();
        return self::$cache[$key] ?? ($default ?? '');
    }

    public static function bool(string $key): bool { return self::get($key) === '1' || self::get($key) === 'true'; }

    public static function int(string $key, int $default = 0): int { $v = self::get($key); return $v === '' ? $default : (int) $v; }

    public static function set(string $key, string $value): void
    {
        self::load();
        Db::replace('settings', ['key' => $key, 'value' => $value]);
        self::$cache[$key] = $value;
    }

    public static function all(): array { self::load(); return self::$cache; }

    public static function flush(): void { self::$loaded = false; self::$cache = []; }
}
