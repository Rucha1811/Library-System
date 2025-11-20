<?php
require_once 'config.php';
requireRole('librarian');
updateReservationStatus();

$user = getCurrentUser();
$conn = getDBConnection();

// Handle return book
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['return_book'])) {
    $reservationId = intval($_POST['reservation_id']);
    $returnDate = date('Y-m-d');
    
    // Get reservation details
    $stmt = $conn->prepare("SELECT * FROM reservations WHERE id = ?");
    $stmt->bind_param("i", $reservationId);
    $stmt->execute();
    $reservation = $stmt->get_result()->fetch_assoc();
    
    if ($reservation) {
        // Calculate fine
        $fineAmount = calculateFine($reservation['due_date'], $returnDate);
        
        // Update reservation
        $stmt = $conn->prepare("UPDATE reservations SET returned_date = ?, fine_amount = ?, status = 'returned' WHERE id = ?");
        $stmt->bind_param("sdi", $returnDate, $fineAmount, $reservationId);
        $stmt->execute();
        
        // Update book status
        $stmt = $conn->prepare("UPDATE books SET availability_status = 'available' WHERE id = ?");
        $stmt->bind_param("i", $reservation['book_id']);
        $stmt->execute();
    }
    
    header("Location: librarian_dashboard.php");
    exit();
}

// Handle fine modification
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_fine'])) {
    $reservationId = intval($_POST['reservation_id']);
    $fineAmount = floatval($_POST['fine_amount']);
    
    $stmt = $conn->prepare("UPDATE reservations SET fine_amount = ? WHERE id = ?");
    $stmt->bind_param("di", $fineAmount, $reservationId);
    $stmt->execute();
    
    header("Location: librarian_dashboard.php");
    exit();
}

// Get all reservations (updateReservationStatus() already called at top)
$reservations = $conn->query("
    SELECT r.*, u.name as user_name, u.email as user_email, b.title, b.isbn, b.author
    FROM reservations r
    JOIN users u ON r.user_id = u.id
    JOIN books b ON r.book_id = b.id
    ORDER BY r.reserved_date DESC
")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Librarian Dashboard - Library Management System</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container">
        <div class="dashboard-header">
            <h1>Librarian Dashboard</h1>
            <div class="dashboard-actions">
                <a href="summary_report.php" class="btn btn-info">View Summary Report</a>
            </div>
        </div>
        
        <div class="card">
            <div class="card-header">
                <h2>All Reservations</h2>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Book</th>
                                <th>ISBN</th>
                                <th>Reserved Date</th>
                                <th>Due Date</th>
                                <th>Returned Date</th>
                                <th>Status</th>
                                <th>Fine</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($reservations as $res): ?>
                                <tr class="<?php echo $res['fine_amount'] >= HIGH_FINE_THRESHOLD ? 'high-fine-row' : ''; ?>">
                                    <td>
                                        <strong><?php echo htmlspecialchars($res['user_name']); ?></strong><br>
                                        <small class="text-muted"><?php echo htmlspecialchars($res['user_email']); ?></small>
                                        <?php 
                                        // Calculate total fine for this user
                                        $userFineStmt = $conn->prepare("SELECT SUM(fine_amount) as total_fine FROM reservations WHERE user_id = ? AND (status = 'active' OR status = 'overdue')");
                                        $userFineStmt->bind_param("i", $res['user_id']);
                                        $userFineStmt->execute();
                                        $userFine = $userFineStmt->get_result()->fetch_assoc()['total_fine'] ?? 0;
                                        if ($userFine >= HIGH_FINE_THRESHOLD && ($res['status'] === 'active' || $res['status'] === 'overdue')): ?>
                                            <br><span class="badge badge-danger">High Outstanding Fine</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($res['title']); ?></strong><br>
                                        <small class="text-muted"><?php echo htmlspecialchars($res['author']); ?></small>
                                    </td>
                                    <td><?php echo htmlspecialchars($res['isbn']); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($res['reserved_date'])); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($res['due_date'])); ?></td>
                                    <td><?php echo $res['returned_date'] ? date('M d, Y', strtotime($res['returned_date'])) : '-'; ?></td>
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
                                    </td>
                                    <td>
                                        <?php if ($res['status'] !== 'returned'): ?>
                                            <form method="POST" action="" style="display: inline-block; margin-bottom: 5px;">
                                                <input type="hidden" name="reservation_id" value="<?php echo $res['id']; ?>">
                                                <button type="submit" name="return_book" class="btn btn-success btn-sm">Mark Returned</button>
                                            </form>
                                            <br>
                                            <form method="POST" action="" style="display: inline-block;" class="fine-form">
                                                <input type="hidden" name="reservation_id" value="<?php echo $res['id']; ?>">
                                                <div style="display: flex; gap: 5px;">
                                                    <input type="number" name="fine_amount" step="0.01" value="<?php echo $res['fine_amount']; ?>" style="width: 80px; padding: 5px;">
                                                    <button type="submit" name="update_fine" class="btn btn-warning btn-sm">Update Fine</button>
                                                </div>
                                            </form>
                                        <?php else: ?>
                                            <span class="text-muted">Returned</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
</body>
</html>

