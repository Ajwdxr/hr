<?php
require_once 'config/database.php';
require_once 'config/session.php';
requireLogin();

$conn = getDBConnection();
$message = '';
$message_type = '';

// Get current user role and employee ID
$current_role = getCurrentUserRole();
$current_employee_id = getCurrentEmployeeId();

// Handle leave approval/rejection
if (isset($_POST['approve_leave']) && (hasRole('admin') || hasRole('hr'))) {
    $leave_id = intval($_POST['leave_id']);
    $action = $_POST['action'];
    
    $status = $action === 'approve' ? 'Approved' : 'Rejected';
    $approved_by = getCurrentUserId();
    
    $stmt = $conn->prepare("UPDATE leave_requests SET status=?, approved_by=?, approved_at=NOW() WHERE id=?");
    $stmt->bind_param("sii", $status, $approved_by, $leave_id);
    
    if ($stmt->execute()) {
        $message = 'Leave request ' . strtolower($status) . ' successfully';
        $message_type = 'success';
    } else {
        $message = 'Error updating leave request';
        $message_type = 'error';
    }
    $stmt->close();
}

// Handle new leave request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_leave'])) {
    // For employees, they can only submit for themselves
    if ($current_role === 'employee' && $current_employee_id) {
        $employee_id = $current_employee_id;
    } else {
        $employee_id = intval($_POST['employee_id']);
    }
    
    $leave_type_id = intval($_POST['leave_type_id']);
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    $reason = $_POST['reason'] ?? '';
    
    // Calculate days
    $start = new DateTime($start_date);
    $end = new DateTime($end_date);
    $days = $start->diff($end)->days + 1;
    
    $stmt = $conn->prepare("INSERT INTO leave_requests (employee_id, leave_type_id, start_date, end_date, days, reason) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("iissis", $employee_id, $leave_type_id, $start_date, $end_date, $days, $reason);
    
    if ($stmt->execute()) {
        $message = 'Leave request submitted successfully';
        $message_type = 'success';
    } else {
        $message = 'Error submitting leave request: ' . $stmt->error;
        $message_type = 'error';
    }
    $stmt->close();
}

// Get filter
$filter_status = $_GET['status'] ?? 'all';

// Build query - filter by employee role
if ($current_role === 'employee' && $current_employee_id) {
    // Employees can only see their own leave requests
    $query = "SELECT lr.*, e.first_name, e.last_name, e.employee_id, lt.name as leave_type_name, u.full_name as approved_by_name
        FROM leave_requests lr 
        JOIN employees e ON lr.employee_id = e.id 
        JOIN leave_types lt ON lr.leave_type_id = lt.id 
        LEFT JOIN users u ON lr.approved_by = u.id
        WHERE lr.employee_id = ?";
    
    if ($filter_status !== 'all') {
        $query .= " AND lr.status = ?";
        $query .= " ORDER BY lr.created_at DESC";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("is", $current_employee_id, $filter_status);
    } else {
        $query .= " ORDER BY lr.created_at DESC";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $current_employee_id);
    }
} else {
    // Admin, HR, Manager can see all leave requests
    $query = "SELECT lr.*, e.first_name, e.last_name, e.employee_id, lt.name as leave_type_name, u.full_name as approved_by_name
        FROM leave_requests lr 
        JOIN employees e ON lr.employee_id = e.id 
        JOIN leave_types lt ON lr.leave_type_id = lt.id 
        LEFT JOIN users u ON lr.approved_by = u.id";
        
    if ($filter_status !== 'all') {
        $query .= " WHERE lr.status = ?";
        $query .= " ORDER BY lr.created_at DESC";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("s", $filter_status);
    } else {
        $query .= " ORDER BY lr.created_at DESC";
        $stmt = $conn->prepare($query);
    }
}

$stmt->execute();
$leaves = $stmt->get_result();

// Get employees and leave types for form
$employees = $conn->query("SELECT id, employee_id, first_name, last_name FROM employees WHERE status = 'Active' ORDER BY first_name");
$leave_types = $conn->query("SELECT * FROM leave_types ORDER BY name");

