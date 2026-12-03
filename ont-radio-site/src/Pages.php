<?php
declare(strict_types=1);

/** Sayfa denetleyicileri. */
final class Pages
{
    // ================= GENEL =================

    public static function home(): void
    {
        $state = Radio::state();
        $current = Radio::track((int) $state['track_id']);
        View::page('home', [
            'title' => 'Ana Sayfa',
            'state' => $state,
            'current' => $current,
            'tracksCount' => (int) Db::value('SELECT COUNT(*) FROM `tracks` WHERE `enabled`=1', [], 0),
            'membersCount' => (int) Db::value('SELECT COUNT(*) FROM `users`', [], 0),
            'listeners' => Radio::listenerCount(),
            'top' => Radio::topTracks(6, 7),
            'news' => Db::all('SELECT * FROM `news` WHERE `published`=1 ORDER BY `created_at` DESC LIMIT 3'),
            'schedules' => self::todaySchedule(),
            'shouts' => self::recentShouts(8),
            'totalPlays' => (int) Db::value('SELECT COUNT(*) FROM `play_events`', [], 0),
        ]);
    }

    public static function radio(): void
    {
        View::page('radio', ['title' => 'Radyo', 'state' => Radio::state(), 'tracks' => Radio::playableTracks()]);
    }

    public static function top(): void
    {
        View::page('top', [
            'title' => 'En Çok Dinlenenler',
            'topPlays' => Radio::topTracks(50, 0),
            'topWeek' => Radio::topTracks(20, 7),
            'topLiked' => Radio::mostLiked(20),
            'artists' => Db::all('SELECT `artist`, COUNT(*) AS c, SUM(`plays`) AS plays FROM `tracks` WHERE `enabled`=1 GROUP BY `artist` ORDER BY plays DESC LIMIT 20'),
        ]);
    }

    public static function schedule(): void
    {
        $rows = Db::all('SELECT s.*, u.`display_name` AS host_name, u.`username` AS host_username FROM `schedules` s LEFT JOIN `users` u ON u.id = s.host_id WHERE s.active=1 ORDER BY s.day ASC, s.start_time ASC');
        $byDay = array_fill(0, 7, []);
        foreach ($rows as $r) $byDay[(int) $r['day']][] = $r;
        View::page('schedule', ['title' => 'Program', 'byDay' => $byDay]);
    }

    public static function newsList(): void
    {
        $news = Db::all('SELECT n.*, u.`display_name` AS author_name, u.`username` AS author_username FROM `news` n LEFT JOIN `users` u ON u.id=n.author_id WHERE n.published=1 ORDER BY n.created_at DESC LIMIT 50');
        View::page('news_list', ['title' => 'Haberler', 'news' => $news]);
    }

    public static function newsShow(string $slug): void
    {
        $item = Db::one('SELECT n.*, u.`display_name` AS author_name, u.`username` AS author_username FROM `news` n LEFT JOIN `users` u ON u.id=n.author_id WHERE n.slug=? AND n.published=1', [$slug]);
        if (!$item) { http_response_code(404); View::page('error', ['title' => 'Bulunamadı', 'message' => 'Haber bulunamadı.', 'code' => 404]); return; }
        $comments = Db::all('SELECT c.*, u.`display_name`, u.`username`, u.`avatar_path` FROM `news_comments` c LEFT JOIN `users` u ON u.id=c.user_id WHERE c.news_id=? AND c.hidden=0 ORDER BY c.created_at ASC', [(int) $item['id']]);
        View::page('news_show', ['title' => $item['title'], 'item' => $item, 'comments' => $comments]);
    }

    public static function newsCommentPost(int $id): void
    {
        Auth::requireLogin();
        if (!Settings::bool('shoutbox_enabled')) { flash('error', 'Yorumlar kapalı.'); redirect('/haberler'); }
        $body = trim((string) ($_POST['body'] ?? ''));
        if ($body === '' || mb_strlen($body) > 1000) { flash('error', 'Yorum 1-1000 karakter olmalı.'); redirect('/haberler/' . ($_POST['slug'] ?? '')); }
        if (!RateLimit::hit('comment', (string) Auth::id(), 10, 60)) { flash('error', 'Çok hızlı yorum yapıyorsunuz.'); redirect('/haberler'); }
        Db::insert('news_comments', ['news_id' => $id, 'user_id' => Auth::id(), 'body' => $body, 'hidden' => 0, 'created_at' => time()]);
        flash('success', 'Yorumunuz eklendi.');
        redirect('/haberler/' . ($_POST['slug'] ?? '') . '#yorumlar');
    }

