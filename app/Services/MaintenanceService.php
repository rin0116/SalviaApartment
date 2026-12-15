<?php

final class MaintenanceService
{
    public const STATUSES = ['Pending', 'Assigned', 'In Progress', 'Completed'];

    private $requests;
    private $db;

    public function __construct()
    {
        $this->requests = new MaintenanceRequest();
        $this->db = Database::getInstance();
    }

    public static function statuses()
    {
        return self::STATUSES;
    }

    public function normalizeStatus($status)
    {
        $status = trim((string) $status);

        return strcasecmp($status, 'DONE') === 0 ? 'Completed' : $status;
    }

    public function statusIndex($status)
    {
        $index = array_search($this->normalizeStatus($status), self::STATUSES, true);

        return $index === false ? 0 : (int) $index;
    }

    public function allRequests()
    {
        return $this->requests->all();
    }

    public function requestsForOwner($userId)
    {
        return $this->requests->forOwner((int) $userId);
    }

    public function detail($requestId)
    {
        return $this->requests->find((int) $requestId);
    }

    public function detailForOwner($requestId, $userId)
    {
        return $this->requests->findForOwner((int) $requestId, (int) $userId);
    }

    public function history($requestId)
    {
        return $this->requests->history((int) $requestId);
    }

    public function staffMembers()
    {
        return $this->requests->staffMembers();
    }

    public function timeline($requestId)
    {
        $request = $this->requests->find((int) $requestId);
        $currentStatus = $request ? $this->normalizeStatus($request['status']) : 'Pending';

        return [
            'current' => $currentStatus,
            'index' => $this->statusIndex($currentStatus),
            'steps' => self::STATUSES,
            'history' => $request ? $this->requests->history((int) $requestId) : [],
        ];
    }

    public function logInitialStatus($requestId, $status, $changedBy, $remarks = 'Request submitted')
    {
        $status = $this->normalizeStatus($status);

        if (!in_array($status, self::STATUSES, true)) {
            throw new InvalidArgumentException('Select a valid status.');
        }

        return $this->requests->addHistory(
            (int) $requestId,
            'status',
            null,
            $status,
            trim((string) $remarks) !== '' ? trim((string) $remarks) : null,
            $changedBy === null ? null : (int) $changedBy
        );
    }

    public function createRequest($userId, $houseUnit, $description, $priority, $status = 'Pending', $imagePath = null, $actorId = null, $actorRole = 'owner')
    {
        $userId = (int) $userId;
        $houseUnit = trim((string) $houseUnit);
        $description = trim((string) $description);
        $priority = trim((string) $priority);
        $status = $this->normalizeStatus($status);

        if ($userId <= 0) {
            throw new InvalidArgumentException('Select a valid owner.');
        }

        if ($houseUnit === '') {
            throw new InvalidArgumentException('A house unit is required.');
        }

        if ($description === '') {
            throw new InvalidArgumentException('Description is required.');
        }

        if (!in_array($priority, ['Low', 'Medium', 'High'], true)) {
            throw new InvalidArgumentException('Select a valid priority.');
        }

        if (!in_array($status, self::STATUSES, true)) {
            throw new InvalidArgumentException('Select a valid status.');
        }

        $this->db->begin();

        try {
            $requestId = $this->requests->create($userId, $houseUnit, $description, $priority, $status, $imagePath);
            $this->logInitialStatus(
                $requestId,
                $status,
                $actorId === null ? null : (int) $actorId,
                $actorRole === 'admin' ? 'Report created by admin' : 'Request submitted'
            );
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }

        return $requestId;
    }

    public function updateProgress($requestId, $actorId, $actorRole, $newStatus, $remarks = '', $assignedStaffId = null)
    {
        if (!in_array($actorRole, ['admin', 'staff'], true)) {
            throw new InvalidArgumentException('You are not authorized to update maintenance progress.');
        }

        $requestId = (int) $requestId;

        if ($requestId <= 0) {
            throw new InvalidArgumentException('Select a valid maintenance request.');
        }

        $request = $this->requests->find($requestId);

        if (!$request) {
            throw new InvalidArgumentException('Maintenance request not found.');
        }

        $remarks = trim((string) $remarks);

        if (strlen($remarks) > 1000) {
            throw new InvalidArgumentException('Remarks must be 1000 characters or fewer.');
        }

        $targetStatus = null;

        if ($newStatus !== null && trim((string) $newStatus) !== '') {
            $targetStatus = $this->normalizeStatus($newStatus);

            if (!in_array($targetStatus, self::STATUSES, true)) {
                throw new InvalidArgumentException('Select a valid status.');
            }
        }

        $currentStatus = $this->normalizeStatus($request['status']);
        $currentAssigned = $request['assigned_staff_id'] !== null ? (int) $request['assigned_staff_id'] : null;
        $newAssigned = $currentAssigned;
        $assignmentChanged = false;
        $assignedStaff = null;

        if ($assignedStaffId !== null) {
            if ($actorRole !== 'admin') {
                throw new InvalidArgumentException('Only administrators can assign staff.');
            }

            $staffId = (int) $assignedStaffId;

            if ($staffId <= 0) {
                throw new InvalidArgumentException('Select a valid staff member.');
            }

            $assignedStaff = $this->requests->staffMember($staffId);

            if (!$assignedStaff) {
                throw new InvalidArgumentException('Select a valid staff member.');
            }

            if ($staffId !== $currentAssigned) {
                $newAssigned = $staffId;
                $assignmentChanged = true;
            }
        }

        $statusChanged = $targetStatus !== null && $targetStatus !== $currentStatus;
        $remarkOnly = !$statusChanged && !$assignmentChanged && $remarks !== '';

        if (!$statusChanged && !$assignmentChanged && !$remarkOnly) {
            throw new InvalidArgumentException('No changes to record.');
        }

        $this->db->begin();

        try {
            if ($targetStatus !== null) {
                if ($assignmentChanged) {
                    $this->requests->setStatusAndAssignment($requestId, $targetStatus, $newAssigned);
                } else {
                    $this->requests->setStatus($requestId, $targetStatus);
                }
            } elseif ($assignmentChanged) {
                $this->requests->setAssignment($requestId, $newAssigned);
            } else {
                $this->requests->touch($requestId);
            }

            if ($statusChanged) {
                $this->requests->addHistory(
                    $requestId,
                    'status',
                    $currentStatus,
                    $targetStatus,
                    $remarks !== '' ? $remarks : null,
                    (int) $actorId
                );
            }

            if ($assignmentChanged) {
                $assignmentRemarks = 'Assigned to ' . $assignedStaff['full_name'];

                if ($remarks !== '') {
                    $assignmentRemarks .= ': ' . $remarks;
                }

                $this->requests->addHistory(
                    $requestId,
                    'assignment',
                    $statusChanged ? $targetStatus : $currentStatus,
                    $statusChanged ? $targetStatus : $currentStatus,
                    $assignmentRemarks,
                    (int) $actorId
                );
            } elseif ($remarkOnly) {
                $this->requests->addHistory(
                    $requestId,
                    'remark',
                    $currentStatus,
                    $currentStatus,
                    $remarks,
                    (int) $actorId
                );
            }

            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }

        return $this->requests->find($requestId);
    }
}
