<?php
declare(strict_types=1);

/** Ses akışı proxy'si; Range (kısmi içerik) desteği. */
final class Stream
{
    /** İstemci Range başlığını [$start,$end] olarak çöz. */
    public static function parseRange(?string $header, int $size): ?array
    {
        if (!$header || !preg_match('/bytes=(\d+)-(\d*)/', $header, $m)) return null;
        $start = (int) $m[1];
        $end = $m[2] !== '' ? (int) $m[2] : ($size > 0 ? $size - 1 : null);
        if ($size > 0) $end = min($end ?? $size - 1, $size - 1);
        if ($end !== null && $end < $start) return ['invalid' => true, 'start' => $start, 'end' => $end];
        return ['start' => $start, 'end' => $end];
    }

    /** Yerel dosyayı Range ile servis et. */
    public static function serveFile(string $path, string $mime, int $cacheSeconds = 3600): never
    {
        if (!is_file($path)) { http_response_code(404); exit('Dosya bulunamadı'); }
        $size = (int) filesize($path);
        $range = self::parseRange($_SERVER['HTTP_RANGE'] ?? null, $size);

        header('Content-Type: ' . $mime);
        header('Accept-Ranges: bytes');
        header('Cache-Control: public, max-age=' . $cacheSeconds);
        header('X-Content-Type-Options: nosniff');
        header('Cross-Origin-Resource-Policy: cross-origin');
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Origin: *');

        $fp = fopen($path, 'rb');
        if ($range && empty($range['invalid'])) {
            $start = $range['start'];
            $end = $range['end'] ?? ($size - 1);
            $length = max(0, $end - $start + 1);
            http_response_code(206);
            header('Content-Range: bytes ' . $start . '-' . $end . '/' . $size);
            header('Content-Length: ' . $length);
            fseek($fp, $start);
            self::pump($fp, $length);
        } elseif ($range && !empty($range['invalid'])) {
            http_response_code(416);
            header('Content-Range: bytes */' . $size);
        } else {
            http_response_code(200);
            header('Content-Length: ' . $size);
            self::pump($fp, $size);
        }
        fclose($fp);
        exit;
    }

    private static function pump($fp, int $length): void
    {
        $remaining = $length;
        while ($remaining > 0 && !feof($fp)) {
            $chunk = fread($fp, min(8192, $remaining));
            if ($chunk === false || $chunk === '') break;
            echo $chunk;
            flush();
            $remaining -= strlen($chunk);
        }
    }

    /**
     * Uzak ses kaynağını (Telegram dosya URL'si veya doğrudan mp3) proxy'le; Range destekli.
     * $knownSize biliniyorsa (Telegram getFile file_size) kullan.
     */
    public static function serveRemote(string $url, string $mime, ?int $knownSize = null, int $cacheSeconds = 86400, array $resolve = []): never
    {
        // Uzak sesi bir kez indir, sonra Range ile doğru servis et (CURLOPT_RANGE upstream karmaşasından kaçın).
        $data = null;
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            $opts = [CURLOPT_FOLLOWLOCATION => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 15, CURLOPT_TIMEOUT => 300, CURLOPT_SSL_VERIFYPEER => true];
            if ($resolve) $opts[CURLOPT_RESOLVE] = $resolve;
            curl_setopt_array($ch, $opts);
            $data = curl_exec($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
            curl_close($ch);
            if ($data === false || $code >= 400) $data = null;
        } else {
            $data = Telegram::httpFetch($url, [], 300);
        }

        if ($data === null || $data === false || $data === '') {
            http_response_code(502);
            exit('Ses kaynağı okunamadı');
        }

        self::serveBytes((string) $data, $mime, $cacheSeconds);
    }

    /** Bellekteki içeriği Range destekli servis et. */
    public static function serveBytes(string $data, string $mime, int $cacheSeconds = 3600): never
    {
        $size = strlen($data);
        $range = self::parseRange($_SERVER['HTTP_RANGE'] ?? null, $size);

        header('Content-Type: ' . $mime);
        header('Accept-Ranges: bytes');
        header('Cache-Control: public, max-age=' . $cacheSeconds);
        header('X-Content-Type-Options: nosniff');
        header('Cross-Origin-Resource-Policy: cross-origin');
        header('Access-Control-Allow-Origin: *');

        if ($range && empty($range['invalid'])) {
            $start = $range['start'];
            $end = $range['end'] ?? ($size - 1);
            $end = min($end, $size - 1);
            $length = max(0, $end - $start + 1);
            http_response_code(206);
            header('Content-Range: bytes ' . $start . '-' . $end . '/' . $size);
            header('Content-Length: ' . $length);
            echo substr($data, $start, $length);
        } elseif ($range && !empty($range['invalid'])) {
            http_response_code(416);
            header('Content-Range: bytes */' . $size);
        } else {
            http_response_code(200);
            header('Content-Length: ' . $size);
            echo $data;
        }
        exit;
    }

    /** cURL ile body'yi akıt (header'lar zaten ayarlı). */
    private static function streamCurl(string $url, ?string $range, array $resolve): void
    {
        if (!function_exists('curl_init')) {
            // yedek: tam indir
            $data = Telegram::httpFetch($url, $range ? ['Range: ' . $range] : [], 300);
            if ($data !== null) echo $data;
            return;
        }
        $ch = curl_init($url);
        $opts = [
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_RETURNTRANSFER => false,
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_TIMEOUT => 300,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_WRITEFUNCTION => function ($ch, $data) { echo $data; flush(); return strlen($data); },
        ];
        if ($range) $opts[CURLOPT_RANGE] = $range;
        if ($resolve) $opts[CURLOPT_RESOLVE] = $resolve;
        curl_setopt_array($ch, $opts);
        curl_exec($ch);
        curl_close($ch);
    }

    /** Uzak dosya boyutu (HEAD). */
    private static function remoteSize(string $url, array $resolve): ?int
    {
        if (!function_exists('curl_init')) return null;
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_NOBODY => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_RESOLVE => $resolve ?: [],
        ]);
        curl_exec($ch);
        $len = curl_getinfo($ch, CURLINFO_CONTENT_LENGTH_DOWNLOAD);
        curl_close($ch);
        return $len >= 0 ? (int) $len : null;
    }
}
