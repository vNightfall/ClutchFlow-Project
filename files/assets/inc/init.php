<?php
/**
 * Initialization file - Include this at the top of any PHP file that needs authentication
 * This ensures database is initialized and session is started
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include required files
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/auth.php';

// Initialize database on first run
initializeDatabase();
?>

