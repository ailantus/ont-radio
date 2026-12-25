<?php
declare(strict_types=1);

/**
 * Ortak senkron radyo motoru.
 * Orijinal ONT RADIO control.php / state.php mantığının PHP + DB sürümü.
 * Durum: {playing, track_id(int), position, updated_at(float), order[int...], current_track_id}
 */
final class Radio
{
    public static function emptyState(): array
    {
        return ['playing' => true, 'track_id' => 0, 'position' => 0.0, 'updated_at' => microtime(true), 'order' => []];
    }

    /** Aktif parçalar (id => track). */
    public static function tracks(): array
    {
        $rows = Db::all('SELECT * FROM `tracks` WHERE `enabled` = 1 ORDER BY `id` ASC');
        $out = [];
        foreach ($rows as $t) {
            $t['id'] = (int) $t['id'];
            $t['duration'] = (float) $t['duration'];
            $t['plays'] = (int) $t['plays'];
            $t['enabled'] = (int) $t['enabled'];
            $out[$t['id']] = $t;
        }
        return $out;
    }

    /** Oynatıcıya uygun parça dizisi. */
    public static function playableTracks(): array
    {
        // tek sorgu: parçalar + beğeni sayısı (N+1 yok)
        $rows = Db::all("SELECT t.*, COUNT(l.user_id) AS like_count
                         FROM `tracks` t LEFT JOIN `likes` l ON l.track_id = t.id
                         WHERE t.enabled = 1 GROUP BY t.id ORDER BY t.id ASC");
        $base = base_url();
        $out = [];
        foreach ($rows as $t) {
            $id = (int) $t['id'];
            $out[] = [
                'id' => $id,
                'file_id' => $t['source'] === 'telegram' ? $t['source_id'] : (string) $id,
                'source' => $t['source'],
                'source_id' => $t['source_id'],
                'title' => $t['title'],
                'artist' => $t['artist'],
                'album' => $t['album'],
                'genre' => $t['genre'],
                'duration' => (float) $t['duration'],
                'cover' => self::coverUrl($t, $base),
                'cover_url' => self::coverUrl($t, $base),
                'plays' => (int) $t['plays'],
                'likes' => (int) ($t['like_count'] ?? 0),
                'origin' => $t['origin'] ?? null,
                'stream_url' => $base . '/stream?id=' . $id,
            ];
        }
        return $out;
    }

    public static function coverUrl(array $t, ?string $base = null): string
    {
        $base = $base ?? base_url();
        if (!empty($t['cover_url'])) return $t['cover_url'];
        if (!empty($t['cover_path'])) return $base . '/uploads/' . $t['cover_path'];
        return $base . '/assets/cover-default.svg';
    }

    public static function likeCount(int $trackId): int
    {
        return (int) Db::value('SELECT COUNT(*) FROM `likes` WHERE `track_id` = ?', [$trackId], 0);
    }

    private static function rawState(): array
    {
        $row = Db::one('SELECT `json` FROM `radio_state` WHERE `id` = 1');
        $state = $row ? json_decode($row['json'], true) : null;
        return is_array($state) ? $state : self::emptyState();
    }

    private static function saveState(array $state): void
    {
        Db::replace('radio_state', ['id' => 1, 'json' => json_encode($state, JSON_UNESCAPED_UNICODE)]);
    }

    /** Durumu normalize et + süreler dolduysa ilerlet. */
    public static function normalize(array $state, array $tracks): array
    {
        // track_id'yi int'e çevir; eski dosya_id (telegram) durumlarını taşı
        $trackId = $state['track_id'] ?? 0;
        if (!isset($tracks[(int) $trackId]) && is_string($trackId)) {
            // orijinal sürüm telegram file_id saklıyordu; eşleşen parçayı bul
            foreach ($tracks as $t) {
                if ($t['source_id'] === $trackId) { $trackId = $t['id']; break; }
            }
        }
        $trackId = (int) $trackId;

        $ids = array_keys($tracks);
        sort($ids);
        if (empty($ids)) {
            return ['playing' => true, 'track_id' => 0, 'position' => 0.0, 'updated_at' => microtime(true), 'order' => []];
        }

        $order = [];
        foreach (($state['order'] ?? []) as $id) {
            $id = (int) $id;
            if (isset($tracks[$id]) && !in_array($id, $order, true)) $order[] = $id;
        }
        // orijinal (telegram file_id) sıralamayı taşı
        if (empty($order) && !empty($state['order']) && is_array($state['order'])) {
            $bySource = [];
            foreach ($tracks as $t) $bySource[$t['source_id']] = $t['id'];
            foreach ($state['order'] as $sid) {
                if (is_string($sid) && isset($bySource[$sid])) {
                    $id = (int) $bySource[$sid];
                    if (!in_array($id, $order, true)) $order[] = $id;
                }
            }
        }
        foreach ($ids as $id) if (!in_array($id, $order, true)) $order[] = $id;

        if (!isset($tracks[$trackId])) $trackId = $order[0];

        $playing = !empty($state['playing']);
        $position = max(0.0, (float) ($state['position'] ?? 0));
        $updatedAt = (float) ($state['updated_at'] ?? microtime(true));
        if ($updatedAt <= 0) $updatedAt = microtime(true);

        $now = microtime(true);
        $changed = false;
        if ($playing) {
            $position += max(0.0, $now - $updatedAt);
            $updatedAt = $now;
            $guard = 0;
            $n = count($order);
            while ($guard++ < 1000 && $n > 0) {
                $dur = (float) $tracks[$trackId]['duration'];
                if ($dur <= 0) break;
                if ($position < $dur) break;
                $position -= $dur;
                $idx = array_search($trackId, $order, true);
                $idx = $idx === false ? 0 : ($idx + 1) % $n;
                $trackId = $order[$idx];
                $changed = true;
            }
        }
        $dur = (float) $tracks[$trackId]['duration'];
        if ($dur > 0) $position = min($position, $dur);

        return [
            'playing' => $playing,
            'track_id' => $trackId,
            'position' => round($position, 3),
            'updated_at' => $updatedAt,
            'order' => array_values($order),
            '_changed' => $changed,
        ];
    }

    /** Harici playlist kaynağından (RADIO_PLAYLIST_URL / telegram.playlist_url) otomatik senkron. */
    public static function syncExternalPlaylist(bool $force = false): int
    {
        $url = trim((string) Config::get('telegram.playlist_url', ''));
        if ($url === '') return 0;
        // dakika cache
        $cacheFile = Config::root() . '/data/.playlist-sync';
        if (!$force && is_file($cacheFile) && (time() - (int) @file_get_contents($cacheFile)) < 60) return 0;
        $raw = null; try { $raw = Telegram::httpFetch($url . (str_contains($url, '?') ? '&' : '?') . 'ts=' . time(), [], 15); } catch (Throwable $e) { return 0; }
        if (!$raw) return 0;
        $data = json_decode($raw, true);
        $tracks = is_array($data['tracks'] ?? null) ? $data['tracks'] : [];
        if (empty($tracks)) return 0;
        $now = time(); $n = 0;
        foreach ($tracks as $t) {
            $fileId = (string) ($t['file_id'] ?? $t['source_id'] ?? '');
            if ($fileId === '') continue;
            $srcRaw = (string) ($t['source'] ?? 'telegram');
            $source = in_array($srcRaw, ['telegram','url','file','youtube'], true) ? $srcRaw : 'telegram';
            $title = trim((string) ($t['title'] ?? 'Parça')) ?: 'Parça';
            $artist = trim((string) ($t['artist'] ?? 'Telegram')) ?: 'Telegram';
            $dur = max(0, (float) ($t['duration'] ?? 0));
            $origin = (string) ($t['origin'] ?? (($t['via'] ?? '') === 'youtube' ? 'youtube' : null)) ?: null;
            $existing = Db::one('SELECT `id` FROM `tracks` WHERE `source`=? AND `source_id`=?', [$source, $fileId]);
            if ($existing) {
                Db::run('UPDATE `tracks` SET `title`=?, `artist`=?, `duration`=?, `updated_at`=? WHERE `id`=?', [$title, $artist, $dur, $now, (int) $existing['id']]);
            } else {
                Db::insert('tracks', ['source'=>$source,'source_id'=>$fileId,'title'=>$title,'artist'=>$artist,'duration'=>$dur,'enabled'=>1,'origin'=>$origin,'created_at'=>$now,'updated_at'=>$now]);
            }
            $n++;
        }
        @file_put_contents($cacheFile, (string) time());
        return $n;
    }

    /** Geçerli normalize durum (+gerekirse kalıcı ilerletme +play event). */
    public static function state(): array
    {
        try { self::syncExternalPlaylist(); } catch (Throwable $e) { /* yayını bozma */ }
        $tracks = self::tracks();
        $raw = self::rawState();
        $state = self::normalize($raw, $tracks);
        $changed = !empty($state['_changed']);
        unset($state['_changed']);

        if ($changed) {
            self::saveState($state);
            self::recordPlay((int) $state['track_id']);
        }
        return $state;
    }

    public static function shuffledOrder(array $ids): array
    {
        $ids = array_values($ids);
        shuffle($ids);
        return $ids;
    }

    public static function recordPlay(int $trackId, ?int $userId = null, ?string $listenerId = null): void
    {
        if ($trackId <= 0) return;
        Db::run('UPDATE `tracks` SET `plays` = `plays` + 1 WHERE `id` = ?', [$trackId]);
        Db::insert('play_events', [
            'track_id' => $trackId,
            'user_id' => $userId,
            'listener_id' => $listenerId,
            'created_at' => time(),
        ]);
    }

    /** Kontrol eylemi. $tracks aktif parçalar. Döner: yeni normalize state. */
    public static function control(string $action, array $input, ?int $userId, ?string $listenerId): array
    {
        $tracks = self::tracks();
        $state = self::normalize(self::rawState(), $tracks);
        unset($state['_changed']);

        $order = $state['order'];
        $n = count($order);
        $idx = array_search($state['track_id'], $order, true);
        $idx = $idx === false ? 0 : $idx;
        $now = microtime(true);
        $oldTrack = (int) $state['track_id'];

        switch ($action) {
            case 'play':
                $state['playing'] = true; $state['updated_at'] = $now; break;
            case 'pause':
                // mevcut konumu sabitle
                $state = self::normalize($state, $tracks); unset($state['_changed']);
                $state['playing'] = false; $state['updated_at'] = $now; break;
            case 'toggle':
                if ($state['playing']) { $state = self::normalize($state, $tracks); unset($state['_changed']); $state['playing'] = false; }
                else $state['playing'] = true;
                $state['updated_at'] = $now; break;
            case 'next':
                if ($n) { $idx = ($idx + 1) % $n; $state['track_id'] = $order[$idx]; $state['position'] = 0.0; $state['updated_at'] = $now; }
                break;
            case 'prev':
                if ($n) { $idx = ($idx - 1 + $n) % $n; $state['track_id'] = $order[$idx]; $state['position'] = 0.0; $state['updated_at'] = $now; }
                break;
            case 'select':
                $id = (int) ($input['track_id'] ?? $input['id'] ?? 0);
                if (!$id && isset($input['track_id']) && is_string($input['track_id'])) {
                    foreach ($tracks as $t) if ($t['source_id'] === $input['track_id']) { $id = $t['id']; break; }
                }
                if ($id && isset($tracks[$id])) { $state['track_id'] = $id; $state['position'] = 0.0; $state['playing'] = true; $state['updated_at'] = $now; }
                break;
            case 'seek':
                $pos = max(0.0, (float) ($input['position'] ?? 0));
                $dur = (float) ($tracks[$state['track_id']]['duration'] ?? 0);
                if ($dur > 0) $pos = min($pos, $dur);
                $state['position'] = $pos; $state['updated_at'] = $now; break;
            case 'shuffle':
                $cur = (int) $state['track_id'];
                $ids = array_keys($tracks);
                shuffle($ids);
                // mevcut parçayı başa al
                $ids = array_values(array_diff($ids, [$cur]));
                array_unshift($ids, $cur);
                $state['order'] = $ids;
                $state['updated_at'] = $now; break;
            case 'sync':
                if (isset($input['playing'])) $state['playing'] = !empty($input['playing']);
                $id = (int) ($input['track_id'] ?? $input['id'] ?? $state['track_id']);
                if ($id && isset($tracks[$id])) $state['track_id'] = $id;
                $pos = max(0.0, (float) ($input['position'] ?? $state['position']));
                $dur = (float) ($tracks[$state['track_id']]['duration'] ?? 0);
                if ($dur > 0) $pos = min($pos, $dur);
                $state['position'] = $pos; $state['updated_at'] = $now; break;
            default:
                throw new InvalidArgumentException('unknown action');
        }

        $state = self::normalize($state, $tracks);
        unset($state['_changed']);
        self::saveState($state);

        // şarkı değiştiyse oynatım kaydı
        if ((int) $state['track_id'] !== $oldTrack && $state['playing']) {
            self::recordPlay((int) $state['track_id'], $userId, $listenerId);
        }

        return $state;
    }

    /** Çalan parçayı öne (sıradaki) ekle. */
    public static function queueNext(int $trackId): bool
    {
        $tracks = self::tracks();
        if (!isset($tracks[$trackId])) return false;
        $state = self::normalize(self::rawState(), $tracks);
        unset($state['_changed']);
        $order = array_values(array_filter($state['order'], fn($id) => $id !== $trackId));
        $curIdx = array_search((int) $state['track_id'], $order, true);
        $curIdx = $curIdx === false ? 0 : $curIdx;
        array_splice($order, $curIdx + 1, 0, [$trackId]);
        $state['order'] = $order;
        $state['updated_at'] = microtime(true);
        self::saveState($state);
        return true;
    }

    // ---- Dinleyiciler ----
    public static function heartbeat(string $listenerId, ?int $userId, bool $playing): void
    {
        Db::replace('listeners', ['listener_id' => $listenerId, 'user_id' => $userId, 'last_seen' => time()]);
        if ($userId && $playing) {
            // ~heartbeat aralığı kadar süre ekle (kabaca)
            Db::run('UPDATE `users` SET `listening_seconds` = `listening_seconds` + ? WHERE `id` = ?', [10, $userId]);
        }
        // eski kayıtları temizle
        Db::run('DELETE FROM `listeners` WHERE `last_seen` < ?', [time() - 45]);
    }

    public static function listenerCount(): int
    {
        Db::run('DELETE FROM `listeners` WHERE `last_seen` < ?', [time() - 45]);
        return (int) Db::value('SELECT COUNT(*) FROM `listeners`', [], 0);
    }

    public static function track(int $id): ?array
    {
        $row = Db::one('SELECT * FROM `tracks` WHERE `id` = ?', [$id]);
        if ($row) { $row['id'] = (int) $row['id']; $row['duration'] = (float) $row['duration']; $row['plays'] = (int) $row['plays']; }
        return $row ?: null;
    }

    public static function currentTrack(): ?array
    {
        $s = self::state();
        return self::track((int) $s['track_id']);
    }

    // ---- İstatistik ----
    public static function topTracks(int $limit = 10, int $days = 0): array
    {
        $sql = 'SELECT t.*, COUNT(DISTINCT pe.id) AS recent_plays, COUNT(DISTINCT l.user_id) AS like_count FROM `tracks` t
                LEFT JOIN `play_events` pe ON pe.track_id = t.id' . ($days > 0 ? ' AND pe.created_at >= ' . (time() - $days * 86400) : '') . '
                LEFT JOIN `likes` l ON l.track_id = t.id
                WHERE t.enabled = 1 GROUP BY t.id ORDER BY recent_plays DESC, t.plays DESC LIMIT ' . max(1, $limit);
        $rows = Db::all($sql);
        foreach ($rows as &$r) { $r['id'] = (int) $r['id']; $r['duration'] = (float) $r['duration']; $r['plays'] = (int) $r['plays']; $r['recent_plays'] = (int) $r['recent_plays']; $r['likes'] = (int) ($r['like_count'] ?? 0); $r['cover'] = self::coverUrl($r); }
        return $rows;
    }

    public static function mostLiked(int $limit = 10): array
    {
        $rows = Db::all('SELECT t.*, COUNT(l.user_id) AS like_count FROM `tracks` t
                LEFT JOIN `likes` l ON l.track_id = t.id
                WHERE t.enabled = 1 GROUP BY t.id ORDER BY like_count DESC, t.plays DESC LIMIT ' . max(1, $limit));
        foreach ($rows as &$r) { $r['id'] = (int) $r['id']; $r['like_count'] = (int) $r['like_count']; $r['cover'] = self::coverUrl($r); }
        return $rows;
    }
}
