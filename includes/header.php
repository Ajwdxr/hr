<?php
if (!isLoggedIn()) {
    header('Location: ../index.php');
    exit();
}
?>
<header class="header">
    <div class="header-content">
        <div class="logo">
            <h2>HR System</h2>
        </div>
        <nav class="nav">
            <a href="dashboard.php" class="nav-link">Dashboard</a>
            <a href="employees.php" class="nav-link"><?php echo (isset($_SESSION['role']) && $_SESSION['role'] === 'employee') ? 'My Profile' : 'Employees'; ?></a>
            <?php if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'employee'): ?>
            <a href="departments.php" class="nav-link">Departments</a>
            <?php endif; ?>
            <a href="attendance.php" class="nav-link"><?php echo (isset($_SESSION['role']) && $_SESSION['role'] === 'employee') ? 'My Attendance' : 'Attendance'; ?></a>
            <a href="leaves.php" class="nav-link"><?php echo (isset($_SESSION['role']) && $_SESSION['role'] === 'employee') ? 'My Leaves' : 'Leaves'; ?></a>
            <?php if (isset($_SESSION['role']) && ($_SESSION['role'] === 'admin' || $_SESSION['role'] === 'hr')): ?>
            <a href="users.php" class="nav-link">Users</a>
            <?php endif; ?>
        </nav>
        <div class="user-menu">
            <span class="user-name"><?php echo htmlspecialchars($_SESSION['full_name']); ?></span>
            <span class="user-role">(<?php echo htmlspecialchars($_SESSION['role']); ?>)</span>
            <a href="logout.php" class="btn btn-sm btn-secondary">Logout</a>
        </div>
    </div>
</header>

