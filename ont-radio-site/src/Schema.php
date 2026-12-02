<?php
declare(strict_types=1);

/** Veritabanı şeması (SQLite + MySQL uyumlu) ve ilk veri. */
final class Schema
{
    public const SCHEMA_VERSION = 'ont-radio-1';
    
    public static function migrate(): void
    {
        // her istekte CREATE TABLE + seed YAPMA: yalnızca sürüm değişince çalış
        try {
            $cur = Db::value("SELECT `value` FROM `settings` WHERE `key` = 'schema_version'");
            if ($cur === self::SCHEMA_VERSION) return;
        } catch (Throwable $e) { /* tablo yok -> ilk kurulum */ }

        $mysql = Db::driver() === 'mysql';
        $ai = $mysql ? 'INT NOT NULL AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
        $engine = $mysql ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci' : '';

        $tables = [
            "CREATE TABLE IF NOT EXISTS `users` (
                `id` {$ai},
                `email` VARCHAR(190) NOT NULL,
                `username` VARCHAR(24) NOT NULL,
                `password_hash` VARCHAR(255) NOT NULL,
                `role` VARCHAR(16) NOT NULL DEFAULT 'user',
                `display_name` VARCHAR(80) NOT NULL DEFAULT '',
                `bio` TEXT NULL,
                `avatar_path` VARCHAR(255) NULL,
                `created_at` BIGINT NOT NULL,
                `last_seen_at` BIGINT NULL,
                `listening_seconds` BIGINT NOT NULL DEFAULT 0,
                `banned` TINYINT NOT NULL DEFAULT 0,
                `banned_reason` VARCHAR(255) NULL
            ){$engine}",

            "CREATE TABLE IF NOT EXISTS `tracks` (
                `id` {$ai},
                `source` VARCHAR(16) NOT NULL DEFAULT 'telegram',
                `source_id` TEXT NOT NULL,
                `title` VARCHAR(255) NOT NULL DEFAULT 'Parça',
                `artist` VARCHAR(255) NOT NULL DEFAULT 'Telegram',
                `album` VARCHAR(255) NULL,
                `genre` VARCHAR(80) NULL,
                `duration` DOUBLE NOT NULL DEFAULT 0,
                `cover_path` VARCHAR(255) NULL,
                `cover_url` VARCHAR(512) NULL,
                `enabled` TINYINT NOT NULL DEFAULT 1,
                `plays` BIGINT NOT NULL DEFAULT 0,
                `added_by` INT NULL,
                `created_at` BIGINT NOT NULL,
                `updated_at` BIGINT NOT NULL
            ){$engine}",

