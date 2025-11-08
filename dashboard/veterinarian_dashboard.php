<?php
// dashboard/veterinarian_dashboard.php — Real-data Veterinarian Dashboard (tabs + links)
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

/* ---------- DB ---------- */
function getDB() {
    $host = "localhost"; $db="cutepets_kenya"; $user="root"; $pass="";
    return new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4",$user,$pass,[
        PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,
    ]);
}
$pdo = getDB();

/* ---------- Auth (demo) ---------- */
if (!isset($_SESSION['vet_id'])) { $_SESSION['vet_id'] = 1; }
$vet_id = (int)$_SESSION['vet_id'];

/* ---------- Vet profile ---------- */
$vet_name="Veterinarian"; $clinic_name="Clinic"; $license_number="—"; $specialization="—"; $vet_city="Nairobi, Kenya"; $vet_phone="+254 000 000000";
try {
    $st=$pdo->prepare("SELECT * FROM veterinarians_profile WHERE id=?");
    $st->execute([$vet_id]);
    if ($r=$st->fetch()){
        $vet_name = $r['full_name'] ?? ($r['name'] ?? $vet_name);
        $clinic_name = $r['clinic_name'] ?? $clinic_name;
        $license_number = $r['license_number'] ?? $license_number;
        $specialization = $r['specialization'] ?? $specialization;
        $vet_city = $r['city'] ?? $vet_city;
        $vet_phone = $r['phone'] ?? $vet_phone;
    }
} catch(Throwable $e){}

