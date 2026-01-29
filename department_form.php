<?php
require_once 'config/database.php';
require_once 'config/session.php';
requireRole('hr');

$conn = getDBConnection();
$department = null;
$is_edit = false;

// Get department if editing
if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $stmt = $conn->prepare("SELECT * FROM departments WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows === 1) {
        $department = $result->fetch_assoc();
        $is_edit = true;
    }
    $stmt->close();
}

// Get users for manager selection
$users = $conn->query("SELECT id, full_name, role FROM users WHERE role IN ('admin', 'hr', 'manager') ORDER BY full_name");

// Handle form submission
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'] ?? '';
    $description = $_POST['description'] ?? '';
    $manager_id = !empty($_POST['manager_id']) ? intval($_POST['manager_id']) : null;
    
    if (empty($name)) {
        $error = 'Department name is required';
    } else {
        if ($is_edit) {
            $id = intval($_POST['id']);
            $stmt = $conn->prepare("UPDATE departments SET name=?, description=?, manager_id=? WHERE id=?");
            $stmt->bind_param("ssii", $name, $description, $manager_id, $id);
        } else {
            $stmt = $conn->prepare("INSERT INTO departments (name, description, manager_id) VALUES (?, ?, ?)");
            $stmt->bind_param("ssi", $name, $description, $manager_id);
        }
        
        if ($stmt->execute()) {
            header('Location: departments.php');
            exit();
        } else {
            $error = 'Error saving department: ' . $stmt->error;
        }
        $stmt->close();
    }
}

closeDBConnection($conn);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $is_edit ? 'Edit' : 'Add'; ?> Department - HR System</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container">
        <h1><?php echo $is_edit ? 'Edit' : 'Add'; ?> Department</h1>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <div class="card">
            <form method="POST" action="">
                <?php if ($is_edit): ?>
                    <input type="hidden" name="id" value="<?php echo $department['id']; ?>">
                <?php endif; ?>
                
                <div class="form-group">
                    <label for="name">Department Name *</label>
                    <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($department['name'] ?? ''); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea id="description" name="description" rows="4"><?php echo htmlspecialchars($department['description'] ?? ''); ?></textarea>
                </div>
                
                <div class="form-group">
                    <label for="manager_id">Manager</label>
                    <select id="manager_id" name="manager_id">
                        <option value="">Select Manager</option>
                        <?php while ($user = $users->fetch_assoc()): ?>
                            <option value="<?php echo $user['id']; ?>" <?php echo ($department['manager_id'] ?? '') == $user['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($user['full_name'] . ' (' . $user['role'] . ')'); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary"><?php echo $is_edit ? 'Update' : 'Add'; ?> Department</button>
                    <a href="departments.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
</body>
</html>

