<?php

final class FacilityBooking extends Model
{
    public function facilities($activeOnly = false)
    {
        $sql = 'SELECT * FROM facilities';

        if ($activeOnly) {
            $sql .= ' WHERE is_active = 1';
        }

        $sql .= ' ORDER BY name ASC';

        return $this->fetchAll($sql);
    }

    public function findFacility($facilityId)
    {
        return $this->fetchOne(
            'SELECT * FROM facilities WHERE id = ? LIMIT 1',
            'i',
            (int) $facilityId
        );
    }

    public function findFacilityForUpdate($facilityId)
    {
        return $this->fetchOne(
            'SELECT * FROM facilities WHERE id = ? LIMIT 1 FOR UPDATE',
            'i',
            (int) $facilityId
        );
    }

    public function facilityNameExists($name, $excludeId = null)
    {
        $excludeId = $excludeId === null ? 0 : (int) $excludeId;

        return $this->fetchOne(
            'SELECT id FROM facilities WHERE name = ? AND id <> ? LIMIT 1',
            'si',
            trim((string) $name),
            $excludeId
        ) !== null;
    }

    public function createFacility(array $data)
    {
        $this->execute(
            'INSERT INTO facilities (name, description, booking_rules, capacity, is_active, opening_time, closing_time, slot_duration_minutes, max_duration_minutes, cancellation_hours)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            'sssiissiii',
            $data['name'],
            $data['description'],
            $data['booking_rules'],
            $data['capacity'],
            (int) $data['is_active'],
            $data['opening_time'],
            $data['closing_time'],
            (int) $data['slot_duration_minutes'],
            (int) $data['max_duration_minutes'],
            (int) $data['cancellation_hours']
        );

        return $this->insertId();
    }

    public function updateFacility($facilityId, array $data)
    {
        $this->execute(
            'UPDATE facilities
             SET name = ?, description = ?, booking_rules = ?, capacity = ?, is_active = ?, opening_time = ?, closing_time = ?, slot_duration_minutes = ?, max_duration_minutes = ?, cancellation_hours = ?
             WHERE id = ?',
            'sssiissiiii',
            $data['name'],
            $data['description'],
            $data['booking_rules'],
            $data['capacity'],
            (int) $data['is_active'],
            $data['opening_time'],
            $data['closing_time'],
            (int) $data['slot_duration_minutes'],
            (int) $data['max_duration_minutes'],
            (int) $data['cancellation_hours'],
            (int) $facilityId
        );
    }

    public function deleteFacility($facilityId)
    {
        $this->execute('DELETE FROM facilities WHERE id = ?', 'i', (int) $facilityId);
    }

    public function setFacilityActive($facilityId, $active)
    {
        $this->execute(
            'UPDATE facilities SET is_active = ? WHERE id = ?',
            'ii',
            $active ? 1 : 0,
            (int) $facilityId
        );
    }

    public function facilityBookingCount($facilityId)
    {
        $row = $this->fetchOne(
            'SELECT COUNT(*) AS total FROM facility_bookings WHERE facility_id = ?',
            'i',
            (int) $facilityId
        );

        return $row ? (int) $row['total'] : 0;
    }

    public function bookingsForFacilityDate($facilityId, $date)
    {
        return $this->fetchAll(
            'SELECT * FROM facility_bookings
             WHERE facility_id = ? AND booking_date = ?
             ORDER BY start_time ASC, id ASC',
            'is',
            (int) $facilityId,
            $date
        );
    }

    public function overlapCount($facilityId, $date, $startTime, $endTime, array $statuses, $excludeId = null)
    {
        if (empty($statuses)) {
            return 0;
        }

        $placeholders = implode(', ', array_fill(0, count($statuses), '?'));
        $sql = 'SELECT COUNT(*) AS total FROM facility_bookings
                WHERE facility_id = ?
                  AND booking_date = ?
                  AND status IN (' . $placeholders . ')';
        $types = 'is' . str_repeat('s', count($statuses));
        $params = array_merge([(int) $facilityId, $date], array_values($statuses));

        if ($excludeId !== null) {
            $sql .= ' AND id <> ?';
            $types .= 'i';
            $params[] = (int) $excludeId;
        }

        $sql .= ' AND start_time < ? AND end_time > ?';
        $types .= 'ss';
        $params[] = $endTime;
        $params[] = $startTime;

        $row = $this->fetchOne($sql, $types, ...$params);

        return $row ? (int) $row['total'] : 0;
    }

