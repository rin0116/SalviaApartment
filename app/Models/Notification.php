<?php

final class Notification extends Model
{
    public function forUser($userId, $unreadOnly = false, $limit = 100)
    {
        $limit = max(1, min(500, (int) $limit));
        $sql = 'SELECT * FROM notifications WHERE user_id = ?';

        if ($unreadOnly) {
            $sql .= ' AND is_read = 0';
        }

        $sql .= ' ORDER BY created_at DESC, id DESC LIMIT ' . $limit;

        return $this->fetchAll($sql, 'i', (int) $userId);
    }

    public function unreadCount($userId)
    {
        $row = $this->fetchOne(
            'SELECT COUNT(*) AS total FROM notifications WHERE user_id = ? AND is_read = 0',
            'i',
            (int) $userId
        );

        return $row ? (int) $row['total'] : 0;
    }

    public function markRead($notificationId, $userId)
    {
        $this->execute(
            'UPDATE notifications SET is_read = 1, read_at = NOW()
             WHERE id = ? AND user_id = ? AND is_read = 0',
            'ii',
            (int) $notificationId,
            (int) $userId
        );

        return $this->db->affectedRows();
    }

    public function markAllRead($userId)
    {
        $this->execute(
            'UPDATE notifications SET is_read = 1, read_at = NOW()
             WHERE user_id = ? AND is_read = 0',
            'i',
            (int) $userId
        );

        return $this->db->affectedRows();
    }

    public function create($userId, $type, $title, $message, $relatedType, $relatedId, $link, $dedupeKey)
    {
        $this->execute(
            'INSERT INTO notifications
                (user_id, type, title, message, related_type, related_id, link, dedupe_key)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE id = id',
            'issssiss',
            (int) $userId,
            $type,
            $title,
            $message,
            $relatedType,
            $relatedId === null ? null : (int) $relatedId,
            $link,
            $dedupeKey
        );

        return $this->db->affectedRows() > 0;
    }

    public function createForRoles(array $roles, $type, $title, $message, $relatedType, $relatedId, $link, $dedupePrefix)
    {
        $roles = array_values(array_unique(array_filter(array_map('strval', $roles))));

        if (empty($roles)) {
            return 0;
        }

        $placeholders = implode(', ', array_fill(0, count($roles), '?'));
        $types = 'ssssiss' . str_repeat('s', count($roles));
        $params = [
            $type,
            $title,
            $message,
            $relatedType,
            $relatedId === null ? null : (int) $relatedId,
            $link,
            $dedupePrefix,
        ];

        foreach ($roles as $role) {
            $params[] = $role;
        }

        $sql = 'INSERT IGNORE INTO notifications
                    (user_id, type, title, message, related_type, related_id, link, dedupe_key)
                SELECT u.id, ?, ?, ?, ?, ?, ?, CONCAT(?, \':\', u.id)
                FROM users u
                WHERE u.user_type IN (' . $placeholders . ')';

        $this->execute($sql, $types, ...$params);

        return $this->db->affectedRows();
    }
}
