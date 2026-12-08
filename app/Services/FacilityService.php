<?php

final class FacilityService extends EventSubject
{
    public const STATUSES = ['Pending', 'Approved', 'Rejected', 'Cancelled'];
    public const BLOCKING_STATUSES = ['Pending', 'Approved'];

    private $bookings;
    private $db;

    public function __construct()
    {
        $this->bookings = new FacilityBooking();
        $this->db = Database::getInstance();
        $this->attachObserver(new NotificationObserver());
    }

    public static function statuses()
    {
        return self::STATUSES;
    }

    public function facilities($activeOnly = false)
    {
        return $this->bookings->facilities((bool) $activeOnly);
    }

    public function facility($facilityId)
    {
        $facilityId = (int) $facilityId;

        return $facilityId > 0 ? $this->bookings->findFacility($facilityId) : null;
    }

    public function saveFacility(array $input, $facilityId = null)
    {
        $facilityId = $facilityId === null ? null : (int) $facilityId;

        if ($facilityId !== null && $facilityId <= 0) {
            throw new InvalidArgumentException('Select a valid facility.');
        }

        if ($facilityId !== null && !$this->bookings->findFacility($facilityId)) {
            throw new InvalidArgumentException('Facility not found.');
        }

        $name = trim((string) ($input['name'] ?? ''));

        if ($name === '') {
            throw new InvalidArgumentException('Facility name is required.');
        }

        if (strlen($name) > 100) {
            throw new InvalidArgumentException('Facility name must be 100 characters or fewer.');
        }

        if ($this->bookings->facilityNameExists($name, $facilityId)) {
            throw new InvalidArgumentException('A facility with that name already exists.');
        }

        $description = trim((string) ($input['description'] ?? ''));
        $bookingRules = trim((string) ($input['booking_rules'] ?? ''));

        if (strlen($description) > 5000 || strlen($bookingRules) > 5000) {
            throw new InvalidArgumentException('Description and booking rules must be 5000 characters or fewer.');
        }

        $openingTime = $this->parseTime($input['opening_time'] ?? '', 'opening time');
        $closingTime = $this->parseTime($input['closing_time'] ?? '', 'closing time');

        if ($this->minutesFromTime($openingTime) >= $this->minutesFromTime($closingTime)) {
            throw new InvalidArgumentException('Closing time must be after opening time.');
        }

        $slotDuration = (int) ($input['slot_duration_minutes'] ?? 60);

        if ($slotDuration < 15 || $slotDuration > 480) {
            throw new InvalidArgumentException('Slot duration must be between 15 and 480 minutes.');
        }

        $maxDuration = (int) ($input['max_duration_minutes'] ?? 0);
        $operatingMinutes = $this->minutesFromTime($closingTime) - $this->minutesFromTime($openingTime);

        if ($maxDuration < $slotDuration || $maxDuration > $operatingMinutes) {
            throw new InvalidArgumentException('Maximum duration must be at least the slot duration and no longer than the operating window.');
        }

        $capacityInput = trim((string) ($input['capacity'] ?? ''));
        $capacity = $capacityInput === '' ? null : (int) $capacityInput;

        if ($capacity !== null && $capacity < 0) {
            throw new InvalidArgumentException('Capacity must be a positive number.');
        }

        if ($capacity === 0) {
            $capacity = null;
        }

        $cancellationHours = (int) ($input['cancellation_hours'] ?? 0);

        if ($cancellationHours < 0 || $cancellationHours > 720) {
            throw new InvalidArgumentException('Cancellation notice must be between 0 and 720 hours.');
        }

        $data = [
            'name' => $name,
            'description' => $description !== '' ? $description : null,
            'booking_rules' => $bookingRules !== '' ? $bookingRules : null,
            'capacity' => $capacity,
            'is_active' => !empty($input['is_active']) ? 1 : 0,
            'opening_time' => $openingTime,
            'closing_time' => $closingTime,
            'slot_duration_minutes' => $slotDuration,
            'max_duration_minutes' => $maxDuration,
            'cancellation_hours' => $cancellationHours,
        ];

        if ($facilityId === null) {
            return $this->bookings->createFacility($data);
        }

        $this->bookings->updateFacility($facilityId, $data);

        return $facilityId;
    }

    public function setFacilityActive($facilityId, $active)
    {
        $facilityId = (int) $facilityId;

        if ($facilityId <= 0 || !$this->bookings->findFacility($facilityId)) {
            throw new InvalidArgumentException('Facility not found.');
        }

        $this->bookings->setFacilityActive($facilityId, (bool) $active);
    }

