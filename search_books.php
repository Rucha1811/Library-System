<?php
require_once 'config.php';
requireRole('student');
updateReservationStatus();

$user = getCurrentUser();
$conn = getDBConnection();
$query = trim($_GET['query'] ?? '');
$books = [];

if (!empty($query)) {
    $searchQuery = "%{$query}%";
    $stmt = $conn->prepare("
        SELECT b.*, 
               CASE WHEN r.id IS NOT NULL AND r.status IN ('active', 'overdue') THEN 'reserved' 
                    ELSE b.availability_status END as actual_status
        FROM books b
        LEFT JOIN reservations r ON b.id = r.book_id AND r.status IN ('active', 'overdue')
        WHERE b.title LIKE ? OR b.author LIKE ? OR b.isbn LIKE ?
        GROUP BY b.id
    ");
    $stmt->bind_param("sss", $searchQuery, $searchQuery, $searchQuery);
    $stmt->execute();
    $books = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reserve_book'])) {
    $bookId = intval($_POST['book_id']);
    
    // Check if book is available
    $stmt = $conn->prepare("SELECT availability_status FROM books WHERE id = ?");
    $stmt->bind_param("i", $bookId);
    $stmt->execute();
    $book = $stmt->get_result()->fetch_assoc();
    
    if (!$book) {
        $message = '<div class="alert alert-error">Book not found.</div>';
    } else {
        // Check if already reserved by someone
        $stmt = $conn->prepare("SELECT id FROM reservations WHERE book_id = ? AND status IN ('active', 'overdue')");
        $stmt->bind_param("i", $bookId);
        $stmt->execute();
        $existingReservation = $stmt->get_result()->fetch_assoc();
        
        if ($existingReservation) {
            $message = '<div class="alert alert-error">This book is already reserved by another student.</div>';
        } else {
            // Create reservation
            $reservedDate = date('Y-m-d');
            $dueDate = date('Y-m-d', strtotime('+14 days')); // 14 days loan period
            
            $stmt = $conn->prepare("INSERT INTO reservations (user_id, book_id, reserved_date, due_date, status) VALUES (?, ?, ?, ?, 'active')");
            $stmt->bind_param("iiss", $user['id'], $bookId, $reservedDate, $dueDate);
            
            if ($stmt->execute()) {
                // Update book status
                $stmt = $conn->prepare("UPDATE books SET availability_status = 'reserved' WHERE id = ?");
                $stmt->bind_param("i", $bookId);
                $stmt->execute();
                
                $message = '<div class="alert alert-success">Book reserved successfully! Due date: ' . date('M d, Y', strtotime($dueDate)) . '</div>';
            } else {
                $message = '<div class="alert alert-error">Failed to reserve book. Please try again.</div>';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Search Books - Library Management System</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container">
        <div class="dashboard-header">
            <h1>Search Books</h1>
            <a href="dashboard.php" class="btn btn-secondary">← Back to Dashboard</a>
        </div>
        
        <?php echo $message; ?>
        
        <div class="card">
            <div class="card-header">
                <h2>Search Books</h2>
            </div>
            <div class="card-body">
                <form method="GET" action="search_books.php" class="search-form">
                    <div class="form-group">
                        <input type="text" name="query" placeholder="Search by title, author, or ISBN..." class="search-input" value="<?php echo htmlspecialchars($query); ?>" required>
                        <button type="submit" class="btn btn-primary">Search</button>
                    </div>
                </form>
            </div>
        </div>
        
        <?php if (!empty($query)): ?>
            <div class="card">
                <div class="card-header">
                    <h2>Search Results</h2>
                </div>
                <div class="card-body">
                    <?php if (empty($books)): ?>
                        <p class="text-muted">No books found matching your search.</p>
                    <?php else: ?>
                        <div class="books-grid">
                            <?php foreach ($books as $book): ?>
                                <div class="book-card">
                                    <div class="book-info">
                                        <h3><?php echo htmlspecialchars($book['title']); ?></h3>
                                        <p class="book-author"><?php echo htmlspecialchars($book['author']); ?></p>
                                        <p class="book-isbn"><strong>ISBN:</strong> <?php echo htmlspecialchars($book['isbn']); ?></p>
                                        <p class="book-status">
                                            <span class="badge <?php echo $book['actual_status'] === 'available' ? 'badge-success' : 'badge-warning'; ?>">
                                                <?php echo ucfirst($book['actual_status']); ?>
                                            </span>
                                        </p>
                                    </div>
                                    <?php if ($book['actual_status'] === 'available'): ?>
                                        <form method="POST" action="" style="margin-top: 15px;">
                                            <input type="hidden" name="book_id" value="<?php echo $book['id']; ?>">
                                            <button type="submit" name="reserve_book" class="btn btn-primary btn-block">Reserve Book</button>
                                        </form>
                                    <?php else: ?>
                                        <button type="button" class="btn btn-secondary btn-block" disabled>Not Available</button>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
    
    <?php include 'includes/footer.php'; ?>
</body>
</html>