            "CREATE TABLE IF NOT EXISTS `likes` (
                `user_id` INT NOT NULL,
                `track_id` INT NOT NULL,
                `created_at` BIGINT NOT NULL,
                PRIMARY KEY (`user_id`, `track_id`)
            ){$engine}",

            "CREATE TABLE IF NOT EXISTS `requests` (
                `id` {$ai},
                `user_id` INT NULL,
                `track_id` INT NULL,
                `artist` VARCHAR(255) NOT NULL DEFAULT '',
                `title` VARCHAR(255) NOT NULL DEFAULT '',
                `message` TEXT NULL,
                `status` VARCHAR(16) NOT NULL DEFAULT 'pending',
                `admin_note` VARCHAR(255) NULL,
                `created_at` BIGINT NOT NULL,
                `handled_at` BIGINT NULL,
                `handled_by` INT NULL
            ){$engine}",

            "CREATE TABLE IF NOT EXISTS `shouts` (
                `id` {$ai},
                `user_id` INT NULL,
                `message` VARCHAR(500) NOT NULL,
                `hidden` TINYINT NOT NULL DEFAULT 0,
                `ip` VARCHAR(64) NULL,
                `created_at` BIGINT NOT NULL
            ){$engine}",

            "CREATE TABLE IF NOT EXISTS `news` (
                `id` {$ai},
                `slug` VARCHAR(120) NOT NULL,
                `title` VARCHAR(255) NOT NULL,
                `body` TEXT NOT NULL,
                `author_id` INT NULL,
                `published` TINYINT NOT NULL DEFAULT 1,
                `created_at` BIGINT NOT NULL,
                `updated_at` BIGINT NOT NULL
            ){$engine}",

            "CREATE TABLE IF NOT EXISTS `news_comments` (
                `id` {$ai},
                `news_id` INT NOT NULL,
                `user_id` INT NOT NULL,
                `body` VARCHAR(1000) NOT NULL,
                `hidden` TINYINT NOT NULL DEFAULT 0,
                `created_at` BIGINT NOT NULL
            ){$engine}",

            "CREATE TABLE IF NOT EXISTS `schedules` (
                `id` {$ai},
                `day` TINYINT NOT NULL,
                `start_time` VARCHAR(5) NOT NULL,
                `end_time` VARCHAR(5) NOT NULL,
                `title` VARCHAR(255) NOT NULL,
                `host_id` INT NULL,
                `description` TEXT NULL,
                `active` TINYINT NOT NULL DEFAULT 1
            ){$engine}",

            "CREATE TABLE IF NOT EXISTS `playlists` (
                `id` {$ai},
                `user_id` INT NOT NULL,
                `name` VARCHAR(120) NOT NULL,
                `description` TEXT NULL,
                `is_public` TINYINT NOT NULL DEFAULT 0,
                `created_at` BIGINT NOT NULL,
                `updated_at` BIGINT NOT NULL
            ){$engine}",

            "CREATE TABLE IF NOT EXISTS `playlist_tracks` (
                `playlist_id` INT NOT NULL,
                `track_id` INT NOT NULL,
                `position` INT NOT NULL DEFAULT 0,
                `added_at` BIGINT NOT NULL,
                PRIMARY KEY (`playlist_id`, `track_id`)
            ){$engine}",

            "CREATE TABLE IF NOT EXISTS `notifications` (
                `id` {$ai},
                `user_id` INT NOT NULL,
                `type` VARCHAR(32) NOT NULL,
                `message` VARCHAR(500) NOT NULL,
                `link` VARCHAR(255) NULL,
                `is_read` TINYINT NOT NULL DEFAULT 0,
                `created_at` BIGINT NOT NULL
            ){$engine}",

            "CREATE TABLE IF NOT EXISTS `play_events` (
                `id` {$ai},
                `track_id` INT NOT NULL,
                `user_id` INT NULL,
                `listener_id` VARCHAR(32) NULL,
                `created_at` BIGINT NOT NULL
            ){$engine}",

            "CREATE TABLE IF NOT EXISTS `skip_votes` (
                `user_id` INT NOT NULL,
                `track_id` INT NOT NULL,
                `created_at` BIGINT NOT NULL,
                PRIMARY KEY (`user_id`, `track_id`)
            ){$engine}",

            "CREATE TABLE IF NOT EXISTS `settings` (
                `key` VARCHAR(64) NOT NULL PRIMARY KEY,
                `value` TEXT NULL
            ){$engine}",

            "CREATE TABLE IF NOT EXISTS `radio_state` (
                `id` INT NOT NULL PRIMARY KEY,
                `json` TEXT NOT NULL
            ){$engine}",

            "CREATE TABLE IF NOT EXISTS `rate_limits` (
                `key` VARCHAR(190) NOT NULL PRIMARY KEY,
                `hits` INT NOT NULL DEFAULT 0,
                `reset_at` BIGINT NOT NULL
            ){$engine}",

            "CREATE TABLE IF NOT EXISTS `listeners` (
                `listener_id` VARCHAR(32) NOT NULL PRIMARY KEY,
                `user_id` INT NULL,
                `last_seen` BIGINT NOT NULL
            ){$engine}",
        ];

        foreach ($tables as $sql) Db::exec($sql);

        // indexler (portable CREATE INDEX)
        $indexes = [
            ['users', 'uq_users_email', ['email'], true],
            ['users', 'uq_users_username', ['username'], true],
            ['tracks', 'ix_tracks_enabled', ['enabled'], false],
            ['tracks', 'ix_tracks_artist', ['artist'], false],
            ['likes', 'ix_likes_track', ['track_id'], false],
            ['requests', 'ix_requests_status', ['status'], false],
            ['shouts', 'ix_shouts_created', ['created_at'], false],
            ['news', 'uq_news_slug', ['slug'], true],
            ['news_comments', 'ix_nc_news', ['news_id'], false],
            ['schedules', 'ix_sched_day', ['day'], false],
            ['playlists', 'ix_playlists_user', ['user_id'], false],
            ['playlist_tracks', 'ix_pt_pos', ['playlist_id', 'position'], false],
            ['notifications', 'ix_notif_user', ['user_id', 'is_read'], false],
            ['play_events', 'ix_pe_track', ['track_id', 'created_at'], false],
            ['play_events', 'ix_pe_created', ['created_at'], false],
            ['listeners', 'ix_listeners_seen', ['last_seen'], false],
        ];
        foreach ($indexes as [$table, $name, $cols, $unique]) {
            $colList = implode(',', array_map(fn($c) => '`' . $c . '`', $cols));
            $sql = 'CREATE ' . ($unique ? 'UNIQUE ' : '') . 'INDEX IF NOT EXISTS `' . $name . '` ON `' . $table . '` (' . $colList . ')';
            try { Db::exec($sql); } catch (Throwable $e) { /* zaten varsa / unique çakışması */ }
        }

        self::seed();
        try { Db::replace('settings', ['key' => 'schema_version', 'value' => self::SCHEMA_VERSION]); } catch (Throwable $e) {}
    }

    private static function seed(): void
    {
        foreach (Settings::defaults() as $k => $v) {
            if (Db::value('SELECT COUNT(*) FROM `settings` WHERE `key` = ?', [$k], 0) == 0) {
                Db::replace('settings', ['key' => $k, 'value' => $v]);
            }
        }
        Settings::flush();

        if (Db::value('SELECT COUNT(*) FROM `radio_state` WHERE `id` = 1', [], 0) == 0) {
            Db::replace('radio_state', ['id' => 1, 'json' => json_encode(Radio::emptyState(), JSON_UNESCAPED_UNICODE)]);
        }

        if ((int) Db::value('SELECT COUNT(*) FROM `news`', [], 0) === 0) {
            $now = time();
            $adminId = Db::value('SELECT `id` FROM `users` WHERE `role` = ? LIMIT 1', ['admin']);
            Db::insert('news', [
                'slug' => 'ont-radio-yeni-site',
                'title' => 'ONT RADIO yeni sitesiyle yayında!',
                'body' => "Üye olun, kendi kontrol panelinizden favorilerinizi yönetin, şarkı isteyin, sohbete katılın ve radyoyu dinleyin.\n\nBu site orijinal ONT RADIO projesinin üye kullanıcılı, kontrol panelli sürümüdür.",
                'author_id' => $adminId,
                'published' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        self::seedTracks();
    }

    public static function seedTracks(): void
    {
        if ((int) Db::value('SELECT COUNT(*) FROM `tracks`', [], 0) > 0) return;

        $candidates = [
            Config::root() . '/radio/playlist.json',
            Config::docroot() . '/radio/playlist.json',
        ];
        $raw = null;
        foreach ($candidates as $p) {
            if (is_file($p)) { $raw = file_get_contents($p); break; }
        }
        $url = (string) Config::get('telegram.playlist_url', '');
        if ($raw === null && $url !== '') { $raw = @file_get_contents($url); }
        if (!$raw) return;

        $data = json_decode($raw, true);
        $tracks = is_array($data['tracks'] ?? null) ? $data['tracks'] : [];
        $now = time();
        foreach (array_slice($tracks, 0, 200) as $t) {
            $fileId = (string) ($t['file_id'] ?? '');
            if ($fileId === '') continue;
            Db::insert('tracks', [
                'source' => 'telegram',
                'source_id' => $fileId,
                'title' => trim((string) ($t['title'] ?? 'Parça')) ?: 'Parça',
                'artist' => trim((string) ($t['artist'] ?? 'Telegram')) ?: 'Telegram',
                'duration' => max(0, (float) ($t['duration'] ?? 0)),
                'enabled' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public static function seedAdmin(string $root): void
    {
        if ((int) Db::value('SELECT COUNT(*) FROM `users` WHERE `role` = ?', ['admin'], 0) > 0) return;

        $email = (string) Config::get('admin.email', 'admin@example.com');
        $username = normalize_username((string) Config::get('admin.username', 'admin'));
        $password = (string) Config::get('admin.password', '');

        $generated = null;
        if ($password === '') {
            $password = bin2hex(random_bytes(8));
            $generated = $password;
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);
        Db::insert('users', [
            'email' => mb_strtolower($email, 'UTF-8'),
            'username' => $username,
            'password_hash' => $hash,
            'role' => 'admin',
            'display_name' => 'ONT RADIO Yönetici',
            'created_at' => time(),
            'last_seen_at' => time(),
        ]);

        if ($generated !== null) {
            $file = $root . '/data/admin-password.txt';
            @file_put_contents($file, "ONT RADIO ilk yönetici\nE-posta: {$email}\nKullanıcı adı: {$username}\nŞifre: {$generated}\nGirişten sonra şifrenizi değiştirin ve bu dosyayı silin.\n");
        }
    }
}
