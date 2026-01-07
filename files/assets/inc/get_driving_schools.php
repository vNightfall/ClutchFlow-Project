<?php
// Get driving schools endpoint
require_once __DIR__ . '/database.php';

// Initialize database
initializeDatabase();

header('Content-Type: application/json');

$conn = getDBConnection();

// Get all active driving schools
$sql = "SELECT id, name, address, phone, email FROM driving_schools WHERE is_active = 1 ORDER BY name ASC";
$result = $conn->query($sql);

$schools = [];
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $schools[] = [
            'id' => intval($row['id']),
            'name' => $row['name'],
            'address' => $row['address'],
            'phone' => $row['phone'],
            'email' => $row['email']
        ];
    }
}

$conn->close();

echo json_encode([
    'success' => true,
    'schools' => $schools
]);
?>

