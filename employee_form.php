<?php
require_once 'config/database.php';
require_once 'config/session.php';
requireRole('hr');

$conn = getDBConnection();
$employee = null;
$is_edit = false;

// Get employee if editing
if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $stmt = $conn->prepare("SELECT * FROM employees WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows === 1) {
        $employee = $result->fetch_assoc();
        $is_edit = true;
    }
    $stmt->close();
}

// Get departments
$departments = $conn->query("SELECT id, name FROM departments ORDER BY name");

// Handle form submission
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $employee_id = $_POST['employee_id'] ?? '';
    $first_name = $_POST['first_name'] ?? '';
    $last_name = $_POST['last_name'] ?? '';
    $email = $_POST['email'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $address = $_POST['address'] ?? '';
    $date_of_birth = $_POST['date_of_birth'] ?? '';
    $gender = $_POST['gender'] ?? '';
    $hire_date = $_POST['hire_date'] ?? '';
    $position = $_POST['position'] ?? '';
    $department_id = !empty($_POST['department_id']) ? intval($_POST['department_id']) : null;
    $salary = !empty($_POST['salary']) ? floatval($_POST['salary']) : null;
    $status = $_POST['status'] ?? 'Active';
    
    if (empty($employee_id) || empty($first_name) || empty($last_name) || empty($email) || empty($hire_date)) {
        $error = 'Please fill in all required fields';
    } else {
        if ($is_edit) {
            $id = intval($_POST['id']);
            $stmt = $conn->prepare("UPDATE employees SET employee_id=?, first_name=?, last_name=?, email=?, phone=?, address=?, date_of_birth=?, gender=?, hire_date=?, position=?, department_id=?, salary=?, status=? WHERE id=?");
            $stmt->bind_param("sssssssssssdsi", $employee_id, $first_name, $last_name, $email, $phone, $address, $date_of_birth, $gender, $hire_date, $position, $department_id, $salary, $status, $id);
        } else {
            $stmt = $conn->prepare("INSERT INTO employees (employee_id, first_name, last_name, email, phone, address, date_of_birth, gender, hire_date, position, department_id, salary, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sssssssssssds", $employee_id, $first_name, $last_name, $email, $phone, $address, $date_of_birth, $gender, $hire_date, $position, $department_id, $salary, $status);
        }
        
        if ($stmt->execute()) {
            $success = $is_edit ? 'Employee updated successfully' : 'Employee added successfully';
            header('Location: employees.php');
            exit();
        } else {
            $error = 'Error saving employee: ' . $stmt->error;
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
    <title><?php echo $is_edit ? 'Edit' : 'Add'; ?> Employee - HR System</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container">
        <h1><?php echo $is_edit ? 'Edit' : 'Add'; ?> Employee</h1>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>
        
        <div class="card">
            <form method="POST" action="">
                <?php if ($is_edit): ?>
                    <input type="hidden" name="id" value="<?php echo $employee['id']; ?>">
                <?php endif; ?>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="employee_id">Employee ID *</label>
                        <input type="text" id="employee_id" name="employee_id" value="<?php echo htmlspecialchars($employee['employee_id'] ?? ''); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="hire_date">Hire Date *</label>
                        <input type="date" id="hire_date" name="hire_date" value="<?php echo $employee['hire_date'] ?? date('Y-m-d'); ?>" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="first_name">First Name *</label>
                        <input type="text" id="first_name" name="first_name" value="<?php echo htmlspecialchars($employee['first_name'] ?? ''); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="last_name">Last Name *</label>
                        <input type="text" id="last_name" name="last_name" value="<?php echo htmlspecialchars($employee['last_name'] ?? ''); ?>" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="email">Email *</label>
                        <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($employee['email'] ?? ''); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="phone">Phone</label>
                        <input type="text" id="phone" name="phone" value="<?php echo htmlspecialchars($employee['phone'] ?? ''); ?>">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="date_of_birth">Date of Birth</label>
                        <input type="date" id="date_of_birth" name="date_of_birth" value="<?php echo $employee['date_of_birth'] ?? ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="gender">Gender</label>
                        <select id="gender" name="gender">
                            <option value="">Select</option>
                            <option value="Male" <?php echo ($employee['gender'] ?? '') === 'Male' ? 'selected' : ''; ?>>Male</option>
                            <option value="Female" <?php echo ($employee['gender'] ?? '') === 'Female' ? 'selected' : ''; ?>>Female</option>
                            <option value="Other" <?php echo ($employee['gender'] ?? '') === 'Other' ? 'selected' : ''; ?>>Other</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="address">Address</label>
                    <textarea id="address" name="address" rows="3"><?php echo htmlspecialchars($employee['address'] ?? ''); ?></textarea>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="department_id">Department</label>
                        <select id="department_id" name="department_id">
                            <option value="">Select Department</option>
                            <?php while ($dept = $departments->fetch_assoc()): ?>
                                <option value="<?php echo $dept['id']; ?>" <?php echo ($employee['department_id'] ?? '') == $dept['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($dept['name']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="position">Position</label>
                        <input type="text" id="position" name="position" value="<?php echo htmlspecialchars($employee['position'] ?? ''); ?>">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="salary">Salary</label>
                        <input type="number" id="salary" name="salary" step="0.01" value="<?php echo $employee['salary'] ?? ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="status">Status</label>
                        <select id="status" name="status">
                            <option value="Active" <?php echo ($employee['status'] ?? 'Active') === 'Active' ? 'selected' : ''; ?>>Active</option>
                            <option value="Inactive" <?php echo ($employee['status'] ?? '') === 'Inactive' ? 'selected' : ''; ?>>Inactive</option>
                            <option value="Terminated" <?php echo ($employee['status'] ?? '') === 'Terminated' ? 'selected' : ''; ?>>Terminated</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary"><?php echo $is_edit ? 'Update' : 'Add'; ?> Employee</button>
                    <a href="employees.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
</body>
</html>

