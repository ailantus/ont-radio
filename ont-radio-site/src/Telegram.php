<?php
declare(strict_types=1);

/** Telegram Bot API istemcisi (orijinal ONT RADIO kaynağı). Bot token tarayıcıya gitmez. */
final class Telegram
{
    private static array $fileCache = [];

    public static function botToken(): string { return (string) Config::get('telegram.bot_token', ''); }

    public static function apiUrl(): string { return rtrim((string) Config::get('telegram.api_url', 'https://api.telegram.org'), '/'); }

    /** getFile ile dosya yolunu çöz. */
    public static function resolveFilePath(string $fileId): ?string
    {
        $info = self::resolveFileInfo($fileId);
        return $info['path'] ?? null;
    }

    /** getFile -> ['path'=>..., 'size'=>...]. */
    public static function resolveFileInfo(string $fileId): ?array
    {
        if (isset(self::$fileCache[$fileId])) return self::$fileCache[$fileId];
        $token = self::botToken();
        if ($token === '') return null;

        $url = self::apiUrl() . '/bot' . $token . '/getFile?file_id=' . rawurlencode($fileId);
        $resp = self::httpGet($url);
        if ($resp === null) return null;
        $data = json_decode($resp, true);
        $path = $data['result']['file_path'] ?? null;
        if (is_string($path) && $path !== '') {
            return self::$fileCache[$fileId] = [
                'path' => $path,
                'size' => (int) ($data['result']['file_size'] ?? 0),
            ];
        }
        return null;
    }

    public static function fileUrl(string $filePath): string
    {
        return self::apiUrl() . '/file/bot' . self::botToken() . '/' . ltrim($filePath, '/');
    }

    /** Basit GET; opsiyonel sabit IP (DNS sorunlu ağlar için) + Range. */
    public static function httpGet(string $url, ?string $range = null, int $timeout = 20): ?string
    {
        $headers = [];
        if ($range !== null) $headers[] = 'Range: ' . $range;
        return self::httpFetch($url, $headers, $timeout);
    }

    public static function httpFetch(string $url, array $headers = [], int $timeout = 20): ?string
    {
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            $opts = [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_TIMEOUT => $timeout,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_HTTPHEADER => $headers,
            ];
            $apiIp = (string) Config::get('telegram.api_ip', '');
            if ($apiIp !== '' && str_contains($url, 'api.telegram.org')) {
                $opts[CURLOPT_RESOLVE] = ['api.telegram.org:443:' . $apiIp];
            }
            curl_setopt_array($ch, $opts);
            $body = curl_exec($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if ($body === false || $code >= 400) return null;
            return $body;
        }
        // stream context yedeği
        $ctx = stream_context_create(['http' => ['timeout' => $timeout, 'header' => implode("\r\n", $headers), 'ignore_errors' => true]]);
        $body = @file_get_contents($url, false, $ctx);
        return $body === false ? null : $body;
    }

    /** Mime tipi tahmini. */
    public static function mimeFor(string $path): string
    {
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        return match ($ext) {
            'mp3' => 'audio/mpeg',
            'm4a' => 'audio/mp4',
            'aac' => 'audio/aac',
            'ogg', 'oga' => 'audio/ogg',
            'opus' => 'audio/ogg',
            'wav' => 'audio/wav',
            'flac' => 'audio/flac',
            'webm' => 'audio/webm',
            default => 'audio/mpeg',
        };
    }
}
