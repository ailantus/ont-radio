<?php
declare(strict_types=1);

/**
 * YouTube kaynağı. source='youtube', source_id = watch?v=ID / youtu.be/ID / shorts / embed / kısa ID.
 * Ses URL'si çözümü sırasıyla:
 *   1) yt-dlp (kuruluysa + exec serbestse; PHP-FPM shared hosting'de genelde kapalı)
 *   2) halka açık Piped API (audio adaptiveFormat)
 *   3) halka açık Invidious API (adaptiveFormats, audio)
 * Bulunamazsa null -> /stream silence/502'ye düşer.
 */
final class YouTube
{
    /** YouTube video ID çıkar. */
    public static function id(string $input): ?string
    {
        $input = trim($input);
        if ($input === '') return null;
        // kısa kimlik
        if (preg_match('/^[A-Za-z0-9_-]{11}$/', $input)) return $input;
        // URL'ler
        if (preg_match('~(?:youtube\.com/watch\?[^#]*\bv=|youtu\.be/|youtube\.com/embed/|youtube\.com/shorts/|youtube\.com/live/|music\.youtube\.com/watch\?[^#]*\bv=)([A-Za-z0-9_-]{11})~i', $input, $m)) return $m[1];
        return null;
    }

    /** Kalıcı gömme/oynatma sayfası. */
    public static function embedUrl(string $id): string { return 'https://www.youtube-nocookie.com/embed/' . $id; }

    /** Çalınabilir ses akışı URL'si. */
    public static function resolveAudioUrl(string $sourceId): ?string
    {
        $id = self::id($sourceId);
        if ($id === null) return null;

        // 1) yt-dlp
        $ytdlp = self::ytdlpPath();
        if ($ytdlp !== null && function_exists('shell_exec') && !self::execDisabled()) {
            $cmd = escapeshellcmd($ytdlp) . ' -f bestaudio -g --no-warnings --no-playlist ' . escapeshellarg('https://www.youtube.com/watch?v=' . $id) . ' 2>/dev/null';
            $out = trim((string) @shell_exec($cmd));
            if ($out !== '' && preg_match('#^https?://#i', $out)) {
                $first = trim(explode("\n", $out)[0]);
                return $first;
            }
        }

        // 2) Piped API
        foreach (self::pipedInstances() as $base) {
            $url = rtrim($base, '/') . '/streams/' . $id;
            $json = Telegram::httpFetch($url, ['Accept: application/json'], 15);
            if (!$json) continue;
            $data = json_decode($json, true);
            if (!is_array($data)) continue;
            // audioStreams
            foreach (($data['audioStreams'] ?? []) as $f) {
                $u = $f['url'] ?? ''; if (is_string($u) && $u !== '' && preg_match('#^https?://#i', $u)) return $u;
            }
            // audio-only adaptive
            foreach (($data['videoStreams'] ?? []) as $f) {
                if (($f['videoOnly'] ?? true) === false && isset($f['url']) && is_string($f['url'])) return $f['url'];
            }
        }

        // 3) Invidious API
        foreach (self::invidiousInstances() as $base) {
            $url = rtrim($base, '/') . '/api/v1/videos/' . $id;
            $json = Telegram::httpFetch($url, ['Accept: application/json'], 15);
            if (!$json) continue;
            $data = json_decode($json, true);
            if (!is_array($data)) continue;
            $formats = $data['adaptiveFormats'] ?? [];
            // audio tercih
            $audio = [];
            foreach ($formats as $f) {
                $mime = $f['type'] ?? '';
                if (str_starts_with($mime, 'audio/') && isset($f['url']) && is_string($f['url'])) $audio[] = $f;
            }
            usort($audio, fn($a, $b) => (int) ($b['bitrate'] ?? 0) <=> (int) ($a['bitrate'] ?? 0));
            if (!empty($audio)) return $audio[0]['url'];
            if (!empty($formats[0]['url']) && is_string($formats[0]['url'])) return $formats[0]['url'];
        }

        return null;
    }

    private static function ytdlpPath(): ?string
    {
        foreach (['yt-dlp', 'youtube-dl', '/usr/local/bin/yt-dlp', '/usr/bin/yt-dlp'] as $c) {
            if ($c[0] === '/') { if (is_file($c) && is_executable($c)) return $c; }
            else { $w = @shell_exec('command -v ' . escapeshellarg($c) . ' 2>/dev/null'); $w = trim((string) $w); if ($w !== '') return $w; }
        }
        // uygulama içine bırakılmış standalone binary
        $local = Config::root() . '/tools/yt-dlp';
        if (is_file($local) && is_executable($local)) return $local;
        return null;
    }

    private static function execDisabled(): bool
    {
        $disabled = array_map('trim', explode(',', (string) ini_get('disable_functions')));
        return in_array('shell_exec', $disabled, true) || in_array('exec', $disabled, true);
    }

    /** @return string[] */
    private static function pipedInstances(): array
    {
        return array_values(array_filter(array_map('trim', explode(',', (string) (getenv('ONT_PIPED') ?: 'https://pipedapi.kavin.rocks,https://pipedapi.adminforge.de,https://api.piped.private.coffee')))));
    }

    /** @return string[] */
    private static function invidiousInstances(): array
    {
        return array_values(array_filter(array_map('trim', explode(',', (string) (getenv('ONT_INVIDIOUS') ?: 'https://yewtu.be,https://invidious.nerdvpn.de,https://inv.nadeko.net')))));
    }
}
