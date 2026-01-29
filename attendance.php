<?php
require_once 'config/database.php';
require_once 'config/session.php';
requireLogin();

$conn = getDBConnection();
$message = '';
$message_type = '';

// Handle attendance record
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['record_attendance'])) {
    $employee_id = intval($_POST['employee_id']);
    $date = $_POST['date'] ?? date('Y-m-d');
    $check_in = $_POST['check_in'] ?? null;
    $check_out = $_POST['check_out'] ?? null;
    $status = $_POST['status'] ?? 'Present';
    $notes = $_POST['notes'] ?? '';
    
    // Check if record exists
    $stmt = $conn->prepare("SELECT id FROM attendance WHERE employee_id = ? AND date = ?");
    $stmt->bind_param("is", $employee_id, $date);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        // Update existing record
        $stmt = $conn->prepare("UPDATE attendance SET check_in=?, check_out=?, status=?, notes=? WHERE employee_id=? AND date=?");
        $stmt->bind_param("ssssis", $check_in, $check_out, $status, $notes, $employee_id, $date);
    } else {
        // Insert new record
        $stmt = $conn->prepare("INSERT INTO attendance (employee_id, date, check_in, check_out, status, notes) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("isssss", $employee_id, $date, $check_in, $check_out, $status, $notes);
    }
    
    if ($stmt->execute()) {
        $message = 'Attendance recorded successfully';
        $message_type = 'success';
    } else {
        $message = 'Error recording attendance: ' . $stmt->error;
        $message_type = 'error';
    }
    $stmt->close();
}

// Get filter parameters
$filter_date = $_GET['date'] ?? date('Y-m-d');
$filter_dept = isset($_GET['department']) ? intval($_GET['department']) : 0;

// Get departments for filter (only for admin/hr/manager)
$departments = $conn->query("SELECT id, name FROM departments ORDER BY name");

// Build query - filter by employee role
if ($current_role === 'employee' && $current_employee_id) {
    // Employees can only see their own attendance
    $query = "SELECT a.*, e.first_name, e.last_name, e.employee_id, d.name as department_name 
        FROM attendance a 
        JOIN employees e ON a.employee_id = e.id 
        LEFT JOIN departments d ON e.department_id = d.id 
        WHERE a.employee_id = ? AND a.date = ?
        ORDER BY a.date DESC";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("is", $current_employee_id, $filter_date);
    $stmt->execute();
    $attendance = $stmt->get_result();
} else {
    // Admin, HR, Manager can see all attendance
    $query = "SELECT a.*, e.first_name, e.last_name, e.employee_id, d.name as department_name 
        FROM attendance a 
        JOIN employees e ON a.employee_id = e.id 
        LEFT JOIN departments d ON e.department_id = d.id 
        WHERE a.date = ?";
        
    $params = [$filter_date];
    $types = "s";

    if ($filter_dept > 0) {
        $query .= " AND e.department_id = ?";
        $params[] = $filter_dept;
        $types .= "i";
    }

    $query .= " ORDER BY e.first_name, e.last_name";

    $stmt = $conn->prepare($query);
    if (count($params) > 1) {
        $stmt->bind_param($types, ...$params);
    } else {
        $stmt->bind_param($types, $params[0]);
    }
    $stmt->execute();
    $attendance = $stmt->get_result();
}

// Get employees for recording attendance (only for admin/hr/manager)
if ($current_role === 'employee') {
    $employees = null; // Employees can't record attendance for others
} else {
    $employees = $conn->query("SELECT id, employee_id, first_name, last_name FROM employees WHERE status = 'Active' ORDER BY first_name");
}

