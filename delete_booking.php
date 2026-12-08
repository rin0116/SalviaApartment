<?php

require_once __DIR__ . '/config/bootstrap.php';

Auth::requireRole('admin', 'admin_login.php');

try {
    Csrf::requireValid();

    $bookingId = (int) ($_POST['booking_id'] ?? 0);
    $service = new ParkingService();

    if ($bookingId > 0 && $service->cancelBooking($bookingId)) {
        Response::flash('success', 'Booking deleted successfully.');
    } else {
        Response::flash('error', 'Booking not found.');
    }
} catch (Throwable $e) {
    Response::flash('error', 'The booking could not be deleted. Please try again.');
}

Response::redirect('all_bookings.php');
