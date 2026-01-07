<?php
// Get user enrollment applications
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/auth.php';

// Initialize database
initializeDatabase();

header('Content-Type: application/json');

// Check if user is logged in
if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Please login to view applications', 'applications' => []]);
    exit();
}

$user_id = $_SESSION['user_id'];
$conn = getDBConnection();

// Get user enrollment applications
$stmt = $conn->prepare("SELECT id, course_id, course_name, course_price, application_date, status, admin_notes FROM enrollment_applications WHERE user_id = ? ORDER BY application_date DESC");
$stmt->bind_param("i", $user_id);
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

