<?php
// dashboard/add_service.php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

/* PDO */
function db() {
    $pdo = new PDO(
        "mysql:host=localhost;dbname=cutepets_kenya;charset=utf8mb4",
        "root",
        "",
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
    return $pdo;
}

$pdo = db();

/* Identify vet (placeholder until auth is wired) */
if (!isset($_SESSION['vet_id'])) {
    $_SESSION['vet_id'] = 1;
}
$vet_id = (int)$_SESSION['vet_id'];

$errors = [];
$ok = isset($_GET['ok']) ? true : false;

/* -------- Ensure table exists (so your screenshot error disappears) -------- */
try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS vet_services (
            id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            vet_id           INT UNSIGNED NOT NULL,
            service_name     VARCHAR(150) NOT NULL,
            price_kes        DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            duration_minutes INT UNSIGNED NOT NULL DEFAULT 30,
            status           ENUM('active','inactive') NOT NULL DEFAULT 'active',
            created_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at       TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_vet (vet_id),
            INDEX idx_status (status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");
} catch (PDOException $e) {
    $errors[] = "Could not ensure vet_services table: " . $e->getMessage();
}

/* ---------------------------- Handle Save ---------------------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $service_name     = trim($_POST['service_name'] ?? '');
    $price_kes        = (float)($_POST['price_kes'] ?? 0);
    $duration_minutes = (int)($_POST['duration_minutes'] ?? 0);
    $status           = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';

    if ($service_name === '')              $errors[] = "Service name is required.";
    if ($price_kes <= 0)                   $errors[] = "Price must be greater than zero.";
    if ($duration_minutes <= 0)            $errors[] = "Duration must be greater than zero.";

    if (!$errors) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO vet_services (vet_id, service_name, price_kes, duration_minutes, status)
                VALUES (:vet_id, :service_name, :price_kes, :duration_minutes, :status)
            ");
            $stmt->execute([
                ':vet_id' => $vet_id,
                ':service_name' => $service_name,
                ':price_kes' => $price_kes,
                ':duration_minutes' => $duration_minutes,
                ':status' => $status,
            ]);
            header("Location: add_service.php?ok=1");
            exit;
        } catch (PDOException $e) {
            $errors[] = "DB error: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Add Service</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
body{background:#f5f7fa;font-family:system-ui,-apple-system,Segoe UI,Roboto,Helvetica,Arial}
.wrap{max-width:800px;margin:40px auto;background:#fff;border-radius:10px;box-shadow:0 2px 10px rgba(0,0,0,.06);padding:22px}
label{display:block;font-weight:700;color:#555;margin:14px 0 6px}
input,select{width:100%;padding:10px;border:1px solid #e2e6ea;border-radius:6px}
.row{display:grid;grid-template-columns:1fr 1fr;gap:16px}
.btn{display:inline-flex;align-items:center;gap:8px;border:none;border-radius:8px;padding:10px 16px;cursor:pointer;font-weight:700}
.btn-primary{background:#dc3545;color:#fff}
.btn-secondary{background:#eef2f5;color:#333}
.alert{background:#fde2e1;color:#7a1e1e;border:1px solid #f5b7b1;padding:12px;border-radius:8px;margin-bottom:10px}
.success{background:#e8f5e9;color:#1b5e20;border:1px solid #c8e6c9;padding:12px;border-radius:8px;margin-bottom:10px}
.toplink{display:inline-flex;align-items:center;gap:8px;color:#dc3545;text-decoration:none;margin-bottom:8px}
</style>
</head>
<body>
<div class="wrap">
    <a class="toplink" href="vet_dashboard.php"><i class="fa fa-arrow-left"></i> Back to Dashboard</a>
    <h2>Add Service</h2>

    <?php if ($ok): ?>
        <div class="success"><strong>Saved.</strong> Service added successfully.</div>
    <?php endif; ?>

    <?php if ($errors): ?>
        <div class="alert">
            <strong>Fix the following:</strong>
            <ul style="margin:8px 0 0 18px">
                <?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post">
        <label>Service Name</label>
        <input type="text" name="service_name" placeholder="General checkup" required>

        <div class="row">
            <div>
                <label>Price (KES)</label>
                <input type="number" name="price_kes" step="0.01" placeholder="2000" required>
            </div>
            <div>
                <label>Duration (minutes)</label>
                <input type="number" name="duration_minutes" placeholder="30" required>
            </div>
        </div>

        <label>Status</label>
        <select name="status">
            <option value="active">Active</option>
            <option value="inactive">Inactive</option>
        </select>

        <div style="margin-top:16px;display:flex;gap:10px">
            <button class="btn btn-primary" type="submit"><i class="fa fa-save"></i> Save</button>
            <a class="btn btn-secondary" href="vet_dashboard.php">Cancel</a>
        </div>
    </form>
</div>
</body>
</html>
