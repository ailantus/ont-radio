<?php
declare(strict_types=1);

/** JSON API + orijinal uyumluluk uçları. */
final class ApiRoutes
{
    public static function register(Router $r): void
    {
    // ---- Orijinal ONT RADIO uyumluluğu ----
    // --- tek paylaşılabilir yayın linki ---
    $r->get('/stream-radio', fn() => Audio::serveCurrent());
    $r->get('/stream.radio', fn() => Audio::serveCurrent());
    $r->get('/listen', fn() => Audio::serveCurrent());
    $r->get('/radio-stream', fn() => Audio::serveCurrent());
    $r->get('/stream-radio.m3u', fn() => ont_m3u_output());
    $r->get('/stream.m3u', fn() => ont_m3u_output());
    $r->get('/stream-radio.pls', fn() => ont_pls_output());
    $r->get('/stream.pls', fn() => ont_pls_output());
    $r->get('/stream', fn() => Audio::serve($_GET['id'] ?? $_GET['file_id'] ?? ''));
    $r->get('/stream.php', fn() => Audio::serve($_GET['id'] ?? $_GET['file_id'] ?? ''));
    $r->get('/playlist', fn() => json_out(['ok' => true, 'tracks' => Radio::playableTracks()], 200, ['Access-Control-Allow-Origin' => '*']));
    $r->get('/playlist.php', fn() => json_out(['ok' => true, 'tracks' => Radio::playableTracks()], 200, ['Access-Control-Allow-Origin' => '*']));
    $r->get('/state', fn() => ont_state_output());
    $r->get('/state.php', fn() => ont_state_output());
    $r->get('/control', fn() => json_error('POST gerekli', 405));
    $r->post('/control', fn() => ont_control_post());
    $r->post('/control.php', fn() => ont_control_post());

    // ---- JSON Üyelik (Android/native istemciler) ----
    $r->post('/api/auth/register', function () {
        if (!Settings::bool('registration_open')) json_error('Yeni üyelikler kapalı', 403);
        if (!RateLimit::hit('register', client_ip(), 3, 900)) json_error('Çok fazla deneme. Bekleyin.', 429);
        $b = request_body();
        $email = (string) ($b['email'] ?? ''); $username = (string) ($b['username'] ?? '');
        $password = (string) ($b['password'] ?? ''); $display = (string) ($b['display_name'] ?? '');
        if ($password !== (string) ($b['password2'] ?? $password)) json_error('Şifreler eşleşmiyor');
        $res = Auth::register($email, $username, $password, $display);
        if (!$res['ok']) json_error($res['error'] ?? 'Kayıt başarısız', 400);
        Auth::login((int) $res['id']);
        json_out(['ok' => true, 'user' => ont_public_user(Auth::user()), 'csrf' => Auth::csrf()]);
    });
    $r->post('/api/auth/login', function () {
        $b = request_body();
        $login = trim((string) ($b['login'] ?? $b['email'] ?? $b['username'] ?? ''));
        if (!RateLimit::hit('login', client_ip() . ':' . strtolower($login), 5, 300)) json_error('Çok fazla deneme. Bekleyin.', 429);
        $password = (string) ($b['password'] ?? '');
        if (!Auth::attempt($login, $password)) json_error('E-posta/kullanıcı adı veya şifre hatalı.', 401);
        $u = Auth::user();
        json_out(['ok' => true, 'user' => ont_public_user($u), 'csrf' => Auth::csrf(), 'role' => $u['role'] ?? 'user', 'is_admin' => Auth::isAdmin(), 'is_dj' => Auth::isDj()]);
    });
    $r->post('/api/auth/logout', function () { Auth::logout(); json_out(['ok' => true]); });
    $r->get('/api/auth/me', fn() => json_out(['ok' => true, 'user' => ont_public_user(Auth::user()), 'csrf' => Auth::csrf(), 'is_admin' => Auth::isAdmin(), 'is_dj' => Auth::isDj()]));

    // ---- Genel API ----
    $r->get('/api', fn() => json_out(['ok' => true, 'name' => Settings::get('station_name'), 'version' => '1.0']));
    $r->get('/api/health', fn() => json_out(['ok' => true, 'time' => microtime(true)]));
    $r->get('/api/csrf', fn() => json_out(['ok' => true, 'csrf' => Auth::csrf()]));
    $r->get('/api/me', fn() => json_out(['ok' => true, 'user' => ont_public_user(Auth::user()), 'csrf' => Auth::csrf()]));
    $r->get('/api/state', fn() => ont_state_output());
    $r->get('/api/now-playing', fn() => ont_state_output());
    $r->get('/api/playlist', fn() => json_out(['ok' => true, 'tracks' => Radio::playableTracks()], 200, ['Access-Control-Allow-Origin' => '*']));
    $r->get('/api/site-state.json', fn() => json_out(['ok' => true, 'state' => Radio::state()], 200, ['Access-Control-Allow-Origin' => '*']));
    $r->get('/api/stats', fn() => ont_stats_output());
    $r->get('/api/listeners', fn() => json_out(['ok' => true, 'listeners' => Radio::listenerCount()]));
    $r->get('/api/track/{id}', fn($p) => ont_track_output((int) $p['id']));

    // dinleme heartbeat
    $r->post('/api/listen', function () {
        $body = request_body();
        Radio::heartbeat(Auth::listenerId(), Auth::id(), !empty($body['playing']));
        json_out(['ok' => true, 'listeners' => Radio::listenerCount()]);
    });

    // kontrol (DJ/admin)
    $r->post('/api/control', fn() => ont_control_post());

    // şarkı beğeni (üye)
    $r->post('/api/like', function () {
        Auth::requireLogin();
        $body = request_body();
        $trackId = (int) ($body['track_id'] ?? 0);
        if (!$trackId || !Db::value('SELECT COUNT(*) FROM `tracks` WHERE `id`=?', [$trackId], 0)) json_error('Parça bulunamadı', 404);
        $like = !empty($body['like']);
        if ($like) Db::replace('likes', ['user_id' => Auth::id(), 'track_id' => $trackId, 'created_at' => time()]);
        else Db::run('DELETE FROM `likes` WHERE `user_id`=? AND `track_id`=?', [Auth::id(), $trackId]);
        json_out(['ok' => true, 'liked' => $like, 'likes' => Radio::likeCount($trackId)]);
    });

    // oyla atla (üye)
    $r->post('/api/vote-skip', function () {
        Auth::requireLogin();
        if (!Settings::bool('vote_to_skip')) json_error('Oyla atla kapalı', 403);
        $body = request_body();
        $trackId = (int) ($body['track_id'] ?? 0);
        $state = Radio::state();
        if (!$trackId) $trackId = (int) $state['track_id'];
        if ($trackId !== (int) $state['track_id']) json_error('Sadece çalan parçaya oy verilebilir', 400);
        Db::replace('skip_votes', ['user_id' => Auth::id(), 'track_id' => $trackId, 'created_at' => time()]);
        $votes = (int) Db::value('SELECT COUNT(*) FROM `skip_votes` WHERE `track_id`=?', [$trackId], 0);
        $need = max(1, Settings::int('vote_skip_need', 2));
        $listeners = max(1, Radio::listenerCount());
        $threshold = max($need, (int) ceil($listeners / 2));
        $skipped = false;
        if ($votes >= $threshold) {
            $new = Radio::control('next', [], Auth::id(), Auth::listenerId());
            Db::run('DELETE FROM `skip_votes` WHERE `track_id`=?', [$trackId]);
            $skipped = true;
            $state = $new;
        }
        json_out(['ok' => true, 'votes' => $votes, 'threshold' => $threshold, 'skipped' => $skipped, 'state' => $state]);
    });

    // şarkı isteği (üye)
    $r->post('/api/request', function () {
        Auth::requireLogin();
        if (!Settings::bool('requests_enabled')) json_error('Şarkı istekleri kapalı', 403);
        if (!RateLimit::hit('request', (string) Auth::id(), 5, 300)) json_error('Çok fazla istek. Biraz bekleyin.', 429);
        $body = request_body();
        $trackId = (int) ($body['track_id'] ?? 0);
        $title = trim((string) ($body['title'] ?? ''));
        $artist = trim((string) ($body['artist'] ?? ''));
        $message = trim((string) ($body['message'] ?? ''));
        if (!$trackId && $title === '') json_error('Parça seçin veya başlık girin');
        if ($trackId && !Db::value('SELECT COUNT(*) FROM `tracks` WHERE `id`=? AND `enabled`=1', [$trackId], 0)) json_error('Parça bulunamadı', 404);
        if (mb_strlen($title) > 255 || mb_strlen($artist) > 255 || mb_strlen($message) > 1000) json_error('Alan çok uzun');
        $id = Db::insert('requests', [
            'user_id' => Auth::id(), 'track_id' => $trackId ?: null, 'artist' => $artist, 'title' => $title,
            'message' => $message ?: null, 'status' => 'pending', 'created_at' => time(),
        ]);
        // yöneticilere bildir
        foreach (Db::all("SELECT `id` FROM `users` WHERE `role`='admin'") as $admin) {
            Notify::add((int) $admin['id'], 'request', 'Yeni şarkı isteği', '/admin/istekler');
        }
        json_out(['ok' => true, 'id' => $id]);
    });

    // sohbet (shoutbox)
    $r->get('/api/shoutbox', function () {
        $since = (int) ($_GET['since'] ?? 0);
        $limit = min(100, max(1, (int) ($_GET['limit'] ?? 50)));
        if ($since > 0) {
            $rows = Db::all('SELECT s.*, u.`display_name`, u.`username`, u.`avatar_path`, u.`role` FROM `shouts` s LEFT JOIN `users` u ON u.id=s.user_id WHERE s.hidden=0 AND s.id>? ORDER BY s.id ASC LIMIT ' . $limit, [$since]);
        } else {
            $rows = array_reverse(Db::all('SELECT s.*, u.`display_name`, u.`username`, u.`avatar_path`, u.`role` FROM `shouts` s LEFT JOIN `users` u ON u.id=s.user_id WHERE s.hidden=0 ORDER BY s.id DESC LIMIT ' . $limit));
        }
        json_out(['ok' => true, 'shouts' => $rows, 'enabled' => Settings::bool('shoutbox_enabled')]);
    });

    $r->post('/api/shoutbox', function () {
        Auth::requireLogin();
        if (!Settings::bool('shoutbox_enabled')) json_error('Sohbet kapalı', 403);
        $body = request_body();
        $message = trim((string) ($body['message'] ?? ''));
        $max = Settings::int('shout_max_len', 200);
        if ($message === '' || mb_strlen($message) > $max) json_error("Mesaj 1-{$max} karakter olmalı");
        if (!RateLimit::hit('shout', (string) Auth::id(), 4, 5)) json_error('Çok hızlı mesaj. Biraz bekleyin.', 429);
        // banned zaten user() kontrolünde
        $id = Db::insert('shouts', ['user_id' => Auth::id(), 'message' => $message, 'hidden' => 0, 'ip' => client_ip(), 'created_at' => time()]);
        $row = Db::one('SELECT s.*, u.`display_name`, u.`username`, u.`avatar_path`, u.`role` FROM `shouts` s LEFT JOIN `users` u ON u.id=s.user_id WHERE s.id=?', [$id]);
        json_out(['ok' => true, 'shout' => $row]);
    });

    // haber yorumları API
    $r->get('/api/news/{id}/comments', function ($p) {
        $rows = Db::all('SELECT c.*, u.`display_name`, u.`username`, u.`avatar_path` FROM `news_comments` c LEFT JOIN `users` u ON u.id=c.user_id WHERE c.news_id=? AND c.hidden=0 ORDER BY c.created_at ASC', [(int) $p['id']]);
        json_out(['ok' => true, 'comments' => $rows]);
    });

    // üye favorileri API
    $r->get('/api/me/favorites', function () {
        Auth::requireLogin();
        $rows = Db::all('SELECT t.`id`,t.`title`,t.`artist` FROM `likes` l JOIN `tracks` t ON t.id=l.track_id WHERE l.user_id=? ORDER BY l.created_at DESC', [Auth::id()]);
        json_out(['ok' => true, 'favorites' => $rows]);
    });

    $r->get('/api/me/requests', function () {
        Auth::requireLogin(); json_out(['ok' => true, 'requests' => Db::all('SELECT r.*, t.`title` AS track_title, t.`artist` AS track_artist FROM `requests` r LEFT JOIN `tracks` t ON t.id=r.track_id WHERE r.user_id=? ORDER BY r.created_at DESC LIMIT 100', [Auth::id()])]);
    });

    // üye profil/şifre JSON (native istemci)
    $r->post('/api/me/profile', function () {
        Auth::requireLogin(); $id = Auth::id(); $b = request_body();
        $display = trim((string) ($b['display_name'] ?? '')); $bio = trim((string) ($b['bio'] ?? '')); $email = trim(mb_strtolower((string) ($b['email'] ?? ''), 'UTF-8'));
        if ($display === '' || mb_strlen($display) > 80) json_error('Görünen ad 1-80 karakter');
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) json_error('Geçersiz e-posta');
        $cur = Db::one('SELECT `email` FROM `users` WHERE `id`=?', [$id]);
        $newEmail = $email !== '' ? $email : ($cur['email'] ?? '');
        Db::run('UPDATE `users` SET `display_name`=?, `bio`=?, `email`=? WHERE `id`=?', [$display, $bio, $newEmail, $id]);
        Auth::reload(); json_out(['ok' => true, 'user' => ont_public_user(Auth::user())]);
    });
    $r->post('/api/me/password', function () {
        Auth::requireLogin(); $id = Auth::id(); $b = request_body();
        $current = (string) ($b['current'] ?? ''); $new = (string) ($b['new'] ?? $b['password'] ?? '');
        $u = Db::one('SELECT `password_hash` FROM `users` WHERE `id`=?', [$id]);
        if (!$u || !password_verify($current, $u['password_hash'])) json_error('Mevcut şifre hatalı', 400);
        if (strlen($new) < 8) json_error('Yeni şifre en az 8 karakter');
        Db::run('UPDATE `users` SET `password_hash`=? WHERE `id`=?', [password_hash($new, PASSWORD_DEFAULT), $id]);
        json_out(['ok' => true]);
    });

