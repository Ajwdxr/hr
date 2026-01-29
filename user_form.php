<?php
require_once 'config/database.php';
require_once 'config/session.php';
requireRole('admin');

$conn = getDBConnection();
$user = null;
$is_edit = false;

// Get user if editing
if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        $is_edit = true;
        
        // Get linked employee if any
        $emp_stmt = $conn->prepare("SELECT id FROM employees WHERE user_id = ?");
        $emp_stmt->bind_param("i", $id);
        $emp_stmt->execute();
        $emp_result = $emp_stmt->get_result();
        if ($emp_result->num_rows > 0) {
            $linked_employee = $emp_result->fetch_assoc();
            $user['linked_employee_id'] = $linked_employee['id'];
        }
        $emp_stmt->close();
    }
    $stmt->close();
}

// Get employees for linking (only those not already linked to a user, or the currently linked one)
if ($is_edit && isset($user['id'])) {
    $employees_stmt = $conn->prepare("SELECT id, employee_id, first_name, last_name, user_id 
        FROM employees 
        WHERE status = 'Active' 
        AND (user_id IS NULL OR user_id = ?)
        ORDER BY first_name, last_name");
    $employees_stmt->bind_param("i", $user['id']);
    $employees_stmt->execute();
    $employees = $employees_stmt->get_result();
} else {
    // For new users, show only unlinked employees
    $employees = $conn->query("SELECT id, employee_id, first_name, last_name, user_id 
        FROM employees 
        WHERE status = 'Active' 
        AND user_id IS NULL
        ORDER BY first_name, last_name");
}

// Handle form submission
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $email = $_POST['email'] ?? '';
    $full_name = $_POST['full_name'] ?? '';
    $role = $_POST['role'] ?? 'employee';
    $password = $_POST['password'] ?? '';
    $password_confirm = $_POST['password_confirm'] ?? '';
    
    if (empty($username) || empty($email) || empty($full_name)) {
        $error = 'Please fill in all required fields';
    } else {
        // Check if username or email already exists (if new user or different user)
        if ($is_edit) {
            $id = intval($_POST['id']);
            $check_stmt = $conn->prepare("SELECT id FROM users WHERE (username = ? OR email = ?) AND id != ?");
            $check_stmt->bind_param("ssi", $username, $email, $id);
        } else {
            $check_stmt = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
            $check_stmt->bind_param("ss", $username, $email);
        }
        
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows > 0) {
            $error = 'Username or email already exists';
        } else {
            // Validate password if provided
            if (!empty($password)) {
                if ($password !== $password_confirm) {
                    $error = 'Passwords do not match';
                } elseif (strlen($password) < 6) {
                    $error = 'Password must be at least 6 characters long';
                } else {
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    
                    if ($is_edit) {
                        $stmt = $conn->prepare("UPDATE users SET username=?, email=?, full_name=?, role=?, password=? WHERE id=?");
                        $stmt->bind_param("sssssi", $username, $email, $full_name, $role, $hashed_password, $id);
                    } else {
                        $stmt = $conn->prepare("INSERT INTO users (username, email, full_name, role, password) VALUES (?, ?, ?, ?, ?)");
                        $stmt->bind_param("sssss", $username, $email, $full_name, $role, $hashed_password);
                    }
                }
            } else {
                // No password change, update without password
                if ($is_edit) {
                    $stmt = $conn->prepare("UPDATE users SET username=?, email=?, full_name=?, role=? WHERE id=?");
                    $stmt->bind_param("ssssi", $username, $email, $full_name, $role, $id);
                } else {
                    $error = 'Password is required for new users';
                }
            }
            
            if (empty($error) && isset($stmt)) {
                if ($stmt->execute()) {
                    // Get the user ID (new or existing)
                    $user_id = $is_edit ? $id : $conn->insert_id;
                    
                    // Handle employee linking
                    $employee_id = !empty($_POST['employee_id']) ? intval($_POST['employee_id']) : null;
                    
                    if ($employee_id) {
                        // Unlink previous employee if any
                        $unlink_stmt = $conn->prepare("UPDATE employees SET user_id = NULL WHERE user_id = ? AND id != ?");
                        $unlink_stmt->bind_param("ii", $user_id, $employee_id);
                        $unlink_stmt->execute();
                        $unlink_stmt->close();
                        
                        // Link the selected employee
                        $link_stmt = $conn->prepare("UPDATE employees SET user_id = ? WHERE id = ?");
                        $link_stmt->bind_param("ii", $user_id, $employee_id);
                        $link_stmt->execute();
                        $link_stmt->close();
                    } else {
                        // If no employee selected and editing, unlink current employee
                        if ($is_edit) {
                            $unlink_stmt = $conn->prepare("UPDATE employees SET user_id = NULL WHERE user_id = ?");
                            $unlink_stmt->bind_param("i", $user_id);
                            $unlink_stmt->execute();
                            $unlink_stmt->close();
                        }
                    }
                    
                    $success = $is_edit ? 'User updated successfully' : 'User created successfully';
                    header('Location: users.php');
                    exit();
                } else {
                    $error = 'Error saving user: ' . $stmt->error;
                }
                $stmt->close();
            }
        }
        $check_stmt->close();
    }
}

