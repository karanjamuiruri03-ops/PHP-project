<?php
session_start();

// Simulate logged in user (replace with actual user ID from your database)
$_SESSION['user_id'] = 1;

// Set payment details
$_SESSION['payment_amount'] = 0; // KES 10 for testing
$_SESSION['payment_type'] = 'adoption_fee';
$_SESSION['payment_ref_id'] = 1;
$_SESSION['payment_description'] = 'Test Adoption Fee Payment';

// Redirect to payment page
header("Location: payments/initiate_payment.php");
exit;
?>