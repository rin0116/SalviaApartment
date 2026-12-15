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
    .nav-sprite { position: absolute; width: 0; height: 0; overflow: hidden; }
    .nav-icon { width: 18px; height: 18px; flex: 0 0 18px; fill: none; stroke: currentColor; stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; }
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
<svg class="nav-sprite" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">
    <symbol id="salvia-icon-dashboard" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1"></rect><rect x="14" y="3" width="7" height="7" rx="1"></rect><rect x="3" y="14" width="7" height="7" rx="1"></rect><rect x="14" y="14" width="7" height="7" rx="1"></rect></symbol>
    <symbol id="salvia-icon-parking" viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="3"></rect><path d="M9 17V7h4a3 3 0 0 1 0 6H9"></path></symbol>
    <symbol id="salvia-icon-maintenance" viewBox="0 0 24 24"><path d="M14.7 6.3a4 4 0 0 0-5.2 5L4 17l3 3 5.7-5.5a4 4 0 0 0 5-5.2l-3 3-3-3z"></path></symbol>
    <symbol id="salvia-icon-facilities" viewBox="0 0 24 24"><path d="M4 21V6l8-3 8 3v15"></path><path d="M9 21v-5h6v5"></path><path d="M8 9h1M12 9h1M16 9h1M8 13h1M12 13h1M16 13h1"></path></symbol>
    <symbol id="salvia-icon-payments" viewBox="0 0 24 24"><rect x="2" y="5" width="20" height="14" rx="2"></rect><path d="M2 10h20M6 15h4"></path></symbol>
    <symbol id="salvia-icon-owners" viewBox="0 0 24 24"><circle cx="9" cy="8" r="3"></circle><path d="M3 20c0-3.3 2.7-6 6-6s6 2.7 6 6"></path><path d="M16 5a3 3 0 0 1 0 6M18 14c1.8.8 3 2.5 3 6"></path></symbol>
    <symbol id="salvia-icon-notices" viewBox="0 0 24 24"><path d="M6 3h9l4 4v14H6z"></path><path d="M15 3v5h4M9 12h7M9 16h7"></path></symbol>
    <symbol id="salvia-icon-staff" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"></circle><path d="M4 21c0-4 3.6-7 8-7s8 3 8 7"></path></symbol>
    <symbol id="salvia-icon-logout" viewBox="0 0 24 24"><path d="M10 4H5a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h5"></path><path d="M14 8l4 4-4 4M18 12H9"></path></symbol>
</svg>
<nav class="admin-nav">
    <a href="dashboard.php" class="<?php echo $navCurrent === 'dashboard.php' ? 'active' : ''; ?>"><svg class="nav-icon" aria-hidden="true"><use href="#salvia-icon-dashboard"></use></svg>Dashboard</a>

    <details class="nav-group" <?php echo $parkingActive ? 'open' : ''; ?>>
        <summary class="<?php echo $parkingActive ? 'active' : ''; ?>"><svg class="nav-icon" aria-hidden="true"><use href="#salvia-icon-parking"></use></svg>Parking Bookings</summary>
        <div class="nav-sub">
            <a href="parking_bookings.php" class="<?php echo $navCurrent === 'parking_bookings.php' ? 'active' : ''; ?>">Manage Parking</a>
            <a href="all_bookings.php" class="<?php echo $navCurrent === 'all_bookings.php' ? 'active' : ''; ?>">All Bookings</a>
        </div>
    </details>

    <a href="maintenance_reports.php" class="<?php echo $navCurrent === 'maintenance_reports.php' ? 'active' : ''; ?>"><svg class="nav-icon" aria-hidden="true"><use href="#salvia-icon-maintenance"></use></svg>Maintenance Reports</a>

    <details class="nav-group" <?php echo $facilityActive ? 'open' : ''; ?>>
        <summary class="<?php echo $facilityActive ? 'active' : ''; ?>"><svg class="nav-icon" aria-hidden="true"><use href="#salvia-icon-facilities"></use></svg>Facilities</summary>
        <div class="nav-sub">
            <a href="manage_facilities.php" class="<?php echo $navCurrent === 'manage_facilities.php' ? 'active' : ''; ?>">Manage Facilities</a>
            <a href="facility_reservations.php" class="<?php echo $navCurrent === 'facility_reservations.php' ? 'active' : ''; ?>">Facility Reservations</a>
        </div>
    </details>

    <details class="nav-group" <?php echo $paymentActive ? 'open' : ''; ?>>
        <summary class="<?php echo $paymentActive ? 'active' : ''; ?>"><svg class="nav-icon" aria-hidden="true"><use href="#salvia-icon-payments"></use></svg>Payments</summary>
        <div class="nav-sub">
            <a href="owner_payments.php" class="<?php echo $navCurrent === 'owner_payments.php' ? 'active' : ''; ?>">Owner Payments</a>
            <a href="admin_payments.php" class="<?php echo $navCurrent === 'admin_payments.php' ? 'active' : ''; ?>">Pending Payments</a>
        </div>
    </details>

    <a href="owner_management.php" class="<?php echo $navCurrent === 'owner_management.php' ? 'active' : ''; ?>"><svg class="nav-icon" aria-hidden="true"><use href="#salvia-icon-owners"></use></svg>Manage Owners</a>
    <a href="update_notices.php" class="<?php echo $navCurrent === 'update_notices.php' ? 'active' : ''; ?>"><svg class="nav-icon" aria-hidden="true"><use href="#salvia-icon-notices"></use></svg>Manage Notices</a>
    <a href="staff_management.php" class="<?php echo $navCurrent === 'staff_management.php' ? 'active' : ''; ?>"><svg class="nav-icon" aria-hidden="true"><use href="#salvia-icon-staff"></use></svg>Manage Staff</a>
    <a href="logout.php"><svg class="nav-icon" aria-hidden="true"><use href="#salvia-icon-logout"></use></svg>Logout</a>
</nav>
