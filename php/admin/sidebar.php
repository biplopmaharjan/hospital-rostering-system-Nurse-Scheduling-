<aside class="admin-sidebar">
    <h3>Navigation</h3>
    <ul class="nav-menu">
        <li><a href="dashboard.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>">📊 Dashboard</a></li>
        <li><a href="wards.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'wards.php' ? 'active' : ''; ?>">🏥 Ward Management</a></li>
        <li><a href="nurses.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'nurses.php' ? 'active' : ''; ?>">👥 Nurse Management</a></li>
        <li><a href="approve_nurses.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'approve_nurses.php' ? 'active' : ''; ?>">✅ Approve Nurses</a></li>
        <li><a href="shifts.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'shifts.php' ? 'active' : ''; ?>">⏰ Shift Templates</a></li>
        <li><a href="schedules.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'schedules.php' ? 'active' : ''; ?>">📅 View Schedules</a></li>
        <li><a href="conflicts.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'conflicts.php' ? 'active' : ''; ?>">🔍 Conflicts & Issues</a></li>
        <li><a href="patients.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'patients.php' ? 'active' : ''; ?>">🩺 Patient Management</a></li>
    </ul>
</aside>

