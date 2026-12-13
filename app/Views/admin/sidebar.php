<?php
$navCurrent = basename($_SERVER['SCRIPT_NAME'] ?? '');

$navIs = static function (array $pages) use ($navCurrent) {
    return in_array($navCurrent, $pages, true);
};

$parkingActive = $navIs(['parking_bookings.php', 'all_bookings.php']);
$facilityActive = $navIs(['manage_facilities.php', 'facility_reservations.php']);
$paymentActive = $navIs(['owner_payments.php', 'admin_payments.php']);
?>
<style>
    .admin-nav { display: flex; flex-direction: column; }
    .admin-nav > a,
    .admin-nav .nav-group > summary {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 12px 22px;
        color: #fff;
        text-decoration: none;
        font-weight: 600;
        font-size: .92rem;
        cursor: pointer;
        border-left: 4px solid transparent;
        list-style: none;
    }
    .admin-nav .nav-group { margin: 0; }
    .admin-nav .nav-group > summary::-webkit-details-marker { display: none; }
    .admin-nav .nav-group > summary::after {
        content: "";
        margin-left: auto;
        width: 8px;
        height: 8px;
        border-right: 2px solid currentColor;
        border-bottom: 2px solid currentColor;
        transform: rotate(45deg);
        transition: transform .2s ease;
    }
    .admin-nav .nav-group[open] > summary::after { transform: rotate(-135deg); }
    .admin-nav > a:hover,
    .admin-nav .nav-group > summary:hover {
        background: rgba(255, 255, 255, .18);
        padding-left: 22px;
    }
    .admin-nav > a.active,
    .admin-nav .nav-group > summary.active {
        background: rgba(255, 255, 255, .24);
        border-left-color: #fff;
        padding-left: 22px;
    }
    .admin-nav .nav-sub {
        display: flex;
        flex-direction: column;
        background: rgba(0, 0, 0, .12);
    }
    .admin-nav .nav-sub a {
        display: block;
        padding: 10px 22px 10px 42px;
        color: rgba(255, 255, 255, .92);
        text-decoration: none;
        font-weight: 500;
        font-size: .86rem;
        border-left: 4px solid transparent;
    }
    .admin-nav .nav-sub a:hover {
        background: rgba(255, 255, 255, .14);
        color: #fff;
        padding: 10px 22px 10px 42px;
    }
    .admin-nav .nav-sub a.active {
        background: rgba(255, 255, 255, .2);
        border-left-color: #fff;
        color: #fff;
        padding: 10px 22px 10px 42px;
    }
</style>
<nav class="admin-nav">
    <a href="dashboard.php" class="<?php echo $navCurrent === 'dashboard.php' ? 'active' : ''; ?>">Dashboard</a>

    <details class="nav-group" <?php echo $parkingActive ? 'open' : ''; ?>>
        <summary class="<?php echo $parkingActive ? 'active' : ''; ?>">Parking Bookings</summary>
        <div class="nav-sub">
            <a href="parking_bookings.php" class="<?php echo $navCurrent === 'parking_bookings.php' ? 'active' : ''; ?>">Manage Parking</a>
            <a href="all_bookings.php" class="<?php echo $navCurrent === 'all_bookings.php' ? 'active' : ''; ?>">All Bookings</a>
        </div>
    </details>

    <a href="maintenance_reports.php" class="<?php echo $navCurrent === 'maintenance_reports.php' ? 'active' : ''; ?>">Maintenance Reports</a>

    <details class="nav-group" <?php echo $facilityActive ? 'open' : ''; ?>>
        <summary class="<?php echo $facilityActive ? 'active' : ''; ?>">Facilities</summary>
        <div class="nav-sub">
            <a href="manage_facilities.php" class="<?php echo $navCurrent === 'manage_facilities.php' ? 'active' : ''; ?>">Manage Facilities</a>
            <a href="facility_reservations.php" class="<?php echo $navCurrent === 'facility_reservations.php' ? 'active' : ''; ?>">Facility Reservations</a>
        </div>
    </details>

    <details class="nav-group" <?php echo $paymentActive ? 'open' : ''; ?>>
        <summary class="<?php echo $paymentActive ? 'active' : ''; ?>">Payments</summary>
        <div class="nav-sub">
            <a href="owner_payments.php" class="<?php echo $navCurrent === 'owner_payments.php' ? 'active' : ''; ?>">Owner Payments</a>
            <a href="admin_payments.php" class="<?php echo $navCurrent === 'admin_payments.php' ? 'active' : ''; ?>">Pending Payments</a>
        </div>
    </details>

    <a href="owner_management.php" class="<?php echo $navCurrent === 'owner_management.php' ? 'active' : ''; ?>">Manage Owners</a>
    <a href="update_notices.php" class="<?php echo $navCurrent === 'update_notices.php' ? 'active' : ''; ?>">Manage Notices</a>
    <a href="staff_management.php" class="<?php echo $navCurrent === 'staff_management.php' ? 'active' : ''; ?>">Manage Staff</a>
    <a href="logout.php">Logout</a>
</nav>
