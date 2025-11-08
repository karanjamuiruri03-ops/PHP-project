<?php
// dashboard/appointment_action.php — update appointment status (scheduled/completed/cancelled)
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

function db() {
    return new PDO(
        "mysql:host=localhost;dbname=cutepets_kenya;charset=utf8mb4",
        "root",
        "",
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
}

if (!isset($_SESSION['vet_id'])) { $_SESSION['vet_id'] = 1; }
$vet_id = (int)$_SESSION['vet_id'];

$id     = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$action = strtolower(trim($_GET['action'] ?? ''));

// Map UI actions to the enum values that exist in your DB schema
$to_enum = [
  'complete' => 'completed',
  'pending'  => 'scheduled',   // <-- “Mark Pending” maps to allowed enum value
  'scheduled'=> 'scheduled',
  'cancel'   => 'cancelled',
  'cancelled'=> 'cancelled',
];

if ($id > 0 && isset($to_enum[$action])) {
    try {
        $pdo = db();

        // Only allow update if the appointment belongs to this vet OR is a walk-in (vet_id is NULL)
        $sql = "UPDATE appointments
                   SET status = :st,
                       updated_at = NOW(),
                       vet_id = COALESCE(vet_id, :vid)
                 WHERE id = :id AND (vet_id = :vid OR vet_id IS NULL)";
        $st  = $pdo->prepare($sql);
        $st->execute([
            ':st'  => $to_enum[$action],
            ':vid' => $vet_id,
            ':id'  => $id,
        ]);
    } catch (Throwable $e) {
        // If anything fails, fall through to redirect.
    }
}

header("Location: veterinarian_dashboard.php#appointments");
exit;
