<?php
require_once 'config/database.php';
require_once 'config/session.php';
requireLogin();

$conn = getDBConnection();
$message = '';
$message_type = '';

// Handle delete
if (isset($_GET['delete']) && (hasRole('admin') || hasRole('hr'))) {
    $id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM employees WHERE id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        $message = 'Employee deleted successfully';
        $message_type = 'success';
    } else {
        $message = 'Error deleting employee';
        $message_type = 'error';
    }
    $stmt->close();
}

// Get employees - filter by role
$current_role = getCurrentUserRole();
$current_employee_id = getCurrentEmployeeId();

if ($current_role === 'employee' && $current_employee_id) {
    // Employees can only see their own record
    $stmt = $conn->prepare("SELECT e.*, d.name as department_name 
        FROM employees e 
        LEFT JOIN departments d ON e.department_id = d.id 
        WHERE e.id = ?");
    $stmt->bind_param("i", $current_employee_id);
    $stmt->execute();
    $employees = $stmt->get_result();
} else {
    // Admin, HR, Manager can see all employees
    $employees = $conn->query("SELECT e.*, d.name as department_name 
        FROM employees e 
        LEFT JOIN departments d ON e.department_id = d.id 
        ORDER BY e.created_at DESC");
}

closeDBConnection($conn);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employees - HR System</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container">
        <div class="page-header">
            <h1><?php echo ($current_role === 'employee') ? 'My Profile' : 'Employees'; ?></h1>
            <?php if (hasRole('admin') || hasRole('hr')): ?>
            <a href="employee_form.php" class="btn btn-primary">Add New Employee</a>
            <?php endif; ?>
        </div>
        
        <?php if ($message): ?>
            <div class="alert alert-<?php echo $message_type; ?>"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        
        <div class="card">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Employee ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Department</th>
                        <th>Position</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($employees->num_rows > 0): ?>
                        <?php while ($emp = $employees->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($emp['employee_id']); ?></td>
                            <td><?php echo htmlspecialchars($emp['first_name'] . ' ' . $emp['last_name']); ?></td>
                            <td><?php echo htmlspecialchars($emp['email']); ?></td>
                            <td><?php echo htmlspecialchars($emp['phone'] ?? 'N/A'); ?></td>
                            <td><?php echo htmlspecialchars($emp['department_name'] ?? 'N/A'); ?></td>
                            <td><?php echo htmlspecialchars($emp['position'] ?? 'N/A'); ?></td>
                            <td><span class="badge badge-<?php echo strtolower($emp['status']); ?>"><?php echo $emp['status']; ?></span></td>
                            <td>
                                <a href="employee_view.php?id=<?php echo $emp['id']; ?>" class="btn btn-sm btn-info">View</a>
                                <?php if (hasRole('admin') || hasRole('hr')): ?>
                                <a href="employee_form.php?id=<?php echo $emp['id']; ?>" class="btn btn-sm btn-warning">Edit</a>
                                <a href="?delete=<?php echo $emp['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure?')">Delete</a>
                                <?php elseif ($current_role === 'employee' && $current_employee_id == $emp['id']): ?>
                                <a href="employee_view.php?id=<?php echo $emp['id']; ?>" class="btn btn-sm btn-info">View Details</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="text-center">No employees found</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
</body>
</html>

