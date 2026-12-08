ALTER TABLE notifications
  ADD COLUMN IF NOT EXISTS dedupe_key VARCHAR(191) NULL AFTER link,
  ADD COLUMN IF NOT EXISTS read_at TIMESTAMP NULL DEFAULT NULL AFTER is_read;

SET @idx_exists = (
  SELECT COUNT(*)
  FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'notifications'
    AND INDEX_NAME = 'uniq_notifications_dedupe'
);

SET @sql = IF(
  @idx_exists = 0,
  'ALTER TABLE notifications ADD UNIQUE KEY uniq_notifications_dedupe (dedupe_key)',
  'SELECT 1'
);

PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @idx_exists = (
  SELECT COUNT(*)
  FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'notifications'
    AND INDEX_NAME = 'idx_notifications_related'
);

SET @sql = IF(
  @idx_exists = 0,
  'ALTER TABLE notifications ADD INDEX idx_notifications_related (related_type, related_id)',
  'SELECT 1'
);

PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
