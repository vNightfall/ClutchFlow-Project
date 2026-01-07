<?php
// Get courses by driving school endpoint
require_once __DIR__ . '/database.php';

// Initialize database
initializeDatabase();

header('Content-Type: application/json');

$driving_school_id = isset($_GET['driving_school_id']) ? intval($_GET['driving_school_id']) : 0;

$conn = getDBConnection();

if ($driving_school_id > 0) {
    // Get courses for specific driving school
    $stmt = $conn->prepare("SELECT c.id, c.name, c.description, c.price, c.image, c.session_hours, c.instructor_name, c.instructor_image, ds.name as school_name 
                            FROM courses c 
                            INNER JOIN driving_schools ds ON c.driving_school_id = ds.id 
                            WHERE c.driving_school_id = ? AND c.is_active = 1 
                            ORDER BY c.name ASC");
    $stmt->bind_param("i", $driving_school_id);
} else {
    // Get all active courses
    $stmt = $conn->prepare("SELECT c.id, c.name, c.description, c.price, c.image, c.session_hours, c.instructor_name, c.instructor_image, ds.name as school_name 
                            FROM courses c 
                            INNER JOIN driving_schools ds ON c.driving_school_id = ds.id 
                            WHERE c.is_active = 1 
                            ORDER BY c.name ASC");
}

$stmt->execute();
$result = $stmt->get_result();

$courses = [];
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $courses[] = [
            'id' => intval($row['id']),
            'name' => $row['name'],
            'description' => $row['description'],
            'price' => floatval($row['price']),
            'image' => $row['image'],
            'session_hours' => $row['session_hours'],
            'instructor_name' => $row['instructor_name'],
            'instructor_image' => $row['instructor_image'],
            'school_name' => $row['school_name']
        ];
    }
}

$stmt->close();
$conn->close();

echo json_encode([
    'success' => true,
    'courses' => $courses,
    'count' => count($courses)
]);
?>

