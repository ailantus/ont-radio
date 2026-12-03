<?php
declare(strict_types=1);

/** JSON yönetim API (Android/native istemciler). Auth::requireAdmin + CSRF (router). */
final class ApiAdmin
{
    public static function register(Router $r): void
    {
        $r->get('/api/admin/stats', function () { Auth::requireAdmin(); json_out(['ok' => true, 'stats' => self::stats()]); });

        // --- Parçalar ---
        $r->get('/api/admin/tracks', function () { Auth::requireAdmin(); json_out(['ok' => true, 'tracks' => self::tracks()]); });
        $r->post('/api/admin/tracks', function () { Auth::requireAdmin(); $id = self::saveTrack(null, request_body()); json_out(['ok' => true, 'id' => $id]); });
        $r->post('/api/admin/tracks/{id}', function ($p) { Auth::requireAdmin(); self::saveTrack((int) $p['id'], request_body()); json_out(['ok' => true]); });
        $r->post('/api/admin/tracks/{id}/delete', function ($p) { Auth::requireAdmin(); $id = (int) $p['id']; Db::run('DELETE FROM `tracks` WHERE `id`=?', [$id]); Db::run('DELETE FROM `likes` WHERE `track_id`=?', [$id]); Db::run('DELETE FROM `playlist_tracks` WHERE `track_id`=?', [$id]); json_out(['ok' => true]); });
        $r->post('/api/admin/tracks/{id}/toggle', function ($p) { Auth::requireAdmin(); Db::run('UPDATE `tracks` SET `enabled`=1-`enabled`, `updated_at`=? WHERE `id`=?', [time(), (int) $p['id']]); json_out(['ok' => true]); });

        // --- İstekler ---
        $r->get('/api/admin/requests', function () { Auth::requireAdmin(); json_out(['ok' => true, 'requests' => self::requests()]); });
        $r->post('/api/admin/requests/{id}/approve', function ($p) { Auth::requireAdmin(); $id = (int) $p['id']; $req = Db::one('SELECT * FROM `requests` WHERE `id`=?', [$id]); Db::run("UPDATE `requests` SET `status`='approved', `handled_at`=?, `handled_by`=? WHERE `id`=?", [time(), Auth::id(), $id]); if ($req && $req['track_id'] && Db::value('SELECT COUNT(*) FROM `tracks` WHERE `id`=? AND `enabled`=1', [(int) $req['track_id']], 0)) Radio::queueNext((int) $req['track_id']); if ($req && $req['user_id']) Notify::add((int) $req['user_id'], 'request', 'Şarkı isteğiniz onaylandı', '/panel/istekler'); json_out(['ok' => true]); });
        $r->post('/api/admin/requests/{id}/reject', function ($p) { Auth::requireAdmin(); $id = (int) $p['id']; $req = Db::one('SELECT * FROM `requests` WHERE `id`=?', [$id]); Db::run("UPDATE `requests` SET `status`='rejected', `handled_at`=?, `handled_by`=? WHERE `id`=?", [time(), Auth::id(), $id]); if ($req && $req['user_id']) Notify::add((int) $req['user_id'], 'request', 'Şarkı isteğiniz reddedildi', '/panel/istekler'); json_out(['ok' => true]); });

        // --- Sohbet ---
        $r->get('/api/admin/shouts', function () { Auth::requireAdmin(); json_out(['ok' => true, 'shouts' => Db::all('SELECT s.*, u.`username`, u.`display_name` FROM `shouts` s LEFT JOIN `users` u ON u.id=s.user_id ORDER BY s.created_at DESC LIMIT 200')]); });
        $r->post('/api/admin/shouts/{id}/hide', function ($p) { Auth::requireAdmin(); Db::run('UPDATE `shouts` SET `hidden`=1-`hidden` WHERE `id`=?', [(int) $p['id']]); json_out(['ok' => true]); });
        $r->post('/api/admin/shouts/{id}/delete', function ($p) { Auth::requireAdmin(); Db::run('DELETE FROM `shouts` WHERE `id`=?', [(int) $p['id']]); json_out(['ok' => true]); });

        // --- Üyeler ---
        $r->get('/api/admin/users', function () { Auth::requireAdmin(); json_out(['ok' => true, 'users' => Db::all('SELECT `id`,`email`,`username`,`display_name`,`role`,`banned`,`created_at`,`listening_seconds` FROM `users` ORDER BY `id` DESC LIMIT 500')]); });
        $r->post('/api/admin/users/{id}/role', function ($p) { Auth::requireAdmin(); $role = in_array(request_body()['role'] ?? 'user', ['user', 'dj', 'admin'], true) ? request_body()['role'] : 'user'; Db::run('UPDATE `users` SET `role`=? WHERE `id`=?', [$role, (int) $p['id']]); json_out(['ok' => true]); });
        $r->post('/api/admin/users/{id}/ban', function ($p) { Auth::requireAdmin(); $id = (int) $p['id']; $cur = (int) Db::value('SELECT `banned` FROM `users` WHERE `id`=?', [$id], 0); Db::run('UPDATE `users` SET `banned`=? WHERE `id`=?', [$cur ? 0 : 1, $id]); json_out(['ok' => true, 'banned' => !$cur]); });
        $r->post('/api/admin/users/{id}/delete', function ($p) { Auth::requireAdmin(); Db::run('DELETE FROM `users` WHERE `id`=?', [(int) $p['id']]); json_out(['ok' => true]); });
        $r->post('/api/admin/users/{id}/password', function ($p) { Auth::requireAdmin(); $pw = (string) (request_body()['password'] ?? ''); if (strlen($pw) < 8) json_error('Şifre en az 8 karakter'); Db::run('UPDATE `users` SET `password_hash`=? WHERE `id`=?', [password_hash($pw, PASSWORD_DEFAULT), (int) $p['id']]); json_out(['ok' => true]); });

        // --- Ayarlar ---
        $r->get('/api/admin/settings', function () { Auth::requireAdmin(); json_out(['ok' => true, 'settings' => Settings::all()]); });
        $r->post('/api/admin/settings', function () {
            Auth::requireAdmin();
            $b = request_body();
            $keys = ['station_name','tagline','description','accent_color','contact_email','announcement','timezone','footer_text','stream_url','registration_open','shoutbox_enabled','requests_enabled','vote_to_skip','vote_skip_need','shout_max_len'];
            foreach ($keys as $k) if (array_key_exists($k, $b)) Settings::set($k, is_bool($b[$k]) ? ($b[$k] ? '1' : '0') : (string) $b[$k]);
            json_out(['ok' => true, 'settings' => Settings::all()]);
        });
    }