    // bildirimler
    $r->get('/api/me/notifications' , function () {
        Auth::requireLogin();
        $rows = Db::all('SELECT * FROM `notifications` WHERE `user_id`=? ORDER BY `created_at` DESC LIMIT 50', [Auth::id()]);
        json_out(['ok' => true, 'notifications' => $rows, 'unread' => Notify::unreadCount((int) Auth::id())]);
    });

    ApiAdmin::register($r);
    }
}

/** /state çıktısı. */
function ont_state_output(): never
{
    $tracks = Radio::playableTracks();
    $state = Radio::state();
    $byId = [];
    foreach ($tracks as $t) $byId[$t['id']] = $t;
    $current = $byId[$state['track_id']] ?? null;
    json_out([
        'ok' => true,
        'playing' => $state['playing'],
        'track_id' => $state['track_id'],
        'position' => $state['position'],
        'updated_at' => $state['updated_at'],
        'order' => $state['order'],
        'current' => $current,
        'tracks' => $tracks,
        'listeners' => Radio::listenerCount(),
        'server_time' => microtime(true),
    ], 200, ['Access-Control-Allow-Origin' => '*']);
}

/** /control işleyici. */
function ont_control_post(): never
{
    Auth::requireDj();
    $body = request_body();
    $action = (string) ($body['action'] ?? '');
    $allowed = ['play', 'pause', 'toggle', 'next', 'prev', 'select', 'seek', 'sync', 'shuffle'];
    if (!in_array($action, $allowed, true)) json_error('unknown action', 400);
    try {
        $state = Radio::control($action, $body, Auth::id(), Auth::listenerId());
    } catch (InvalidArgumentException $e) {
        json_error('unknown action', 400);
    }
    json_out(['ok' => true, 'state' => $state, 'server_time' => microtime(true)]);
}

