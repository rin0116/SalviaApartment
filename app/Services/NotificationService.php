<?php

final class NotificationService
{
    private $notifications;

    public function __construct()
    {
        $this->notifications = new Notification();
    }

    public function forUser($userId, $unreadOnly = false, $limit = 100)
    {
        $userId = (int) $userId;

        if ($userId <= 0) {
            return [];
        }

        return $this->notifications->forUser($userId, (bool) $unreadOnly, (int) $limit);
    }

    public function unreadCount($userId)
    {
        $userId = (int) $userId;

        return $userId > 0 ? $this->notifications->unreadCount($userId) : 0;
    }

    public function markRead($notificationId, $userId)
    {
        $notificationId = (int) $notificationId;
        $userId = (int) $userId;

        if ($notificationId <= 0 || $userId <= 0) {
            throw new InvalidArgumentException('Select a valid notification.');
        }

        return $this->notifications->markRead($notificationId, $userId);
    }

    public function markAllRead($userId)
    {
        $userId = (int) $userId;

        if ($userId <= 0) {
            throw new InvalidArgumentException('Select a valid account.');
        }

        return $this->notifications->markAllRead($userId);
    }

    public function createForUser($userId, $type, $title, $message, $relatedType = null, $relatedId = null, $link = null, $dedupeKey = null)
    {
        $userId = (int) $userId;

        if ($userId <= 0) {
            return false;
        }

        return $this->notifications->create(
            $userId,
            $this->limit($type, 50),
            $this->limit($title, 150),
            $this->limit($message, 10000),
            $relatedType === null ? null : $this->limit($relatedType, 50),
            $relatedId,
            $link === null ? null : $this->limit($link, 255),
            $dedupeKey === null ? null : $this->limit($dedupeKey, 191)
        );
    }

    public function createForRoles(array $roles, $type, $title, $message, $relatedType = null, $relatedId = null, $link = null, $dedupePrefix = null)
    {
        return $this->notifications->createForRoles(
            $roles,
            $this->limit($type, 50),
            $this->limit($title, 150),
            $this->limit($message, 10000),
            $relatedType === null ? null : $this->limit($relatedType, 50),
            $relatedId,
            $link === null ? null : $this->limit($link, 255),
            $dedupePrefix === null ? null : $this->limit($dedupePrefix, 180)
        );
    }

    private function limit($value, $length)
    {
        $value = (string) $value;

        if (function_exists('mb_substr')) {
            return mb_substr($value, 0, (int) $length, 'UTF-8');
        }

        return substr($value, 0, (int) $length);
    }
}