    public function deleteFacility($facilityId)
    {
        $facilityId = (int) $facilityId;

        if ($facilityId <= 0 || !$this->bookings->findFacility($facilityId)) {
            throw new InvalidArgumentException('Facility not found.');
        }

        if ($this->bookings->facilityBookingCount($facilityId) > 0) {
            throw new InvalidArgumentException('This facility already has reservations. Deactivate it instead of deleting it.');
        }

        $this->bookings->deleteFacility($facilityId);
    }

    public function bookingCount($facilityId)
    {
        return $this->bookings->facilityBookingCount((int) $facilityId);
    }

    public function myBookings($userId)
    {
        return $this->bookings->userBookings((int) $userId);
    }

    public function allBookings($status = null)
    {
        if ($status !== null && $status !== '' && $status !== 'All' && !in_array($status, self::STATUSES, true)) {
            throw new InvalidArgumentException('Select a valid reservation status.');
        }

        return $this->bookings->allBookings($status);
    }

    public function booking($bookingId)
    {
        return $this->bookings->findBooking((int) $bookingId);
    }

    public function parseTime($value, $field = 'time')
    {
        $value = trim((string) $value);

        foreach (['H:i:s', 'H:i'] as $format) {
            $date = DateTime::createFromFormat('!' . $format, $value);

            if ($date && $date->format($format) === $value) {
                return $date->format('H:i:s');
            }
        }

        throw new InvalidArgumentException('Enter a valid ' . strtolower($field) . '.');
    }

    public function parseDate($value)
    {
        $value = trim((string) $value);
        $date = DateTime::createFromFormat('!Y-m-d', $value);

        if (!$date || $date->format('Y-m-d') !== $value) {
            throw new InvalidArgumentException('Enter a valid booking date.');
        }

        return $value;
    }

    public function minutesFromTime($time)
    {
        $time = $this->parseTime($time);
        $parts = explode(':', $time);

        return ((int) $parts[0] * 60) + (int) $parts[1];
    }

    public function timeLabel($time)
    {
        return date('g:i A', strtotime($this->parseTime($time)));
    }

    public function durationLabel($minutes)
    {
        $minutes = (int) $minutes;
        $hours = intdiv($minutes, 60);
        $remaining = $minutes % 60;
        $parts = [];

        if ($hours > 0) {
            $parts[] = $hours . ' hour' . ($hours === 1 ? '' : 's');
        }

        if ($remaining > 0) {
            $parts[] = $remaining . ' minute' . ($remaining === 1 ? '' : 's');
        }

        return $parts ? implode(' ', $parts) : $minutes . ' minutes';
    }

    public function calculateEndTime($startTime, $durationMinutes)
    {
        $startTime = $this->parseTime($startTime, 'start time');
        $durationMinutes = (int) $durationMinutes;

        if ($durationMinutes <= 0) {
            throw new InvalidArgumentException('Select a valid booking duration.');
        }

        $endMinutes = $this->minutesFromTime($startTime) + $durationMinutes;

        if ($endMinutes >= 1440) {
            throw new InvalidArgumentException('The selected duration must end before midnight.');
        }

        return sprintf('%02d:%02d:00', intdiv($endMinutes, 60), $endMinutes % 60);
    }

    public function durationOptions(array $facility)
    {
        $slot = max(1, (int) ($facility['slot_duration_minutes'] ?? 60));
        $opening = $this->minutesFromTime($facility['opening_time'] ?? '08:00:00');
        $closing = $this->minutesFromTime($facility['closing_time'] ?? '22:00:00');
        $window = $closing - $opening;
        $max = (int) ($facility['max_duration_minutes'] ?? 0);

        if ($max <= 0 || $max > $window) {
            $max = $window;
        }

        $options = [];

        for ($minutes = $slot; $minutes <= $max; $minutes += $slot) {
            $options[$minutes] = $this->durationLabel($minutes);
        }

        return $options;
    }