/** M3U yayın listesi. */
function ont_m3u_output(): never
{
    $name = Settings::get('station_name', 'ONT RADIO');
    $url = base_url() . '/stream-radio';
    header('Content-Type: audio/x-mpegurl; charset=utf-8');
    header('Content-Disposition: inline; filename="ont-radio.m3u"');
    header('Cache-Control: no-store');
    echo "#EXTM3U\n#EXTINF:-1," . $name . "\n" . $url . "\n";
    exit;
}

/** PLS yayın listesi. */
function ont_pls_output(): never
{
    $name = Settings::get('station_name', 'ONT RADIO');
    $url = base_url() . '/stream-radio';
    header('Content-Type: audio/x-scpls; charset=utf-8');
    header('Content-Disposition: inline; filename="ont-radio.pls"');
    header('Cache-Control: no-store');
    echo "[playlist]\nFile1=" . $url . "\nTitle1=" . $name . "\nLength1=-1\nNumberOfEntries=1\nVersion=2\n";
    exit;
}

function ont_stats_output(): never
{
    json_out([
        'ok' => true,
        'listeners' => Radio::listenerCount(),
        'total_plays' => (int) Db::value('SELECT COUNT(*) FROM `play_events`', [], 0),
        'total_members' => (int) Db::value('SELECT COUNT(*) FROM `users`', [], 0),
        'total_tracks' => (int) Db::value('SELECT COUNT(*) FROM `tracks` WHERE `enabled`=1', [], 0),
        'total_shouts' => (int) Db::value('SELECT COUNT(*) FROM `shouts` WHERE `hidden`=0', [], 0),
    ]);
}

function ont_track_output(int $id): never
{
    $t = Radio::track($id);
    if (!$t) json_error('Parça bulunamadı', 404);
    json_out(['ok' => true, 'track' => [
        'id' => $t['id'], 'title' => $t['title'], 'artist' => $t['artist'], 'album' => $t['album'] ?? null,
        'genre' => $t['genre'] ?? null, 'duration' => $t['duration'], 'plays' => $t['plays'],
        'likes' => Radio::likeCount($t['id']), 'cover' => Radio::coverUrl($t), 'stream_url' => base_url() . '/stream?id=' . $t['id'],
        'source' => $t['source'],
    ]]);
}

/** Üye için herkese açık güvenli alanlar. */
function ont_public_user(?array $u): ?array
{
    if (!$u) return null;
    return [
        'id' => (int) $u['id'], 'username' => $u['username'], 'display_name' => $u['display_name'],
        'role' => $u['role'], 'avatar' => ont_avatar_url($u['avatar_path'] ?? null),
        'bio' => $u['bio'] ?? null, 'email' => $u['email'] ?? null,
    ];
}

function ont_avatar_url(?string $path): string
{
    if ($path) return base_url() . '/uploads/images/' . $path;
    return base_url() . '/assets/avatar-default.svg';
}
