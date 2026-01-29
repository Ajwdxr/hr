<?php
require_once 'config/database.php';
require_once 'config/session.php';
requireLogin();

$id = intval($_GET['id'] ?? 0);

if ($id === 0) {
    header('Location: employees.php');
    exit();
}

$conn = getDBConnection();

// Get current user role and employee ID
$current_role = getCurrentUserRole();
$current_employee_id = getCurrentEmployeeId();

// Check if employee is trying to view another employee's details
if ($current_role === 'employee' && $current_employee_id != $id) {
    // Redirect to their own profile
    if ($current_employee_id) {
        header('Location: employee_view.php?id=' . $current_employee_id);
    } else {
        header('Location: employees.php');
    }
    exit();
}

// Get employee details
$stmt = $conn->prepare("SELECT e.*, d.name as department_name, u.full_name as manager_name 
    FROM employees e 
    LEFT JOIN departments d ON e.department_id = d.id 
    LEFT JOIN users u ON d.manager_id = u.id 
    WHERE e.id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header('Location: employees.php');
    exit();
}

$employee = $result->fetch_assoc();
$stmt->close();

// Get attendance summary
$attendance_summary = $conn->query("SELECT 
    COUNT(*) as total_records,
    SUM(CASE WHEN status = 'Present' THEN 1 ELSE 0 END) as present,
    SUM(CASE WHEN status = 'Absent' THEN 1 ELSE 0 END) as absent,
    SUM(CASE WHEN status = 'Late' THEN 1 ELSE 0 END) as late
    FROM attendance 
    WHERE employee_id = $id AND date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)");

$attendance = $attendance_summary->fetch_assoc();

// Get recent leave requests
$leaves = $conn->query("SELECT lr.*, lt.name as leave_type_name 
    FROM leave_requests lr 
    JOIN leave_types lt ON lr.leave_type_id = lt.id 
    WHERE lr.employee_id = $id 
    ORDER BY lr.created_at DESC 
    LIMIT 5");

closeDBConnection($conn);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Details - HR System</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container">
        <div class="page-header">
            <h1>Employee Details</h1>
            <div>
                <?php if (hasRole('admin') || hasRole('hr')): ?>
                <a href="employee_form.php?id=<?php echo $employee['id']; ?>" class="btn btn-warning">Edit</a>
                <?php endif; ?>
                <a href="employees.php" class="btn btn-secondary">Back to List</a>
            </div>
        </div>
        
        <div class="dashboard-grid">
            <div class="card">
                <h2>Personal Information</h2>
                <table class="data-table">
                    <tr>
                        <th width="200">Employee ID</th>
                        <td><?php echo htmlspecialchars($employee['employee_id']); ?></td>
                    </tr>
                    <tr>
                        <th>Full Name</th>
                        <td><?php echo htmlspecialchars($employee['first_name'] . ' ' . $employee['last_name']); ?></td>
                    </tr>
                    <tr>
                        <th>Email</th>
                        <td><?php echo htmlspecialchars($employee['email']); ?></td>
                    </tr>
                    <tr>
                        <th>Phone</th>
                        <td><?php echo htmlspecialchars($employee['phone'] ?? 'N/A'); ?></td>
                    </tr>
                    <tr>
                        <th>Date of Birth</th>
                        <td><?php echo $employee['date_of_birth'] ? date('M d, Y', strtotime($employee['date_of_birth'])) : 'N/A'; ?></td>
                    </tr>
                    <tr>
                        <th>Gender</th>
                        <td><?php echo htmlspecialchars($employee['gender'] ?? 'N/A'); ?></td>
                    </tr>
                    <tr>
                        <th>Address</th>
                        <td><?php echo htmlspecialchars($employee['address'] ?? 'N/A'); ?></td>
                    </tr>
                </table>
            </div>
            
            <div class="card">
                <h2>Employment Information</h2>
                <table class="data-table">
                    <tr>
                        <th width="200">Department</th>
                        <td><?php echo htmlspecialchars($employee['department_name'] ?? 'N/A'); ?></td>
                    </tr>
                    <tr>
                        <th>Manager</th>
                        <td><?php echo htmlspecialchars($employee['manager_name'] ?? 'N/A'); ?></td>
                    </tr>
                    <tr>
                        <th>Position</th>
                        <td><?php echo htmlspecialchars($employee['position'] ?? 'N/A'); ?></td>
                    </tr>
                    <tr>
                        <th>Hire Date</th>
                        <td><?php echo date('M d, Y', strtotime($employee['hire_date'])); ?></td>
                    </tr>
                    <tr>
                        <th>Salary</th>
                        <td><?php echo $employee['salary'] ? '$' . number_format($employee['salary'], 2) : 'N/A'; ?></td>
                    </tr>
                    <tr>
                        <th>Status</th>
                        <td><span class="badge badge-<?php echo strtolower($employee['status']); ?>"><?php echo $employee['status']; ?></span></td>
                    </tr>
                </table>
            </div>
        </div>
        
        <div class="dashboard-grid">
            <div class="card">
                <h2>Attendance Summary (Last 30 Days)</h2>
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon">📊</div>
                        <div class="stat-info">
                            <h3><?php echo $attendance['total_records']; ?></h3>
                            <p>Total Records</p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon">✅</div>
                        <div class="stat-info">
                            <h3><?php echo $attendance['present']; ?></h3>
                            <p>Present</p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon">❌</div>
                        <div class="stat-info">
                            <h3><?php echo $attendance['absent']; ?></h3>
                            <p>Absent</p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon">⏰</div>
                        <div class="stat-info">
                            <h3><?php echo $attendance['late']; ?></h3>
                            <p>Late</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="card">
                <h2>Recent Leave Requests</h2>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Leave Type</th>
                            <th>Start Date</th>
                            <th>End Date</th>
                            <th>Days</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($leaves->num_rows > 0): ?>
                            <?php while ($leave = $leaves->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($leave['leave_type_name']); ?></td>
                                <td><?php echo date('M d, Y', strtotime($leave['start_date'])); ?></td>
                                <td><?php echo date('M d, Y', strtotime($leave['end_date'])); ?></td>
                                <td><?php echo $leave['days']; ?></td>
                                <td><span class="badge badge-<?php echo strtolower($leave['status']); ?>"><?php echo $leave['status']; ?></span></td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="text-center">No leave requests</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
</body>
</html>

