<?php
/**
 * Quick password reset script
 * Use this to reset the admin password if login fails
 * DELETE THIS FILE after use for security
 */

require_once 'config/database.php';

$message = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? 'admin';
    $new_password = $_POST['password'] ?? 'admin123';
    
    if (!empty($new_password)) {
        $conn = getDBConnection();
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        
        $stmt = $conn->prepare("UPDATE users SET password = ? WHERE username = ?");
        $stmt->bind_param("ss", $hashed_password, $username);
        
        if ($stmt->execute()) {
            if ($stmt->affected_rows > 0) {
                $message = "Password updated successfully for user: $username";
                $success = true;
            } else {
                $message = "User not found: $username";
            }
        } else {
            $message = "Error: " . $stmt->error;
        }
        
        $stmt->close();
        closeDBConnection($conn);
    } else {
        $message = "Please enter a password";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - HR System</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 500px;
            margin: 50px auto;
            padding: 20px;
            background: #f5f5f5;
        }
        .form-group {
            margin-bottom: 15px;
        }
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }
        input {
            width: 100%;
            padding: 10px;
            box-sizing: border-box;
            border: 1px solid #ddd;
            border-radius: 4px;
        }
        button {
            background: #007bff;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }
        button:hover {
            background: #0056b3;
        }
        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 4px;
        }
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
    </style>
</head>
<body>
    <h2>Reset Password</h2>
    
    <?php if ($message): ?>
        <div class="alert alert-<?php echo $success ? 'success' : 'error'; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>
    
    <?php if ($success): ?>
        <p><a href="index.php">Go to Login Page</a></p>
    <?php else: ?>
        <form method="POST">
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" value="admin" required>
            </div>
            
            <div class="form-group">
                <label for="password">New Password</label>
                <input type="password" id="password" name="password" value="admin123" required>
            </div>
            
            <button type="submit">Reset Password</button>
        </form>
        
        <p style="margin-top: 20px; color: #666;">
            <strong>Note:</strong> Delete this file after use for security.
        </p>
    <?php endif; ?>
</body>
</html>

