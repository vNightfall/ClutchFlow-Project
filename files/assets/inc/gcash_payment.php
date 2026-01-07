<?php
// GCash payment API for ClutchFlow
// NOTE: This is a stub implementation. It does NOT talk to real GCash servers.
// It simply records a payment intent in the database and returns a reference ID.

require_once __DIR__ . '/database.php';

// Ensure database and tables exist
initializeDatabase();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

// Support form-encoded (registration field) or raw JSON
$rawBody = file_get_contents('php://input');
if (!empty($_POST['registration'])) {
    $payload = json_decode($_POST['registration'], true);
} else {
    $payload = json_decode($rawBody, true);
}

if (!is_array($payload)) {
    echo json_encode(['success' => false, 'message' => 'Invalid JSON payload']);
    exit();
}

$registration = $payload;
$cart  = isset($registration['cart'])   && is_array($registration['cart'])   ? $registration['cart']   : [];
$school = isset($registration['school']) && is_array($registration['school']) ? $registration['school'] : [];

// Compute total amount from cart (currently courses are Free)
$totalAmount = 0.00;
foreach ($cart as $item) {
    $price = isset($item['price']) ? floatval($item['price']) : 0.00;
    $totalAmount += $price;
}

$amount = $totalAmount; // In PHP

$customerName  = trim(($registration['first_name'] ?? '') . ' ' . ($registration['last_name'] ?? ''));
$customerEmail = $registration['email'] ?? '';

// Generate a simple reference code
$reference = 'CF-GC-' . strtoupper(bin2hex(random_bytes(4)));

try {
    $conn = getDBConnection();

    // Create payments table if it doesn't exist
    $sql = "CREATE TABLE IF NOT EXISTS payments (
        id INT(11) AUTO_INCREMENT PRIMARY KEY,
        reference VARCHAR(50) NOT NULL UNIQUE,
        method ENUM('gcash') NOT NULL DEFAULT 'gcash',
        amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
        currency VARCHAR(10) NOT NULL DEFAULT 'PHP',
        status ENUM('pending','paid','failed') NOT NULL DEFAULT 'pending',
        customer_name VARCHAR(150),
        customer_email VARCHAR(150),
        school_name VARCHAR(255),
        raw_payload LONGTEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    $conn->query($sql);

    $schoolName = $school['name'] ?? '';
    $rawJson = json_encode($registration);

    $stmt = $conn->prepare("INSERT INTO payments (reference, method, amount, currency, status, customer_name, customer_email, school_name, raw_payload) VALUES (?, 'gcash', ?, 'PHP', 'pending', ?, ?, ?, ?)");
    $stmt->bind_param('sdssss', $reference, $amount, $customerName, $customerEmail, $schoolName, $rawJson);
    $stmt->execute();

    $stmt->close();
    $conn->close();

    echo json_encode([
        'success'       => true,
        'message'       => 'GCash payment initialized successfully.',
        'reference'     => $reference,
        'amount'        => $amount,
        'merchant_name' => 'ClutchFlow Driving School'
    ]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Failed to save payment: ' . $e->getMessage()]);
}

?>

{
  "cells": [],
  "metadata": {
    "language_info": {
      "name": "python"
    }
  },
  "nbformat": 4,
  "nbformat_minor": 2
}