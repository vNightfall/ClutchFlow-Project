<?php
// Course enrollment handler
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/auth.php';

// Initialize database
initializeDatabase();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

// Check if user is logged in
if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Please login to enroll in courses']);
    exit();
}

$user_id = $_SESSION['user_id'];
$course_id = isset($_POST['course_id']) ? intval($_POST['course_id']) : 0;
$course_name = isset($_POST['course_name']) ? trim($_POST['course_name']) : '';
$course_price = isset($_POST['course_price']) ? floatval($_POST['course_price']) : 0;

// Validation
if (empty($course_id) && empty($course_name)) {
    echo json_encode(['success' => false, 'message' => 'Course information is required']);
    exit();
}

$conn = getDBConnection();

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

// Check if user is already enrolled (by course_id or course_name)
if ($course_id > 0) {
    $stmt = $conn->prepare("SELECT id FROM enrollments WHERE user_id = ? AND course_id = ?");
    $stmt->bind_param("ii", $user_id, $course_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $stmt->close();
        $conn->close();
        echo json_encode(['success' => false, 'message' => 'You are already enrolled in this course']);
        exit();
    }
    $stmt->close();
} else if (!empty($course_name)) {
    // Check by course name if course_id is not provided
    $stmt = $conn->prepare("SELECT id FROM enrollments WHERE user_id = ? AND course_name = ?");
    $stmt->bind_param("is", $user_id, $course_name);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $stmt->close();
        $conn->close();
        echo json_encode(['success' => false, 'message' => 'You are already enrolled in this course']);
        exit();
    }
    $stmt->close();
}

// Insert enrollment
$stmt = $conn->prepare("INSERT INTO enrollments (user_id, course_id, course_name, course_price, status) VALUES (?, ?, ?, ?, 'enrolled')");
$stmt->bind_param("iisd", $user_id, $course_id, $course_name, $course_price);

if ($stmt->execute()) {
    $enrollment_id = $conn->insert_id;
    echo json_encode([
        'success' => true,
        'message' => 'Successfully enrolled in course!',
        'enrollment_id' => $enrollment_id
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Enrollment failed. Please try again.']);
}

$stmt->close();
$conn->close();
?>

