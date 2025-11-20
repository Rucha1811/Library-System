<?php
require_once 'config.php';
requireLogin();
updateReservationStatus();

$user = getCurrentUser();
$conn = getDBConnection();

if ($user['role'] === 'student') {
    // Student dashboard
    $userId = $user['id'];
    
    // Get student's reservations
    $stmt = $conn->prepare("
        SELECT r.*, b.title, b.isbn, b.author 
        FROM reservations r 
        JOIN books b ON r.book_id = b.id 
        WHERE r.user_id = ? 
        ORDER BY r.reserved_date DESC
    ");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $reservations = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    
    // Calculate total fine
    $stmt = $conn->prepare("SELECT SUM(fine_amount) as total_fine FROM reservations WHERE user_id = ? AND (status = 'active' OR status = 'overdue')");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $fineResult = $stmt->get_result()->fetch_assoc();
    $totalFine = $fineResult['total_fine'] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard - Library Management System</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container">
        <div class="dashboard-header">
            <h1>Welcome, <?php echo htmlspecialchars($user['name']); ?>!</h1>
            <div class="fine-alert <?php echo $totalFine >= HIGH_FINE_THRESHOLD ? 'high-fine' : ''; ?>">
                <strong>Total Fine: ₹<?php echo number_format($totalFine, 2); ?></strong>
                <?php if ($totalFine >= HIGH_FINE_THRESHOLD): ?>
                    <span class="badge badge-danger">High Outstanding Fine</span>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="dashboard-content">
            <div class="card">
                <div class="card-header">
                    <h2>Search & Reserve Books</h2>
                </div>
                <div class="card-body">
                    <form method="GET" action="search_books.php" class="search-form">
                        <div class="form-group">
                            <input type="text" name="query" placeholder="Search by title, author, or ISBN..." class="search-input" value="<?php echo htmlspecialchars($_GET['query'] ?? ''); ?>">
                            <button type="submit" class="btn btn-primary">Search</button>
                        </div>
                    </form>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <h2>My Reservations</h2>
                </div>
                <div class="card-body">
                    <?php if (empty($reservations)): ?>
                        <p class="text-muted">No reservations yet. Search and reserve a book to get started!</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Book</th>
                                        <th>ISBN</th>
                                        <th>Reserved Date</th>
                                        <th>Due Date</th>
                                        <th>Status</th>
                                        <th>Fine</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($reservations as $res): ?>
                                        <tr>
                                            <td>
                                                <strong><?php echo htmlspecialchars($res['title']); ?></strong><br>
                                                <small class="text-muted"><?php echo htmlspecialchars($res['author']); ?></small>
                                            </td>
                                            <td><?php echo htmlspecialchars($res['isbn']); ?></td>
                                            <td><?php echo date('M d, Y', strtotime($res['reserved_date'])); ?></td>
                                            <td><?php echo date('M d, Y', strtotime($res['due_date'])); ?></td>
                                            <td>
                                                <?php
                                                $statusClass = '';
                                                if ($res['status'] === 'returned') {
                                                    $statusClass = 'badge-success';
                                                } elseif ($res['status'] === 'overdue') {
                                                    $statusClass = 'badge-danger';
                                                } else {
                                                    $statusClass = 'badge-info';
                                                }
                                                ?>
                                                <span class="badge <?php echo $statusClass; ?>"><?php echo ucfirst($res['status']); ?></span>
                                            </td>
                                            <td>
                                                <strong>₹<?php echo number_format($res['fine_amount'], 2); ?></strong>
                                                <?php if ($res['fine_amount'] > 0 && $res['status'] !== 'returned'): ?>
                                                    <br><small class="text-danger">Due</small>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
</body>
</html>
<?php
} else {
    // Librarian dashboard
    header("Location: librarian_dashboard.php");
    exit();
}
?>

