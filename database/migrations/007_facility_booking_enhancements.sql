ALTER TABLE facilities
  ADD COLUMN IF NOT EXISTS opening_time TIME NOT NULL DEFAULT '08:00:00' AFTER booking_rules,
  ADD COLUMN IF NOT EXISTS closing_time TIME NOT NULL DEFAULT '22:00:00' AFTER opening_time,
  ADD COLUMN IF NOT EXISTS slot_duration_minutes INT NOT NULL DEFAULT 60 AFTER closing_time,
  ADD COLUMN IF NOT EXISTS max_duration_minutes INT NOT NULL DEFAULT 240 AFTER slot_duration_minutes,
  ADD COLUMN IF NOT EXISTS cancellation_hours INT NOT NULL DEFAULT 24 AFTER capacity;

ALTER TABLE facility_bookings
  ADD COLUMN IF NOT EXISTS guests INT NULL AFTER notes,
  ADD COLUMN IF NOT EXISTS decision_remarks TEXT NULL AFTER approved_by,
  ADD COLUMN IF NOT EXISTS decided_by INT NULL AFTER decision_remarks,
  ADD COLUMN IF NOT EXISTS decided_at TIMESTAMP NULL DEFAULT NULL AFTER decided_by,
  ADD COLUMN IF NOT EXISTS cancellation_reason TEXT NULL AFTER decided_at,
  ADD COLUMN IF NOT EXISTS cancelled_by INT NULL AFTER cancellation_reason,
  ADD COLUMN IF NOT EXISTS cancelled_at TIMESTAMP NULL DEFAULT NULL AFTER cancelled_by;

SET @fk_exists = (
  SELECT COUNT(*)
  FROM information_schema.TABLE_CONSTRAINTS
  WHERE CONSTRAINT_SCHEMA = DATABASE()
    AND TABLE_NAME = 'facility_bookings'
    AND CONSTRAINT_NAME = 'fk_fb_decided_by'
);

SET @sql = IF(
  @fk_exists = 0,
  'ALTER TABLE facility_bookings ADD CONSTRAINT fk_fb_decided_by FOREIGN KEY (decided_by) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE',
  'SELECT 1'
);

PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @fk_exists = (
  SELECT COUNT(*)
  FROM information_schema.TABLE_CONSTRAINTS
  WHERE CONSTRAINT_SCHEMA = DATABASE()
    AND TABLE_NAME = 'facility_bookings'
    AND CONSTRAINT_NAME = 'fk_fb_cancelled_by'
);

SET @sql = IF(
  @fk_exists = 0,
  'ALTER TABLE facility_bookings ADD CONSTRAINT fk_fb_cancelled_by FOREIGN KEY (cancelled_by) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE',
  'SELECT 1'
);

PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @idx_exists = (
  SELECT COUNT(*)
  FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'facility_bookings'
    AND INDEX_NAME = 'idx_fb_availability'
);

SET @sql = IF(
  @idx_exists = 0,
  'ALTER TABLE facility_bookings ADD INDEX idx_fb_availability (facility_id, booking_date, status, start_time, end_time)',
  'SELECT 1'
);

PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @idx_exists = (
  SELECT COUNT(*)
  FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'facilities'
    AND INDEX_NAME = 'idx_facilities_active'
);

SET @sql = IF(
  @idx_exists = 0,
  'ALTER TABLE facilities ADD INDEX idx_facilities_active (is_active, name)',
  'SELECT 1'
);

PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO facilities
  (name, description, booking_rules, capacity, is_active, opening_time, closing_time, slot_duration_minutes, max_duration_minutes, cancellation_hours)
VALUES
  ('Multipurpose Hall', 'Air-conditioned hall for private events, meetings and community activities.', 'Keep noise at a reasonable level. Leave the hall clean and return furniture to its original arrangement. No smoking. Cancel at least 48 hours before the booking.', 120, 1, '08:00:00', '22:00:00', 60, 240, 48),
  ('Swimming Pool', 'Shared swimming pool area for residents and registered guests.', 'Shower before entering. Children must be supervised by an adult. No glass containers or food in the pool area. Cancel at least 12 hours before the booking.', 40, 1, '07:00:00', '21:00:00', 60, 120, 12),
  ('Gym', 'Residents-only fitness room with cardio and strength equipment.', 'Wipe equipment after use. Wear proper sports attire and indoor shoes. Re-rack weights. Cancel at least 24 hours before the booking.', 30, 1, '06:00:00', '22:00:00', 60, 120, 24),
  ('Badminton Court', 'Indoor badminton court available for hourly reservations.', 'Non-marking sports shoes only. Bring your own rackets and shuttlecocks. Leave the court tidy. Cancel at least 24 hours before the booking.', 12, 1, '08:00:00', '23:00:00', 60, 120, 24),
  ('BBQ Area', 'Outdoor barbecue area for family and resident gatherings.', 'Clean the grill and dispose of ash and rubbish after use. Keep noise low after 10:00 PM. Cancel at least 48 hours before the booking.', 20, 1, '10:00:00', '22:00:00', 60, 180, 48);
