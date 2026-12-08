<?php

final class MaintenanceRequest extends Model
{
    public function all()
    {
        return $this->fetchAll(
            'SELECT mr.*, u.full_name AS owner_name, s.full_name AS assigned_staff_name
             FROM maintenance_requests mr
             JOIN users u ON u.id = mr.user_id
             LEFT JOIN users s ON s.id = mr.assigned_staff_id
             ORDER BY mr.created_at DESC, mr.request_id DESC'
        );
    }

    public function forOwner($userId)
    {
        return $this->fetchAll(
            'SELECT mr.*, s.full_name AS assigned_staff_name
             FROM maintenance_requests mr
             LEFT JOIN users s ON s.id = mr.assigned_staff_id
             WHERE mr.user_id = ?
             ORDER BY mr.created_at DESC, mr.request_id DESC',
            'i',
            (int) $userId
        );
    }

    public function find($requestId)
    {
        return $this->fetchOne(
            'SELECT mr.*, u.full_name AS owner_name, u.house_unit AS owner_unit, s.full_name AS assigned_staff_name
             FROM maintenance_requests mr
             JOIN users u ON u.id = mr.user_id
             LEFT JOIN users s ON s.id = mr.assigned_staff_id
             WHERE mr.request_id = ?
             LIMIT 1',
            'i',
            (int) $requestId
        );
    }

    public function findForOwner($requestId, $userId)
    {
        return $this->fetchOne(
            'SELECT mr.*, s.full_name AS assigned_staff_name
             FROM maintenance_requests mr
             LEFT JOIN users s ON s.id = mr.assigned_staff_id
             WHERE mr.request_id = ? AND mr.user_id = ?
             LIMIT 1',
            'ii',
            (int) $requestId,
            (int) $userId
        );
    }

    public function history($requestId)
    {
        return $this->fetchAll(
            'SELECT h.*, u.full_name AS changed_by_name
             FROM maintenance_status_history h
             LEFT JOIN users u ON u.id = h.changed_by
             WHERE h.request_id = ?
             ORDER BY h.created_at ASC, h.id ASC',
            'i',
            (int) $requestId
        );
    }

    public function staffMembers()
    {
        return $this->fetchAll(
            "SELECT id, username, full_name FROM users WHERE user_type = 'staff' ORDER BY full_name ASC"
        );
    }

    public function staffMember($staffId)
    {
        return $this->fetchOne(
            "SELECT id, username, full_name FROM users WHERE id = ? AND user_type = 'staff' LIMIT 1",
            'i',
            (int) $staffId
        );
    }

    public function create($userId, $houseUnit, $description, $priority, $status, $imagePath = null)
    {
        if ($imagePath !== null) {
            $this->execute(
                'INSERT INTO maintenance_requests (user_id, house_unit, description, priority, status, image_path) VALUES (?, ?, ?, ?, ?, ?)',
                'isssss',
                (int) $userId,
                $houseUnit,
                $description,
                $priority,
                $status,
                $imagePath
            );
        } else {
            $this->execute(
                'INSERT INTO maintenance_requests (user_id, house_unit, description, priority, status) VALUES (?, ?, ?, ?, ?)',
                'issss',
                (int) $userId,
                $houseUnit,
                $description,
                $priority,
                $status
            );
        }

        return (int) $this->insertId();
    }

    public function setStatus($requestId, $status)
    {
        $this->execute(
            'UPDATE maintenance_requests SET status = ?, updated_at = NOW() WHERE request_id = ?',
            'si',
            $status,
            (int) $requestId
        );
    }

    public function setAssignment($requestId, $staffId)
    {
        $this->execute(
            'UPDATE maintenance_requests SET assigned_staff_id = ?, updated_at = NOW() WHERE request_id = ?',
            'ii',
            (int) $staffId,
            (int) $requestId
        );
    }

    public function setStatusAndAssignment($requestId, $status, $staffId)
    {
        $this->execute(
            'UPDATE maintenance_requests SET status = ?, assigned_staff_id = ?, updated_at = NOW() WHERE request_id = ?',
            'sii',
            $status,
            (int) $staffId,
            (int) $requestId
        );
    }

    public function touch($requestId)
    {
        $this->execute(
            'UPDATE maintenance_requests SET updated_at = NOW() WHERE request_id = ?',
            'i',
            (int) $requestId
        );
    }

    public function addHistory($requestId, $eventType, $fromStatus, $toStatus, $remarks, $changedBy)
    {
        $this->execute(
            'INSERT INTO maintenance_status_history (request_id, event_type, from_status, to_status, remarks, changed_by) VALUES (?, ?, ?, ?, ?, ?)',
            'issssi',
            (int) $requestId,
            $eventType,
            $fromStatus,
            $toStatus,
            $remarks,
            $changedBy === null ? null : (int) $changedBy
        );

        return $this->insertId();
    }
}
