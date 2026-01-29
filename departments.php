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
    $stmt = $conn->prepare("DELETE FROM departments WHERE id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        $message = 'Department deleted successfully';
        $message_type = 'success';
    } else {
        $message = 'Error deleting department';
        $message_type = 'error';
    }
    $stmt->close();
}

// Get all departments with manager info
$departments = $conn->query("SELECT d.*, u.full_name as manager_name, 
    (SELECT COUNT(*) FROM employees WHERE department_id = d.id) as employee_count
    FROM departments d 
    LEFT JOIN users u ON d.manager_id = u.id 
    ORDER BY d.name");

closeDBConnection($conn);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Departments - HR System</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container">
        <div class="page-header">
            <h1>Departments</h1>
            <?php if (hasRole('admin') || hasRole('hr')): ?>
            <a href="department_form.php" class="btn btn-primary">Add New Department</a>
            <?php endif; ?>
        </div>
        
        <?php if ($message): ?>
            <div class="alert alert-<?php echo $message_type; ?>"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        
        <div class="card">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Description</th>
                        <th>Manager</th>
                        <th>Employees</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($departments->num_rows > 0): ?>
                        <?php while ($dept = $departments->fetch_assoc()): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($dept['name']); ?></strong></td>
                            <td><?php echo htmlspecialchars($dept['description'] ?? 'N/A'); ?></td>
                            <td><?php echo htmlspecialchars($dept['manager_name'] ?? 'N/A'); ?></td>
                            <td><?php echo $dept['employee_count']; ?></td>
                            <td>
                                <?php if (hasRole('admin') || hasRole('hr')): ?>
                                <a href="department_form.php?id=<?php echo $dept['id']; ?>" class="btn btn-sm btn-warning">Edit</a>
                                <a href="?delete=<?php echo $dept['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure?')">Delete</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="text-center">No departments found</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
</body>
</html>

