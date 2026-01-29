<?php
/**
 * Setup script to initialize the HR System database
 * Run this file once to set up the database and create the admin user
 */

require_once 'config/database.php';

// Generate proper password hash for admin123
$admin_password = password_hash('admin123', PASSWORD_DEFAULT);

echo "<h2>HR System Setup</h2>";
echo "<p>Setting up database...</p>";

// Read and execute schema file
$schema_file = 'database/schema.sql';
if (!file_exists($schema_file)) {
    die("Error: Schema file not found!");
}

$conn = getDBConnection();

// Read schema SQL
$sql = file_get_contents($schema_file);

// Replace the placeholder password hash with the actual hash
$sql = str_replace(
    "'admin', 'admin@hrsystem.com', '\$2y\$10\$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'System Administrator', 'admin'",
    "'admin', 'admin@hrsystem.com', '" . $conn->real_escape_string($admin_password) . "', 'System Administrator', 'admin'",
    $sql
);

// Split SQL into individual statements
$statements = array_filter(array_map('trim', explode(';', $sql)));

$success_count = 0;
$error_count = 0;

foreach ($statements as $statement) {
    if (empty($statement) || strpos($statement, '--') === 0) {
        continue;
    }
    
    // Skip USE statement if database doesn't exist yet
    if (stripos($statement, 'USE ') === 0) {
        continue;
    }
    
    if ($conn->query($statement)) {
        $success_count++;
    } else {
        $error_count++;
        if (strpos($statement, 'INSERT') === false && strpos($statement, 'CREATE') === false) {
            echo "<p style='color: orange;'>Warning: " . $conn->error . "</p>";
        }
    }
}

// If admin user doesn't exist, create it
$check_user = $conn->query("SELECT id FROM users WHERE username = 'admin'");
if ($check_user->num_rows == 0) {
    $stmt = $conn->prepare("INSERT INTO users (username, email, password, full_name, role) VALUES (?, ?, ?, ?, ?)");
    $username = 'admin';
    $email = 'admin@hrsystem.com';
    $full_name = 'System Administrator';
    $role = 'admin';
    $stmt->bind_param("sssss", $username, $email, $admin_password, $full_name, $role);
    
    if ($stmt->execute()) {
        echo "<p style='color: green;'>✓ Admin user created successfully</p>";
    } else {
        echo "<p style='color: red;'>✗ Error creating admin user: " . $stmt->error . "</p>";
    }
    $stmt->close();
} else {
    // Update existing admin password
    $stmt = $conn->prepare("UPDATE users SET password = ? WHERE username = 'admin'");
    $stmt->bind_param("s", $admin_password);
    if ($stmt->execute()) {
        echo "<p style='color: green;'>✓ Admin password updated successfully</p>";
    }
    $stmt->close();
}

closeDBConnection($conn);

echo "<hr>";
echo "<h3>Setup Complete!</h3>";
echo "<p><strong>Default Login Credentials:</strong></p>";
echo "<ul>";
echo "<li>Username: <code>admin</code></li>";
echo "<li>Password: <code>admin123</code></li>";
echo "</ul>";
echo "<p><a href='index.php'>Go to Login Page</a></p>";
?>

