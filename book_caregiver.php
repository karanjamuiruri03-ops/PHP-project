<?php
// book_caregiver.php — Dedicated page to book a caregiver (posts to process_caregiver_booking.php)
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
$is_logged_in = isset($_SESSION['user_id']);

/* Caregivers */
$caregivers=[];
try{
    $stmt=$pdo->query("
        SELECT id,
               COALESCE(organization_name, full_name, name, 'Caregiver') AS name,
               COALESCE(profile_type, role, 'Foster Care Specialist') AS role,
               COALESCE(rating,0) AS rating
        FROM caregivers_profile
        WHERE COALESCE(status,'active')='active'
        ORDER BY rating DESC, name ASC
    ");
    $caregivers = $stmt->fetchAll();
}catch(Throwable $e){}

/* User pets (optional) */
$user_pets=[];
if($is_logged_in){
    try{
        $stmt=$pdo->prepare("SELECT id,name,COALESCE(species,type,'Pet') AS species,COALESCE(breed,'—') breed
                             FROM pets WHERE owner_id=? ORDER BY name ASC");
        $stmt->execute([$_SESSION['user_id']]);
        $user_pets=$stmt->fetchAll();
    }catch(Throwable $e){}
}

/* Service types (bookings.service_type enum supports 'training','veterinary','caregiving') */
$service_types = [
    'caregiving' => 'Pet Caregiving / Fostering',
    'training'   => 'Pet Training',
    'veterinary' => 'Veterinary Care',
];

function h($s){return htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Book a Caregiver - CutePets Kenya</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
body{margin:0;background:#f5f7fa;font:14px system-ui,-apple-system,Segoe UI,Roboto,Helvetica,Arial}
.header{background:#ff8c00;color:#fff;padding:12px 16px;font-weight:700}
.container{max-width:980px;margin:28px auto;padding:0 16px}
.card{background:#fff;border-radius:10px;box-shadow:0 2px 10px rgba(0,0,0,.06);padding:22px;margin-bottom:20px}
label{display:block;margin:10px 0 6px;font-weight:600}
input,select,textarea{width:100%;padding:12px;border:2px solid #e6e6e6;border-radius:8px;font:inherit}
.grid{display:grid;gap:14px}
.grid-2{grid-template-columns:1fr 1fr}
.btn{display:inline-flex;align-items:center;gap:8px;border:0;border-radius:8px;padding:12px 18px;font-weight:700;cursor:pointer;text-decoration:none}
.btn-primary{background:#f39c12;color:#fff}
.btn-secondary{background:#6c757d;color:#fff}
.alert{padding:12px 14px;border-radius:8px;margin-bottom:14px}
.alert-error{background:#f8d7da;color:#721c24;border-left:4px solid #dc3545}
.alert-ok{background:#d4edda;color:#155724;border-left:4px solid #28a745}
</style>
</head>
<body>
<div class="header">CutePets Kenya — Book a Caregiver</div>

<div class="container">
    <a href="index.php" class="btn btn-secondary" style="margin-bottom:12px"><i class="fa fa-arrow-left"></i> Back</a>

    <?php if(isset($_SESSION['error_message'])): ?>
        <div class="alert alert-error"><i class="fa fa-circle-exclamation"></i> <?= h($_SESSION['error_message']); unset($_SESSION['error_message']); ?></div>
    <?php endif; ?>
    <?php if(isset($_SESSION['success_message'])): ?>
        <div class="alert alert-ok"><i class="fa fa-circle-check"></i> <?= h($_SESSION['success_message']); unset($_SESSION['success_message']); ?></div>
    <?php endif; ?>

    <div class="card">
        <h2 style="margin:0 0 4px">Book a Caregiver</h2>
        <div style="color:#666;margin-bottom:14px">Find and book professional pet caregivers for temporary care.</div>

        <form action="process_caregiver_booking.php" method="post" id="bookingForm" novalidate>
            <label>Caregiver <span style="color:#dc3545">*</span></label>
            <select name="caregiver_id" required>
                <option value="">— Choose a caregiver —</option>
                <?php foreach($caregivers as $cg): ?>
                    <option value="<?= (int)$cg['id'] ?>"><?= h($cg['name']) ?> — <?= h($cg['role']) ?> (★ <?= number_format($cg['rating'],1) ?>)</option>
                <?php endforeach; ?>
            </select>

            <label>Service Type <span style="color:#dc3545">*</span></label>
            <select name="service_type" required>
                <option value="">— Select service type —</option>
                <?php foreach($service_types as $k=>$v): ?>
                    <option value="<?= h($k) ?>"><?= h($v) ?></option>
                <?php endforeach; ?>
            </select>

            <?php if($user_pets): ?>
            <label>Your Pet (optional)</label>
            <select name="pet_id">
                <option value="">— Choose a pet (optional) —</option>
                <?php foreach($user_pets as $p): ?>
                    <option value="<?= (int)$p['id'] ?>"><?= h($p['name'].' — '.$p['species'].' ('.$p['breed'].')') ?></option>
                <?php endforeach; ?>
            </select>
            <?php endif; ?>

            <div class="grid grid-2">
                <div>
                    <label>Start Date <span style="color:#dc3545">*</span></label>
                    <input type="date" name="booking_date" id="booking_date" required>
                </div>
                <div>
                    <label>Time <span style="color:#dc3545">*</span></label>
                    <input type="time" name="booking_time" required>
                </div>
            </div>

            <label>Duration <span style="color:#dc3545">*</span></label>
            <select name="duration_minutes" required>
                <option value="">— Select duration —</option>
                <option value="60">1 hour</option>
                <option value="120">2 hours</option>
                <option value="180">3 hours</option>
                <option value="240">4 hours</option>
                <option value="480">Full Day (8h)</option>
            </select>

            <label>Special Requirements / Notes</label>
            <textarea name="notes" rows="4" placeholder="Any special instructions for your pet…"></textarea>

            <div style="display:flex;gap:10px;margin-top:14px">
                <button class="btn btn-primary" type="submit"><i class="fa fa-calendar-check"></i> Book Caregiver</button>
                <a class="btn btn-secondary" href="index.php"><i class="fa fa-times"></i> Cancel</a>
            </div>
        </form>
    </div>
</div>

<script>
// min date = today
(function(){ const d=document.getElementById('booking_date'); if(d){ d.min = new Date().toISOString().split('T')[0]; }})();
</script>
</body>
</html>