    public function availableSlots($facilityId, $date)
    {
        $facility = $this->facility($facilityId);

        if (!$facility || empty($facility['is_active'])) {
            return [];
        }

        try {
            $date = $this->parseDate($date);
            $opening = $this->minutesFromTime($facility['opening_time'] ?? '08:00:00');
            $closing = $this->minutesFromTime($facility['closing_time'] ?? '22:00:00');
        } catch (InvalidArgumentException $e) {
            return [];
        }

        $slot = max(1, (int) ($facility['slot_duration_minutes'] ?? 60));
        $bookings = $this->bookings->bookingsForFacilityDate((int) $facilityId, $date);
        $blocking = [];

        foreach ($bookings as $booking) {
            if (in_array($booking['status'], self::BLOCKING_STATUSES, true)) {
                $blocking[] = $booking;
            }
        }

        $now = new DateTime('now');
        $slots = [];

        for ($start = $opening; $start + $slot <= $closing; $start += $slot) {
            $end = $start + $slot;
            $startTime = sprintf('%02d:%02d:00', intdiv($start, 60), $start % 60);
            $endTime = sprintf('%02d:%02d:00', intdiv($end, 60), $end % 60);
            $isPast = new DateTime($date . ' ' . $startTime) <= $now;
            $isBooked = false;

            foreach ($blocking as $booking) {
                if ($booking['start_time'] < $endTime && $booking['end_time'] > $startTime) {
                    $isBooked = true;
                    break;
                }
            }

            $state = $isBooked ? 'booked' : ($isPast ? 'past' : 'available');
            $slots[] = [
                'start' => $startTime,
                'end' => $endTime,
                'label' => $this->timeLabel($startTime) . ' - ' . $this->timeLabel($endTime),
                'state' => $state,
                'available' => $state === 'available',
            ];
        }

        return $slots;
    }

    public function validateRequest(array $facility, $date, $startTime, $endTime, $guests = null)
    {
        if (empty($facility['is_active'])) {
            throw new InvalidArgumentException('This facility is not available for booking.');
        }

        $date = $this->parseDate($date);
        $startTime = $this->parseTime($startTime, 'start time');
        $endTime = $this->parseTime($endTime, 'end time');
        $openingTime = $this->parseTime($facility['opening_time'] ?? '08:00:00', 'opening time');
        $closingTime = $this->parseTime($facility['closing_time'] ?? '22:00:00', 'closing time');

        $start = $this->minutesFromTime($startTime);
        $end = $this->minutesFromTime($endTime);
        $opening = $this->minutesFromTime($openingTime);
        $closing = $this->minutesFromTime($closingTime);

        if ($start < $opening || $end > $closing) {
            throw new InvalidArgumentException(
                'Bookings for ' . $facility['name'] . ' are allowed between ' . $this->timeLabel($openingTime) . ' and ' . $this->timeLabel($closingTime) . '.'
            );
        }

        if ($end <= $start) {
            throw new InvalidArgumentException('End time must be after start time.');
        }

        $slot = max(1, (int) ($facility['slot_duration_minutes'] ?? 60));
        $duration = $end - $start;

        if (($start - $opening) % $slot !== 0) {
            throw new InvalidArgumentException('Start time must align with the ' . $this->durationLabel($slot) . ' booking slot.');
        }

        if ($duration % $slot !== 0 || $duration < $slot) {
            throw new InvalidArgumentException('Duration must be in increments of ' . $this->durationLabel($slot) . '.');
        }

        $maxDuration = (int) ($facility['max_duration_minutes'] ?? 0);

        if ($maxDuration > 0 && $duration > $maxDuration) {
            throw new InvalidArgumentException('Maximum booking duration is ' . $this->durationLabel($maxDuration) . '.');
        }

        $startAt = new DateTime($date . ' ' . $startTime);

        if ($startAt <= new DateTime('now')) {
            throw new InvalidArgumentException('Select a future booking date and time.');
        }

        $guestCount = null;

        if ($guests !== null && trim((string) $guests) !== '') {
            if (filter_var($guests, FILTER_VALIDATE_INT) === false) {
                throw new InvalidArgumentException('Enter a valid number of attendees.');
            }

            $guestCount = (int) $guests;

            if ($guestCount < 1) {
                throw new InvalidArgumentException('Enter at least one attendee.');
            }
        }

        $capacity = isset($facility['capacity']) && $facility['capacity'] !== null ? (int) $facility['capacity'] : null;

        if ($capacity !== null && $capacity > 0) {
            if ($guestCount === null) {
                throw new InvalidArgumentException('Enter the number of attendees for this facility.');
            }

            if ($guestCount > $capacity) {
                throw new InvalidArgumentException('This facility allows up to ' . $capacity . ' attendees.');
            }
        }

        return [
            'date' => $date,
            'start' => $startTime,
            'end' => $endTime,
            'duration' => $duration,
            'guests' => $guestCount,
        ];
    }

