<?php
// Admin approval handler for enrollment applications
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/auth.php';

// Initialize database
initializeDatabase();

header('Content-Type: application/json');

// Check if user is logged in (and is admin - you can add admin check here)
if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Please login']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

$application_id = isset($_POST['application_id']) ? intval($_POST['application_id']) : 0;
$action = isset($_POST['action']) ? trim($_POST['action']) : ''; // 'approve' or 'reject'
$admin_notes = isset($_POST['admin_notes']) ? trim($_POST['admin_notes']) : '';

if (empty($application_id) || empty($action)) {
    echo json_encode(['success' => false, 'message' => 'Application ID and action are required']);
    exit();
}

if (!in_array($action, ['approve', 'reject'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid action']);
    exit();
}

$conn = getDBConnection();

// Get application details
$stmt = $conn->prepare("SELECT * FROM enrollment_applications WHERE id = ?");
$stmt->bind_param("i", $application_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $stmt->close();
    $conn->close();
    echo json_encode(['success' => false, 'message' => 'Application not found']);
    exit();
}

$application = $result->fetch_assoc();
$stmt->close();

// Update application status
$new_status = $action === 'approve' ? 'approved' : 'rejected';
$admin_id = $_SESSION['user_id'];

$stmt = $conn->prepare("UPDATE enrollment_applications SET status = ?, admin_notes = ?, reviewed_by = ?, reviewed_at = CURRENT_TIMESTAMP WHERE id = ?");
$stmt->bind_param("ssii", $new_status, $admin_notes, $admin_id, $application_id);

if ($stmt->execute()) {
    // If approved, automatically enroll the user
    if ($action === 'approve') {
        // Check if already enrolled
        $checkStmt = $conn->prepare("SELECT id FROM enrollments WHERE user_id = ? AND course_name = ?");
        $checkStmt->bind_param("is", $application['user_id'], $application['course_name']);
        $checkStmt->execute();
        $checkResult = $checkStmt->get_result();
        
        if ($checkResult->num_rows === 0) {
            // Create enrollments table if it doesn't exist
            $sql = "CREATE TABLE IF NOT EXISTS enrollments (
                id INT(11) AUTO_INCREMENT PRIMARY KEY,
                user_id INT(11) NOT NULL,
                course_id INT(11) DEFAULT 0,
                course_name VARCHAR(255) NOT NULL,
                course_price DECIMAL(10,2) DEFAULT 0.00,
                enrollment_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                status ENUM('pending', 'enrolled', 'completed', 'cancelled') DEFAULT 'enrolled',
                INDEX idx_user_course (user_id, course_id, course_name)
            )";
            $conn->query($sql);
            
            // Insert enrollment
            $enrollStmt = $conn->prepare("INSERT INTO enrollments (user_id, course_id, course_name, course_price, status) VALUES (?, ?, ?, ?, 'enrolled')");
            $enrollStmt->bind_param("iisd", $application['user_id'], $application['course_id'], $application['course_name'], $application['course_price']);
            $enrollStmt->execute();
            $enrollStmt->close();
            
            // Update application status to 'enrolled'
            $updateStmt = $conn->prepare("UPDATE enrollment_applications SET status = 'enrolled' WHERE id = ?");
            $updateStmt->bind_param("i", $application_id);
            $updateStmt->execute();
            $updateStmt->close();
        }
        $checkStmt->close();
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Application ' . $action . 'd successfully' . ($action === 'approve' ? ' and user enrolled' : ''),
        'status' => $new_status
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to update application']);
}

$stmt->close();
$conn->close();
?>

