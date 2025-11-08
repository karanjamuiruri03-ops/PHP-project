<?php
/**
 * =====================================================
 * check_payment_status.php - Check payment status
 * =====================================================
 * 
 * This file checks the status of a payment transaction
 * Called by JavaScript to poll for payment completion
 */
?>
<?php
session_start();
header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        'success' => false,
        'status' => 'error',
        'message' => 'Not authenticated'
    ]);
    exit;
}

// Get transaction ID
$transaction_id = $_GET['transaction_id'] ?? null;

if (!$transaction_id) {
    echo json_encode([
        'success' => false,
        'status' => 'error',
        'message' => 'Transaction ID required'
    ]);
    exit;
}

try {
    require_once(__DIR__ . '/../includes/mpesa/MpesaAPI.php');
    
    $mpesa = new MpesaAPI();
    $transaction = $mpesa->getTransactionById($transaction_id);
    
    if (!$transaction) {
        echo json_encode([
            'success' => false,
            'status' => 'error',
            'message' => 'Transaction not found'
        ]);
        exit;
    }
    
    // Check if transaction belongs to logged-in user
    if ($transaction['user_id'] != $_SESSION['user_id']) {
        echo json_encode([
            'success' => false,
            'status' => 'error',
            'message' => 'Unauthorized'
        ]);
        exit;
    }
    
    // Determine redirect URL based on transaction type
    $redirect_urls = [
        'adoption_fee' => 'adoption_success.php',
        'vet_appointment' => 'vet_booking_success.php',
        'training_session' => 'training_success.php',
        'donation' => 'donation_thank_you.php'
    ];
    
    $redirect_url = $redirect_urls[$transaction['transaction_type']] ?? 'payment_success.php';
    
    echo json_encode([
        'success' => true,
        'status' => $transaction['status'],
        'message' => $transaction['status_description'],
        'mpesa_receipt' => $transaction['mpesa_receipt_number'],
        'amount' => $transaction['amount'],
        'redirect_url' => $redirect_url
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'status' => 'error',
        'message' => $e->getMessage()
    ]);
}
?>