    public function hasBlockingOverlapForUpdate($facilityId, $date, $startTime, $endTime, array $statuses)
    {
        if (empty($statuses)) {
            return false;
        }

        $placeholders = implode(', ', array_fill(0, count($statuses), '?'));
        $sql = 'SELECT id FROM facility_bookings
                WHERE facility_id = ?
                  AND booking_date = ?
                  AND status IN (' . $placeholders . ')
                  AND start_time < ?
                  AND end_time > ?
                LIMIT 1
                FOR UPDATE';
        $types = 'is' . str_repeat('s', count($statuses)) . 'ss';
        $params = array_merge([(int) $facilityId, $date], array_values($statuses), [$endTime, $startTime]);

        return $this->fetchOne($sql, $types, ...$params) !== null;
    }

    public function insertBooking($facilityId, $userId, $date, $startTime, $endTime, $notes, $guests)
    {
        $this->execute(
            "INSERT INTO facility_bookings (facility_id, user_id, booking_date, start_time, end_time, status, notes, guests)
             VALUES (?, ?, ?, ?, ?, 'Pending', ?, ?)",
            'iissssi',
            (int) $facilityId,
            (int) $userId,
            $date,
            $startTime,
            $endTime,
            $notes,
            $guests === null ? null : (int) $guests
        );

        return $this->insertId();
    }

    public function userBookings($userId)
    {
        return $this->fetchAll(
            'SELECT b.*, f.name AS facility_name, f.cancellation_hours
             FROM facility_bookings b
             JOIN facilities f ON f.id = b.facility_id
             WHERE b.user_id = ?
             ORDER BY b.booking_date DESC, b.start_time DESC, b.id DESC',
            'i',
            (int) $userId
        );
    }

    public function allBookings($status = null)
    {
        $sql = 'SELECT b.*, f.name AS facility_name, f.opening_time, f.closing_time,
                       f.cancellation_hours, u.full_name AS owner_name, u.house_unit AS owner_unit,
                       d.full_name AS decided_by_name, c.full_name AS cancelled_by_name
                FROM facility_bookings b
                JOIN facilities f ON f.id = b.facility_id
                JOIN users u ON u.id = b.user_id
                LEFT JOIN users d ON d.id = b.decided_by
                LEFT JOIN users c ON c.id = b.cancelled_by';
        $types = '';
        $params = [];

        if ($status !== null && $status !== '' && $status !== 'All') {
            $sql .= ' WHERE b.status = ?';
            $types = 's';
            $params[] = $status;
        }

        $sql .= " ORDER BY FIELD(b.status, 'Pending', 'Approved', 'Rejected', 'Cancelled'),
                         b.booking_date DESC, b.start_time DESC, b.id DESC";

        return $this->fetchAll($sql, $types, ...$params);
    }

    public function findBooking($bookingId)
    {
        return $this->fetchOne(
            'SELECT b.*, f.name AS facility_name, f.opening_time, f.closing_time,
                    f.cancellation_hours, u.full_name AS owner_name, u.house_unit AS owner_unit,
                    d.full_name AS decided_by_name, c.full_name AS cancelled_by_name
             FROM facility_bookings b
             JOIN facilities f ON f.id = b.facility_id
             JOIN users u ON u.id = b.user_id
             LEFT JOIN users d ON d.id = b.decided_by
             LEFT JOIN users c ON c.id = b.cancelled_by
             WHERE b.id = ?
             LIMIT 1',
            'i',
            (int) $bookingId
        );
    }

    public function findBookingForOwner($bookingId, $userId)
    {
        return $this->fetchOne(
            'SELECT b.*, f.name AS facility_name, f.cancellation_hours
             FROM facility_bookings b
             JOIN facilities f ON f.id = b.facility_id
             WHERE b.id = ? AND b.user_id = ?
             LIMIT 1',
            'ii',
            (int) $bookingId,
            (int) $userId
        );
    }

    public function decideBooking($bookingId, $status, $adminId, $remarks)
    {
        $approvedBy = $status === 'Approved' ? (int) $adminId : null;

        $this->execute(
            "UPDATE facility_bookings
             SET status = ?, decision_remarks = ?, decided_by = ?, decided_at = NOW(), approved_by = ?, updated_at = NOW()
             WHERE id = ? AND status = 'Pending'",
            'ssiii',
            $status,
            $remarks,
            (int) $adminId,
            $approvedBy,
            (int) $bookingId
        );

        return $this->db->affectedRows();
    }

    public function cancelBooking($bookingId, $userId, $reason)
    {
        $this->execute(
            "UPDATE facility_bookings
             SET status = 'Cancelled', cancellation_reason = ?, cancelled_by = ?, cancelled_at = NOW(), updated_at = NOW()
             WHERE id = ? AND user_id = ? AND status IN ('Pending', 'Approved')",
            'siii',
            $reason,
            (int) $userId,
            (int) $bookingId,
            (int) $userId
        );

        return $this->db->affectedRows();
    }
}