closeDBConnection($conn);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance - HR System</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container">
        <h1>Attendance</h1>
        
        <?php if ($message): ?>
            <div class="alert alert-<?php echo $message_type; ?>"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        
        <?php if ($current_role !== 'employee'): ?>
        <div class="card">
            <h2>Record Attendance</h2>
            <form method="POST" action="">
                <div class="form-row">
                    <div class="form-group">
                        <label for="employee_id">Employee *</label>
                        <select id="employee_id" name="employee_id" required>
                            <option value="">Select Employee</option>
                            <?php if ($employees): ?>
                                <?php while ($emp = $employees->fetch_assoc()): ?>
                                    <option value="<?php echo $emp['id']; ?>">
                                        <?php echo htmlspecialchars($emp['employee_id'] . ' - ' . $emp['first_name'] . ' ' . $emp['last_name']); ?>
                                    </option>
                                <?php endwhile; ?>
                            <?php endif; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="date">Date *</label>
                        <input type="date" id="date" name="date" value="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="check_in">Check In</label>
                        <input type="time" id="check_in" name="check_in">
                    </div>
                    
                    <div class="form-group">
                        <label for="check_out">Check Out</label>
                        <input type="time" id="check_out" name="check_out">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="status">Status *</label>
                        <select id="status" name="status" required>
                            <option value="Present">Present</option>
                            <option value="Absent">Absent</option>
                            <option value="Late">Late</option>
                            <option value="Half Day">Half Day</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="notes">Notes</label>
                        <input type="text" id="notes" name="notes" placeholder="Optional notes">
                    </div>
                </div>
                
                <button type="submit" name="record_attendance" class="btn btn-primary">Record Attendance</button>
            </form>
        </div>
        <?php else: ?>
        <div class="card">
            <h2>Record My Attendance</h2>
            <form method="POST" action="">
                <input type="hidden" name="employee_id" value="<?php echo $current_employee_id; ?>">
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="date">Date *</label>
                        <input type="date" id="date" name="date" value="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="check_in">Check In</label>
                        <input type="time" id="check_in" name="check_in">
                    </div>
                    
                    <div class="form-group">
                        <label for="check_out">Check Out</label>
                        <input type="time" id="check_out" name="check_out">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="status">Status *</label>
                        <select id="status" name="status" required>
                            <option value="Present">Present</option>
                            <option value="Absent">Absent</option>
                            <option value="Late">Late</option>
                            <option value="Half Day">Half Day</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="notes">Notes</label>
                        <input type="text" id="notes" name="notes" placeholder="Optional notes">
                    </div>
                </div>
                
                <button type="submit" name="record_attendance" class="btn btn-primary">Record My Attendance</button>
            </form>
        </div>
        <?php endif; ?>
        
        <div class="card">
            <h2><?php echo ($current_role === 'employee') ? 'My Attendance Records' : 'Attendance Records'; ?></h2>
            <form method="GET" action="" style="margin-bottom: 20px;">
                <div class="form-row">
                    <div class="form-group">
                        <label for="filter_date">Date</label>
                        <input type="date" id="filter_date" name="date" value="<?php echo htmlspecialchars($filter_date); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="filter_dept">Department</label>
                        <select id="filter_dept" name="department">
                            <option value="0">All Departments</option>
                            <?php 
                            $departments->data_seek(0);
                            while ($dept = $departments->fetch_assoc()): 
                            ?>
                                <option value="<?php echo $dept['id']; ?>" <?php echo $filter_dept == $dept['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($dept['name']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <div class="form-group" style="display: flex; align-items: flex-end;">
                        <button type="submit" class="btn btn-primary">Filter</button>
                    </div>
                </div>
            </form>
            
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Employee ID</th>
                        <th>Name</th>
                        <th>Department</th>
                        <th>Check In</th>
                        <th>Check Out</th>
                        <th>Status</th>
                        <th>Notes</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($attendance->num_rows > 0): ?>
                        <?php while ($record = $attendance->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($record['employee_id']); ?></td>
                            <td><?php echo htmlspecialchars($record['first_name'] . ' ' . $record['last_name']); ?></td>
                            <td><?php echo htmlspecialchars($record['department_name'] ?? 'N/A'); ?></td>
                            <td><?php echo $record['check_in'] ? date('h:i A', strtotime($record['check_in'])) : 'N/A'; ?></td>
                            <td><?php echo $record['check_out'] ? date('h:i A', strtotime($record['check_out'])) : 'N/A'; ?></td>
                            <td><span class="badge badge-<?php echo strtolower(str_replace(' ', '', $record['status'])); ?>"><?php echo $record['status']; ?></span></td>
                            <td><?php echo htmlspecialchars($record['notes'] ?? ''); ?></td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center">No attendance records found for this date</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
</body>
</html>

