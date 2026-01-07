<?php
// Get user enrollments
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/auth.php';

// Initialize database
initializeDatabase();

header('Content-Type: application/json');

// Check if user is logged in
if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Please login to view enrollments', 'enrollments' => []]);
    exit();
}

$user_id = $_SESSION['user_id'];
$conn = getDBConnection();

// Get user enrollments
$stmt = $conn->prepare("SELECT id, course_id, course_name, course_price, enrollment_date, status FROM enrollments WHERE user_id = ? ORDER BY enrollment_date DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$enrollments = [];
while ($row = $result->fetch_assoc()) {
    $enrollments[] = $row;
}

$stmt->close();
$conn->close();

echo json_encode([
    'success' => true,
    'enrollments' => $enrollments,
    'count' => count($enrollments)
]);
?>