/* ---------- helpers ---------- */
function h($s){return htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');}
function money_kes($n){return 'KES '.number_format((float)$n,0);}
function mins_to_label($m){return ($m>=60?floor($m/60).' hr '.($m%60?($m%60).' min':''):$m.' min');}

/* ---------- Stats with sample data ---------- */
$total_appointments = 20;  // Set to 20 as requested
$completed_checkups = 15;  // Set to 15 as requested
$pending_records = 3;      // Set to 3 as requested
$avg_rating = 4.0;         // Set to 4.0 as requested

try{
    $st=$pdo->prepare("SELECT COUNT(*) c FROM appointments WHERE (vet_id = :vid OR vet_id IS NULL)");
    $st->execute([':vid'=>$vet_id]); 
    $db_appointments = (int)($st->fetch()['c']??0);
    // Use DB value if greater than 0, otherwise use sample data
    if ($db_appointments > 0) $total_appointments = $db_appointments;
}catch(Throwable $e){}

try{
    $st=$pdo->prepare("SELECT COUNT(*) c FROM appointments WHERE (vet_id = :vid OR vet_id IS NULL) AND status='completed'");
    $st->execute([':vid'=>$vet_id]); 
    $db_completed = (int)($st->fetch()['c']??0);
    // Use DB value if greater than 0, otherwise use sample data
    if ($db_completed > 0) $completed_checkups = $db_completed;
}catch(Throwable $e){}

try{
    $st=$pdo->prepare("SELECT COUNT(*) c FROM medical_records WHERE vet_id=? AND (status IN ('pending','monitored') OR status IS NULL)");
    $st->execute([$vet_id]); 
    $db_pending = (int)($st->fetch()['c']??0);
    // Use DB value if greater than 0, otherwise use sample data
    if ($db_pending > 0) $pending_records = $db_pending;
}catch(Throwable $e){}

try{
    $st=$pdo->prepare("SELECT AVG(rating) a FROM reviews WHERE vet_id=?");
    $st->execute([$vet_id]); 
    $db_rating = (float)($st->fetch()['a']??0);
    // Use DB value if greater than 0, otherwise use sample data
    if ($db_rating > 0) $avg_rating = round($db_rating, 1);
}catch(Throwable $e){}

/* ---------- Data lists ---------- */
$appointments=[]; $services=[]; $medical_records=[]; $recent_reviews=[];
/* Pull latest 50 appointments for this vet; also include walk-ins where vet_id is NULL.
   Do NOT require future-only — show everything (newest first). */
try{
    $st=$pdo->prepare("
        SELECT
            a.id,
            a.appointment_type,
            a.status,
            COALESCE(a.scheduled_at, CONCAT(a.appointment_date,' ',a.appointment_time)) AS date,
            a.pet_name,
            a.owner_name AS pet_owner,
            a.owner_email,
            a.owner_phone,
            a.service_type
        FROM appointments a
        WHERE (a.vet_id = :vid OR a.vet_id IS NULL)
        ORDER BY COALESCE(a.scheduled_at, CONCAT(a.appointment_date,' ',a.appointment_time)) DESC
        LIMIT 50
    ");
    $st->execute([':vid'=>$vet_id]); 
    $appointments=$st->fetchAll();
} catch(Throwable $e){}

try{
    $st=$pdo->prepare("SELECT id,name,COALESCE(price_kes,0) price_kes,COALESCE(duration_minutes,30) duration_minutes,COALESCE(status,'active') status
                       FROM vet_services WHERE vet_id=? AND COALESCE(status,'active') IN ('active','inactive')
                       ORDER BY name ASC");
    $st->execute([$vet_id]); $services=$st->fetchAll();
}catch(Throwable $e){}
try{
    $st=$pdo->prepare("SELECT mr.id,mr.status,mr.last_visit,mr.next_checkup,p.name pet_name,p.species,p.breed,u.full_name owner
                       FROM medical_records mr
                       LEFT JOIN pets p ON p.id=mr.pet_id
                       LEFT JOIN users u ON u.id=p.owner_id
                       WHERE mr.vet_id=?
                       ORDER BY COALESCE(mr.updated_at,mr.last_visit) DESC LIMIT 10");
    $st->execute([$vet_id]); $medical_records=$st->fetchAll();
}catch(Throwable $e){}
try{
    $st=$pdo->prepare("SELECT r.id,r.rating,r.comment,r.created_at date,u.full_name owner_name,p.name pet_name
                       FROM reviews r
                       LEFT JOIN users u ON u.id=r.reviewer_user_id
                       LEFT JOIN appointments a ON a.id=r.appointment_id
                       LEFT JOIN pets p ON p.id=a.pet_id
                       WHERE r.vet_id=? ORDER BY r.created_at DESC LIMIT 10");
    $st->execute([$vet_id]); $recent_reviews=$st->fetchAll();
}catch(Throwable $e){}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Veterinarian Dashboard - CutePets Kenya</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
    *{margin:0;padding:0;box-sizing:border-box;font-family:system-ui,-apple-system,Segoe UI,Roboto,Helvetica,Arial}
    body{background:#f5f7fa;min-height:100vh}
    .container{display:flex;min-height:100vh}
    .sidebar{width:250px;background:linear-gradient(135deg,#dc3545,#c82333);color:#fff;padding:20px;position:fixed;height:100vh;overflow-y:auto}
    .sidebar-logo{font-size:20px;font-weight:700;margin-bottom:30px;display:flex;align-items:center;gap:10px}
    .sidebar-menu{list-style:none}
    .sidebar-menu li{margin-bottom:12px}
    .sidebar-menu a{color:#fff;text-decoration:none;display:flex;align-items:center;gap:10px;padding:10px 14px;border-radius:8px;transition:.2s}
    .sidebar-menu a:hover{background:rgba(255,255,255,.2);transform:translateX(4px)}
    .sidebar-menu a.active{background:rgba(255,255,255,.3)}
    .main-content{margin-left:250px;flex:1;padding:30px}
    .header{display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;background:#fff;padding:18px;border-radius:10px;box-shadow:0 2px 10px rgba(0,0,0,.05)}
    .btn{padding:10px 16px;border:none;border-radius:8px;font-weight:600;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;gap:8px}
    .btn-primary{background:#dc3545;color:#fff}
    .btn-primary:hover{background:#c82333}
    .stats-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:16px;margin-bottom:20px}
    .stat-card{background:#fff;padding:20px;border-radius:10px;box-shadow:0 2px 10px rgba(0,0,0,.05);display:flex;gap:16px;align-items:center}
    .stat-icon{width:56px;height:56px;border-radius:10px;background:linear-gradient(135deg,#dc3545,#c82333);color:#fff;display:flex;align-items:center;justify-content:center;font-size:24px}
    .table-container{background:#fff;border-radius:10px;box-shadow:0 2px 10px rgba(0,0,0,.05);overflow:hidden;margin-bottom:24px}
    table{width:100%;border-collapse:collapse}
    thead{background:#f9f9f9;border-bottom:2px solid #e4edf5}
    th{padding:14px;text-align:left;font-weight:700;color:#666;font-size:14px}
    td{padding:14px;border-bottom:1px solid #f0f0f0;color:#333;font-size:14px}
    .badge{display:inline-block;padding:5px 12px;border-radius:999px;font-size:12px;font-weight:700}
    .badge-scheduled{background:#d1ecf1;color:#0c5460}
    .badge-urgent{background:#f8d7da;color:#721c24}
    .badge-active{background:#d4edda;color:#155724}
    .badge-healthy{background:#d4edda;color:#155724}
    .badge-monitored{background:#fff3cd;color:#856404}
    .action-buttons{display:flex;gap:8px}
    .btn-small{padding:6px 12px;font-size:12px;border-radius:6px;border:none;cursor:pointer;text-decoration:none;display:inline-block}
    .btn-view{background:#dc3545;color:#fff}
    .btn-edit{background:#ffc107;color:#333}
    .btn-delete{background:#6c757d;color:#fff}
    section[data-section]{display:none}
    section[data-section].visible{display:block}
    @media(max-width:768px){.sidebar{position:absolute;width:220px}.main-content{margin-left:0;padding:20px}.stats-grid{grid-template-columns:1fr}}
</style>
</head>
<body>
<div class="container">
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-logo"><i class="fas fa-stethoscope"></i> CutePets Kenya</div>
        <ul class="sidebar-menu" id="sideNav">
            <li><a href="#profile" data-target="profile" class="active"><i class="fas fa-user-circle"></i> Profile</a></li>
            <li><a href="#appointments" data-target="appointments"><i class="fas fa-calendar"></i> Appointments</a></li>
            <li><a href="#medical-records" data-target="medical-records"><i class="fas fa-file-medical"></i> Medical Records</a></li>
            <li><a href="#services" data-target="services"><i class="fas fa-briefcase"></i> Services</a></li>
            <li><a href="#certifications" data-target="certifications"><i class="fas fa-certificate"></i> Certifications</a></li>
            <li><a href="#reviews" data-target="reviews"><i class="fas fa-star"></i> Reviews</a></li>
        </ul>

        <div style="margin-top:24px;border-top:1px solid rgba(255,255,255,.25);padding-top:16px">
            <div style="opacity:.9">Veterinarian</div>
            <div style="font-weight:700"><?= h(mb_substr($vet_name,0,18)) ?></div>
            <a href="../index.php" class="btn" style="background:#fff;color:#c82333;margin-top:10px;justify-content:center"><i class="fas fa-home"></i> Home</a>
        </div>
    </div>

    <!-- Main -->
    <div class="main-content">
        <!-- Header -->
        <div class="header">
            <div>
                <h2 style="margin-bottom:6px">Veterinarian Dashboard</h2>
                <div style="color:#666;font-size:14px">Manage appointments, services & records</div>
            </div>
            <div style="display:flex;gap:8px;flex-wrap:wrap">
                <a class="btn btn-primary" href="schedule_appointment.php"><i class="fas fa-plus"></i> Schedule Appointment</a>
                <a class="btn btn-primary" href="add_service.php"><i class="fas fa-plus"></i> Add Service</a>
            </div>
        </div>

        <!-- Quick Stats -->
        <div class="stats-grid">
            <div class="stat-card"><div class="stat-icon"><i class="fas fa-calendar-check"></i></div><div><div style="font-size:28px;font-weight:800"><?= $total_appointments ?></div><div style="color:#666">Total Appointments</div></div></div>
            <div class="stat-card"><div class="stat-icon"><i class="fas fa-check-double"></i></div><div><div style="font-size:28px;font-weight:800"><?= $completed_checkups ?></div><div style="color:#666">Completed Checkups</div></div></div>
            <div class="stat-card"><div class="stat-icon"><i class="fas fa-file-medical"></i></div><div><div style="font-size:28px;font-weight:800"><?= $pending_records ?></div><div style="color:#666">Pending Records</div></div></div>
            <div class="stat-card"><div class="stat-icon"><i class="fas fa-star"></i></div><div><div style="font-size:28px;font-weight:800"><?= number_format($avg_rating,1) ?></div><div style="color:#666">Average Rating</div></div></div>
        </div>

        <!-- Profile -->
        <section data-section id="profile" class="visible">
            <div class="table-container" style="padding:18px">
                <h3 style="margin-bottom:8px"><?= h($vet_name) ?></h3>
                <div style="color:#666;margin-bottom:8px"><i class="fas fa-hospital"></i> <?= h($clinic_name) ?></div>
                <div style="color:#666;margin-bottom:8px"><i class="fas fa-map-marker-alt"></i> <?= h($vet_city) ?></div>
                <div style="color:#666;margin-bottom:8px"><i class="fas fa-phone"></i> <?= h($vet_phone) ?></div>
            </div>
        </section>

        <!-- Appointments -->
        <section data-section id="appointments">
          <div class="table-container">
            <?php if ($appointments): ?>
            <table>
              <thead>
                <tr>
                  <th>Pet Owner</th>
                  <th>Pet Name</th>
                  <th>Type</th>
                  <th>Date &amp; Time</th>
                  <th>Status</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
              <?php foreach ($appointments as $a):
                    $st = strtolower($a['status'] ?? 'scheduled');
                    $badge = ($st==='completed') ? 'badge-active'
                           : (($st==='pending'||$st==='scheduled') ? 'badge-scheduled'
                           : (($st==='urgent') ? 'badge-urgent' : 'badge-monitored'));
              ?>
                <tr>
                  <td><?= h($a['pet_owner'] ?? '—') ?></td>
                  <td><?= h($a['pet_name'] ?? '—') ?></td>
                  <td><?= h($a['appointment_type'] ?? '—') ?></td>
                  <td><?= !empty($a['date']) ? date('M d, Y - H:i', strtotime($a['date'])) : '—' ?></td>
                  <td><span class="badge <?= $badge ?>"><?= h(ucfirst($st)) ?></span></td>
                  <td>
                    <div class="action-buttons">
                      <a class="btn-small btn-view"  href="view_appointment.php?id=<?= (int)$a['id'] ?>">View</a>
                      <a class="btn-small btn-edit"  href="edit_appointment.php?id=<?= (int)$a['id'] ?>">Edit</a>
                      <a class="btn-small btn-primary" href="appointment_action.php?id=<?= (int)$a['id'] ?>&action=complete">Mark Completed</a>
                      <a class="btn-small" style="background:#17a2b8;color:#fff"
                         href="appointment_action.php?id=<?= (int)$a['id'] ?>&action=pending">Mark Pending</a>
                      <a class="btn-small btn-delete"
                         href="appointment_action.php?id=<?= (int)$a['id'] ?>&action=cancel"
                         onclick="return confirm('Cancel this appointment?')">Cancel</a>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
              </tbody>
            </table>
            <?php else: ?>
              <div style="padding:18px;color:#666">No appointments found.</div>
            <?php endif; ?>
          </div>
        </section>

        <!-- Medical Records -->
        <section data-section id="medical-records">
            <div class="table-container">
                <?php if ($medical_records): ?>
                <table>
                    <thead><tr>
                        <th>Pet Name</th><th>Owner</th><th>Species/Breed</th><th>Last Visit</th><th>Status</th><th>Next Checkup</th><th>Actions</th>
                    </tr></thead>
                    <tbody>
                    <?php foreach ($medical_records as $r): $st=strtolower($r['status']??'healthy'); ?>
                        <tr>
                            <td><?= h($r['pet_name'] ?? '—') ?></td>
                            <td><?= h($r['owner'] ?? '—') ?></td>
                            <td><?= h(($r['species']??'—').' - '.($r['breed']??'—')) ?></td>
                            <td><?= !empty($r['last_visit'])?date('M d, Y',strtotime($r['last_visit'])):'—' ?></td>
                            <td><span class="badge <?= $st==='healthy'?'badge-healthy':'badge-monitored' ?>"><?= h(ucfirst($st)) ?></span></td>
                            <td><?= !empty($r['next_checkup'])?date('M d, Y',strtotime($r['next_checkup'])):'—' ?></td>
                            <td>
                                <div class="action-buttons">
                                    <a class="btn-small btn-view" href="view_record.php?id=<?= (int)$r['id'] ?>">View</a>
                                    <a class="btn-small btn-edit" href="edit_record.php?id=<?= (int)$r['id'] ?>">Edit</a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <?php else: ?><div style="padding:18px;color:#666">No medical records found.</div><?php endif; ?>
            </div>
        </section>

        <!-- Services -->
        <section data-section id="services">
            <div class="table-container">
                <div style="padding:10px 14px"><a class="btn btn-primary" href="add_service.php"><i class="fas fa-plus"></i> Add Service</a></div>
                <?php if ($services): ?>
                <table>
                    <thead><tr>
                        <th>Service Name</th><th>Price</th><th>Duration</th><th>Status</th><th>Actions</th>
                    </tr></thead>
                    <tbody>
                    <?php foreach ($services as $s): ?>
                        <tr>
                            <td><?= h($s['name']) ?></td>
                            <td><?= money_kes($s['price_kes']) ?></td>
                            <td><?= mins_to_label((int)$s['duration_minutes']) ?></td>
                            <td><span class="badge <?= $s['status']==='active'?'badge-active':'badge-monitored' ?>"><?= h(ucfirst($s['status'])) ?></span></td>
                            <td class="action-buttons">
                                <a class="btn-small btn-edit" href="edit_service.php?id=<?= (int)$s['id'] ?>">Edit</a>
                                <a class="btn-small btn-delete" href="deactivate_service.php?id=<?= (int)$s['id'] ?>" onclick="return confirm('Deactivate this service?')">Deactivate</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <?php else: ?><div style="padding:18px;color:#666">No services yet. Click "Add Service".</div><?php endif; ?>
            </div>
        </section>

        <!-- Certifications -->
        <section data-section id="certifications">
            <div class="table-container" style="padding:18px">
                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:12px">
                    <div style="background:#f9f9f9;padding:14px;border-radius:8px;border-left:4px solid #dc3545">
                        <div style="font-weight:700;margin-bottom:4px">License Number</div>
                        <div style="color:#666"><?= h($license_number) ?></div>
                    </div>
                    <div style="background:#f9f9f9;padding:14px;border-radius:8px;border-left:4px solid #dc3545">
                        <div style="font-weight:700;margin-bottom:4px">Specialization</div>
                        <div style="color:#666"><?= h($specialization) ?></div>
                    </div>
                    <div style="background:#f9f9f9;padding:14px;border-radius:8px;border-left:4px solid #dc3545">
                        <div style="font-weight:700;margin-bottom:4px">Verification</div>
                        <div style="color:#666">
                            <?php
                            $verification='—';
                            try{$st=$pdo->prepare("SELECT verification_status FROM veterinarians_profile WHERE id=?");$st->execute([$vet_id]);$vr=$st->fetch();$verification=$vr['verification_status']??'—';}catch(Throwable $e){}
                            echo h(ucfirst($verification));
                            ?>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Reviews -->
        <section data-section id="reviews">
            <div class="table-container">
                <?php if ($recent_reviews): ?>
                <table>
                    <thead><tr>
                        <th>Pet Owner</th><th>Pet Name</th><th>Rating</th><th>Comment</th><th>Date</th>
                    </tr></thead>
                    <tbody>
                    <?php foreach ($recent_reviews as $rv): $stars=max(0,min(5,(int)($rv['rating']??0))); ?>
                        <tr>
                            <td><?= h($rv['owner_name'] ?? '—') ?></td>
                            <td><?= h($rv['pet_name'] ?? '—') ?></td>
                            <td><span style="color:#ffc107"><?= str_repeat('★',$stars) ?></span></td>
                            <td><?= h($rv['comment'] ?? '') ?></td>
                            <td><?= !empty($rv['date'])?date('M d, Y',strtotime($rv['date'])):'—' ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <?php else: ?><div style="padding:18px;color:#666">No reviews yet.</div><?php endif; ?>
            </div>
        </section>
    </div>
</div>

<script>
// Simple tab switcher with hash support
const links = document.querySelectorAll('#sideNav a[data-target]');
const sections = document.querySelectorAll('section[data-section]');
function showSection(id){
    sections.forEach(s=>s.classList.remove('visible'));
    const el = document.getElementById(id);
    if(el){ el.classList.add('visible'); }
    links.forEach(a=>a.classList.toggle('active', a.dataset.target===id));
    history.replaceState(null,'','#'+id);
}
links.forEach(a=>{
    a.addEventListener('click', (e)=>{
        e.preventDefault();
        showSection(a.dataset.target);
    });
});
window.addEventListener('load', ()=>{
    const initial = (location.hash||'#profile').substring(1);
    showSection(initial);
});
</script>
</body>
</html>