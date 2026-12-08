ALTER TABLE maintenance_requests
  ADD COLUMN IF NOT EXISTS assigned_staff_id INT NULL AFTER priority,
  ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP NULL DEFAULT NULL AFTER created_at;

SET @fk_exists = (
  SELECT COUNT(*)
  FROM information_schema.TABLE_CONSTRAINTS
  WHERE CONSTRAINT_SCHEMA = DATABASE()
    AND TABLE_NAME = 'maintenance_requests'
    AND CONSTRAINT_NAME = 'fk_mr_assigned_staff'
);

SET @sql = IF(
  @fk_exists = 0,
  'ALTER TABLE maintenance_requests ADD CONSTRAINT fk_mr_assigned_staff FOREIGN KEY (assigned_staff_id) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE',
  'SELECT 1'
);

PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

CREATE TABLE IF NOT EXISTS maintenance_status_history (
  id INT NOT NULL AUTO_INCREMENT,
  request_id INT NOT NULL,
  event_type VARCHAR(20) NOT NULL DEFAULT 'status',
  from_status VARCHAR(20) NULL,
  to_status VARCHAR(20) NOT NULL,
  remarks TEXT NULL,
  changed_by INT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_msh_request_created (request_id, created_at),
  KEY idx_msh_event_type (event_type),
  CONSTRAINT fk_msh_request FOREIGN KEY (request_id) REFERENCES maintenance_requests(request_id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_msh_changed_by FOREIGN KEY (changed_by) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE maintenance_status_history
  ADD COLUMN IF NOT EXISTS event_type VARCHAR(20) NOT NULL DEFAULT 'status' AFTER request_id;

INSERT INTO maintenance_status_history (request_id, event_type, from_status, to_status, remarks, changed_by, created_at)
SELECT
  mr.request_id,
  'status',
  NULL,
  CASE WHEN mr.status = 'DONE' THEN 'Completed' ELSE mr.status END,
  'Existing request imported',
  NULL,
  mr.created_at
FROM maintenance_requests mr
LEFT JOIN maintenance_status_history h ON h.request_id = mr.request_id
WHERE h.id IS NULL;
