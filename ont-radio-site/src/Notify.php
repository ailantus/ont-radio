<?php
declare(strict_types=1);

/** Bildirimler. */
final class Notify
{
    public static function add(int $userId, string $type, string $message, ?string $link = null): void
    {
        Db::insert('notifications', [
            'user_id' => $userId,
            'type' => $type,
            'message' => $message,
            'link' => $link,
            'is_read' => 0,
            'created_at' => time(),
        ]);
    }

    public static function unreadCount(int $userId): int
    {
        return (int) Db::value('SELECT COUNT(*) FROM `notifications` WHERE `user_id` = ? AND `is_read` = 0', [$userId], 0);
    }
}
