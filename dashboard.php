<?php
require_once 'config/database.php';
require_once 'config/session.php';
requireLogin();

$conn = getDBConnection();

// Get current user role and employee ID
$current_role = getCurrentUserRole();
$current_employee_id = getCurrentEmployeeId();

// Get statistics - filter by role
$stats = [];

if ($current_role === 'employee' && $current_employee_id) {
    // Employee sees only their own stats
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM employees WHERE id = ? AND status = 'Active'");
    $stmt->bind_param("i", $current_employee_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $stats['employees'] = $result->fetch_assoc()['count'];
    $stmt->close();
    
    $stats['departments'] = 0; // Not relevant for employees
    
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM attendance WHERE employee_id = ? AND date = CURDATE()");
    $stmt->bind_param("i", $current_employee_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $stats['attendance_today'] = $result->fetch_assoc()['count'];
    $stmt->close();
    
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM leave_requests WHERE employee_id = ? AND status = 'Pending'");
    $stmt->bind_param("i", $current_employee_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $stats['pending_leaves'] = $result->fetch_assoc()['count'];
    $stmt->close();
    
    // Get employee's own record
    $stmt = $conn->prepare("SELECT e.*, d.name as department_name 
        FROM employees e 
        LEFT JOIN departments d ON e.department_id = d.id 
        WHERE e.id = ?");
    $stmt->bind_param("i", $current_employee_id);
    $stmt->execute();
    $recent_employees = $stmt->get_result();
    
    // Get employee's own leave requests
    $stmt = $conn->prepare("SELECT lr.*, e.first_name, e.last_name, lt.name as leave_type_name 
        FROM leave_requests lr 
        JOIN employees e ON lr.employee_id = e.id 
        JOIN leave_types lt ON lr.leave_type_id = lt.id 
        WHERE lr.employee_id = ?
        ORDER BY lr.created_at DESC 
        LIMIT 5");
    $stmt->bind_param("i", $current_employee_id);
    $stmt->execute();
    $recent_leaves = $stmt->get_result();
} else {
    // Admin, HR, Manager see all stats
    $result = $conn->query("SELECT COUNT(*) as count FROM employees WHERE status = 'Active'");
    $stats['employees'] = $result->fetch_assoc()['count'];
    
    $result = $conn->query("SELECT COUNT(*) as count FROM departments");
    $stats['departments'] = $result->fetch_assoc()['count'];
    
    $result = $conn->query("SELECT COUNT(*) as count FROM attendance WHERE date = CURDATE()");
    $stats['attendance_today'] = $result->fetch_assoc()['count'];
    
    $result = $conn->query("SELECT COUNT(*) as count FROM leave_requests WHERE status = 'Pending'");
    $stats['pending_leaves'] = $result->fetch_assoc()['count'];
    
    $recent_employees = $conn->query("SELECT e.*, d.name as department_name 
        FROM employees e 
        LEFT JOIN departments d ON e.department_id = d.id 
        ORDER BY e.created_at DESC 
        LIMIT 5");
    
    $recent_leaves = $conn->query("SELECT lr.*, e.first_name, e.last_name, lt.name as leave_type_name 
        FROM leave_requests lr 
        JOIN employees e ON lr.employee_id = e.id 
        JOIN leave_types lt ON lr.leave_type_id = lt.id 
        ORDER BY lr.created_at DESC 
        LIMIT 5");
}

closeDBConnection($conn);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - HR System</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container">
        <h1>Dashboard</h1>
        
        <div class="stats-grid">
            <?php if ($current_role !== 'employee'): ?>
            <div class="stat-card">
                <div class="stat-icon">👥</div>
                <div class="stat-info">
                    <h3><?php echo $stats['employees']; ?></h3>
                    <p>Active Employees</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">🏢</div>
                <div class="stat-info">
                    <h3><?php echo $stats['departments']; ?></h3>
                    <p>Departments</p>
                </div>
            </div>
            <?php endif; ?>
            
            <div class="stat-card">
                <div class="stat-icon">✅</div>
                <div class="stat-info">
                    <h3><?php echo $stats['attendance_today']; ?></h3>
                    <p><?php echo ($current_role === 'employee') ? 'My Attendance Today' : 'Today\'s Attendance'; ?></p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">📋</div>
                <div class="stat-info">
                    <h3><?php echo $stats['pending_leaves']; ?></h3>
                    <p><?php echo ($current_role === 'employee') ? 'My Pending Leaves' : 'Pending Leaves'; ?></p>
                </div>
            </div>
        </div>
        
        <div class="dashboard-grid">
            <div class="dashboard-card">
                <h2><?php echo ($current_role === 'employee') ? 'My Information' : 'Recent Employees'; ?></h2>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Employee ID</th>
                            <th>Name</th>
                            <th>Department</th>
                            <th>Position</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($emp = $recent_employees->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($emp['employee_id']); ?></td>
                            <td><?php echo htmlspecialchars($emp['first_name'] . ' ' . $emp['last_name']); ?></td>
                            <td><?php echo htmlspecialchars($emp['department_name'] ?? 'N/A'); ?></td>
                            <td><?php echo htmlspecialchars($emp['position'] ?? 'N/A'); ?></td>
                            <td><span class="badge badge-<?php echo strtolower($emp['status']); ?>"><?php echo $emp['status']; ?></span></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            
            <div class="dashboard-card">
                <h2><?php echo ($current_role === 'employee') ? 'My Leave Requests' : 'Recent Leave Requests'; ?></h2>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Employee</th>
                            <th>Leave Type</th>
                            <th>Days</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($leave = $recent_leaves->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($leave['first_name'] . ' ' . $leave['last_name']); ?></td>
                            <td><?php echo htmlspecialchars($leave['leave_type_name']); ?></td>
                            <td><?php echo $leave['days']; ?></td>
                            <td><span class="badge badge-<?php echo strtolower($leave['status']); ?>"><?php echo $leave['status']; ?></span></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
</body>
</html>

