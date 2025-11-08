<?php
session_start();

function getDB() {
  return new PDO(
    "mysql:host=localhost;dbname=cutepets_kenya;charset=utf8mb4",
    "root","",
    [
      PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
      PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]
  );
}

try {
  // Basic presence validation
  $required = ['caregiver_id','service_type','start_date','booking_time','duration_minutes'];
  foreach ($required as $k) {
    if (empty($_POST[$k])) {
      $_SESSION['error'] = "Missing required field: $k";
      header("Location: index.php#book-caregiver");
      exit;
    }
  }

  // Map form → table column names
  $user_id            = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null; // nullable in schema
  $service_provider_id= (int)$_POST['caregiver_id'];                 // ← matches your table
  $service_type       = $_POST['service_type'];                      // must be 'caregiving' for this flow
  $booking_date       = $_POST['start_date'];                        // expect Y-m-d from <input type="date">
  $booking_time       = $_POST['booking_time'];                      // 'HH:MM' is fine for TIME
  $duration_minutes   = (int)$_POST['duration_minutes'];
  $service_details    = isset($_POST['service_details']) ? trim($_POST['service_details']) : null;

  // Normalize values just in case
  if ($service_type !== 'caregiving') $service_type = 'caregiving';
  if (strlen($booking_time) === 5) $booking_time .= ':00'; // make HH:MM → HH:MM:00

  $pdo = getDB();

  $sql = "INSERT INTO bookings
            (user_id, service_provider_id, service_type,
             booking_date, booking_time, duration_minutes,
             service_details, status, payment_status, created_at)
          VALUES
            (:user_id, :sp, :stype,
             :bdate, :btime, :dur,
             :details, 'pending', 'unpaid', NOW())";
  $stmt = $pdo->prepare($sql);
  $stmt->execute([
    ':user_id' => $user_id,
    ':sp'      => $service_provider_id,
    ':stype'   => $service_type,
    ':bdate'   => $booking_date,
    ':btime'   => $booking_time,
    ':dur'     => $duration_minutes,
    ':details' => $service_details
  ]);

  $_SESSION['success'] = "Your caregiver request was sent. You’ll be notified once it’s reviewed.";
  header("Location: index.php#book-caregiver");
  exit;

} catch (Throwable $e) {
  error_log("BOOK_CAREGIVER ERR: ".$e->getMessage());
  $_SESSION['error'] = "Could not submit your request. Please try again.";
  header("Location: index.php#book-caregiver");
  exit;
}
