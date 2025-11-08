<?php
// dashboard/review_application.php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

function getDB() {
    return new PDO("mysql:host=localhost;dbname=cutepets_kenya;charset=utf8mb4", "root", "", [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
}

if (!isset($_SESSION['provider_id'])) { $_SESSION['provider_id'] = 1; }
$provider_id = (int) $_SESSION['provider_id'];

$app_id = (int)($_GET['id'] ?? 0);
if ($app_id <= 0) {
    header("Location: pet_provider_dashboard.php");
    exit;
}

$pdo = getDB();

// Load application + verify ownership via pet.provider_id
$sql = "
    SELECT
        aa.id,
        aa.user_id,
        aa.pet_id,
        aa.application_status,
        aa.created_at,
        aa.applicant_name,
        aa.applicant_email,
        aa.applicant_phone,
        aa.applicant_age,
        aa.applicant_address,
        aa.housing_type,
        aa.has_yard,
        aa.has_other_pets,
        aa.other_pets_description,
        aa.experience_with_pets,
        aa.reason_for_adoption,
        aa.admin_notes,
        u.full_name AS user_full_name,
        u.email     AS user_email,
        p.name      AS pet_name,
        p.provider_id
    FROM adoption_applications aa
    INNER JOIN pets p ON p.id = aa.pet_id
    INNER JOIN users u ON u.id = aa.user_id
    WHERE aa.id = ?
    LIMIT 1";
$st = $pdo->prepare($sql);
$st->execute([$app_id]);
$app = $st->fetch();

if (!$app || (int)$app['provider_id'] !== $provider_id) {
    die("Application not found or not accessible. <a href='pet_provider_dashboard.php'>Back</a>");
}

// Handle action
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'approve' || $action === 'decline') {
        $new = $action === 'approve' ? 'approved' : 'declined';
        $up = $pdo->prepare("UPDATE adoption_applications SET application_status = :st WHERE id = :id");
        $up->execute([':st' => $new, ':id' => $app_id]);

        // If approved, you may want to mark pet as pending/adopted — optional:
        if ($action === 'approve') {
            $pdo->prepare("UPDATE pets SET status = 'pending' WHERE id = ?")->execute([$app['pet_id']]);
        }

        header("Location: pet_provider_dashboard.php");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Review Application - CutePets Provider</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
body{font-family:system-ui,-apple-system,Segoe UI,Roboto,Helvetica,Arial;background:#f5f7fa;margin:0}
.wrap{max-width:1000px;margin:40px auto;background:#fff;border-radius:10px;box-shadow:0 2px 12px rgba(0,0,0,.06);padding:28px}
h1{margin:0 0 16px}
.grid{display:grid;grid-template-columns:1fr 1fr;gap:20px}
.box{background:#fafbff;border:1px solid #eef1f7;border-radius:10px;padding:18px}
.kv{margin-bottom:10px}
.kv b{display:inline-block;width:180px;color:#333}
.badge{display:inline-block;padding:4px 10px;border-radius:999px;font-size:12px;font-weight:700}
.badge-pending{background:#fff3cd;color:#856404}
.badge-approved{background:#d4edda;color:#155724}
.badge-declined{background:#f8d7da;color:#721c24}
.btns{margin-top:18px;display:flex;gap:10px}
.btn{border:none;border-radius:8px;padding:12px 18px;font-weight:700;cursor:pointer}
.btn-approve{background:#2e7d32;color:#fff}
.btn-decline{background:#c62828;color:#fff}
.btn-secondary{background:#e8eef6}
pre{white-space:pre-wrap;font-family:inherit}
@media (max-width: 860px){.grid{grid-template-columns:1fr}}
a{color:#4a69bd;text-decoration:none}
</style>
</head>
<body>
<div class="wrap">
  <h1>🔎 Review Application #<?= htmlspecialchars($app['id']) ?></h1>
  <p><a href="pet_provider_dashboard.php">← Back to dashboard</a></p>

  <div class="grid">
    <div class="box">
        <h3>Applicant</h3>
        <div class="kv"><b>Account Name:</b> <?= htmlspecialchars($app['user_full_name'] ?? '-') ?></div>
        <div class="kv"><b>Account Email:</b> <?= htmlspecialchars($app['user_email'] ?? '-') ?></div>
        <hr style="border:none;border-top:1px solid #e9edf5;margin:12px 0">
        <div class="kv"><b>Applicant Name:</b> <?= htmlspecialchars($app['applicant_name'] ?? '-') ?></div>
        <div class="kv"><b>Email:</b> <?= htmlspecialchars($app['applicant_email'] ?? '-') ?></div>
        <div class="kv"><b>Phone:</b> <?= htmlspecialchars($app['applicant_phone'] ?? '-') ?></div>
        <div class="kv"><b>Age:</b> <?= htmlspecialchars($app['applicant_age'] ?? '-') ?></div>
        <div class="kv"><b>Address:</b> <?= htmlspecialchars($app['applicant_address'] ?? '-') ?></div>
    </div>

    <div class="box">
        <h3>Pet & Status</h3>
        <div class="kv"><b>Pet:</b> <?= htmlspecialchars($app['pet_name']) ?> (ID <?= (int)$app['pet_id'] ?>)</div>
        <div class="kv">
          <b>Status:</b>
          <?php
            $as = $app['application_status'];
            $cls = $as==='approved'?'badge-approved':($as==='declined'?'badge-declined':'badge-pending');
          ?>
          <span class="badge <?= $cls ?>"><?= htmlspecialchars(ucfirst($as)) ?></span>
        </div>
        <div class="kv"><b>Submitted:</b> <?= htmlspecialchars(date('M d, Y H:i', strtotime($app['created_at']))) ?></div>
    </div>
  </div>

  <div class="grid" style="margin-top:20px">
    <div class="box">
        <h3>Housing & Other Pets</h3>
        <div class="kv"><b>Housing Type:</b> <?= htmlspecialchars(ucfirst($app['housing_type'] ?? '-')) ?></div>
        <div class="kv"><b>Has Yard:</b> <?= ($app['has_yard'] ?? 0) ? 'Yes' : 'No' ?></div>
        <div class="kv"><b>Has Other Pets:</b> <?= ($app['has_other_pets'] ?? 0) ? 'Yes' : 'No' ?></div>
        <?php if (!empty($app['other_pets_description'])): ?>
          <div class="kv"><b>Other Pets:</b> <pre><?= htmlspecialchars($app['other_pets_description']) ?></pre></div>
        <?php endif; ?>
    </div>
    <div class="box">
        <h3>Experience & Motivation</h3>
        <?php if (!empty($app['experience_with_pets'])): ?>
          <div class="kv"><b>Experience:</b> <pre><?= htmlspecialchars($app['experience_with_pets']) ?></pre></div>
        <?php endif; ?>
        <?php if (!empty($app['reason_for_adoption'])): ?>
          <div class="kv"><b>Reason:</b> <pre><?= htmlspecialchars($app['reason_for_adoption']) ?></pre></div>
        <?php endif; ?>
        <?php if (!empty($app['admin_notes'])): ?>
          <div class="kv"><b>Notes:</b> <pre><?= htmlspecialchars($app['admin_notes']) ?></pre></div>
        <?php endif; ?>
    </div>
  </div>

  <form method="post" class="btns">
      <?php if ($app['application_status'] === 'pending'): ?>
          <button class="btn btn-approve" name="action" value="approve"><i class="fas fa-check"></i> Approve</button>
          <button class="btn btn-decline" name="action" value="decline"><i class="fas fa-times"></i> Decline</button>
      <?php else: ?>
          <a class="btn btn-secondary" href="pet_provider_dashboard.php">Back</a>
      <?php endif; ?>
  </form>
</div>
</body>
</html>
