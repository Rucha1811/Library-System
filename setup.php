<?php
// Setup script to initialize database and create proper password hashes
require_once 'config.php';

$conn = getDBConnection();

// Create remember_me_tokens table if it doesn't exist
$conn->query("CREATE TABLE IF NOT EXISTS remember_me_tokens (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    token VARCHAR(64) UNIQUE NOT NULL,
    expires_at DATETIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
)");

// Update passwords with proper bcrypt hashes
$passwords = [
    'admin@library.com' => 'admin123',
    'john@student.com' => 'student123',
    'jane@student.com' => 'student123'
];

foreach ($passwords as $email => $password) {
    $passwordHash = password_hash($password, PASSWORD_BCRYPT);
    $stmt = $conn->prepare("UPDATE users SET password_hash = ? WHERE email = ?");
    $stmt->bind_param("ss", $passwordHash, $email);
    $stmt->execute();
}

echo "Setup completed successfully!<br>";
echo "Database initialized and passwords hashed.<br>";
echo "<a href='login.php'>Go to Login</a>";
?>



