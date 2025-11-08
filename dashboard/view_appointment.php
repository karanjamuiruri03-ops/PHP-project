<?php
// dashboard/view_appointment.php — read-only view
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
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$row = null;
try {
    $pdo = db();
    $st = $pdo->prepare("
        SELECT id, user_id, vet_id, pet_id, pet_name, owner_name, owner_email, owner_phone,
               appointment_type, service_type, appointment_date, appointment_time, scheduled_at,
               description, vet_notes, status, created_at, updated_at
          FROM appointments
         WHERE id = :id AND (vet_id = :vid OR vet_id IS NULL)
         LIMIT 1
    ");
    $st->execute([':id'=>$id, ':vid'=>$vet_id]);
    $row = $st->fetch();
} catch (Throwable $e) {}

if (!$row) {
    header("Location: veterinarian_dashboard.php#appointments");
    exit;
}

function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
$dt = $row['scheduled_at'] ?: (trim(($row['appointment_date']??'').' '.($row['appointment_time']??'')));
$dt_label = $dt ? date('M d, Y - H:i', strtotime($dt)) : '—';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>View Appointment #<?= (int)$row['id'] ?></title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
body{font-family:system-ui,-apple-system,Segoe UI,Roboto,Helvetica,Arial;background:#f7f7fb;margin:0;padding:30px}
.card{background:#fff;border-radius:12px;box-shadow:0 2px 10px rgba(0,0,0,.07);max-width:900px;margin:0 auto}
.header{display:flex;justify-content:space-between;align-items:center;padding:18px 20px;border-bottom:1px solid #eee}
.content{padding:20px}
.row{display:grid;grid-template-columns:220px 1fr;gap:10px;margin:10px 0}
.label{color:#666}
.actions{padding:16px;border-top:1px solid #eee;display:flex;gap:8px}
.btn{padding:8px 12px;border:none;border-radius:8px;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;gap:8px;font-weight:600}
.btn-primary{background:#dc3545;color:#fff}
.btn-secondary{background:#e9ecef;color:#333}
.btn-edit{background:#ffc107;color:#333}
.btn-delete{background:#6c757d;color:#fff}
</style>
</head>
<body>
  <div class="card">
    <div class="header">
      <h2>Appointment #<?= (int)$row['id'] ?></h2>
      <a class="btn btn-secondary" href="veterinarian_dashboard.php#appointments"><i class="fas fa-arrow-left"></i> Back</a>
    </div>
    <div class="content">
      <div class="row"><div class="label">Owner</div><div><?= h($row['owner_name']) ?> (<?= h($row['owner_email']) ?>, <?= h($row['owner_phone']) ?>)</div></div>
      <div class="row"><div class="label">Pet</div><div><?= h($row['pet_name'] ?: '—') ?></div></div>
      <div class="row"><div class="label">Type</div><div><?= h($row['appointment_type'] ?: '—') ?></div></div>
      <div class="row"><div class="label">Service</div><div><?= h($row['service_type'] ?: '—') ?></div></div>
      <div class="row"><div class="label">Date & Time</div><div><?= h($dt_label) ?></div></div>
      <div class="row"><div class="label">Status</div><div><?= h(ucfirst($row['status'])) ?></div></div>
      <div class="row"><div class="label">Description</div><div><?= nl2br(h($row['description'] ?: '—')) ?></div></div>
      <div class="row"><div class="label">Vet Notes</div><div><?= nl2br(h($row['vet_notes'] ?: '—')) ?></div></div>
      <div class="row"><div class="label">Created</div><div><?= h($row['created_at']) ?></div></div>
      <div class="row"><div class="label">Updated</div><div><?= h($row['updated_at']) ?></div></div>
    </div>
    <div class="actions">
      <a class="btn btn-primary" href="appointment_action.php?id=<?= (int)$row['id'] ?>&action=complete"><i class="fas fa-check"></i> Mark Completed</a>
      <a class="btn btn-secondary" href="appointment_action.php?id=<?= (int)$row['id'] ?>&action=pending"><i class="fas fa-clock"></i> Mark Pending</a>
      <a class="btn btn-delete" href="appointment_action.php?id=<?= (int)$row['id'] ?>&action=cancel" onclick="return confirm('Cancel this appointment?')"><i class="fas fa-ban"></i> Cancel</a>
      <a class="btn btn-edit" href="edit_appointment.php?id=<?= (int)$row['id'] ?>"><i class="fas fa-pen"></i> Edit</a>
    </div>
  </div>
</body>
</html>
