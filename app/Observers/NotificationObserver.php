<?php

final class NotificationObserver implements ObserverInterface
{
    private $notifications;

    public function __construct($notifications = null)
    {
        $this->notifications = $notifications instanceof NotificationService
            ? $notifications
            : new NotificationService();
    }

    public function update(array $event)
    {
        $type = isset($event['type']) ? $event['type'] : '';

        try {
            if ($type === 'maintenance_created') {
                $this->maintenanceCreated($event);
            } elseif ($type === 'maintenance_progress') {
                $this->maintenanceProgress($event);
            } elseif ($type === 'facility_booking_created') {
                $this->facilityCreated($event);
            } elseif ($type === 'facility_booking_approved') {
                $this->facilityDecision($event, 'Approved');
            } elseif ($type === 'facility_booking_rejected') {
                $this->facilityDecision($event, 'Rejected');
            } elseif ($type === 'facility_booking_cancelled') {
                $this->facilityDecision($event, 'Cancelled');
            } elseif ($type === 'notice_published') {
                $this->noticePublished($event);
            }
        } catch (Throwable $e) {
            error_log('Notification dispatch failed for ' . $type . ': ' . $e->getMessage());
        }
    }

    private function maintenanceCreated(array $event)
    {
        $requestId = (int) ($event['request_id'] ?? 0);
        $ownerId = (int) ($event['owner_id'] ?? 0);

        if ($requestId <= 0 || $ownerId <= 0) {
            return;
        }

        $priority = (string) ($event['priority'] ?? 'Medium');
        $actorRole = (string) ($event['actor_role'] ?? 'owner');
        $title = $actorRole === 'admin' ? 'Maintenance request recorded' : 'Maintenance request submitted';
        $message = 'Maintenance request #' . $requestId . ' was '
            . ($actorRole === 'admin' ? 'recorded for your unit' : 'submitted successfully')
            . ' with ' . $priority . ' priority. You can track its progress from your dashboard.';

        $this->send(
            $ownerId,
            'maintenance_created',
            $title,
            $message,
            'maintenance_request',
            $requestId,
            'maintenance_tracking.php#request-' . $requestId,
            'maintenance:' . $requestId . ':created:user:' . $ownerId
        );
    }

    private function maintenanceProgress(array $event)
    {
        $requestId = (int) ($event['request_id'] ?? 0);
        $ownerId = (int) ($event['owner_id'] ?? 0);

        if ($requestId <= 0 || $ownerId <= 0) {
            return;
        }

        $remarks = trim((string) ($event['remarks'] ?? ''));
        $timestamp = (string) ($event['timestamp'] ?? date('Y-m-d H:i:s'));
        $statusChanged = !empty($event['status_changed']);
        $assignmentChanged = !empty($event['assignment_changed']);
        $toStatus = (string) ($event['to_status'] ?? '');
        $statusHistoryId = (int) ($event['status_history_id'] ?? 0);
        $assignmentHistoryId = (int) ($event['assignment_history_id'] ?? 0);
        $remarkHistoryId = (int) ($event['remark_history_id'] ?? 0);
        $link = 'maintenance_tracking.php#request-' . $requestId;

        if ($statusChanged) {
            if ($toStatus === 'Completed') {
                $title = 'Maintenance request completed';
                $message = 'Your maintenance request #' . $requestId . ' has been completed.';
            } else {
                $fromStatus = (string) ($event['from_status'] ?? 'Pending');
                $title = 'Maintenance status updated';
                $message = 'Your maintenance request #' . $requestId . ' changed from '
                    . $fromStatus . ' to ' . $toStatus . '.';
            }

            if ($remarks !== '') {
                $message .= ' Remarks: ' . $remarks;
            }

            $dedupe = $statusHistoryId > 0
                ? 'maintenance:' . $requestId . ':history:' . $statusHistoryId . ':user:' . $ownerId
                : 'maintenance:' . $requestId . ':status:' . $toStatus . ':user:' . $ownerId . ':' . $timestamp;

            $this->send(
                $ownerId,
                $toStatus === 'Completed' ? 'maintenance_completed' : 'maintenance_status',
                $title,
                $message,
                'maintenance_request',
                $requestId,
                $link,
                $dedupe
            );
        }

        if ($assignmentChanged) {
            $staffName = trim((string) ($event['assigned_staff_name'] ?? 'a staff member'));
            $title = 'Staff assigned to your request';
            $message = 'Maintenance request #' . $requestId . ' has been assigned to ' . $staffName . '.';

            if ($remarks !== '') {
                $message .= ' Note: ' . $remarks;
            }

            $staffId = (int) ($event['assigned_staff_id'] ?? 0);
            $dedupe = $assignmentHistoryId > 0
                ? 'maintenance:' . $requestId . ':history:' . $assignmentHistoryId . ':user:' . $ownerId
                : 'maintenance:' . $requestId . ':assignment:' . $staffId . ':user:' . $ownerId . ':' . $timestamp;

            $this->send(
                $ownerId,
                'maintenance_assigned',
                $title,
                $message,
                'maintenance_request',
                $requestId,
                $link,
                $dedupe
            );
        }

        if (!$statusChanged && !$assignmentChanged && $remarks !== '') {
            $title = 'New maintenance progress note';
            $message = 'A new progress note was added to maintenance request #' . $requestId . ': ' . $remarks;
            $dedupe = $remarkHistoryId > 0
                ? 'maintenance:' . $requestId . ':history:' . $remarkHistoryId . ':user:' . $ownerId
                : 'maintenance:' . $requestId . ':remark:user:' . $ownerId . ':' . $timestamp;

            $this->send(
                $ownerId,
                'maintenance_remark',
                $title,
                $message,
                'maintenance_request',
                $requestId,
                $link,
                $dedupe
            );
        }
    }