closeDBConnection($conn);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Leave Management - HR System</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container">
        <h1>Leave Management</h1>
        
        <?php if ($message): ?>
            <div class="alert alert-<?php echo $message_type; ?>"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        
        <div class="card">
            <h2><?php echo ($current_role === 'employee') ? 'Submit My Leave Request' : 'Submit Leave Request'; ?></h2>
            <form method="POST" action="">
                <?php if ($current_role === 'employee' && $current_employee_id): ?>
                    <input type="hidden" name="employee_id" value="<?php echo $current_employee_id; ?>">
                <?php else: ?>
                <div class="form-row">
                    <div class="form-group">
                        <label for="employee_id">Employee *</label>
                        <select id="employee_id" name="employee_id" required>
                            <option value="">Select Employee</option>
                            <?php 
                            $employees->data_seek(0);
                            while ($emp = $employees->fetch_assoc()): 
                            ?>
                                <option value="<?php echo $emp['id']; ?>">
                                    <?php echo htmlspecialchars($emp['employee_id'] . ' - ' . $emp['first_name'] . ' ' . $emp['last_name']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                </div>
                <?php endif; ?>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="leave_type_id">Leave Type *</label>
                        <select id="leave_type_id" name="leave_type_id" required>
                            <option value="">Select Leave Type</option>
                            <?php 
                            $leave_types->data_seek(0);
                            while ($lt = $leave_types->fetch_assoc()): 
                            ?>
                                <option value="<?php echo $lt['id']; ?>">
                                    <?php echo htmlspecialchars($lt['name'] . ' (Max: ' . $lt['max_days'] . ' days)'); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="start_date">Start Date *</label>
                        <input type="date" id="start_date" name="start_date" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="end_date">End Date *</label>
                        <input type="date" id="end_date" name="end_date" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="reason">Reason</label>
                    <textarea id="reason" name="reason" rows="3" placeholder="Optional reason for leave"></textarea>
                </div>
                
                <button type="submit" name="submit_leave" class="btn btn-primary">Submit Leave Request</button>
            </form>
        </div>
        
        <div class="card">
            <h2><?php echo ($current_role === 'employee') ? 'My Leave Requests' : 'Leave Requests'; ?></h2>
            <div style="margin-bottom: 20px;">
                <a href="?status=all" class="btn btn-sm <?php echo $filter_status === 'all' ? 'btn-primary' : 'btn-secondary'; ?>">All</a>
                <a href="?status=Pending" class="btn btn-sm <?php echo $filter_status === 'Pending' ? 'btn-primary' : 'btn-secondary'; ?>">Pending</a>
                <a href="?status=Approved" class="btn btn-sm <?php echo $filter_status === 'Approved' ? 'btn-primary' : 'btn-secondary'; ?>">Approved</a>
                <a href="?status=Rejected" class="btn btn-sm <?php echo $filter_status === 'Rejected' ? 'btn-primary' : 'btn-secondary'; ?>">Rejected</a>
            </div>
            
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Employee</th>
                        <th>Leave Type</th>
                        <th>Start Date</th>
                        <th>End Date</th>
                        <th>Days</th>
                        <th>Status</th>
                        <th>Approved By</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($leaves->num_rows > 0): ?>
                        <?php while ($leave = $leaves->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($leave['employee_id'] . ' - ' . $leave['first_name'] . ' ' . $leave['last_name']); ?></td>
                            <td><?php echo htmlspecialchars($leave['leave_type_name']); ?></td>
                            <td><?php echo date('M d, Y', strtotime($leave['start_date'])); ?></td>
                            <td><?php echo date('M d, Y', strtotime($leave['end_date'])); ?></td>
                            <td><?php echo $leave['days']; ?></td>
                            <td><span class="badge badge-<?php echo strtolower($leave['status']); ?>"><?php echo $leave['status']; ?></span></td>
                            <td><?php echo htmlspecialchars($leave['approved_by_name'] ?? 'N/A'); ?></td>
                            <td>
                                <?php if ($leave['status'] === 'Pending' && (hasRole('admin') || hasRole('hr'))): ?>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="leave_id" value="<?php echo $leave['id']; ?>">
                                    <input type="hidden" name="action" value="approve">
                                    <button type="submit" name="approve_leave" class="btn btn-sm btn-success">Approve</button>
                                </form>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="leave_id" value="<?php echo $leave['id']; ?>">
                                    <input type="hidden" name="action" value="reject">
                                    <button type="submit" name="approve_leave" class="btn btn-sm btn-danger">Reject</button>
                                </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="text-center">No leave requests found</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
</body>
</html>

