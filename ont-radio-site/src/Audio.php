<?php
declare(strict_types=1);

/** Ses kaynağı çözümleme + servis. */
final class Audio
{
    public static function serve(mixed $id): never
    {
        $track = null;
        $rawId = '';

        if (is_numeric($id)) {
            $track = Radio::track((int) $id);
        }
        // 'file_id' parametresi veya doğrudan telegram file_id
        if (!$track) {
            $rawId = trim((string) $id);
            if ($rawId !== '') {
                // DB'de source_id eşleşen parça var mı?
                $row = Db::one('SELECT * FROM `tracks` WHERE `source_id` = ? LIMIT 1', [$rawId]);
                if ($row) { $track = $row; $track['id'] = (int) $track['id']; }
            }
        }

        $silence = Config::docroot() . '/silence.mp3';

        if ($track) {
            $source = (string) ($track['source'] ?? 'telegram');
            $sourceId = (string) ($track['source_id'] ?? '');
            if ($source === 'file') {
                $safe = basename($sourceId);
                $path = Config::docroot() . '/uploads/audio/' . $safe;
                if (is_file($path)) Stream::serveFile($path, Telegram::mimeFor($safe), 86400);
                // düşerse sessizlik
            } elseif ($source === 'url' && $sourceId !== '') {
                Stream::serveRemote($sourceId, Telegram::mimeFor(parse_url($sourceId, PHP_URL_PATH) ?: $sourceId), null, 86400);
            } elseif ($source === 'youtube' && $sourceId !== '') {
                self::serveYouTube($sourceId, $silence);
            } elseif ($source === 'telegram' && $sourceId !== '') {
                self::serveTelegram($sourceId, $silence);
            }
        } elseif ($rawId !== '' && !str_contains($rawId, '/') && !str_contains($rawId, '..')) {
            // orijinal uyumluluk: doğrudan telegram file_id
            self::serveTelegram($rawId, $silence);
        }

        // yedek: sessizlik
        if (is_file($silence)) Stream::serveFile($silence, 'audio/mpeg', 3600);
        http_response_code(502);
        exit('Ses kaynağı bulunamadı');
    }

    /** Tek paylaşılabilir yayın linki: çalan parçayı servis et; harici akış varsa oraya yönlendir. */
    public static function serveCurrent(): never
    {
        $external = trim(Settings::get('stream_url', ''));
        if ($external === '' || !filter_var($external, FILTER_VALIDATE_URL) || !preg_match('#^https?://#i', $external)) {
            $external = trim((string) Config::get('stream_url', ''));
        }
        // yalnızca gerçek http(s) akış adresine yönlendir; kendine döngü yok
        $self = base_url() . '/stream-radio';
        if ($external !== '' && filter_var($external, FILTER_VALIDATE_URL) && preg_match('#^https?://#i', $external)
            && rtrim($external, '/') !== rtrim($self, '/')) {
            header('Location: ' . $external, true, 302); exit;
        }
        $state = Radio::state();
        $id = (int) ($state['track_id'] ?? 0);
        if ($id > 0) self::serve($id);
        // parça yoksa sessizlik
        $silence = Config::docroot() . '/silence.mp3';
        if (is_file($silence)) Stream::serveFile($silence, 'audio/mpeg', 3600);
        http_response_code(502); exit;
    }

    /** YouTube kaynağını ses olarak aktar. */
    private static function serveYouTube(string $sourceId, string $silence): void
    {
        $url = YouTube::resolveAudioUrl($sourceId);
        if ($url !== null) {
            Stream::serveRemote($url, Telegram::mimeFor(parse_url($url, PHP_URL_PATH) ?: $url) ?: 'audio/mpeg', null, 300);
        }
        // çözülemedi -> sessizlik yedeği
        if (is_file($silence)) Stream::serveFile($silence, 'audio/mpeg', 300);
        http_response_code(502); exit('YouTube sesi çözülemedi (yt-dlp/Piped gerekli)');
    }

    private static function serveTelegram(string $fileId, string $silence): void
    {
        $token = Telegram::botToken();
        if ($token === '') {
            // Token yoksa sessizliğe düş
            if (is_file($silence)) Stream::serveFile($silence, 'audio/mpeg', 3600);
            http_response_code(502); exit('TELEGRAM_BOT_TOKEN ayarlı değil');
        }
        $info = Telegram::resolveFileInfo($fileId);
        if (!$info) {
            if (is_file($silence)) Stream::serveFile($silence, 'audio/mpeg', 3600);
            http_response_code(502); exit('Telegram dosyası bulunamadı');
        }
        $url = Telegram::fileUrl($info['path']);
        $mime = Telegram::mimeFor($info['path']);
        $resolve = [];
        $apiIp = (string) Config::get('telegram.api_ip', '');
        if ($apiIp !== '') $resolve = ['api.telegram.org:443:' . $apiIp];
        Stream::serveRemote($url, $mime, $info['size'] > 0 ? $info['size'] : null, 86400, $resolve);
    }
}