    public function isSlotAvailable($facilityId, $date, $startTime, $endTime, $excludeId = null)
    {
        $date = $this->parseDate($date);
        $startTime = $this->parseTime($startTime, 'start time');
        $endTime = $this->parseTime($endTime, 'end time');

        if ($this->minutesFromTime($endTime) <= $this->minutesFromTime($startTime)) {
            return false;
        }

        return $this->bookings->overlapCount(
            (int) $facilityId,
            $date,
            $startTime,
            $endTime,
            self::BLOCKING_STATUSES,
            $excludeId
        ) === 0;
    }

    public function checkAvailability($facilityId, $date, $startTime, $endTime, $guests = null)
    {
        $facility = $this->facility($facilityId);

        if (!$facility) {
            throw new InvalidArgumentException('Selected facility not found.');
        }

        $request = $this->validateRequest($facility, $date, $startTime, $endTime, $guests);

        if (!$this->isSlotAvailable((int) $facilityId, $request['date'], $request['start'], $request['end'])) {
            throw new RuntimeException('That slot is already reserved. Please choose another time.');
        }

        return $request;
    }

    public function createReservation($facilityId, $userId, $date, $startTime, $endTime, $notes = '', $guests = null)
    {
        $facilityId = (int) $facilityId;
        $userId = (int) $userId;

        if ($facilityId <= 0 || $userId <= 0) {
            throw new InvalidArgumentException('A valid facility and owner are required.');
        }

        $this->db->begin();

        try {
            $facility = $this->bookings->findFacilityForUpdate($facilityId);

            if (!$facility) {
                throw new InvalidArgumentException('Selected facility not found.');
            }

            $request = $this->validateRequest($facility, $date, $startTime, $endTime, $guests);
            $notes = trim((string) $notes);

            if (strlen($notes) > 1000) {
                throw new InvalidArgumentException('Notes must be 1000 characters or fewer.');
            }

            if ($this->bookings->hasBlockingOverlapForUpdate(
                $facilityId,
                $request['date'],
                $request['start'],
                $request['end'],
                self::BLOCKING_STATUSES
            )) {
                throw new RuntimeException('That slot is already reserved. Please choose another time.');
            }

            $bookingId = $this->bookings->insertBooking(
                $facilityId,
                $userId,
                $request['date'],
                $request['start'],
                $request['end'],
                $notes !== '' ? $notes : null,
                $request['guests']
            );

            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }

        $this->notifyObservers([
            'type' => 'facility_booking_created',
            'booking_id' => $bookingId,
            'facility_id' => $facilityId,
            'facility_name' => $facility['name'],
            'owner_id' => $userId,
            'booking_date' => $request['date'],
            'start_time' => $request['start'],
            'end_time' => $request['end'],
            'guests' => $request['guests'],
            'status' => 'Pending',
            'timestamp' => date('Y-m-d H:i:s'),
        ]);

        return $bookingId;
    }

    public function approveBooking($bookingId, $adminId, $remarks = '')
    {
        $booking = $this->bookings->findBooking((int) $bookingId);

        if (!$booking) {
            throw new InvalidArgumentException('Reservation not found.');
        }

        if ($booking['status'] !== 'Pending') {
            throw new InvalidArgumentException('Only pending reservations can be approved.');
        }

        $remarks = trim((string) $remarks);

        if (strlen($remarks) > 1000) {
            throw new InvalidArgumentException('Remarks must be 1000 characters or fewer.');
        }

        $affected = $this->bookings->decideBooking((int) $bookingId, 'Approved', (int) $adminId, $remarks !== '' ? $remarks : null);

        if ($affected < 1) {
            throw new RuntimeException('This reservation was already processed. Refresh and try again.');
        }

        $this->notifyObservers([
            'type' => 'facility_booking_approved',
            'booking_id' => (int) $bookingId,
            'facility_id' => (int) $booking['facility_id'],
            'facility_name' => $booking['facility_name'],
            'owner_id' => (int) $booking['user_id'],
            'actor_id' => (int) $adminId,
            'actor_role' => 'admin',
            'booking_date' => $booking['booking_date'],
            'start_time' => $booking['start_time'],
            'end_time' => $booking['end_time'],
            'status' => 'Approved',
            'remarks' => $remarks,
            'timestamp' => date('Y-m-d H:i:s'),
        ]);

        return $this->bookings->findBooking((int) $bookingId);
    }