    private function facilityCreated(array $event)
    {
        $bookingId = (int) ($event['booking_id'] ?? 0);
        $ownerId = (int) ($event['owner_id'] ?? 0);

        if ($bookingId <= 0 || $ownerId <= 0) {
            return;
        }

        $facility = (string) ($event['facility_name'] ?? 'the selected facility');
        $date = $this->dateLabel($event['booking_date'] ?? '');
        $start = $this->timeLabel($event['start_time'] ?? '');
        $end = $this->timeLabel($event['end_time'] ?? '');
        $message = 'Your reservation for ' . $facility . ' on ' . $date . ' from '
            . $start . ' to ' . $end . ' was submitted and is waiting for admin approval.';

        $this->sendFacility(
            $ownerId,
            'facility_booking_created',
            'Facility reservation submitted',
            $message,
            $bookingId,
            'Pending',
            'facility_booking:' . $bookingId . ':Pending:user:' . $ownerId
        );
    }

    private function facilityDecision(array $event, $status)
    {
        $bookingId = (int) ($event['booking_id'] ?? 0);
        $ownerId = (int) ($event['owner_id'] ?? 0);

        if ($bookingId <= 0 || $ownerId <= 0) {
            return;
        }

        $facility = (string) ($event['facility_name'] ?? 'the selected facility');
        $date = $this->dateLabel($event['booking_date'] ?? '');
        $start = $this->timeLabel($event['start_time'] ?? '');
        $end = $this->timeLabel($event['end_time'] ?? '');
        $when = $facility . ' on ' . $date . ' from ' . $start . ' to ' . $end;

        if ($status === 'Approved') {
            $title = 'Facility reservation approved';
            $message = 'Your reservation for ' . $when . ' has been approved.';
            $type = 'facility_booking_approved';
        } elseif ($status === 'Rejected') {
            $title = 'Facility reservation rejected';
            $message = 'Your reservation for ' . $when . ' was rejected.';
            $type = 'facility_booking_rejected';
        } else {
            $title = 'Facility reservation cancelled';
            $message = 'Your reservation for ' . $when . ' has been cancelled.';
            $type = 'facility_booking_cancelled';
        }

        $remarks = trim((string) ($event['remarks'] ?? $event['reason'] ?? ''));

        if ($remarks !== '') {
            $message .= ($status === 'Rejected' ? ' Reason: ' : ' Remarks: ') . $remarks;
        }

        $this->sendFacility(
            $ownerId,
            $type,
            $title,
            $message,
            $bookingId,
            $status,
            'facility_booking:' . $bookingId . ':' . $status . ':user:' . $ownerId
        );
    }

    private function noticePublished(array $event)
    {
        $noticeId = (int) ($event['notice_id'] ?? 0);
        $title = trim((string) ($event['title'] ?? ''));

        if ($noticeId <= 0 || $title === '') {
            return;
        }

        $content = trim((string) ($event['content'] ?? ''));
        $notificationTitle = 'New notice: ' . $title;
        $message = $content !== '' ? $content : 'A new notice has been published.';

        try {
            $this->notifications->createForRoles(
                ['owner', 'staff'],
                'notice_published',
                $notificationTitle,
                $message,
                'news_notice',
                $noticeId,
                null,
                'notice:' . $noticeId . ':user'
            );
        } catch (Throwable $e) {
            error_log('Notice notification dispatch failed for notice ' . $noticeId . ': ' . $e->getMessage());
        }
    }

    private function sendFacility($ownerId, $type, $title, $message, $bookingId, $status, $dedupeKey)
    {
        $this->send(
            $ownerId,
            $type,
            $title,
            $message,
            'facility_booking',
            $bookingId,
            'my_facility_bookings.php#reservation-' . $bookingId,
            $dedupeKey
        );
    }

    private function send($userId, $type, $title, $message, $relatedType, $relatedId, $link, $dedupeKey)
    {
        try {
            $this->notifications->createForUser(
                $userId,
                $type,
                $title,
                $message,
                $relatedType,
                $relatedId,
                $link,
                $dedupeKey
            );
        } catch (Throwable $e) {
            error_log('Notification dispatch failed for ' . $type . ': ' . $e->getMessage());
        }
    }

    private function dateLabel($value)
    {
        $value = (string) $value;
        $timestamp = strtotime($value);

        return $timestamp ? date('D, M j, Y', $timestamp) : $value;
    }

    private function timeLabel($value)
    {
        $value = (string) $value;
        $timestamp = strtotime($value);

        return $timestamp ? date('g:i A', $timestamp) : $value;
    }
}
