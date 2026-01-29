<?php
require_once 'config/database.php';
require_once 'config/session.php';

// Redirect if already logged in
if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    
    if (!empty($username) && !empty($password)) {
        try {
            $conn = getDBConnection();
            
            // Check if database connection is successful
            if ($conn->connect_error) {
                $error = 'Database connection failed. Please check your database configuration.';
            } else {
                $stmt = $conn->prepare("SELECT id, username, password, full_name, role FROM users WHERE username = ? OR email = ?");
                
                if ($stmt) {
                    $stmt->bind_param("ss", $username, $username);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    
                    if ($result->num_rows === 1) {
                        $user = $result->fetch_assoc();
                        
                        // Verify password
                        if (password_verify($password, $user['password'])) {
                            $_SESSION['user_id'] = $user['id'];
                            $_SESSION['username'] = $user['username'];
                            $_SESSION['full_name'] = $user['full_name'];
                            $_SESSION['role'] = $user['role'];
                            
                            header('Location: dashboard.php');
                            exit();
                        } else {
                            $error = 'Invalid password. If this is your first time, please run setup.php or reset_password.php';
                        }
                    } else {
                        $error = 'User not found. Please check your username or run setup.php to create the admin user.';
                    }
                    
                    $stmt->close();
                } else {
                    $error = 'Database query failed. Please check if the database and tables are set up correctly.';
                }
            }
            
            closeDBConnection($conn);
        } catch (Exception $e) {
            $error = 'Error: ' . $e->getMessage() . '. Please check your database configuration.';
        }
    } else {
        $error = 'Please fill in all fields';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HR System - Login</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="login-page">
    <div class="login-container">
        <div class="login-box">
            <h1>HR Management System</h1>
            <form method="POST" action="">
                <?php if ($error): ?>
                    <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                
                <div class="form-group">
                    <label for="username">Username or Email</label>
                    <input type="text" id="username" name="username" required autofocus>
                </div>
                
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required>
                </div>
                
                <button type="submit" class="btn btn-primary btn-block">Login</button>
            </form>
            <div class="login-info">
                <p><strong>Default Login:</strong></p>
                <p>Username: <code>admin</code></p>
                <p>Password: <code>admin123</code></p>
                <p style="margin-top: 15px; font-size: 12px; color: #666;">
                    <strong>First time setup?</strong><br>
                    Run <code>setup.php</code> to initialize the database, or use <code>reset_password.php</code> to reset the admin password.
                </p>
            </div>
        </div>
    </div>
</body>
</html>