    public function rejectBooking($bookingId, $adminId, $remarks)
    {
        $booking = $this->bookings->findBooking((int) $bookingId);

        if (!$booking) {
            throw new InvalidArgumentException('Reservation not found.');
        }

        if ($booking['status'] !== 'Pending') {
            throw new InvalidArgumentException('Only pending reservations can be rejected.');
        }

        $remarks = trim((string) $remarks);

        if ($remarks === '') {
            throw new InvalidArgumentException('Enter a reason for rejecting this reservation.');
        }

        if (strlen($remarks) > 1000) {
            throw new InvalidArgumentException('Remarks must be 1000 characters or fewer.');
        }

        $affected = $this->bookings->decideBooking((int) $bookingId, 'Rejected', (int) $adminId, $remarks);

        if ($affected < 1) {
            throw new RuntimeException('This reservation was already processed. Refresh and try again.');
        }

        $this->notifyObservers([
            'type' => 'facility_booking_rejected',
            'booking_id' => (int) $bookingId,
            'facility_id' => (int) $booking['facility_id'],
            'facility_name' => $booking['facility_name'],
            'owner_id' => (int) $booking['user_id'],
            'actor_id' => (int) $adminId,
            'actor_role' => 'admin',
            'booking_date' => $booking['booking_date'],
            'start_time' => $booking['start_time'],
            'end_time' => $booking['end_time'],
            'status' => 'Rejected',
            'remarks' => $remarks,
            'timestamp' => date('Y-m-d H:i:s'),
        ]);

        return $this->bookings->findBooking((int) $bookingId);
    }

    public function canOwnerCancel(array $booking)
    {
        $status = $booking['status'] ?? '';

        if (!in_array($status, ['Pending', 'Approved'], true)) {
            return [
                'allowed' => false,
                'reason' => 'Only pending or approved reservations can be cancelled.',
            ];
        }

        $startAt = new DateTime($booking['booking_date'] . ' ' . $booking['start_time']);
        $now = new DateTime('now');

        if ($startAt <= $now) {
            return [
                'allowed' => false,
                'reason' => 'This reservation has already started or passed.',
            ];
        }

        if ($status === 'Pending') {
            return [
                'allowed' => true,
                'reason' => '',
            ];
        }

        $hours = isset($booking['cancellation_hours']) ? (int) $booking['cancellation_hours'] : 24;
        $deadline = clone $startAt;
        $deadline->modify('-' . $hours . ' hours');

        if ($now > $deadline) {
            return [
                'allowed' => false,
                'reason' => 'Approved reservations must be cancelled at least ' . $this->durationLabel($hours * 60) . ' before the start time.',
            ];
        }

        return [
            'allowed' => true,
            'reason' => '',
        ];
    }

    public function cancelReservation($bookingId, $userId, $reason = '')
    {
        $booking = $this->bookings->findBookingForOwner((int) $bookingId, (int) $userId);

        if (!$booking) {
            throw new InvalidArgumentException('Reservation not found or does not belong to your account.');
        }

        $cancelCheck = $this->canOwnerCancel($booking);

        if (!$cancelCheck['allowed']) {
            throw new InvalidArgumentException($cancelCheck['reason']);
        }

        $reason = trim((string) $reason);

        if (strlen($reason) > 1000) {
            throw new InvalidArgumentException('Cancellation reason must be 1000 characters or fewer.');
        }

        $affected = $this->bookings->cancelBooking((int) $bookingId, (int) $userId, $reason !== '' ? $reason : null);

        if ($affected < 1) {
            throw new RuntimeException('This reservation was already processed. Refresh and try again.');
        }

        $this->notifyObservers([
            'type' => 'facility_booking_cancelled',
            'booking_id' => (int) $bookingId,
            'facility_id' => (int) $booking['facility_id'],
            'facility_name' => $booking['facility_name'],
            'owner_id' => (int) $userId,
            'actor_id' => (int) $userId,
            'actor_role' => 'owner',
            'booking_date' => $booking['booking_date'],
            'start_time' => $booking['start_time'],
            'end_time' => $booking['end_time'],
            'status' => 'Cancelled',
            'reason' => $reason,
            'timestamp' => date('Y-m-d H:i:s'),
        ]);

        return $this->bookings->findBookingForOwner((int) $bookingId, (int) $userId);
    }

    public function cancellationPolicy(array $facility)
    {
        $hours = isset($facility['cancellation_hours']) ? (int) $facility['cancellation_hours'] : 24;

        if ($hours <= 0) {
            return 'Approved reservations can be cancelled at any time before the start time.';
        }

        return 'Approved reservations must be cancelled at least ' . $this->durationLabel($hours * 60) . ' before the start time. Pending requests can be withdrawn any time before the start.';
    }
}
