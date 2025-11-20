<?php
// Database Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'library_system');

// Fine Configuration
define('FINE_PER_DAY', 10); // ₹10 per day
define('HIGH_FINE_THRESHOLD', 200); // ₹200 threshold

// Session Configuration
define('SESSION_LIFETIME', 3600); // 1 hour
define('REMEMBER_ME_LIFETIME', 2592000); // 30 days

// Database Connection
function getDBConnection() {
    static $conn = null;
    if ($conn === null) {
        try {
            $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
            if ($conn->connect_error) {
                die("Connection failed: " . $conn->connect_error);
            }
            $conn->set_charset("utf8mb4");
        } catch (Exception $e) {
            die("Database connection error: " . $e->getMessage());
        }
    }
    return $conn;
}

// Start secure session
function startSecureSession() {
    if (session_status() === PHP_SESSION_NONE) {
        ini_set('session.cookie_httponly', 1);
        ini_set('session.use_only_cookies', 1);
        ini_set('session.cookie_secure', 0); // Set to 1 in production with HTTPS
        session_start();
        
        // Regenerate session ID periodically
        if (!isset($_SESSION['created'])) {
            $_SESSION['created'] = time();
        } else if (time() - $_SESSION['created'] > 1800) {
            session_regenerate_id(true);
            $_SESSION['created'] = time();
        }
    }
}

// Check if user is logged in
function isLoggedIn() {
    startSecureSession();
    
    // Check session
    if (isset($_SESSION['user_id'])) {
        return true;
    }
    
    // Check remember me cookie
    if (isset($_COOKIE['remember_me'])) {
        return validateRememberMeToken($_COOKIE['remember_me']);
    }
    
    return false;
}

// Get current user
function getCurrentUser() {
    if (!isLoggedIn()) {
        return null;
    }
    
    if (isset($_SESSION['user_id'])) {
        $userId = $_SESSION['user_id'];
    } else if (isset($_COOKIE['remember_me'])) {
        $userId = getUserIdFromRememberMeToken($_COOKIE['remember_me']);
    } else {
        return null;
    }
    
    $conn = getDBConnection();
    $stmt = $conn->prepare("SELECT id, name, email, role FROM users WHERE id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc();
}

// Require login
function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: login.php");
        exit();
    }
}

// Require specific role
function requireRole($role) {
    requireLogin();
    $user = getCurrentUser();
    if ($user['role'] !== $role) {
        header("Location: dashboard.php");
        exit();
    }
}

// Validate remember me token
function validateRememberMeToken($token) {
    $conn = getDBConnection();
    $stmt = $conn->prepare("SELECT user_id FROM remember_me_tokens WHERE token = ? AND expires_at > NOW()");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->num_rows > 0;
}

// Get user ID from remember me token
function getUserIdFromRememberMeToken($token) {
    $conn = getDBConnection();
    $stmt = $conn->prepare("SELECT user_id FROM remember_me_tokens WHERE token = ? AND expires_at > NOW()");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    return $row ? $row['user_id'] : null;
}

// Create remember me token
function createRememberMeToken($userId) {
    $token = bin2hex(random_bytes(32));
    $conn = getDBConnection();
    $expiresAt = date('Y-m-d H:i:s', time() + REMEMBER_ME_LIFETIME);
    $stmt = $conn->prepare("INSERT INTO remember_me_tokens (user_id, token, expires_at) VALUES (?, ?, ?)");
    $stmt->bind_param("iss", $userId, $token, $expiresAt);
    $stmt->execute();
    setcookie('remember_me', $token, time() + REMEMBER_ME_LIFETIME, '/', '', false, true);
    return $token;
}

// Delete remember me token
function deleteRememberMeToken($token) {
    $conn = getDBConnection();
    $stmt = $conn->prepare("DELETE FROM remember_me_tokens WHERE token = ?");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    setcookie('remember_me', '', time() - 3600, '/');
}

// Calculate fine
function calculateFine($dueDate, $returnDate = null) {
    if ($returnDate === null) {
        $returnDate = date('Y-m-d');
    }
    
    $due = new DateTime($dueDate);
    $return = new DateTime($returnDate);
    
    if ($return <= $due) {
        return 0;
    }
    
    $diff = $due->diff($return);
    $daysOverdue = $diff->days;
    
    return $daysOverdue * FINE_PER_DAY;
}

// Update reservation status
function updateReservationStatus() {
    $conn = getDBConnection();
    // Update overdue reservations and calculate fines
    $result = $conn->query("SELECT id, due_date FROM reservations WHERE due_date < CURDATE() AND status IN ('active', 'overdue') AND returned_date IS NULL");
    while ($row = $result->fetch_assoc()) {
        $fineAmount = calculateFine($row['due_date']);
        $stmt = $conn->prepare("UPDATE reservations SET status = 'overdue', fine_amount = ? WHERE id = ?");
        $stmt->bind_param("di", $fineAmount, $row['id']);
        $stmt->execute();
    }
}
?>

