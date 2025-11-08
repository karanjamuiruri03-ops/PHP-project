<?php
/**
 * process_payment.php - Process M-Pesa payment request
 * 
 * This file initiates the STK push to the customer's phone
 */

session_start();
header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Please log in to make a payment'
    ]);
    exit;
}

// Validate POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid request method'
    ]);
    exit;
}

// Get form data
$phone = $_POST['phone'] ?? '';
$amount = $_POST['amount'] ?? 0;
$type = $_POST['type'] ?? 'other';
$ref_id = $_POST['ref_id'] ?? null;
$description = $_POST['description'] ?? 'Payment';
$user_id = $_SESSION['user_id'];

// Validate inputs
if (empty($phone)) {
    echo json_encode([
        'success' => false,
        'message' => 'Phone number is required'
    ]);
    exit;
}

if ($amount <= 0) {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid amount'
    ]);
    exit;
}

try {
    // Include M-Pesa API
    require_once(__DIR__ . '/../includes/mpesa/MpesaAPI.php');
    
    $mpesa = new MpesaAPI();
    
    // Initiate STK Push
    $result = $mpesa->stkPush(
        $phone,
        $amount,
        $description,
        $type,
        $ref_id,
        $user_id
    );
    
    echo json_encode($result);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Payment initiation failed: ' . $e->getMessage()
    ]);
}
?>