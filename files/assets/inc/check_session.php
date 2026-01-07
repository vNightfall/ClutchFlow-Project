<?php
// Ensure we're in the correct directory context
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/auth.php';

// Initialize database if needed
initializeDatabase();

header('Content-Type: application/json');

// Check if user is logged in via session
if (isLoggedIn()) {
    $user = getCurrentUser();
    echo json_encode([
        'logged_in' => true,
        'user' => $user
    ]);
    exit();
}

// Check remember me cookie
if (isset($_COOKIE['clutchflow_remember'])) {
    $cookie_value = base64_decode($_COOKIE['clutchflow_remember']);
    $parts = explode(':', $cookie_value);
    
    if (count($parts) === 2) {
        $user_id = $parts[0];
        $username = $parts[1];
        
        $conn = getDBConnection();
        $stmt = $conn->prepare("SELECT id, username, email, full_name FROM users WHERE id = ? AND username = ?");
        $stmt->bind_param("is", $user_id, $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['email'] = $user['email'];
            
            echo json_encode([
                'logged_in' => true,
                'user' => $user
            ]);
            $stmt->close();
            $conn->close();
            exit();
        }
        
        $stmt->close();
        $conn->close();
    }
}

echo json_encode([
    'logged_in' => false,
    'user' => null
]);
?>

