<?php
// dashboard/new_intake.php — Walk-in intake (pets + caregiver_pets)
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

/* DB */
function db() {
    return new PDO(
        "mysql:host=localhost;dbname=cutepets_kenya;charset=utf8mb4",
        "root","",
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
}
$pdo = db();

/* Logged-in caregiver (temp) */
if (!isset($_SESSION['caregiver_id'])) $_SESSION['caregiver_id'] = 1;
$caregiver_id = (int)$_SESSION['caregiver_id'];

$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pet_name  = trim($_POST['pet_name'] ?? '');
    $type_in   = trim($_POST['type'] ?? '');         // enum dog/cat/bird/rabbit/other
    $breed_in  = trim($_POST['breed'] ?? '');
    $age_years = trim($_POST['age_years'] ?? '');
    $notes     = trim($_POST['notes'] ?? '');
    $expected  = trim($_POST['expected_end_date'] ?? '');

    // enforce requireds / safe defaults
    $type = in_array($type_in, ['dog','cat','bird','rabbit','other'], true) ? $type_in : 'other';
    $breed = ($breed_in !== '') ? $breed_in : 'Unknown';         // NOT NULL in DB
    $age_val = ($age_years !== '') ? (int)$age_years : null;

    if ($pet_name === '') {
        $err = "Pet name is required.";
    } else {
        try {
            $pdo->beginTransaction();

            // 1) Create pet (provider_id is NOT NULL → use caregiver_id)
            $st = $pdo->prepare("
                INSERT INTO pets (
                    provider_id,
                    name,
                    breed,
                    type,
                    age_years,
                    description,
                    temperament,
                    status,
                    created_at
                ) VALUES (
                    ?, ?, ?, ?, ?, ?, ?, 'available', NOW()
                )
            ");
            $st->execute([
                $caregiver_id,                 // provider_id (cannot be NULL)
                $pet_name,                     // name
                $breed,                        // breed (NOT NULL)
                $type,                         // type enum
                $age_val,                      // age_years (nullable)
                $notes !== '' ? $notes : null, // description
                $notes !== '' ? $notes : null  // temperament
            ]);
            $pet_id = (int)$pdo->lastInsertId();

            // 2) Link to caregiver in caregiver_pets
            $st2 = $pdo->prepare("
                INSERT INTO caregiver_pets (
                    caregiver_id, pet_id, start_date, expected_end_date, status, notes, created_at
                ) VALUES (
                    ?, ?, CURDATE(), ?, 'active', ?, NOW()
                )
            ");
            $st2->execute([
                $caregiver_id,
                $pet_id,
                $expected !== '' ? $expected : null,
                $notes !== '' ? $notes : null
            ]);

            $pdo->commit();

            header("Location: caregiver_dashboard.php?intake=success&pet_id=".$pet_id);
            exit;
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $err = "Database error: ".$e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>New Pet Intake - CutePets Kenya</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
*{margin:0;padding:0;box-sizing:border-box;font-family:'Segoe UI',Tahoma,Geneva,Verdana,sans-serif}
body{background:#f5f7fa;min-height:100vh;padding:30px}
.card{max-width:900px;margin:0 auto;background:#fff;border-radius:12px;box-shadow:0 6px 24px rgba(0,0,0,.06);padding:24px}
h1{font-size:20px;font-weight:600;margin-bottom:6px;color:#111}
p.lead{color:#666;margin-bottom:16px;font-size:14px}
.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:16px}
label{display:block;font-size:13px;color:#555;margin-bottom:6px;font-weight:500}
input,select,textarea{width:100%;padding:10px;border:1px solid #d9dee8;border-radius:6px;background:#fafbfc;font-size:14px;color:#111}
textarea{min-height:90px;resize:vertical}
.row{margin-bottom:12px}
.actions{display:flex;gap:10px;margin-top:16px;flex-wrap:wrap}
.btn{border:none;border-radius:6px;padding:10px 14px;font-weight:600;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;gap:8px;font-size:14px}
.btn-primary{background:#17a2b8;color:#fff}
.btn-primary:hover{background:#138496}
.btn-secondary{background:#e4edf5;color:#333}
.alert{padding:10px 14px;border-radius:6px;margin-bottom:12px;font-size:13px}
.alert-error{background:#fdecea;color:#b00020;border:1px solid #f5c2c7}
</style>
</head>
<body>
<div class="card">
    <h1><i class="fas fa-plus-circle"></i> New Pet Intake</h1>
    <p class="lead">Register a walk-in pet and assign it to your care.</p>

    <?php if ($err): ?>
      <div class="alert alert-error"><?= htmlspecialchars($err) ?></div>
    <?php endif; ?>

    <form method="post" autocomplete="on">
        <h3 style="margin:12px 0 8px;font-size:15px;color:#111;font-weight:600;">Pet Details</h3>
        <div class="grid">
            <div class="row">
                <label>Pet Name *</label>
                <input type="text" name="pet_name" required>
            </div>

            <div class="row">
                <label>Type</label>
                <select name="type">
                    <option value="">Select…</option>
                    <option value="dog">Dog</option>
                    <option value="cat">Cat</option>
                    <option value="bird">Bird</option>
                    <option value="rabbit">Rabbit</option>
                    <option value="other">Other</option>
                </select>
            </div>

            <div class="row">
                <label>Breed</label>
                <input type="text" name="breed" placeholder="e.g., Mixed / Unknown">
            </div>

            <div class="row">
                <label>Age (years)</label>
                <input type="number" name="age_years" step="1" min="0">
            </div>

            <div class="row">
                <label>Expected End Date (optional)</label>
                <input type="date" name="expected_end_date">
            </div>
        </div>

        <div class="row" style="margin-top:8px;">
            <label>Notes</label>
            <textarea name="notes" placeholder="Health notes, behavior, special care…"></textarea>
        </div>

        <div class="actions">
            <button class="btn btn-primary" type="submit">
                <i class="fas fa-save"></i> Save Intake
            </button>
            <a class="btn btn-secondary" href="caregiver_dashboard.php">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>
        </div>
    </form>
</div>
</body>
</html>