    private static function stats(): array
    {
        return [
            'users' => (int) Db::value('SELECT COUNT(*) FROM `users`', [], 0),
            'tracks' => (int) Db::value('SELECT COUNT(*) FROM `tracks` WHERE `enabled`=1', [], 0),
            'tracks_total' => (int) Db::value('SELECT COUNT(*) FROM `tracks`', [], 0),
            'shouts' => (int) Db::value('SELECT COUNT(*) FROM `shouts`', [], 0),
            'requests_pending' => (int) Db::value("SELECT COUNT(*) FROM `requests` WHERE `status`='pending'", [], 0),
            'news' => (int) Db::value('SELECT COUNT(*) FROM `news`', [], 0),
            'plays' => (int) Db::value('SELECT COUNT(*) FROM `play_events`', [], 0),
            'listeners' => Radio::listenerCount(),
        ];
    }

    private static function tracks(): array
    {
        return array_map(function ($t) {
            return ['id' => (int) $t['id'], 'source' => $t['source'], 'source_id' => $t['source_id'], 'title' => $t['title'], 'artist' => $t['artist'], 'album' => $t['album'], 'genre' => $t['genre'], 'duration' => (float) $t['duration'], 'enabled' => (int) $t['enabled'], 'plays' => (int) $t['plays']];
        }, Db::all('SELECT * FROM `tracks` ORDER BY `id` DESC LIMIT 500'));
    }

    private static function requests(): array
    {
        return Db::all("SELECT r.*, u.`username`, t.`title` AS track_title, t.`artist` AS track_artist FROM `requests` r LEFT JOIN `users` u ON u.id=r.user_id LEFT JOIN `tracks` t ON t.id=r.track_id ORDER BY CASE r.status WHEN 'pending' THEN 0 ELSE 1 END, r.created_at DESC LIMIT 200");
    }

    private static function saveTrack(?int $id, array $b): int
    {
        $data = [
            'source' => in_array($b['source'] ?? 'telegram', ['telegram', 'url', 'file', 'youtube'], true) ? $b['source'] : 'telegram',
            'source_id' => trim((string) ($b['source_id'] ?? $b['file_id'] ?? '')),
            'title' => trim((string) ($b['title'] ?? '')) ?: 'Parça',
            'artist' => trim((string) ($b['artist'] ?? '')) ?: 'Telegram',
            'album' => trim((string) ($b['album'] ?? '')) ?: null,
            'genre' => trim((string) ($b['genre'] ?? '')) ?: null,
            'duration' => max(0, (float) ($b['duration'] ?? 0)),
            'enabled' => isset($b['enabled']) ? (int) !empty($b['enabled']) : 1,
            'updated_at' => time(),
        ];
        if ($id) { Db::update('tracks', $data, '`id` = ?', [$id]); return $id; }
        $data['created_at'] = time(); $data['plays'] = 0; $data['added_by'] = Auth::id();
        return Db::insert('tracks', $data);
    }
}
