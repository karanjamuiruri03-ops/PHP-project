<?php
// Example 2: Vet Appointment Payment
// File: vet_book_appointment.php

session_start();

// After user books appointment
$appointment_id = 123; // From database insert
$consultation_fee = 1500; // KES 1,500

$_SESSION['payment_amount'] = $consultation_fee;
$_SESSION['payment_type'] = 'vet_appointment';
$_SESSION['payment_ref_id'] = $appointment_id;
$_SESSION['payment_description'] = "Veterinary consultation fee";

header("Location: ../payments/initiate_payment.php");
exit;
?>