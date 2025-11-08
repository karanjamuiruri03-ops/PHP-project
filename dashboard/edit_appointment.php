<?php
// dashboard/edit_appointment.php — edit form + update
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
$pdo = db();

// Load row (must belong to this vet or be a walk-in)
$st = $pdo->prepare("SELECT * FROM appointments WHERE id = :id AND (vet_id = :vid OR vet_id IS NULL) LIMIT 1");
$st->execute([':id'=>$id, ':vid'=>$vet_id]);
$row = $st->fetch();
if (!$row) { header("Location: veterinarian_dashboard.php#appointments"); exit; }

$errors = [];
$ok = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $owner_name  = trim($_POST['owner_name'] ?? '');
    $owner_email = trim($_POST['owner_email'] ?? '');
    $owner_phone = trim($_POST['owner_phone'] ?? '');
    $pet_name    = trim($_POST['pet_name'] ?? '');
    $appt_type   = trim($_POST['appointment_type'] ?? '');
    $service     = trim($_POST['service_type'] ?? '');
    $date        = trim($_POST['appointment_date'] ?? '');
    $time        = trim($_POST['appointment_time'] ?? '');
    $desc        = trim($_POST['description'] ?? '');
    $vet_notes   = trim($_POST['vet_notes'] ?? '');
    $status      = trim($_POST['status'] ?? '');

    // Constrain status to schema enum
    $allowed_status = ['scheduled','completed','cancelled'];
    if (!in_array($status, $allowed_status, true)) $status = $row['status'];

    if ($owner_name === '' || $owner_email === '' || $owner_phone === '' || $pet_name === '' || $date === '' || $time === '') {
        $errors[] = "Please fill all required fields.";
    } elseif (!filter_var($owner_email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email address.";
    } else {
        try {
            $scheduled_at = $date . ' ' . $time . ':00';
            $sql = "UPDATE appointments
                       SET owner_name=:owner_name,
                           owner_email=:owner_email,
                           owner_phone=:owner_phone,
                           pet_name=:pet_name,
                           appointment_type=:appt_type,
                           service_type=:service_type,
                           appointment_date=:adate,
                           appointment_time=:atime,
                           scheduled_at=:scheduled_at,
                           description=:descr,
                           vet_notes=:vnotes,
                           status=:status,
                           vet_id = COALESCE(vet_id, :vid),
                           updated_at = NOW()
                     WHERE id=:id AND (vet_id = :vid OR vet_id IS NULL)";
            $st = $pdo->prepare($sql);
            $st->execute([
                ':owner_name'  => $owner_name,
                ':owner_email' => $owner_email,
                ':owner_phone' => $owner_phone,
                ':pet_name'    => $pet_name,
                ':appt_type'   => $appt_type,
                ':service_type'=> $service,
                ':adate'       => $date,
                ':atime'       => $time,
                ':scheduled_at'=> $scheduled_at,
                ':descr'       => $desc,
                ':vnotes'      => $vet_notes,
                ':status'      => $status,
                ':vid'         => $vet_id,
                ':id'          => $id,
            ]);
            header("Location: veterinarian_dashboard.php#appointments");
            exit;
        } catch (Throwable $e) {
            $errors[] = "Update failed.";
        }
    }
}

// helpers
function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Edit Appointment #<?= (int)$row['id'] ?></title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
body{font-family:system-ui,-apple-system,Segoe UI,Roboto,Helvetica,Arial;background:#f7f7fb;margin:0;padding:30px}
.card{background:#fff;border-radius:12px;box-shadow:0 2px 10px rgba(0,0,0,.07);max-width:900px;margin:0 auto}
.header{display:flex;justify-content:space-between;align-items:center;padding:18px 20px;border-bottom:1px solid #eee}
.form{padding:20px;display:grid;grid-template-columns:1fr 1fr;gap:12px}
.form .full{grid-column:1 / -1}
label{font-weight:600;color:#333;margin-bottom:6px;display:block}
input,select,textarea{width:100%;padding:10px;border:1px solid #ddd;border-radius:8px}
.actions{padding:16px;border-top:1px solid #eee;display:flex;gap:8px;justify-content:flex-end}
.btn{padding:10px 14px;border:none;border-radius:8px;cursor:pointer;text-decoration:none;font-weight:700}
.btn-primary{background:#dc3545;color:#fff}
.btn-secondary{background:#e9ecef;color:#333}
.error{background:#fdecea;color:#a4282a;padding:10px 12px;border-radius:8px;margin:12px 20px 0}
</style>
</head>
<body>
  <div class="card">
    <div class="header">
      <h2>Edit Appointment #<?= (int)$row['id'] ?></h2>
      <a class="btn btn-secondary" href="veterinarian_dashboard.php#appointments"><i class="fas fa-arrow-left"></i> Back</a>
    </div>

    <?php if ($errors): ?>
      <div class="error"><?= h(implode(' ', $errors)) ?></div>
    <?php endif; ?>

    <form method="post" class="form">
      <div>
        <label>Owner Name*</label>
        <input name="owner_name" value="<?= h($row['owner_name']) ?>" required>
      </div>
      <div>
        <label>Owner Email*</label>
        <input type="email" name="owner_email" value="<?= h($row['owner_email']) ?>" required>
      </div>
      <div>
        <label>Owner Phone*</label>
        <input name="owner_phone" value="<?= h($row['owner_phone']) ?>" required>
      </div>
      <div>
        <label>Pet Name*</label>
        <input name="pet_name" value="<?= h($row['pet_name']) ?>" required>
      </div>
      <div>
        <label>Appointment Type</label>
        <input name="appointment_type" value="<?= h($row['appointment_type']) ?>">
      </div>
      <div>
        <label>Service Type</label>
        <input name="service_type" value="<?= h($row['service_type']) ?>">
      </div>
      <div>
        <label>Date*</label>
        <input type="date" name="appointment_date" value="<?= h($row['appointment_date']) ?>" required>
      </div>
      <div>
        <label>Time*</label>
        <input type="time" name="appointment_time" value="<?= h($row['appointment_time']) ?>" required>
      </div>
      <div class="full">
        <label>Description</label>
        <textarea name="description" rows="3"><?= h($row['description']) ?></textarea>
      </div>
      <div class="full">
        <label>Vet Notes</label>
        <textarea name="vet_notes" rows="3"><?= h($row['vet_notes']) ?></textarea>
      </div>
      <div>
        <label>Status</label>
        <select name="status">
          <?php
          $opts = ['scheduled'=>'Scheduled','completed'=>'Completed','cancelled'=>'Cancelled'];
          foreach ($opts as $v=>$lab){
              $sel = ($row['status']===$v)?' selected':'';
              echo "<option value=\"".h($v)."\"$sel>".h($lab)."</option>";
          }
          ?>
        </select>
      </div>
      <div class="full actions">
        <button class="btn btn-secondary" type="button" onclick="location.href='veterinarian_dashboard.php#appointments'">Cancel</button>
        <button class="btn btn-primary" type="submit">Save Changes</button>
      </div>
    </form>
  </div>
</body>
</html>
