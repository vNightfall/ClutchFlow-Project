<?php
// Get all enrollment applications (for admin)
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/auth.php';

// Initialize database
initializeDatabase();

header('Content-Type: application/json');

// Check if user is logged in (add admin check here if needed)
if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Please login', 'applications' => []]);
    exit();
}

$conn = getDBConnection();
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';

// Build query
if (!empty($status_filter) && in_array($status_filter, ['pending', 'approved', 'rejected', 'enrolled'])) {
    $stmt = $conn->prepare("SELECT ea.*, u.username, u.email FROM enrollment_applications ea LEFT JOIN users u ON ea.user_id = u.id WHERE ea.status = ? ORDER BY ea.application_date DESC");
    $stmt->bind_param("s", $status_filter);
} else {
    $stmt = $conn->prepare("SELECT ea.*, u.username, u.email FROM enrollment_applications ea LEFT JOIN users u ON ea.user_id = u.id ORDER BY ea.application_date DESC");
}

$stmt->execute();
$result = $stmt->get_result();

$applications = [];
while ($row = $result->fetch_assoc()) {
    $applications[] = $row;
}

$stmt->close();
$conn->close();

echo json_encode([
    'success' => true,
    'applications' => $applications,
    'count' => count($applications)
]);
?>