    public static function requests(): void
    {
        $queue = Db::all("SELECT r.*, u.`display_name` AS user_name, u.`username`, t.`title` AS track_title, t.`artist` AS track_artist
                          FROM `requests` r LEFT JOIN `users` u ON u.id=r.user_id LEFT JOIN `tracks` t ON t.id=r.track_id
                          WHERE r.status IN ('approved','pending') ORDER BY r.created_at DESC LIMIT 50");
        $tracks = Db::all('SELECT `id`,`title`,`artist` FROM `tracks` WHERE `enabled`=1 ORDER BY `title` ASC LIMIT 500');
        View::page('requests', ['title' => 'Şarkı İsteği', 'queue' => $queue, 'tracks' => $tracks, 'enabled' => Settings::bool('requests_enabled')]);
    }

    public static function shoutbox(): void
    {
        View::page('shoutbox', ['title' => 'Sohbet', 'shouts' => self::recentShouts(50), 'enabled' => Settings::bool('shoutbox_enabled')]);
    }

    public static function about(): void
    {
        View::page('about', ['title' => 'Hakkında']);
    }

    public static function playlists(): void
    {
        $items = Db::all('SELECT p.*, u.`display_name`, u.`username`, (SELECT COUNT(*) FROM `playlist_tracks` pt WHERE pt.playlist_id=p.id) AS track_count
                          FROM `playlists` p LEFT JOIN `users` u ON u.id=p.user_id WHERE p.is_public=1 ORDER BY p.updated_at DESC LIMIT 60');
        View::page('playlists', ['title' => 'Çalma Listeleri', 'items' => $items]);
    }

    public static function playlistShow(int $id): void
    {
        $pl = Db::one('SELECT p.*, u.`display_name`, u.`username` FROM `playlists` p LEFT JOIN `users` u ON u.id=p.user_id WHERE p.id=?', [$id]);
        if (!$pl) { http_response_code(404); View::page('error', ['title' => 'Bulunamadı', 'message' => 'Çalma listesi bulunamadı.', 'code' => 404]); return; }
        if (!(int) $pl['is_public'] && (int) $pl['user_id'] !== Auth::id() && !Auth::isAdmin()) { http_response_code(403); View::page('error', ['title' => 'Gizli', 'message' => 'Bu çalma listesi gizli.', 'code' => 403]); return; }
        $tracks = Db::all('SELECT t.*, pt.position FROM `playlist_tracks` pt JOIN `tracks` t ON t.id=pt.track_id WHERE pt.playlist_id=? AND t.enabled=1 ORDER BY pt.position ASC', [$id]);
        View::page('playlist_show', ['title' => $pl['name'], 'pl' => $pl, 'tracks' => $tracks]);
    }

    public static function publicProfile(string $username): void
    {
        $user = Db::one('SELECT `id`,`username`,`display_name`,`bio`,`avatar_path`,`role`,`created_at`,`listening_seconds` FROM `users` WHERE `username`=? AND `banned`=0', [normalize_username($username)]);
        if (!$user) { http_response_code(404); View::page('error', ['title' => 'Bulunamadı', 'message' => 'Üye bulunamadı.', 'code' => 404]); return; }
        $playlists = Db::all('SELECT p.*, (SELECT COUNT(*) FROM `playlist_tracks` pt WHERE pt.playlist_id=p.id) AS track_count FROM `playlists` p WHERE p.user_id=? AND p.is_public=1 ORDER BY p.updated_at DESC', [(int) $user['id']]);
        $shouts = (int) Db::value('SELECT COUNT(*) FROM `shouts` WHERE `user_id`=? AND `hidden`=0', [(int) $user['id']], 0);
        View::page('public_profile', ['title' => $user['display_name'] ?: $user['username'], 'user' => $user, 'playlists' => $playlists, 'shouts' => $shouts]);
    }

    // ================= AUTH =================

    public static function login(): void
    {
        if (Auth::check()) redirect('/panel');
        View::page('login', ['title' => 'Giriş Yap', 'next' => safe_redirect_url($_GET['next'] ?? '/', '/')]);
    }

    public static function loginPost(): void
    {
        $login = trim((string) ($_POST['login'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $next = safe_redirect_url($_POST['next'] ?? '/', '/');

        if (!RateLimit::hit('login', client_ip() . ':' . strtolower($login), 5, 300)) {
            flash('error', 'Çok fazla giriş denemesi. Lütfen birkaç dakika bekleyin.');
            redirect('/giris?next=' . u($next));
        }

        if (Auth::attempt($login, $password)) {
            // şifre yeniden hash gerekiyorsa
            $u = Auth::user();
            if ($u && password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) {
                Db::run('UPDATE `users` SET `password_hash`=? WHERE `id`=?', [password_hash($password, PASSWORD_DEFAULT), (int) $u['id']]);
            }
            flash('success', 'Hoş geldiniz!');
            redirect($next === '/' ? '/panel' : $next);
        }

        flash('error', 'E-posta/kullanıcı adı veya şifre hatalı.');
        redirect('/giris?next=' . u($next));
    }

    public static function register(): void
    {
        if (Auth::check()) redirect('/panel');
        View::page('register', ['title' => 'Üye Ol', 'open' => Settings::bool('registration_open')]);
    }

    public static function registerPost(): void
    {
        if (!Settings::bool('registration_open')) { flash('error', 'Yeni üyelikler şu anda kapalı.'); redirect('/kayit'); }

        if (!RateLimit::hit('register', client_ip(), 3, 900)) { flash('error', 'Çok fazla deneme. Lütfen bekleyin.'); redirect('/kayit'); }

        $email = (string) ($_POST['email'] ?? '');
        $username = (string) ($_POST['username'] ?? '');
        $password = (string) ($_POST['password'] ?? '');
        $password2 = (string) ($_POST['password2'] ?? '');
        $display = (string) ($_POST['display_name'] ?? '');

        if ($password !== $password2) { flash('error', 'Şifreler eşleşmiyor.'); redirect('/kayit'); }

        $res = Auth::register($email, $username, $password, $display);
        if (!$res['ok']) { flash('error', $res['error'] ?? 'Kayıt başarısız.'); redirect('/kayit'); }

        Auth::login((int) $res['id']);
        flash('success', 'Üyeliğiniz oluşturuldu. Hoş geldiniz!');
        redirect('/panel');
    }

    public static function logoutPost(): void
    {
        Auth::verifyCsrf();
        Auth::logout();
        redirect('/');
    }

    // ================= ÜYE PANELİ =================

    public static function panelDashboard(): void
    {
        Auth::requireLogin();
        $id = Auth::id();
        View::page('panel.dashboard', [
            'title' => 'Kontrol Paneli',
            'user' => Auth::user(),
            'stats' => [
                'favorites' => (int) Db::value('SELECT COUNT(*) FROM `likes` WHERE `user_id`=?', [$id], 0),
                'playlists' => (int) Db::value('SELECT COUNT(*) FROM `playlists` WHERE `user_id`=?', [$id], 0),
                'requests' => (int) Db::value('SELECT COUNT(*) FROM `requests` WHERE `user_id`=?', [$id], 0),
                'shouts' => (int) Db::value('SELECT COUNT(*) FROM `shouts` WHERE `user_id`=? AND `hidden`=0', [$id], 0),
                'listening' => (int) (Db::value('SELECT `listening_seconds` FROM `users` WHERE `id`=?', [$id], 0)),
            ],
            'unread' => Notify::unreadCount($id),
            'notifications' => Db::all('SELECT * FROM `notifications` WHERE `user_id`=? ORDER BY `created_at` DESC LIMIT 5', [$id]),
            'isDj' => Auth::isDj(),
            'isAdmin' => Auth::isAdmin(),
        ], 'panel_layout');
    }

    public static function panelProfile(): void
    {
        Auth::requireLogin();
        View::page('panel.profile', ['title' => 'Profilim', 'user' => Auth::user()], 'panel_layout');
    }

    public static function panelProfilePost(): void
    {
        Auth::requireLogin();
        $id = Auth::id();
        $display = trim((string) ($_POST['display_name'] ?? ''));
        $bio = trim((string) ($_POST['bio'] ?? ''));
        $email = trim(mb_strtolower((string) ($_POST['email'] ?? ''), 'UTF-8'));

        if ($display === '' || mb_strlen($display) > 80) { flash('error', 'Görünen ad 1-80 karakter olmalı.'); redirect('/panel/profil'); }
        if (mb_strlen($bio) > 1000) { flash('error', 'Bio en fazla 1000 karakter.'); redirect('/panel/profil'); }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { flash('error', 'Geçerli e-posta girin.'); redirect('/panel/profil'); }
        $other = Db::value('SELECT COUNT(*) FROM `users` WHERE `email`=? AND `id`<>?', [$email, $id], 0);
        if ($other) { flash('error', 'Bu e-posta başka bir üyede kayıtlı.'); redirect('/panel/profil'); }

        Db::run('UPDATE `users` SET `display_name`=?, `bio`=?, `email`=? WHERE `id`=?', [$display, $bio, $email, $id]);

        // avatar yükleme
        if (!empty($_FILES['avatar']['tmp_name']) && is_uploaded_file($_FILES['avatar']['tmp_name'])) {
            $file = $_FILES['avatar'];
            if ((int) $file['size'] > (int) Config::get('uploads.image_max_bytes', 5 * 1024 * 1024)) { flash('error', 'Görsel çok büyük (en fazla 5 MB).'); redirect('/panel/profil'); }
            $name = self::saveImage($file['tmp_name'], $file['name'] ?? '', 'avatars');
            if ($name) {
                Db::run('UPDATE `users` SET `avatar_path`=? WHERE `id`=?', [$name, $id]);
            } else { flash('error', 'Görsel yüklenemedi (JPG/PNG/WEBP/GIF).'); }
        }

        Auth::reload();
        flash('success', 'Profiliniz güncellendi.');
        redirect('/panel/profil');
    }

    public static function panelPassword(): void
    {
        Auth::requireLogin();
        View::page('panel.password', ['title' => 'Şifre Değiştir'], 'panel_layout');
    }

    public static function panelPasswordPost(): void
    {
        Auth::requireLogin();
        $id = Auth::id();
        $current = (string) ($_POST['current'] ?? '');
        $new = (string) ($_POST['new'] ?? '');
        $new2 = (string) ($_POST['new2'] ?? '');

        $user = Db::one('SELECT `password_hash` FROM `users` WHERE `id`=?', [$id]);
        if (!$user || !password_verify($current, $user['password_hash'])) { flash('error', 'Mevcut şifre hatalı.'); redirect('/panel/sifre'); }
        if (strlen($new) < 8) { flash('error', 'Yeni şifre en az 8 karakter olmalı.'); redirect('/panel/sifre'); }
        if ($new !== $new2) { flash('error', 'Yeni şifreler eşleşmiyor.'); redirect('/panel/sifre'); }

        Db::run('UPDATE `users` SET `password_hash`=? WHERE `id`=?', [password_hash($new, PASSWORD_DEFAULT), $id]);
        flash('success', 'Şifreniz değiştirildi.');
        redirect('/panel/sifre');
    }

    public static function panelFavorites(): void
    {
        Auth::requireLogin();
        $id = Auth::id();
        $tracks = Db::all('SELECT t.* FROM `likes` l JOIN `tracks` t ON t.id=l.track_id WHERE l.user_id=? AND t.enabled=1 ORDER BY l.created_at DESC', [$id]);
        View::page('panel.favorites', ['title' => 'Favorilerim', 'tracks' => $tracks], 'panel_layout');
    }

    public static function panelPlaylists(): void
    {
        Auth::requireLogin();
        $id = Auth::id();
        $items = Db::all('SELECT p.*, (SELECT COUNT(*) FROM `playlist_tracks` pt WHERE pt.playlist_id=p.id) AS track_count FROM `playlists` p WHERE p.user_id=? ORDER BY p.updated_at DESC', [$id]);
        View::page('panel.playlists', ['title' => 'Çalma Listelerim', 'items' => $items], 'panel_layout');
    }

    public static function panelPlaylistCreate(): void
    {
        Auth::requireLogin();
        $name = trim((string) ($_POST['name'] ?? ''));
        if ($name === '' || mb_strlen($name) > 120) { flash('error', 'Liste adı 1-120 karakter olmalı.'); redirect('/panel/calma-listeleri'); }
        $now = time();
        $id = Db::insert('playlists', [
            'user_id' => Auth::id(),
            'name' => $name,
            'description' => trim((string) ($_POST['description'] ?? '')),
            'is_public' => isset($_POST['is_public']) ? 1 : 0,
            'created_at' => $now, 'updated_at' => $now,
        ]);
        flash('success', 'Çalma listesi oluşturuldu.');
        redirect('/panel/calma-listeleri/' . $id);
    }

    private static function ownedPlaylist(int $id): ?array
    {
        $pl = Db::one('SELECT * FROM `playlists` WHERE `id`=?', [$id]);
        if (!$pl) return null;
        if ((int) $pl['user_id'] !== Auth::id() && !Auth::isAdmin()) return null;
        return $pl;
    }

    public static function panelPlaylistShow(int $id): void
    {
        Auth::requireLogin();
        $pl = self::ownedPlaylist($id);
        if (!$pl) { http_response_code(403); View::page('error', ['title' => 'Yetki yok', 'message' => 'Bu listeye erişiminiz yok.', 'code' => 403], 'panel_layout'); return; }
        $tracks = Db::all('SELECT t.*, pt.position FROM `playlist_tracks` pt JOIN `tracks` t ON t.id=pt.track_id WHERE pt.playlist_id=? ORDER BY pt.position ASC', [$id]);
        $allTracks = Db::all('SELECT `id`,`title`,`artist` FROM `tracks` WHERE `enabled`=1 ORDER BY `title` ASC LIMIT 500');
        View::page('panel.playlist_show', ['title' => $pl['name'], 'pl' => $pl, 'tracks' => $tracks, 'allTracks' => $allTracks], 'panel_layout');
    }

    public static function panelPlaylistUpdate(int $id): void
    {
        Auth::requireLogin();
        $pl = self::ownedPlaylist($id);
        if (!$pl) { flash('error', 'Yetki yok.'); redirect('/panel/calma-listeleri'); }
        $name = trim((string) ($_POST['name'] ?? ''));
        if ($name === '') { flash('error', 'Ad boş olamaz.'); redirect('/panel/calma-listeleri/' . $id); }
        Db::run('UPDATE `playlists` SET `name`=?, `description`=?, `is_public`=?, `updated_at`=? WHERE `id`=?',
            [$name, trim((string) ($_POST['description'] ?? '')), isset($_POST['is_public']) ? 1 : 0, time(), $id]);
        flash('success', 'Liste güncellendi.');
        redirect('/panel/calma-listeleri/' . $id);
    }

    public static function panelPlaylistDelete(int $id): void
    {
        Auth::requireLogin();
        $pl = self::ownedPlaylist($id);
        if (!$pl) { flash('error', 'Yetki yok.'); redirect('/panel/calma-listeleri'); }
        Db::run('DELETE FROM `playlist_tracks` WHERE `playlist_id`=?', [$id]);
        Db::run('DELETE FROM `playlists` WHERE `id`=?', [$id]);
        flash('success', 'Liste silindi.');
        redirect('/panel/calma-listeleri');
    }

    public static function panelPlaylistAddTrack(int $id): void
    {
        Auth::requireLogin();
        $pl = self::ownedPlaylist($id);
        if (!$pl) { flash('error', 'Yetki yok.'); redirect('/panel/calma-listeleri'); }
        $trackId = (int) ($_POST['track_id'] ?? 0);
        if ($trackId && Db::value('SELECT COUNT(*) FROM `tracks` WHERE `id`=? AND `enabled`=1', [$trackId], 0)) {
            $pos = (int) Db::value('SELECT COALESCE(MAX(`position`),0)+1 FROM `playlist_tracks` WHERE `playlist_id`=?', [$id], 0);
            Db::replace('playlist_tracks', ['playlist_id' => $id, 'track_id' => $trackId, 'position' => $pos, 'added_at' => time()]);
            Db::run('UPDATE `playlists` SET `updated_at`=? WHERE `id`=?', [time(), $id]);
            flash('success', 'Parça eklendi.');
        } else flash('error', 'Parça bulunamadı.');
        redirect('/panel/calma-listeleri/' . $id);
    }

    public static function panelPlaylistRemoveTrack(int $id): void
    {
        Auth::requireLogin();
        $pl = self::ownedPlaylist($id);
        if (!$pl) { flash('error', 'Yetki yok.'); redirect('/panel/calma-listeleri'); }
        Db::run('DELETE FROM `playlist_tracks` WHERE `playlist_id`=? AND `track_id`=?', [$id, (int) ($_POST['track_id'] ?? 0)]);
        Db::run('UPDATE `playlists` SET `updated_at`=? WHERE `id`=?', [time(), $id]);
        redirect('/panel/calma-listeleri/' . $id);
    }

    public static function panelRequests(): void
    {
        Auth::requireLogin();
        $id = Auth::id();
        $items = Db::all('SELECT r.*, t.`title` AS track_title, t.`artist` AS track_artist FROM `requests` r LEFT JOIN `tracks` t ON t.id=r.track_id WHERE r.user_id=? ORDER BY r.created_at DESC LIMIT 100', [$id]);
        View::page('panel.requests', ['title' => 'Şarkı İsteklerim', 'items' => $items], 'panel_layout');
    }

    public static function panelHistory(): void
    {
        Auth::requireLogin();
        $id = Auth::id();
        $rows = Db::all('SELECT t.`title`, t.`artist`, t.`id`, pe.`created_at`, t.* FROM `play_events` pe JOIN `tracks` t ON t.id=pe.track_id WHERE pe.user_id=? ORDER BY pe.created_at DESC LIMIT 100', [$id]);
        View::page('panel.history', ['title' => 'Dinleme Geçmişim', 'rows' => $rows], 'panel_layout');
    }

    public static function panelNotifications(): void
    {
        Auth::requireLogin();
        $id = Auth::id();
        $items = Db::all('SELECT * FROM `notifications` WHERE `user_id`=? ORDER BY `created_at` DESC LIMIT 100', [$id]);
        View::page('panel.notifications', ['title' => 'Bildirimler', 'items' => $items], 'panel_layout');
    }

    public static function panelNotificationsRead(): void
    {
        Auth::requireLogin();
        Db::run('UPDATE `notifications` SET `is_read`=1 WHERE `user_id`=?', [Auth::id()]);
        redirect('/panel/bildirimler');
    }

    public static function panelShouts(): void
    {
        Auth::requireLogin();
        $id = Auth::id();
        $rows = Db::all('SELECT * FROM `shouts` WHERE `user_id`=? ORDER BY `created_at` DESC LIMIT 100', [$id]);
        View::page('panel.shouts', ['title' => 'Sohbet Mesajlarım', 'rows' => $rows], 'panel_layout');
    }

    // ================= YÖNETİM =================

    public static function adminDashboard(): void
    {
        Auth::requireAdmin();
        View::page('admin.dashboard', [
            'title' => 'Yönetim',
            'stats' => [
                'users' => (int) Db::value('SELECT COUNT(*) FROM `users`', [], 0),
                'tracks' => (int) Db::value('SELECT COUNT(*) FROM `tracks` WHERE `enabled`=1', [], 0),
                'tracksTotal' => (int) Db::value('SELECT COUNT(*) FROM `tracks`', [], 0),
                'shouts' => (int) Db::value('SELECT COUNT(*) FROM `shouts`', [], 0),
                'requestsPending' => (int) Db::value("SELECT COUNT(*) FROM `requests` WHERE `status`='pending'", [], 0),
                'news' => (int) Db::value('SELECT COUNT(*) FROM `news`', [], 0),
                'plays' => (int) Db::value('SELECT COUNT(*) FROM `play_events`', [], 0),
                'listeners' => Radio::listenerCount(),
            ],
            'recentUsers' => Db::all('SELECT `id`,`username`,`display_name`,`role`,`created_at` FROM `users` ORDER BY `created_at` DESC LIMIT 5'),
            'recentShouts' => self::recentShouts(5),
        ], 'admin_layout');
    }

    public static function adminRadio(): void
    {
        Auth::requireDj();
        View::page('admin.radio', ['title' => 'Radyo Kontrol', 'state' => Radio::state(), 'tracks' => Radio::playableTracks()], 'admin_layout');
    }

    public static function adminTracks(): void
    {
        Auth::requireAdmin();
        $q = trim((string) ($_GET['q'] ?? ''));
        $where = '';
        $params = [];
        if ($q !== '') { $where = 'WHERE `title` LIKE ? OR `artist` LIKE ?'; $params = ['%' . $q . '%', '%' . $q . '%']; }
        $tracks = Db::all('SELECT * FROM `tracks` ' . $where . ' ORDER BY `id` DESC LIMIT 300', $params);
        View::page('admin.tracks', ['title' => 'Parçalar', 'tracks' => $tracks, 'q' => $q], 'admin_layout');
    }

    public static function adminTrackForm(?int $id): void
    {
        Auth::requireAdmin();
        $track = $id ? Radio::track($id) : null;
        if ($id && !$track) { http_response_code(404); View::page('error', ['title' => 'Bulunamadı', 'message' => 'Parça yok.', 'code' => 404], 'admin_layout'); return; }
        View::page('admin.track_form', ['title' => $id ? 'Parçayı Düzenle' : 'Yeni Parça', 'track' => $track], 'admin_layout');
    }

    public static function adminTrackCreate(): void
    {
        Auth::requireAdmin();
        $data = self::trackInput($_POST);
        // dosya yükleme
        if (!empty($_FILES['audio']['tmp_name']) && is_uploaded_file($_FILES['audio']['tmp_name'])) {
            $name = self::saveAudio($_FILES['audio']);
            if ($name) { $data['source'] = 'file'; $data['source_id'] = $name; }
            else { flash('error', 'Ses dosyası yüklenemedi.'); redirect('/admin/parcalar/yeni'); }
        }
        if (!empty($_FILES['cover']['tmp_name']) && is_uploaded_file($_FILES['cover']['tmp_name'])) {
            $img = self::saveImage($_FILES['cover']['tmp_name'], $_FILES['cover']['name'] ?? '', 'covers');
            if ($img) $data['cover_path'] = $img;
        }
        if ($data['source_id'] === '') { flash('error', 'Kaynak gerekli (Telegram file_id, URL veya ses dosyası).'); redirect('/admin/parcalar/yeni'); }
        $data['created_at'] = time(); $data['updated_at'] = time(); $data['added_by'] = Auth::id();
        $id = Db::insert('tracks', $data);
        flash('success', 'Parça eklendi.');
        redirect('/admin/parcalar/' . $id . '/duzenle');
    }

    public static function adminTrackUpdate(int $id): void
    {
        Auth::requireAdmin();
        $track = Radio::track($id);
        if (!$track) { flash('error', 'Parça yok.'); redirect('/admin/parcalar'); }
        $data = self::trackInput($_POST);
        if (!empty($_FILES['audio']['tmp_name']) && is_uploaded_file($_FILES['audio']['tmp_name'])) {
            $name = self::saveAudio($_FILES['audio']);
            if ($name) { $data['source'] = 'file'; $data['source_id'] = $name; }
        }
        if (!empty($_FILES['cover']['tmp_name']) && is_uploaded_file($_FILES['cover']['tmp_name'])) {
            $img = self::saveImage($_FILES['cover']['tmp_name'], $_FILES['cover']['name'] ?? '', 'covers');
            if ($img) $data['cover_path'] = $img;
        }
        if (isset($_POST['remove_cover'])) $data['cover_path'] = null;
        $data['updated_at'] = time();
        Db::update('tracks', $data, '`id` = ?', [$id]);
        flash('success', 'Parça güncellendi.');
        redirect('/admin/parcalar/' . $id . '/duzenle');
    }

    /** @return array<string,mixed> */
    private static function trackInput(array $post): array
    {
        $source = in_array($post['source'] ?? 'telegram', ['telegram', 'url', 'file', 'youtube'], true) ? $post['source'] : 'telegram';
        return [
            'source' => $source,
            'source_id' => trim((string) ($post['source_id'] ?? '')),
            'title' => trim((string) ($post['title'] ?? '')) ?: 'Parça',
            'artist' => trim((string) ($post['artist'] ?? '')) ?: 'Telegram',
            'album' => trim((string) ($post['album'] ?? '')) ?: null,
            'genre' => trim((string) ($post['genre'] ?? '')) ?: null,
            'duration' => max(0, (float) ($post['duration'] ?? 0)),
            'cover_url' => trim((string) ($post['cover_url'] ?? '')) ?: null,
            'enabled' => isset($post['enabled']) ? 1 : 0,
        ];
    }

    public static function adminTrackDelete(int $id): void
    {
        Auth::requireAdmin();
        Db::run('DELETE FROM `tracks` WHERE `id`=?', [$id]);
        Db::run('DELETE FROM `likes` WHERE `track_id`=?', [$id]);
        Db::run('DELETE FROM `playlist_tracks` WHERE `track_id`=?', [$id]);
        flash('success', 'Parça silindi.');
        redirect('/admin/parcalar');
    }

    public static function adminTrackToggle(int $id): void
    {
        Auth::requireAdmin();
        Db::run('UPDATE `tracks` SET `enabled` = 1 - `enabled`, `updated_at`=? WHERE `id`=?', [time(), $id]);
        redirect('/admin/parcalar');
    }

    public static function adminTracksImport(): void
    {
        Auth::requireAdmin();
        $raw = trim((string) ($_POST['json'] ?? ''));
        $url = trim((string) ($_POST['url'] ?? ''));
        if ($raw === '' && $url !== '') {
            $raw = Telegram::httpFetch($url, [], 20) ?? '';
        }
        if ($raw === '' && (string) Config::get('telegram.playlist_url', '') !== '') {
            $raw = Telegram::httpFetch((string) Config::get('telegram.playlist_url'), [], 20) ?? '';
        }
        // dahili dosya
        if ($raw === '') {
            $p = Config::root() . '/radio/playlist.json';
            if (is_file($p)) $raw = (string) file_get_contents($p);
        }
        $data = json_decode($raw, true);
        $tracks = is_array($data['tracks'] ?? null) ? $data['tracks'] : (is_array($data) ? $data : []);
        if (!is_array($tracks) || empty($tracks)) { flash('error', 'Geçerli playlist JSON bulunamadı.'); redirect('/admin/parcalar'); }

        $now = time(); $added = 0; $updated = 0;
        foreach ($tracks as $t) {
            $fileId = (string) ($t['file_id'] ?? $t['source_id'] ?? '');
            if ($fileId === '') continue;
            $title = trim((string) ($t['title'] ?? 'Parça')) ?: 'Parça';
            $artist = trim((string) ($t['artist'] ?? 'Telegram')) ?: 'Telegram';
            $dur = max(0, (float) ($t['duration'] ?? 0));
            $source = in_array($t['source'] ?? 'telegram', ['telegram', 'url', 'file', 'youtube'], true) ? $t['source'] : 'telegram';

            $existing = Db::one('SELECT `id` FROM `tracks` WHERE `source_id`=? AND `source`=?', [$fileId, $source]);
            if ($existing) {
                Db::run('UPDATE `tracks` SET `title`=?, `artist`=?, `duration`=?, `updated_at`=? WHERE `id`=?', [$title, $artist, $dur, $now, (int) $existing['id']]);
                $updated++;
            } else {
                Db::insert('tracks', ['source' => $source, 'source_id' => $fileId, 'title' => $title, 'artist' => $artist, 'duration' => $dur, 'enabled' => 1, 'created_at' => $now, 'updated_at' => $now, 'added_by' => Auth::id()]);
                $added++;
            }
        }
        flash('success', "İçe aktarıldı: {$added} yeni, {$updated} güncellendi.");
        redirect('/admin/parcalar');
    }

    // ---- Üyeler ----
    public static function adminUsers(): void
    {
        Auth::requireAdmin();
        $q = trim((string) ($_GET['q'] ?? ''));
        $where = ''; $params = [];
        if ($q !== '') { $where = 'WHERE `username` LIKE ? OR `email` LIKE ? OR `display_name` LIKE ?'; $params = ['%' . $q . '%', '%' . $q . '%', '%' . $q . '%']; }
        $users = Db::all('SELECT `id`,`email`,`username`,`display_name`,`role`,`banned`,`created_at`,`last_seen_at`,`listening_seconds` FROM `users` ' . $where . ' ORDER BY `id` DESC LIMIT 300', $params);
        View::page('admin.users', ['title' => 'Üyeler', 'users' => $users, 'q' => $q], 'admin_layout');
    }

    public static function adminUserRole(int $id): void
    {
        Auth::requireAdmin();
        $role = in_array($_POST['role'] ?? 'user', ['user', 'dj', 'admin'], true) ? $_POST['role'] : 'user';
        if ($id === Auth::id() && $role !== 'admin') { flash('error', 'Kendi admin rolünüzü kaldıramazsınız.'); redirect('/admin/uyeler'); }
        Db::run('UPDATE `users` SET `role`=? WHERE `id`=?', [$role, $id]);
        Notify::add($id, 'role', 'Rolünüz güncellendi: ' . $role, '/panel');
        flash('success', 'Rol güncellendi.');
        redirect('/admin/uyeler');
    }

    public static function adminUserBan(int $id): void
    {
        Auth::requireAdmin();
        if ($id === Auth::id()) { flash('error', 'Kendinizi yasaklayamazsınız.'); redirect('/admin/uyeler'); }
        $cur = (int) Db::value('SELECT `banned` FROM `users` WHERE `id`=?', [$id], 0);
        Db::run('UPDATE `users` SET `banned`=?, `banned_reason`=? WHERE `id`=?', [$cur ? 0 : 1, $cur ? null : (string) ($_POST['reason'] ?? ''), $id]);
        flash('success', $cur ? 'Yasak kaldırıldı.' : 'Üye yasaklandı.');
        redirect('/admin/uyeler');
    }

    public static function adminUserPassword(int $id): void
    {
        Auth::requireAdmin();
        $new = (string) ($_POST['password'] ?? '');
        if (strlen($new) < 8) { flash('error', 'Şifre en az 8 karakter.'); redirect('/admin/uyeler'); }
        Db::run('UPDATE `users` SET `password_hash`=? WHERE `id`=?', [password_hash($new, PASSWORD_DEFAULT), $id]);
        flash('success', 'Şifre sıfırlandı.');
        redirect('/admin/uyeler');
    }

    public static function adminUserDelete(int $id): void
    {
        Auth::requireAdmin();
        if ($id === Auth::id()) { flash('error', 'Kendinizi silemezsiniz.'); redirect('/admin/uyeler'); }
        Db::run('DELETE FROM `users` WHERE `id`=?', [$id]);
        Db::run('DELETE FROM `shouts` WHERE `user_id`=?', [$id]);
        Db::run('DELETE FROM `likes` WHERE `user_id`=?', [$id]);
        Db::run('DELETE FROM `notifications` WHERE `user_id`=?', [$id]);
        flash('success', 'Üye silindi.');
        redirect('/admin/uyeler');
    }

    // ---- İstekler ----
    public static function adminRequests(): void
    {
        Auth::requireAdmin();
        $items = Db::all("SELECT r.*, u.`display_name`, u.`username`, t.`title` AS track_title, t.`artist` AS track_artist
                          FROM `requests` r LEFT JOIN `users` u ON u.id=r.user_id LEFT JOIN `tracks` t ON t.id=r.track_id
                          ORDER BY CASE r.status WHEN 'pending' THEN 0 ELSE 1 END, r.created_at DESC LIMIT 200");
        View::page('admin.requests', ['title' => 'Şarkı İstekleri', 'items' => $items], 'admin_layout');
    }

    public static function adminRequestApprove(int $id): void
    {
        Auth::requireAdmin();
        $req = Db::one('SELECT * FROM `requests` WHERE `id`=?', [$id]);
        if (!$req) { flash('error', 'İstek yok.'); redirect('/admin/istekler'); }
        $trackId = $req['track_id'] ? (int) $req['track_id'] : 0;
        Db::run("UPDATE `requests` SET `status`='approved', `handled_at`=?, `handled_by`=?, `admin_note`=? WHERE `id`=?", [time(), Auth::id(), trim((string) ($_POST['note'] ?? '')), $id]);
        if ($trackId && Db::value('SELECT COUNT(*) FROM `tracks` WHERE `id`=? AND `enabled`=1', [$trackId], 0)) {
            Radio::queueNext($trackId);
            Db::run("UPDATE `requests` SET `status`='approved' WHERE `id`=?", [$id]);
        }
        if ($req['user_id']) Notify::add((int) $req['user_id'], 'request', 'Şarkı isteğiniz onaylandı: ' . ($req['title'] ?: 'parça'), '/panel/istekler');
        flash('success', 'İstek onaylandı.');
        redirect('/admin/istekler');
    }

    public static function adminRequestReject(int $id): void
    {
        Auth::requireAdmin();
        $req = Db::one('SELECT * FROM `requests` WHERE `id`=?', [$id]);
        if (!$req) { flash('error', 'İstek yok.'); redirect('/admin/istekler'); }
        Db::run("UPDATE `requests` SET `status`='rejected', `handled_at`=?, `handled_by`=?, `admin_note`=? WHERE `id`=?", [time(), Auth::id(), trim((string) ($_POST['note'] ?? '')), $id]);
        if ($req['user_id']) Notify::add((int) $req['user_id'], 'request', 'Şarkı isteğiniz reddedildi: ' . ($req['title'] ?: 'parça'), '/panel/istekler');
        flash('success', 'İstek reddedildi.');
        redirect('/admin/istekler');
    }

    // ---- Sohbet moderasyonu ----
    public static function adminShoutbox(): void
    {
        Auth::requireAdmin();
        $rows = Db::all('SELECT s.*, u.`display_name`, u.`username` FROM `shouts` s LEFT JOIN `users` u ON u.id=s.user_id ORDER BY s.created_at DESC LIMIT 200');
        View::page('admin.shoutbox', ['title' => 'Sohbet Moderasyonu', 'rows' => $rows], 'admin_layout');
    }

    public static function adminShoutToggle(int $id): void
    {
        Auth::requireAdmin();
        Db::run('UPDATE `shouts` SET `hidden` = 1 - `hidden` WHERE `id`=?', [$id]);
        redirect('/admin/sohbet');
    }

    public static function adminShoutDelete(int $id): void
    {
        Auth::requireAdmin();
        Db::run('DELETE FROM `shouts` WHERE `id`=?', [$id]);
        redirect('/admin/sohbet');
    }

    // ---- Haberler ----
    public static function adminNews(): void
    {
        Auth::requireAdmin();
        $rows = Db::all('SELECT n.*, u.`display_name`, (SELECT COUNT(*) FROM `news_comments` c WHERE c.news_id=n.id) AS comment_count FROM `news` n LEFT JOIN `users` u ON u.id=n.author_id ORDER BY n.created_at DESC LIMIT 200');
        View::page('admin.news', ['title' => 'Haberler', 'rows' => $rows], 'admin_layout');
    }

    public static function adminNewsForm(?int $id): void
    {
        Auth::requireAdmin();
        $item = $id ? Db::one('SELECT * FROM `news` WHERE `id`=?', [$id]) : null;
        if ($id && !$item) { http_response_code(404); View::page('error', ['title' => 'Bulunamadı', 'message' => 'Haber yok.', 'code' => 404], 'admin_layout'); return; }
        View::page('admin.news_form', ['title' => $id ? 'Haberi Düzenle' : 'Yeni Haber', 'item' => $item], 'admin_layout');
    }

    public static function adminNewsCreate(): void
    {
        Auth::requireAdmin();
        $title = trim((string) ($_POST['title'] ?? ''));
        if ($title === '') { flash('error', 'Başlık gerekli.'); redirect('/admin/haberler/yeni'); }
        $slug = slugify((string) ($_POST['slug'] ?? $title));
        $slug = self::uniqueNewsSlug($slug, null);
        $now = time();
        Db::insert('news', ['slug' => $slug, 'title' => $title, 'body' => (string) ($_POST['body'] ?? ''), 'author_id' => Auth::id(), 'published' => isset($_POST['published']) ? 1 : 0, 'created_at' => $now, 'updated_at' => $now]);
        flash('success', 'Haber eklendi.');
        redirect('/admin/haberler');
    }

    public static function adminNewsUpdate(int $id): void
    {
        Auth::requireAdmin();
        $title = trim((string) ($_POST['title'] ?? ''));
        if ($title === '') { flash('error', 'Başlık gerekli.'); redirect('/admin/haberler/' . $id . '/duzenle'); }
        $slug = slugify((string) ($_POST['slug'] ?? $title));
        $slug = self::uniqueNewsSlug($slug, $id);
        Db::run('UPDATE `news` SET `slug`=?, `title`=?, `body`=?, `published`=?, `updated_at`=? WHERE `id`=?', [$slug, $title, (string) ($_POST['body'] ?? ''), isset($_POST['published']) ? 1 : 0, time(), $id]);
        flash('success', 'Haber güncellendi.');
        redirect('/admin/haberler');
    }

    private static function uniqueNewsSlug(string $slug, ?int $ignoreId): string
    {
        $base = $slug; $i = 2;
        while (true) {
            $row = Db::one('SELECT `id` FROM `news` WHERE `slug`=?', [$slug]);
            if (!$row || ($ignoreId && (int) $row['id'] === $ignoreId)) return $slug;
            $slug = $base . '-' . $i++;
        }
    }

    public static function adminNewsDelete(int $id): void
    {
        Auth::requireAdmin();
        Db::run('DELETE FROM `news` WHERE `id`=?', [$id]);
        Db::run('DELETE FROM `news_comments` WHERE `news_id`=?', [$id]);
        flash('success', 'Haber silindi.');
        redirect('/admin/haberler');
    }

    public static function adminCommentToggle(int $cid): void
    {
        Auth::requireAdmin();
        Db::run('UPDATE `news_comments` SET `hidden` = 1 - `hidden` WHERE `id`=?', [$cid]);
        redirect('/admin/haberler');
    }

    public static function adminCommentDelete(int $cid): void
    {
        Auth::requireAdmin();
        Db::run('DELETE FROM `news_comments` WHERE `id`=?', [$cid]);
        redirect('/admin/haberler');
    }

    // ---- Program ----
    public static function adminSchedule(): void
    {
        Auth::requireAdmin();
        $rows = Db::all('SELECT s.*, u.`display_name`, u.`username` FROM `schedules` s LEFT JOIN `users` u ON u.id=s.host_id ORDER BY s.day ASC, s.start_time ASC');
        $users = Db::all("SELECT `id`,`display_name`,`username` FROM `users` WHERE `banned`=0 ORDER BY `display_name` ASC LIMIT 200");
        View::page('admin.schedule', ['title' => 'Program', 'rows' => $rows, 'users' => $users], 'admin_layout');
    }

    public static function adminScheduleCreate(): void
    {
        Auth::requireAdmin();
        $title = trim((string) ($_POST['title'] ?? ''));
        if ($title === '') { flash('error', 'Başlık gerekli.'); redirect('/admin/program'); }
        Db::insert('schedules', [
            'day' => max(0, min(6, (int) ($_POST['day'] ?? 0))),
            'start_time' => self::timeVal($_POST['start_time'] ?? '00:00'),
            'end_time' => self::timeVal($_POST['end_time'] ?? '00:00'),
            'title' => $title,
            'host_id' => ($_POST['host_id'] ?? '') !== '' ? (int) $_POST['host_id'] : null,
            'description' => trim((string) ($_POST['description'] ?? '')) ?: null,
            'active' => isset($_POST['active']) ? 1 : 0,
        ]);
        flash('success', 'Program eklendi.');
        redirect('/admin/program');
    }

    private static function timeVal(string $t): string
    {
        return preg_match('/^\d{2}:\d{2}$/', $t) ? $t : '00:00';
    }

    public static function adminScheduleDelete(int $id): void
    {
        Auth::requireAdmin();
        Db::run('DELETE FROM `schedules` WHERE `id`=?', [$id]);
        redirect('/admin/program');
    }

    public static function adminScheduleToggle(int $id): void
    {
        Auth::requireAdmin();
        Db::run('UPDATE `schedules` SET `active` = 1 - `active` WHERE `id`=?', [$id]);
        redirect('/admin/program');
    }

    // ---- Ayarlar ----
    public static function adminSettings(): void
    {
        Auth::requireAdmin();
        View::page('admin.settings', ['title' => 'Site Ayarları', 'settings' => Settings::all()], 'admin_layout');
    }

    public static function adminSettingsPost(): void
    {
        Auth::requireAdmin();
        $keys = ['station_name','tagline','description','accent_color','contact_email','announcement','timezone','footer_text','stream_url'];
        foreach ($keys as $k) Settings::set($k, trim((string) ($_POST[$k] ?? '')));
        $bools = ['registration_open','shoutbox_enabled','requests_enabled','vote_to_skip'];
        foreach ($bools as $k) Settings::set($k, isset($_POST[$k]) ? '1' : '0');
        Settings::set('vote_skip_need', (string) max(1, (int) ($_POST['vote_skip_need'] ?? 2)));
        Settings::set('shout_max_len', (string) max(20, min(500, (int) ($_POST['shout_max_len'] ?? 200))));
        flash('success', 'Ayarlar kaydedildi.');
        redirect('/admin/ayarlar');
    }

    public static function adminStats(): void
    {
        Auth::requireAdmin();
        $days = [];
        for ($i = 13; $i >= 0; $i--) {
            $start = strtotime(date('Y-m-d', time() - $i * 86400));
            $end = $start + 86400;
            $days[] = [
                'date' => date('d.m', $start),
                'plays' => (int) Db::value('SELECT COUNT(*) FROM `play_events` WHERE `created_at`>=? AND `created_at`<?', [$start, $end], 0),
                'users' => (int) Db::value('SELECT COUNT(*) FROM `users` WHERE `created_at`>=? AND `created_at`<?', [$start, $end], 0),
            ];
        }
        View::page('admin.stats', [
            'title' => 'İstatistikler',
            'top' => Radio::topTracks(15, 0),
            'topWeek' => Radio::topTracks(15, 7),
            'days' => $days,
            'topListeners' => Db::all('SELECT `id`,`username`,`display_name`,`listening_seconds` FROM `users` ORDER BY `listening_seconds` DESC LIMIT 10'),
            'genres' => Db::all("SELECT COALESCE(NULLIF(`genre`,''),'Diğer') AS genre, COUNT(*) AS c FROM `tracks` WHERE `enabled`=1 GROUP BY genre ORDER BY c DESC LIMIT 15"),
        ], 'admin_layout');
    }

    // ================= yardımcılar =================

    public static function recentShouts(int $limit): array
    {
        return Db::all('SELECT s.*, u.`display_name`, u.`username`, u.`avatar_path`, u.`role` FROM `shouts` s LEFT JOIN `users` u ON u.id=s.user_id WHERE s.hidden=0 ORDER BY s.created_at DESC LIMIT ' . max(1, $limit));
    }

    public static function todaySchedule(): array
    {
        // PHP: N=1 (Pazartesi) .. 7 (Pazar) -> 0..6
        $today = ((int) date('N')) - 1;
        return Db::all('SELECT s.*, u.`display_name` AS host_name FROM `schedules` s LEFT JOIN `users` u ON u.id=s.host_id WHERE s.day=? AND s.active=1 ORDER BY s.start_time ASC', [$today]);
    }

    /** Görseli kaydet (mime doğrulama). */
    public static function saveImage(string $tmp, string $origName, string $subdir): ?string
    {
        if (!is_uploaded_file($tmp) && !is_file($tmp)) return null;
        $max = (int) Config::get('uploads.image_max_bytes', 5 * 1024 * 1024);
        if ((int) @filesize($tmp) > $max) return null;
        $info = @getimagesize($tmp);
        if ($info === false) return null;
        $mime = $info['mime'] ?? '';
        $ext = match ($mime) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/gif' => 'gif',
            default => null,
        };
        if ($ext === null) return null;
        $dir = Config::docroot() . '/uploads/images/' . $subdir;
        if (!is_dir($dir)) @mkdir($dir, 0775, true);
        $name = bin2hex(random_bytes(12)) . '.' . $ext;
        $dest = $dir . '/' . $name;
        if (!@move_uploaded_file($tmp, $dest)) {
            if (!@rename($tmp, $dest)) return null;
        }
        return $subdir . '/' . $name;
    }

    /** Ses dosyasını kaydet. */
    public static function saveAudio(array $file): ?string
    {
        $tmp = $file['tmp_name'] ?? '';
        if ($tmp === '' || !is_uploaded_file($tmp)) return null;
        $max = (int) Config::get('uploads.audio_max_bytes', 50 * 1024 * 1024);
        if ((int) ($file['size'] ?? 0) > $max) return null;
        $orig = (string) ($file['name'] ?? 'audio');
        $ext = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
        if (!in_array($ext, ['mp3', 'm4a', 'aac', 'ogg', 'oga', 'opus', 'wav', 'flac', 'webm'], true)) return null;
        $dir = Config::docroot() . '/uploads/audio';
        if (!is_dir($dir)) @mkdir($dir, 0775, true);
        $name = bin2hex(random_bytes(12)) . '.' . $ext;
        $dest = $dir . '/' . $name;
        if (!@move_uploaded_file($tmp, $dest)) return null;
        return $name;
    }
}
