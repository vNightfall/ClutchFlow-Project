<?php
// Submit enrollment application handler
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
    echo json_encode(['success' => false, 'message' => 'Please login to submit enrollment application']);
    exit();
}

$user_id = $_SESSION['user_id'];
$course_id = isset($_POST['course_id']) ? intval($_POST['course_id']) : 0;
$course_name = isset($_POST['course_name']) ? trim($_POST['course_name']) : '';
$course_price = isset($_POST['course_price']) ? floatval($_POST['course_price']) : 0;

// Enrollment form fields
$full_name = isset($_POST['full_name']) ? trim($_POST['full_name']) : '';
$date_of_birth = isset($_POST['date_of_birth']) ? trim($_POST['date_of_birth']) : '';
$phone = isset($_POST['phone']) ? trim($_POST['phone']) : '';
$address = isset($_POST['address']) ? trim($_POST['address']) : '';
$city = isset($_POST['city']) ? trim($_POST['city']) : '';
$state = isset($_POST['state']) ? trim($_POST['state']) : '';
$zip_code = isset($_POST['zip_code']) ? trim($_POST['zip_code']) : '';
$license_number = isset($_POST['license_number']) ? trim($_POST['license_number']) : '';
$emergency_contact = isset($_POST['emergency_contact']) ? trim($_POST['emergency_contact']) : '';
$emergency_phone = isset($_POST['emergency_phone']) ? trim($_POST['emergency_phone']) : '';
$previous_experience = isset($_POST['previous_experience']) ? trim($_POST['previous_experience']) : '';
$medical_conditions = isset($_POST['medical_conditions']) ? trim($_POST['medical_conditions']) : '';
$additional_notes = isset($_POST['additional_notes']) ? trim($_POST['additional_notes']) : '';
$driving_school_id = isset($_POST['driving_school_id']) ? intval($_POST['driving_school_id']) : 0;

// Validation
$errors = [];

if (empty($course_name)) {
    $errors[] = 'Course information is required';
}

if (empty($full_name)) {
    $errors[] = 'Full name is required';
}

if (empty($date_of_birth)) {
    $errors[] = 'Date of birth is required';
}

if (empty($phone)) {
    $errors[] = 'Phone number is required';
}

if (empty($address)) {
    $errors[] = 'Address is required';
}

if (empty($city)) {
    $errors[] = 'City is required';
}

if (empty($emergency_contact)) {
    $errors[] = 'Emergency contact name is required';
}

if (empty($emergency_phone)) {
    $errors[] = 'Emergency contact phone is required';
}

if (!empty($errors)) {
    echo json_encode(['success' => false, 'message' => implode(', ', $errors)]);
    exit();
}

$conn = getDBConnection();

// Create enrollment_applications table if it doesn't exist
$sql = "CREATE TABLE IF NOT EXISTS enrollment_applications (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    user_id INT(11) NOT NULL,
    course_id INT(11) DEFAULT 0,
    course_name VARCHAR(255) NOT NULL,
    course_price DECIMAL(10,2) DEFAULT 0.00,
    full_name VARCHAR(100) NOT NULL,
    date_of_birth DATE,
    phone VARCHAR(20) NOT NULL,
    address TEXT NOT NULL,
    city VARCHAR(100) NOT NULL,
    state VARCHAR(100),
    zip_code VARCHAR(20),
    license_number VARCHAR(50),
    emergency_contact VARCHAR(100) NOT NULL,
    emergency_phone VARCHAR(20) NOT NULL,
    previous_experience TEXT,
    medical_conditions TEXT,
    additional_notes TEXT,
    driving_school_id INT(11) DEFAULT NULL,
    application_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('pending', 'approved', 'rejected', 'enrolled') DEFAULT 'pending',
    admin_notes TEXT,
    reviewed_by INT(11),
    reviewed_at TIMESTAMP NULL,
    INDEX idx_user_status (user_id, status),
    INDEX idx_status (status),
    INDEX idx_driving_school (driving_school_id),
    FOREIGN KEY (driving_school_id) REFERENCES driving_schools(id) ON DELETE SET NULL
)";

$conn->query($sql);

// Add driving_school_id column if it doesn't exist (for existing tables)
$result = $conn->query("SHOW COLUMNS FROM enrollment_applications LIKE 'driving_school_id'");
if ($result->num_rows == 0) {
    $conn->query("ALTER TABLE enrollment_applications ADD COLUMN driving_school_id INT(11) DEFAULT NULL AFTER additional_notes");
    $conn->query("ALTER TABLE enrollment_applications ADD INDEX idx_driving_school (driving_school_id)");
    // Note: Foreign key constraint may fail if table already has data, so we'll add it conditionally
    // Check if foreign key already exists
    $fk_check = $conn->query("SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE 
                              WHERE TABLE_SCHEMA = DATABASE() 
                              AND TABLE_NAME = 'enrollment_applications' 
                              AND CONSTRAINT_NAME = 'fk_driving_school'");
    if ($fk_check->num_rows == 0) {
        try {
            $conn->query("ALTER TABLE enrollment_applications ADD CONSTRAINT fk_driving_school FOREIGN KEY (driving_school_id) REFERENCES driving_schools(id) ON DELETE SET NULL");
        } catch (Exception $e) {
            // Foreign key might fail if table has incompatible data - that's okay
        }
    }
}

// Check if user already has a pending application for this course
$stmt = $conn->prepare("SELECT id FROM enrollment_applications WHERE user_id = ? AND course_name = ? AND status = 'pending'");
$stmt->bind_param("is", $user_id, $course_name);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $stmt->close();
    $conn->close();
    echo json_encode(['success' => false, 'message' => 'You already have a pending application for this course']);
    exit();
}
$stmt->close();

// Insert enrollment application
$stmt = $conn->prepare("INSERT INTO enrollment_applications (
    user_id, course_id, course_name, course_price,
    full_name, date_of_birth, phone, address, city, state, zip_code,
    license_number, emergency_contact, emergency_phone,
    previous_experience, medical_conditions, additional_notes,
    driving_school_id, status
) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')");

$stmt->bind_param("iisdsssssssssssssi", 
    $user_id, $course_id, $course_name, $course_price,
    $full_name, $date_of_birth, $phone, $address, $city, $state, $zip_code,
    $license_number, $emergency_contact, $emergency_phone,
    $previous_experience, $medical_conditions, $additional_notes,
    $driving_school_id
);

if ($stmt->execute()) {
    $application_id = $conn->insert_id;
    echo json_encode([
        'success' => true,
        'message' => 'Enrollment application submitted successfully! Please wait for admin approval.',
        'application_id' => $application_id
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to submit application. Please try again.']);
}

$stmt->close();
$conn->close();
?>

