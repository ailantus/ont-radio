<?php
declare(strict_types=1);

/** DB tabanlı basit hız sınırlama. */
final class RateLimit
{
    /**
     * $action eylemi, $key (ip/kullanıcı), $max deneme, $windowSeconds pencere.
     * true dönerse izin var (ve sayaç artar), false dönerse sınır aşıldı.
     */
    public static function hit(string $action, string $key, int $max, int $windowSeconds): bool
    {
        $now = time();
        $rowKey = $action . ':' . $key;
        $row = Db::one('SELECT `hits`,`reset_at` FROM `rate_limits` WHERE `key` = ?', [$rowKey]);

        if (!$row || (int) $row['reset_at'] <= $now) {
            Db::replace('rate_limits', ['key' => $rowKey, 'hits' => 1, 'reset_at' => $now + $windowSeconds]);
            return true;
        }
        $hits = (int) $row['hits'] + 1;
        Db::run('UPDATE `rate_limits` SET `hits` = ? WHERE `key` = ?', [$hits, $rowKey]);
        return $hits <= $max;
    }

    /** Kaç saniye kaldı (0 = şimdi). */
    public static function retryAfter(string $action, string $key): int
    {
        $row = Db::one('SELECT `reset_at` FROM `rate_limits` WHERE `key` = ?', [$action . ':' . $key]);
        if (!$row) return 0;
        return max(0, (int) $row['reset_at'] - time());
    }
}
