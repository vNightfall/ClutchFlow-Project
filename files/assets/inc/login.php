<?php
// Ensure we're in the correct directory context
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/auth.php';

// Initialize database if needed
initializeDatabase();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

$username_email = isset($_POST['username_email']) ? trim($_POST['username_email']) : '';
$password = isset($_POST['password']) ? $_POST['password'] : '';
$remember_me = isset($_POST['remember_me']) ? true : false;

// Validation
if (empty($username_email)) {
    echo json_encode(['success' => false, 'message' => 'Username or email is required']);
    exit();
}

if (empty($password)) {
    echo json_encode(['success' => false, 'message' => 'Password is required']);
    exit();
}

$conn = getDBConnection();

// Check if user exists (by username or email)
$stmt = $conn->prepare("SELECT id, username, email, password, full_name FROM users WHERE username = ? OR email = ?");
$stmt->bind_param("ss", $username_email, $username_email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $stmt->close();
    $conn->close();
    echo json_encode(['success' => false, 'message' => 'Invalid username/email or password']);
    exit();
}

$user = $result->fetch_assoc();
$stmt->close();

// Verify password
if (!password_verify($password, $user['password'])) {
    $conn->close();
    echo json_encode(['success' => false, 'message' => 'Invalid username/email or password']);
    exit();
}

// Set session
$_SESSION['user_id'] = $user['id'];
$_SESSION['username'] = $user['username'];
$_SESSION['email'] = $user['email'];

// Set remember me cookie if checked
if ($remember_me) {
    $cookie_value = base64_encode($user['id'] . ':' . $user['username']);
    setcookie('clutchflow_remember', $cookie_value, time() + (86400 * 30), '/'); // 30 days
}

echo json_encode([
    'success' => true,
    'message' => 'Login successful!',
    'user' => [
        'id' => $user['id'],
        'username' => $user['username'],
        'email' => $user['email'],
        'full_name' => $user['full_name']
    ]
]);

$conn->close();
?>

