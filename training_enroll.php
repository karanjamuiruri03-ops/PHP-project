<?php
// Example 3: Training Session Payment
// File: training_enroll.php

session_start();

// After user enrolls in training
$enrollment_id = 456;
$training_fee = 3000; // KES 3,000

$_SESSION['payment_amount'] = $training_fee;
$_SESSION['payment_type'] = 'training_session';
$_SESSION['payment_ref_id'] = $enrollment_id;
$_SESSION['payment_description'] = "Pet training session enrollment";

header("Location: ../payments/initiate_payment.php");
exit;
?>