closeDBConnection($conn);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $is_edit ? 'Edit' : 'Add'; ?> User - HR System</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container">
        <h1><?php echo $is_edit ? 'Edit' : 'Add'; ?> User</h1>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>
        
        <div class="card">
            <form method="POST" action="">
                <?php if ($is_edit): ?>
                    <input type="hidden" name="id" value="<?php echo $user['id']; ?>">
                <?php endif; ?>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="username">Username *</label>
                        <input type="text" id="username" name="username" value="<?php echo htmlspecialchars($user['username'] ?? ''); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email *</label>
                        <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="full_name">Full Name *</label>
                        <input type="text" id="full_name" name="full_name" value="<?php echo htmlspecialchars($user['full_name'] ?? ''); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="role">Role *</label>
                        <select id="role" name="role" required>
                            <option value="employee" <?php echo ($user['role'] ?? 'employee') === 'employee' ? 'selected' : ''; ?>>Employee</option>
                            <option value="manager" <?php echo ($user['role'] ?? '') === 'manager' ? 'selected' : ''; ?>>Manager</option>
                            <option value="hr" <?php echo ($user['role'] ?? '') === 'hr' ? 'selected' : ''; ?>>HR</option>
                            <option value="admin" <?php echo ($user['role'] ?? '') === 'admin' ? 'selected' : ''; ?>>Admin</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="password"><?php echo $is_edit ? 'New Password' : 'Password'; ?> <?php echo $is_edit ? '(leave blank to keep current)' : '*'; ?></label>
                        <input type="password" id="password" name="password" <?php echo $is_edit ? '' : 'required'; ?> minlength="6">
                        <small style="color: #666;">Minimum 6 characters</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="password_confirm">Confirm Password <?php echo $is_edit ? '(leave blank to keep current)' : '*'; ?></label>
                        <input type="password" id="password_confirm" name="password_confirm" <?php echo $is_edit ? '' : 'required'; ?> minlength="6">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="employee_id">Link to Employee</label>
                    <select id="employee_id" name="employee_id">
                        <option value="">-- No Employee Link --</option>
                        <?php 
                        $employees->data_seek(0);
                        while ($emp = $employees->fetch_assoc()): 
                            $selected = ($user['linked_employee_id'] ?? '') == $emp['id'] ? 'selected' : '';
                        ?>
                            <option value="<?php echo $emp['id']; ?>" <?php echo $selected; ?>>
                                <?php echo htmlspecialchars($emp['employee_id'] . ' - ' . $emp['first_name'] . ' ' . $emp['last_name']); ?>
                                <?php if ($emp['user_id'] && (!isset($user['id']) || $emp['user_id'] != $user['id'])): ?>
                                    (Already linked to another user)
                                <?php endif; ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                    <small style="color: #666;">Optional: Link this user account to an employee record</small>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary"><?php echo $is_edit ? 'Update' : 'Create'; ?> User</button>
                    <a href="users.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
</body>
</html>

