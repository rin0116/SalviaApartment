<?php

final class ParkingService
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function normalizeDateTime($value)
    {
        $value = trim((string) $value);
        $value = str_replace('T', ' ', $value);

        if (strlen($value) === 16) {
            $value .= ':00';
        }

        $timestamp = strtotime($value);

        if ($timestamp === false) {
            throw new InvalidArgumentException('Enter a valid date and time.');
        }

        return date('Y-m-d H:i:s', $timestamp);
    }

    public function isAvailable($parkingSpaceId, $startDate, $endDate)
    {
        $startDate = $this->normalizeDateTime($startDate);
        $endDate = $this->normalizeDateTime($endDate);

        if (strtotime($endDate) <= strtotime($startDate)) {
            throw new InvalidArgumentException('End date and time must be after start date and time.');
        }

        $overlap = $this->db->fetchOne(
            'SELECT COUNT(*) AS total FROM visitor_bookings WHERE parking_space_id = ? AND start_date < ? AND end_date > ?',
            'iss',
            $parkingSpaceId,
            $endDate,
            $startDate
        );

        return !$overlap || (int) $overlap['total'] === 0;
    }

    public function createBooking($userId, $parkingSpaceId, $startDate, $endDate, $visitorName, $carPlate, $carModel = '', $carColor = '')
    {
        $startDate = $this->normalizeDateTime($startDate);
        $endDate = $this->normalizeDateTime($endDate);

        if (strtotime($endDate) <= strtotime($startDate)) {
            throw new InvalidArgumentException('End date and time must be after start date and time.');
        }

        $this->db->begin();

        try {
            $space = $this->db->fetchOne(
                'SELECT parking_space_id FROM parking_spaces WHERE parking_space_id = ? FOR UPDATE',
                'i',
                $parkingSpaceId
            );

            if (!$space) {
                throw new InvalidArgumentException('Selected parking space does not exist.');
            }

            if (!$this->isAvailable($parkingSpaceId, $startDate, $endDate)) {
                throw new RuntimeException('Selected parking space is already booked for the chosen time.');
            }

            $this->db->execute(
                'INSERT INTO visitor_bookings (visitor_name, car_plate, car_model, car_color, booking_date, start_date, end_date, user_id, parking_space_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                'sssssssii',
                $visitorName,
                $carPlate,
                $carModel,
                $carColor,
                date('Y-m-d H:i:s'),
                $startDate,
                $endDate,
                (int) $userId,
                (int) $parkingSpaceId
            );

            $bookingId = $this->db->insertId();
            $this->db->commit();

            return $bookingId;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function cancelBooking($bookingId)
    {
        $this->db->execute('DELETE FROM visitor_bookings WHERE id = ?', 'i', $bookingId);

        return $this->db->affectedRows() > 0;
    }
}
