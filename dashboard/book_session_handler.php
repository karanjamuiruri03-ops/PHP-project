<?php
// dashboard/book_session_handler.php
session_start();

function getDB() {
    $host = "localhost";
    $db   = "cutepets_kenya";
    $user = "root";
    $pass = "";
    try {
        return new PDO("mysql:host={$host};dbname={$db};charset=utf8mb4", $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    } catch (PDOException $e) {
        die("DB Error: " . $e->getMessage());
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../index.php#book-training");
    exit;
}

$trainer_id     = isset($_POST['trainer_id']) ? (int)$_POST['trainer_id'] : 0;
$session_type   = isset($_POST['session_type']) ? trim($_POST['session_type']) : 'individual';
$specialization = isset($_POST['specialization']) ? trim($_POST['specialization']) : '';
$session_date   = isset($_POST['session_date']) ? trim($_POST['session_date']) : '';
$session_time   = isset($_POST['session_time']) ? trim($_POST['session_time']) : '';

if ($trainer_id <= 0 || $specialization === '' || $session_date === '' || $session_time === '') {
    $_SESSION['error'] = "Please fill all required fields.";
    header("Location: ../index.php#book-training");
    exit;
}

try {
    $pdo = getDB();

    // 1) ensure trainer exists
    $chk = $pdo->prepare("SELECT trainer_id, full_name FROM trainers_profile WHERE trainer_id = ?");
    $chk->execute([$trainer_id]);
    $trainer = $chk->fetch();
    if (!$trainer) {
        $_SESSION['error'] = "Selected trainer not found.";
        header("Location: ../index.php#book-training");
        exit;
    }

    // 2) (optional but useful) simple clash check for the same trainer/date/time
    $clash = $pdo->prepare("
        SELECT session_id FROM training_sessions
        WHERE trainer_id = ? AND session_date = ? AND session_time = ? AND status IN ('scheduled','tentative')
        LIMIT 1
    ");
    $clash->execute([$trainer_id, $session_date, $session_time]);
    if ($clash->fetch()) {
        $_SESSION['error'] = "That trainer is already booked for $session_date at $session_time. Please choose another time.";
        header("Location: ../index.php#book-training");
        exit;
    }

    // 3) insert session (we’re not touching training_enrollments yet)
    $stmt = $pdo->prepare("
        INSERT INTO training_sessions
            (trainer_id, session_name, session_type, specialization, session_date, session_time,
             duration_minutes, max_participants, current_participants, cost_per_participant, location, status, description)
        VALUES
            (:trainer_id, :session_name, :session_type, :specialization, :session_date, :session_time,
             :duration_minutes, :max_participants, :current_participants, :cost_per_participant, :location, :status, :description)
    ");

    $session_name = "Customer Training Request";
    $desc = "Booked via website by " . (!empty($_SESSION['full_name']) ? $_SESSION['full_name'] : "guest");

    $stmt->execute([
        ':trainer_id'          => $trainer_id,
        ':session_name'        => $session_name,
        ':session_type'        => $session_type,          // enum in your schema
        ':specialization'      => $specialization,        // e.g., "Obedience Training"
        ':session_date'        => $session_date,          // 'YYYY-MM-DD'
        ':session_time'        => $session_time,          // 'HH:MM' (stored as varchar in your table)
        ':duration_minutes'    => 60,                     // fits your default
        ':max_participants'    => 1,                      // individual session for now
        ':current_participants'=> 0,                      // none yet
        ':cost_per_participant'=> null,                   // unknown at booking time
        ':location'            => null,                   // optional
        ':status'              => 'scheduled',            // enum value in your table
        ':description'         => $desc,
    ]);

    $_SESSION['success'] = "Training session requested successfully! The trainer will see it on their dashboard.";
    header("Location: ../index.php#book-training");
    exit;

} catch (PDOException $e) {
    error_log("Booking error: " . $e->getMessage());
    $_SESSION['error'] = "Could not create the session. Please try again.";
    header("Location: ../index.php#book-training");
    exit;
}
