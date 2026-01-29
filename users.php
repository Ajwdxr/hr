<?php
require_once 'config/database.php';
require_once 'config/session.php';
// Only admins and HR can access user management
if (!hasRole('admin') && !hasRole('hr')) {
    header('Location: dashboard.php');
    exit();
}

$conn = getDBConnection();
$message = '';
$message_type = '';

// Handle delete
if (isset($_GET['delete']) && hasRole('admin')) {
    $id = intval($_GET['delete']);
    
    // Prevent deleting yourself
    if ($id == getCurrentUserId()) {
        $message = 'You cannot delete your own account';
        $message_type = 'error';
    } else {
        $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            $message = 'User deleted successfully';
            $message_type = 'success';
        } else {
            $message = 'Error deleting user: ' . $stmt->error;
            $message_type = 'error';
        }
        $stmt->close();
    }
}

// Get all users
$users = $conn->query("SELECT u.*, 
    (SELECT COUNT(*) FROM employees WHERE user_id = u.id) as employee_count,
    (SELECT CONCAT(employee_id, ' - ', first_name, ' ', last_name) FROM employees WHERE user_id = u.id LIMIT 1) as employee_name
    FROM users u 
    ORDER BY u.created_at DESC");

closeDBConnection($conn);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management - HR System</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container">
        <div class="page-header">
            <h1>User Management</h1>
            <a href="user_form.php" class="btn btn-primary">Add New User</a>
        </div>
        
        <?php if ($message): ?>
            <div class="alert alert-<?php echo $message_type; ?>"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        
        <div class="card">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Username</th>
                        <th>Full Name</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Linked Employee</th>
                        <th>Created</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($users->num_rows > 0): ?>
                        <?php while ($user = $users->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $user['id']; ?></td>
                            <td><strong><?php echo htmlspecialchars($user['username']); ?></strong></td>
                            <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                            <td><span class="badge badge-<?php echo strtolower($user['role']); ?>"><?php echo ucfirst($user['role']); ?></span></td>
                            <td>
                                <?php if ($user['employee_count'] > 0): ?>
                                    <span style="color: #27ae60;">✓ <?php echo htmlspecialchars($user['employee_name']); ?></span>
                                <?php else: ?>
                                    <span style="color: #95a5a6;">Not Linked</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                            <td>
                                <a href="user_form.php?id=<?php echo $user['id']; ?>" class="btn btn-sm btn-warning">Edit</a>
                                <?php if ($user['id'] != getCurrentUserId()): ?>
                                <a href="?delete=<?php echo $user['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this user?')">Delete</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="text-center">No users found</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
</body>
</html>

