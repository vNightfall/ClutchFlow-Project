<?php
// Ensure we're in the correct directory context
require_once __DIR__ . '/auth.php';

session_start();

// Destroy session
session_unset();
session_destroy();

// Clear remember me cookie
if (isset($_COOKIE['clutchflow_remember'])) {
    setcookie('clutchflow_remember', '', time() - 3600, '/');
}

header('Content-Type: application/json');
echo json_encode(['success' => true, 'message' => 'Logged out successfully']);
?>

