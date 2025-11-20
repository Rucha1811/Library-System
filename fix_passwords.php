<?php
// Comprehensive password fix script
// This will DELETE and RECREATE all demo users with correct password hashes

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'library_system');

$errors = [];
$success = [];
$testResults = [];

// Connect to database
try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }
    $conn->set_charset("utf8mb4");
} catch (Exception $e) {
    die("Database connection error: " . $e->getMessage());
}

// Define users to create
$users = [
    ['name' => 'Admin Librarian', 'email' => 'admin@library.com', 'password' => 'admin123', 'role' => 'librarian'],
    ['name' => 'John Doe', 'email' => 'john@student.com', 'password' => 'student123', 'role' => 'student'],
    ['name' => 'Jane Smith', 'email' => 'jane@student.com', 'password' => 'student123', 'role' => 'student']
];

// Process each user
foreach ($users as $userData) {
    // Generate password hash
    $passwordHash = password_hash($userData['password'], PASSWORD_BCRYPT);
    
    // Test the hash immediately
    $testVerify = password_verify($userData['password'], $passwordHash);
    $testResults[] = [
        'email' => $userData['email'],
        'password' => $userData['password'],
        'hash' => $passwordHash,
        'verify_test' => $testVerify ? 'PASS' : 'FAIL'
    ];
    
    // Delete existing user if exists
    $stmt = $conn->prepare("DELETE FROM users WHERE email = ?");
    $stmt->bind_param("s", $userData['email']);
    $stmt->execute();
    
    // Insert new user with correct hash
    $stmt = $conn->prepare("INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $userData['name'], $userData['email'], $passwordHash, $userData['role']);
    
    if ($stmt->execute()) {
        $success[] = "✓ User created: {$userData['email']} with password '{$userData['password']}'";
        
        // Verify the stored hash works
        $verifyStmt = $conn->prepare("SELECT password_hash FROM users WHERE email = ?");
        $verifyStmt->bind_param("s", $userData['email']);
        $verifyStmt->execute();
        $verifyResult = $verifyStmt->get_result()->fetch_assoc();
        
        if ($verifyResult && password_verify($userData['password'], $verifyResult['password_hash'])) {
            $success[] = "  ✓ Password verification test PASSED for {$userData['email']}";
        } else {
            $errors[] = "  ✗ Password verification test FAILED for {$userData['email']}";
        }
    } else {
        $errors[] = "✗ Error creating user: {$userData['email']} - " . $conn->error;
    }
}

// Final verification - test login for each user
$success[] = "";
$success[] = "=== Final Login Test ===";
foreach ($users as $userData) {
    $stmt = $conn->prepare("SELECT email, password_hash FROM users WHERE email = ?");
    $stmt->bind_param("s", $userData['email']);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    
    if ($result && password_verify($userData['password'], $result['password_hash'])) {
        $success[] = "✓ Login test PASSED: {$userData['email']} / {$userData['password']}";
    } else {
        $errors[] = "✗ Login test FAILED: {$userData['email']} / {$userData['password']}";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fix Passwords - Library Management System</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .test-results {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin: 15px 0;
            font-family: monospace;
            font-size: 0.9em;
        }
        .hash-preview {
            color: #666;
            font-size: 0.8em;
            word-break: break-all;
        }
    </style>
</head>
<body class="login-page">
    <div class="login-container" style="max-width: 800px;">
        <div class="login-card">
            <div class="login-header">
                <h1>🔧 Fix Passwords</h1>
                <p>Library Management System</p>
            </div>
            
            <?php if (!empty($success)): ?>
                <div class="alert alert-success" style="margin-top: 20px;">
                    <strong>Success:</strong>
                    <ul style="margin-top: 10px; padding-left: 20px;">
                        <?php foreach ($success as $msg): ?>
                            <li style="margin: 5px 0;"><?php echo htmlspecialchars($msg); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($errors)): ?>
                <div class="alert alert-error" style="margin-top: 20px;">
                    <strong>Errors:</strong>
                    <ul style="margin-top: 10px; padding-left: 20px;">
                        <?php foreach ($errors as $msg): ?>
                            <li style="margin: 5px 0;"><?php echo htmlspecialchars($msg); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($testResults)): ?>
                <div class="test-results" style="margin-top: 20px;">
                    <strong>Password Hash Test Results:</strong>
                    <?php foreach ($testResults as $test): ?>
                        <div style="margin-top: 10px; padding: 10px; background: white; border-radius: 5px;">
                            <strong><?php echo htmlspecialchars($test['email']); ?></strong><br>
                            Password: <code><?php echo htmlspecialchars($test['password']); ?></code><br>
                            Verify Test: <span style="color: <?php echo $test['verify_test'] === 'PASS' ? 'green' : 'red'; ?>; font-weight: bold;"><?php echo $test['verify_test']; ?></span><br>
                            <div class="hash-preview">Hash: <?php echo htmlspecialchars(substr($test['hash'], 0, 50)); ?>...</div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            
            <div style="margin-top: 30px; text-align: center;">
                <a href="login.php" class="btn btn-primary">Go to Login</a>
                <a href="fix_passwords.php" class="btn btn-secondary" style="margin-left: 10px;">Run Again</a>
            </div>
            
            <div class="login-footer" style="margin-top: 30px;">
                <p><strong>Demo Accounts (should work now):</strong></p>
                <p>Librarian: <strong>admin@library.com</strong> / <strong>admin123</strong></p>
                <p>Student: <strong>john@student.com</strong> / <strong>student123</strong></p>
                <p>Student: <strong>jane@student.com</strong> / <strong>student123</strong></p>
            </div>
        </div>
    </div>
</body>
</html>


