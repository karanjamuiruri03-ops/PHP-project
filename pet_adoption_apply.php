<?php
// Example 1: Adoption Fee Payment
// File: pet_adoption_apply.php

session_start();

// After user submits adoption application
$pet_id = $_POST['pet_id'];
$user_id = $_SESSION['user_id'];
$adoption_fee = 2000; // KES 2,000

// Store payment details in session
$_SESSION['payment_amount'] = $adoption_fee;
$_SESSION['payment_type'] = 'adoption_fee';
$_SESSION['payment_ref_id'] = $pet_id;
$_SESSION['payment_description'] = "Adoption fee for pet #$pet_id";

// Redirect to payment page
header("Location: ../payments/initiate_payment.php");
exit;
?>