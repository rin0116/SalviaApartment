<?php

final class NoticeService extends EventSubject
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
        $this->attachObserver(new NotificationObserver());
    }

    public function publish($title, $content)
    {
        $title = trim((string) $title);
        $content = trim((string) $content);

        if ($title === '') {
            throw new InvalidArgumentException('Notice title is required.');
        }

        if (strlen($title) > 100) {
            throw new InvalidArgumentException('Notice title must be 100 characters or fewer.');
        }

        if ($content === '') {
            throw new InvalidArgumentException('Notice content is required.');
        }

        $this->db->begin();

        try {
            $this->db->execute(
                'INSERT INTO news_notices (title, content) VALUES (?, ?)',
                'ss',
                $title,
                $content
            );

            $noticeId = (int) $this->db->insertId();
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }

        $this->notifyObservers([
            'type' => 'notice_published',
            'notice_id' => $noticeId,
            'title' => $title,
            'content' => $content,
            'timestamp' => date('Y-m-d H:i:s'),
        ]);

        return $noticeId;
    }
}
