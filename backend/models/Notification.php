<?php
declare(strict_types=1);

final class Notification extends Model
{
    protected static string $table = 'notifications';

    public static function listForUser(int $userId): array
    {
        return self::fetchAll(
            'SELECT * FROM notifications WHERE user_id = :user_id ORDER BY created_at DESC',
            ['user_id' => $userId]
        );
    }

    public static function unreadCount(int $userId): int
    {
        $row = self::fetchOne('SELECT COUNT(*) AS total FROM notifications WHERE user_id = :user_id AND is_read = 0', ['user_id' => $userId]);
        return (int) ($row['total'] ?? 0);
    }

    public static function createNotification(array $data): int
    {
        return self::create([
            'user_id' => (int) $data['user_id'],
            'title' => trim((string) $data['title']),
            'message' => trim((string) $data['message']),
            'notification_type' => $data['notification_type'] ?? 'general',
            'related_type' => $data['related_type'] ?? null,
            'related_id' => $data['related_id'] ?? null,
            'is_read' => (int) ($data['is_read'] ?? 0),
            'read_at' => $data['read_at'] ?? null,
        ]);
    }

    public static function markRead(int $notificationId, int $userId): bool
    {
        return self::run(
            'UPDATE notifications SET is_read = 1, read_at = NOW() WHERE id = :id AND user_id = :user_id',
            ['id' => $notificationId, 'user_id' => $userId]
        );
    }
}
