<?php
// process_caregiver_booking.php — Inserts into bookings AND opens an active caregiver_pets record
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

/* DB */
function db(){
    return new PDO(
        "mysql:host=localhost;dbname=cutepets_kenya;charset=utf8mb4",
        "root","",
        [ PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC ]
    );
}
$pdo = db();

function fail($msg){
    $_SESSION['error_message'] = $msg;
    header("Location: book_caregiver.php");
    exit;
}

if($_SERVER['REQUEST_METHOD']!=='POST'){ fail('Invalid request.'); }

$user_id = $_SESSION['user_id'] ?? null; // may be null (guest walk-in)

$caregiver_id     = (int)($_POST['caregiver_id'] ?? 0);
$service_type     = trim($_POST['service_type'] ?? '');
$pet_id           = (int)($_POST['pet_id'] ?? 0);
$booking_date     = trim($_POST['booking_date'] ?? '');
$booking_time     = trim($_POST['booking_time'] ?? '');
$duration_minutes = (int)($_POST['duration_minutes'] ?? 0);
$notes            = trim($_POST['notes'] ?? '');

if(!$caregiver_id || !$service_type || !$booking_date || !$booking_time || !$duration_minutes){
    fail('Please fill all required fields.');
}
if(!preg_match('/^\d{4}-\d{2}-\d{2}$/',$booking_date)){ fail('Invalid date format.'); }
if(!preg_match('/^\d{2}:\d{2}$/',$booking_time)){ fail('Invalid time format.'); }
if(!in_array($service_type, ['caregiving','training','veterinary'], true)){ fail('Invalid service type.'); }

// confirm caregiver exists
$cg = $pdo->prepare("SELECT id FROM caregivers_profile WHERE id=? LIMIT 1");
$cg->execute([$caregiver_id]);
if(!$cg->fetch()){ fail('Selected caregiver not found.'); }

// create booking
try{
    $ins = $pdo->prepare("
        INSERT INTO bookings
            (user_id, service_provider_id, service_type, pet_id, booking_date, booking_time,
             duration_minutes, status, service_details, payment_status, notes, created_at)
        VALUES
            (?, ?, ?, ?, ?, ?, ?, 'pending', 'pending', 'unpaid', ?, NOW())
    ");
    $ins->execute([
        $user_id ?: null,
        $caregiver_id,
        $service_type,
        $pet_id ?: null,
        $booking_date,
        $booking_time,
        $duration_minutes,
        $notes ?: null
    ]);
    $booking_id = (int)$pdo->lastInsertId();
} catch(Throwable $e){
    fail('Could not save booking: '.$e->getMessage());
}

// open active caregiver_pets record so it appears in dashboard -> Pets in Care
try{
    $pdo->prepare("
        INSERT INTO caregiver_pets
            (caregiver_id, pet_id, start_date, status, notes, created_at)
        VALUES
            (?, ?, ?, 'active', ?, NOW())
    ")->execute([
        $caregiver_id,
        $pet_id ?: null,
        $booking_date,
        $notes ?: null
    ]);
}catch(Throwable $e){
    // if caregiver_pets is missing, at least keep the booking
    // but still surface success so UX continues
}

$_SESSION['success_message'] = 'Booking created successfully.';
header("Location: dashboard/caregiver_dashboard.php#pets-in-care");
exit;
