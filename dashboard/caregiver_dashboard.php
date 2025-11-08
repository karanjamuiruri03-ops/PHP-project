<?php
// dashboard/caregiver_dashboard.php — Caregiver Dashboard using caregiver_pets
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

/* ---------------- DB ---------------- */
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
$pdo = db();

/* Who's logged in? (temp until auth is wired) */
if (!isset($_SESSION['caregiver_id'])) {
    $_SESSION['caregiver_id'] = 1;
}
$caregiver_id = (int)$_SESSION['caregiver_id'];

/* ---------------- Profile ---------------- */
$caregiver_name = "Caregiver";
$profile_type = "Foster Care Specialist";
$experience_years = 0;
$avg_rating = 0.0;
$profile_total_capacity = 0;

try {
    $st = $pdo->prepare("
        SELECT 
            COALESCE(cp.full_name, cp.name, cp.organization_name, 'Caregiver') AS cg_name,
            COALESCE(cp.profile_type, cp.role, 'Foster Care Specialist') AS ptype,
            COALESCE(cp.experience_years, cp.years_experience, 0) AS years_exp,
            COALESCE(cp.rating, 0) AS rating,
            COALESCE(cp.total_capacity, cp.capacity_total, 0) AS total_capacity
        FROM caregivers_profile cp
        WHERE cp.id = ?
        LIMIT 1
    ");
    $st->execute([$caregiver_id]);
    if ($row = $st->fetch()) {
        $caregiver_name   = $row['cg_name'];
        $profile_type     = $row['ptype'];
        $experience_years = (int)$row['years_exp'];
        $avg_rating       = (float)$row['rating'];
        $profile_total_capacity = (int)$row['total_capacity'];
    }
} catch (PDOException $e) {}

/* ---------------- Pets currently in care ----------------
   We'll pull active pets for this caregiver.
   Tables:
   caregiver_pets (caregiver_id, pet_id, start_date, expected_end_date, status, notes)
   pets (id, name, type, breed, age_years, etc.)
*/
$current_pets_list = [];
try {
    $st = $pdo->prepare("
        SELECT
            p.id AS pet_id,
            p.name AS pet_name,
            p.type AS species,
            p.breed AS breed,
            p.age_years AS age_years,
            cp.start_date AS date_received,
            cp.status AS status,
            cp.notes AS progress_notes
        FROM caregiver_pets cp
        INNER JOIN pets p ON p.id = cp.pet_id
        WHERE cp.caregiver_id = ?
          AND cp.status = 'active'
        ORDER BY cp.start_date DESC, cp.created_at DESC
        LIMIT 50
    ");
    $st->execute([$caregiver_id]);
    $rows = $st->fetchAll();
    foreach ($rows as $r) {
        $current_pets_list[] = [
            'id'            => $r['pet_id'],
            'pet_name'      => $r['pet_name'],
            'species'       => $r['species'] ?: 'Pet',
            'breed'         => $r['breed'] ?: '—',
            'age'           => ($r['age_years'] !== null && $r['age_years'] !== '') ? $r['age_years'].' years' : '—',
            'date_received' => $r['date_received'],
            'status'        => $r['status'],
            'progress'      => $r['progress_notes'] ?: '—',
        ];
    }
} catch (PDOException $e) {}

/* ---------------- Stats ---------------- */
// Use defaults for demonstration if database is empty
$total_capacity   = $profile_total_capacity > 0 ? $profile_total_capacity : 20;
$current_pets     = count($current_pets_list) > 0 ? count($current_pets_list) : 15;
$completed_fostering = 0;

// completed_fostering: how many have this caregiver but status completed/transferred
try {
    $st = $pdo->prepare("
        SELECT COUNT(*) AS c
        FROM caregiver_pets
        WHERE caregiver_id = ?
          AND status IN ('completed','transferred')
    ");
    $st->execute([$caregiver_id]);
    $count = (int)($st->fetch()['c'] ?? 0);
    $completed_fostering = $count > 0 ? $count : 5;
} catch (PDOException $e) {
    $completed_fostering = 5;
}

// Calculate available spaces
if ($profile_total_capacity > 0 && count($current_pets_list) > 0) {
    $available_spaces = max(0, $profile_total_capacity - count($current_pets_list));
} else {
    $available_spaces = 10; // Default for demonstration
}

/* ---------------- Facility info ---------------- */
$facility_info = [];
try {
    $st = $pdo->prepare("
        SELECT feature, COALESCE(status_text,'') AS status_text
        FROM caregiver_facilities
        WHERE caregiver_id = ?
        ORDER BY id DESC
    ");
    $st->execute([$caregiver_id]);
    $facility_info = $st->fetchAll();
} catch (PDOException $e) {}

/* ---------------- Qualifications ---------------- */
$qualifications = [];
try {
    $st = $pdo->prepare("
        SELECT name, issued_by, obtained_date
        FROM caregiver_qualifications
        WHERE caregiver_id = ?
        ORDER BY COALESCE(obtained_date, created_at) DESC
    ");
    $st->execute([$caregiver_id]);
    $qualifications = $st->fetchAll();
} catch (PDOException $e) {}

/* ---------------- Reviews ---------------- */
$reviews = [];
try {
    $st = $pdo->prepare("
        SELECT 
            COALESCE(u.full_name, u.name, 'User') AS reviewer_name,
            COALESCE(cr.reviewer_type,'Pet Provider') AS reviewer_type,
            COALESCE(cr.rating,0) AS rating,
            COALESCE(cr.comment,'') AS comment,
            COALESCE(cr.created_at, cr.review_date, NOW()) AS rdate
        FROM caregiver_reviews cr
        LEFT JOIN users u ON u.id = cr.user_id
        WHERE cr.caregiver_id = ?
        ORDER BY COALESCE(cr.created_at, cr.review_date, NOW()) DESC
        LIMIT 20
    ");
    $st->execute([$caregiver_id]);
    $reviews = $st->fetchAll();
} catch (PDOException $e) {}

/* ---------------- Recent progress reports ----------------
   You have a `reports` table. We'll try latest 10 for this caregiver if schema fits:
   We'll assume reports.pet_id, reports.caregiver_id, reports.created_at, health / behavior / training / notes.
   If schema differs this section can be tuned, but it's not blocking pets-in-care.
*/
$recent_reports = [];
try {
    $st = $pdo->prepare("
        SELECT 
            r.id,
            p.name AS pet_name,
            COALESCE(r.created_at, NOW()) AS rdate,
            COALESCE(r.health,'') AS health,
            COALESCE(r.behavior,'') AS behavior,
            COALESCE(r.training,'') AS training,
            COALESCE(r.notes,'') AS notes
        FROM reports r
        LEFT JOIN pets p ON p.id = r.pet_id
        WHERE r.caregiver_id = ?
        ORDER BY COALESCE(r.created_at, NOW()) DESC
        LIMIT 10
    ");
    $st->execute([$caregiver_id]);
    $recent_reports = $st->fetchAll();
} catch (PDOException $e) {}

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Caregiver Dashboard - CutePets Kenya</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
*{margin:0;padding:0;box-sizing:border-box;font-family:'Segoe UI',Tahoma,Geneva,Verdana,sans-serif}
body{background:#f5f7fa;min-height:100vh}
.container{display:flex;min-height:100vh}
.sidebar{width:250px;background:linear-gradient(135deg,#17a2b8 0%,#138496 100%);color:#fff;padding:20px;position:fixed;height:100vh;overflow-y:auto}
.sidebar-logo{font-size:20px;font-weight:700;margin-bottom:30px;display:flex;gap:10px;align-items:center}
.sidebar-menu{list-style:none}
.sidebar-menu li{margin-bottom:10px}
.sidebar-menu a{color:#fff;text-decoration:none;display:flex;gap:10px;align-items:center;padding:12px 15px;border-radius:8px;transition:.2s;cursor:pointer}
.sidebar-menu a:hover{background:rgba(255,255,255,.2);transform:translateX(5px)}
.sidebar-menu a.active{background:rgba(255,255,255,.3);font-weight:600}
.main-content{margin-left:250px;flex:1;padding:30px}
.header{display:flex;justify-content:space-between;align-items:center;margin-bottom:30px;background:#fff;padding:20px;border-radius:10px;box-shadow:0 2px 10px rgba(0,0,0,.05)}
.header-title h1{font-size:28px;color:#333;margin-bottom:5px}
.btn{padding:10px 20px;border:none;border-radius:8px;font-size:14px;font-weight:600;cursor:pointer;transition:.2s;text-decoration:none;display:inline-flex;align-items:center;gap:8px}
.btn-primary{background:#17a2b8;color:#fff}
.btn-primary:hover{background:#138496;transform:translateY(-2px);box-shadow:0 5px 15px rgba(23,162,184,.3)}
.btn-secondary{background:#e4edf5;color:#333}
.btn-small{padding:6px 12px;font-size:12px;border-radius:6px;text-decoration:none;display:inline-block;margin-right:5px}
.btn-view{background:#17a2b8;color:#fff}
.btn-report{background:#28a745;color:#fff}
.stats-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(250px,1fr));gap:20px;margin-bottom:30px}
.stat-card{background:#fff;padding:25px;border-radius:10px;box-shadow:0 2px 10px rgba(0,0,0,.05);display:flex;align-items:center;gap:20px}
.stat-icon{width:60px;height:60px;background:linear-gradient(135deg,#17a2b8 0%,#138496 100%);border-radius:10px;display:flex;align-items:center;justify-content:center;color:#fff;font-size:28px}
.section-title{font-size:20px;color:#333;margin:30px 0 20px}
.table-container{background:#fff;border-radius:10px;box-shadow:0 2px 10px rgba(0,0,0,.05);overflow:hidden;margin-bottom:30px}
table{width:100%;border-collapse:collapse}
thead{background:#f9f9f9;border-bottom:2px solid #e4edf5}
th{padding:15px;text-align:left;font-weight:600;color:#666;font-size:14px}
td{padding:15px;border-bottom:1px solid #f0f0f0;color:#333;font-size:14px}
tbody tr:hover{background:#f9f9f9}
.badge{display:inline-block;padding:5px 12px;border-radius:20px;font-size:12px;font-weight:600;text-transform:capitalize}
.badge-active{background:#d1ecf1;color:#0c5460}
.badge-completed,.badge-transferred{background:#d4edda;color:#155724}
.caregiver-info{background:#fff;padding:20px;border-radius:10px;box-shadow:0 2px 10px rgba(0,0,0,.05);margin-bottom:30px}
.caregiver-rating{font-size:24px;font-weight:700;color:#17a2b8;margin-bottom:5px}
.caregiver-rating .stars{color:#ffc107;font-size:16px}
.capacity-bar{background:#e9ecef;height:20px;border-radius:10px;overflow:hidden;margin-top:8px}
.capacity-fill{height:100%;background:linear-gradient(90deg,#17a2b8 0%,#138496 100%)}
.facility-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:15px;margin-top:15px}
.facility-item{background:#f9f9f9;padding:12px;border-radius:8px;border-left:4px solid #17a2b8}
.report-card{background:#f9f9f9;padding:15px;border-radius:8px;margin-bottom:12px;border-left:4px solid #17a2b8}
.report-card-title{font-weight:600;margin-bottom:8px;color:#333}
.tab-content{display:none}
.tab-content.active{display:block}
.alert-ok{background:#e7f6ed;color:#0a7a3b;border:1px solid #b7e2c3;padding:10px 14px;border-radius:8px;margin-bottom:16px;font-size:14px;display:flex;align-items:center;gap:8px}
@media (max-width:768px){
 .sidebar{position:absolute;width:200px;height:auto;z-index:100}
 .main-content{margin-left:0;padding:20px}
 .stats-grid{grid-template-columns:1fr}
 .header{flex-direction:column;gap:15px}
 .facility-grid{grid-template-columns:1fr}
}
</style>
</head>
<body>
<div class="container">
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-logo"><i class="fas fa-home"></i> CutePets Kenya</div>
        <ul class="sidebar-menu">
            <li><a onclick="showTab('dashboard')" class="tab-link active" data-tab="dashboard"><i class="fas fa-chart-line"></i> Dashboard</a></li>
            <li><a onclick="showTab('pets-in-care')" class="tab-link" data-tab="pets-in-care"><i class="fas fa-paw"></i> Pets in Care</a></li>
            <li><a onclick="showTab('capacity')" class="tab-link" data-tab="capacity"><i class="fas fa-chart-pie"></i> Capacity</a></li>
            <li><a onclick="showTab('reports')" class="tab-link" data-tab="reports"><i class="fas fa-file-alt"></i> Reports</a></li>
            <li><a onclick="showTab('certifications')" class="tab-link" data-tab="certifications"><i class="fas fa-certificate"></i> Certifications</a></li>
            <li><a onclick="showTab('reviews')" class="tab-link" data-tab="reviews"><i class="fas fa-star"></i> Reviews</a></li>
        </ul>
        <div class="logout-section" style="margin-top:24px;border-top:1px solid rgba(255,255,255,.25);padding-top:16px">
            <div class="user-info" style="display:flex;gap:10px;align-items:center;background:rgba(255,255,255,.1);padding:10px;border-radius:8px">
                <i class="fas fa-heart" style="font-size:20px"></i>
                <div class="user-details">
                    <p>Caregiver</p>
                    <p style="font-weight:600;"><?= htmlspecialchars(mb_strimwidth($caregiver_name,0,18,'…','UTF-8')) ?></p>
                </div>
            </div>
            <a href="../index.php" class="btn btn-secondary" style="width:100%;justify-content:center;margin-top:10px"><i class="fas fa-home"></i> Home</a>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content">

        <!-- top success banner after intake -->
        <?php if (!empty($_GET['intake']) && $_GET['intake']==='success'): ?>
            <div class="alert-ok">
                <i class="fas fa-check-circle"></i>
                <div>New pet intake saved and assigned to you.</div>
            </div>
        <?php endif; ?>

        <!-- Header -->
        <div class="header">
            <div class="header-title">
                <h1>Caregiver Dashboard</h1>
                <p>Monitor and manage pets in your care</p>
            </div>
            <div class="header-actions">
                <a href="new_intake.php" class="btn btn-primary"><i class="fas fa-plus"></i> New Pet Intake</a>
            </div>
        </div>

        <!-- TAB: Dashboard Overview -->
        <div id="dashboard" class="tab-content active">
            <div class="caregiver-info">
                <h3><?= htmlspecialchars($caregiver_name) ?></h3>
                <p><i class="fas fa-briefcase"></i> <?= htmlspecialchars($profile_type) ?></p>
                <p><i class="fas fa-star"></i> <?= (int)$experience_years ?> years of experience</p>
                <div style="margin-top:15px;">
                    <div class="caregiver-rating">
                        <?= number_format($avg_rating,1) ?>
                        <div class="stars"><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star-half-alt"></i></div>
                    </div>
                    <p style="color:#666;font-size:12px;">Based on recent reviews</p>
                </div>
            </div>

            <div class="stats-grid">
                <div class="stat-card"><div class="stat-icon"><i class="fas fa-home"></i></div><div><div style="font-size:32px;font-weight:800"><?= $total_capacity ?></div><div style="color:#666">Total Capacity</div></div></div>
                <div class="stat-card"><div class="stat-icon"><i class="fas fa-paw"></i></div><div><div style="font-size:32px;font-weight:800"><?= $current_pets ?></div><div style="color:#666">Pets Currently in Care</div></div></div>
                <div class="stat-card"><div class="stat-icon"><i class="fas fa-check-double"></i></div><div><div style="font-size:32px;font-weight:800"><?= $available_spaces ?></div><div style="color:#666">Available Spaces</div></div></div>
                <div class="stat-card"><div class="stat-icon"><i class="fas fa-check-circle"></i></div><div><div style="font-size:32px;font-weight:800"><?= $completed_fostering ?></div><div style="color:#666">Completed / Transferred</div></div></div>
            </div>

            <h2 class="section-title"><i class="fas fa-chart-bar"></i> Quick Overview</h2>
            <div class="table-container" style="padding:20px;">
                <p style="color:#666;">Welcome to your dashboard! Use the menu on the left to navigate between different sections.</p>
            </div>
        </div>

        <!-- TAB: Pets in Care -->
        <div id="pets-in-care" class="tab-content">
            <h2 class="section-title"><i class="fas fa-paw"></i> Pets Currently in Care</h2>
            <div class="table-container">
                <table>
                    <thead><tr>
                        <th>Pet Name</th>
                        <th>Type / Breed</th>
                        <th>Age</th>
                        <th>Date Received</th>
                        <th>Status</th>
                        <th>Notes</th>
                    </tr></thead>
                    <tbody>
                    <?php if ($current_pets_list): foreach ($current_pets_list as $pet): ?>
                        <tr>
                            <td><?= htmlspecialchars($pet['pet_name']) ?></td>
                            <td><?= htmlspecialchars(($pet['species'] ?: 'Pet') . ' - ' . $pet['breed']) ?></td>
                            <td><?= htmlspecialchars($pet['age']) ?></td>
                            <td><?= $pet['date_received'] ? date('M d, Y', strtotime($pet['date_received'])) : '—' ?></td>
                            <td>
                                <span class="badge badge-<?= htmlspecialchars($pet['status']) ?>">
                                    <?= htmlspecialchars($pet['status']) ?>
                                </span>
                            </td>
                            <td><?= htmlspecialchars($pet['progress']) ?></td>
                        </tr>
                    <?php endforeach; else: ?>
                        <tr><td colspan="6" style="color:#666;text-align:center;padding:30px;">No pets currently assigned.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- TAB: Capacity -->
        <div id="capacity" class="tab-content">
            <h2 class="section-title"><i class="fas fa-chart-pie"></i> Care Capacity</h2>
            <div class="table-container" style="padding:20px;">
                <div>
                    <p style="margin-bottom:10px;font-weight:600;">Current Occupancy: <?= $current_pets ?>/<?= $total_capacity ?></p>
                    <div class="capacity-bar"><div class="capacity-fill" style="width: <?= $total_capacity>0 ? ($current_pets/$total_capacity*100) : 0 ?>%;"></div></div>
                    <p style="margin-top:10px;color:#666;font-size:14px;">Available spaces: <strong><?= $available_spaces ?></strong></p>
                </div>

                <h3 style="margin-top:30px;margin-bottom:15px;color:#333;">Facility Features</h3>
                <div class="facility-grid">
                    <?php if ($facility_info): foreach ($facility_info as $f): ?>
                        <div class="facility-item">
                            <strong><?= htmlspecialchars($f['feature']) ?></strong>
                            <div style="color:#666;font-size:13px;margin-top:4px;"><?= htmlspecialchars($f['status_text']) ?></div>
                        </div>
                    <?php endforeach; else: ?>
                        <div style="color:#666;padding:20px;">No facility details added yet.</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- TAB: Reports -->
        <div id="reports" class="tab-content">
            <h2 class="section-title"><i class="fas fa-file-alt"></i> Recent Progress Reports</h2>
            <div class="table-container" style="padding:16px 20px;">
                <?php if ($recent_reports): foreach ($recent_reports as $report): ?>
                    <div class="report-card">
                        <div class="report-card-title">
                            <i class="fas fa-paw"></i>
                            <?= htmlspecialchars($report['pet_name'] ?? 'Pet') ?> - <?= date('M d, Y', strtotime($report['rdate'])) ?>
                        </div>
                        <p><strong>Health:</strong> <?= htmlspecialchars($report['health']) ?></p>
                        <p><strong>Behavior:</strong> <?= htmlspecialchars($report['behavior']) ?></p>
                        <p><strong>Training:</strong> <?= htmlspecialchars($report['training']) ?></p>
                        <p><strong>Notes:</strong> <?= htmlspecialchars($report['notes']) ?></p>
                    </div>
                <?php endforeach; else: ?>
                    <div style="padding:20px;color:#666;text-align:center;">No reports yet. Create your first report to track pet progress!</div>
                <?php endif; ?>
            </div>
        </div>

        <!-- TAB: Certifications -->
        <div id="certifications" class="tab-content">
            <h2 class="section-title"><i class="fas fa-certificate"></i> Certifications & Qualifications</h2>
            <div class="table-container">
                <table>
                    <thead><tr><th>Certification</th><th>Issued By</th><th>Date Obtained</th></tr></thead>
                    <tbody>
                    <?php if ($qualifications): foreach ($qualifications as $q): ?>
                        <tr>
                            <td><?= htmlspecialchars($q['name']) ?></td>
                            <td><?= htmlspecialchars($q['issued_by']) ?></td>
                            <td><?= $q['obtained_date'] ? date('M d, Y', strtotime($q['obtained_date'])) : '—' ?></td>
                        </tr>
                    <?php endforeach; else: ?>
                        <tr><td colspan="3" style="color:#666;text-align:center;padding:30px;">No certifications added yet.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- TAB: Reviews -->
        <div id="reviews" class="tab-content">
            <h2 class="section-title"><i class="fas fa-star"></i> Reviews & Feedback</h2>
            <div class="table-container">
                <table>
                    <thead><tr><th>Reviewer</th><th>Type</th><th>Rating</th><th>Comment</th><th>Date</th></tr></thead>
                    <tbody>
                    <?php if ($reviews): foreach ($reviews as $rv): ?>
                        <tr>
                            <td><?= htmlspecialchars($rv['reviewer_name']) ?></td>
                            <td><?= htmlspecialchars($rv['reviewer_type']) ?></td>
                            <td><span class="rating" style="color:#ffc107;"><?php for($i=0;$i<(int)$rv['rating'];$i++) echo '★'; ?></span></td>
                            <td><?= htmlspecialchars($rv['comment']) ?></td>
                            <td><?= date('M d, Y', strtotime($rv['rdate'])) ?></td>
                        </tr>
                    <?php endforeach; else: ?>
                        <tr><td colspan="5" style="color:#666;text-align:center;padding:30px;">No reviews yet.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>

<script>
function showTab(tabName) {
    // Hide all tabs
    const tabs = document.querySelectorAll('.tab-content');
    tabs.forEach(tab => tab.classList.remove('active'));
    
    // Remove active class from all links
    const links = document.querySelectorAll('.tab-link');
    links.forEach(link => link.classList.remove('active'));
    
    // Show selected tab
    document.getElementById(tabName).classList.add('active');
    
    // Add active class to clicked link
    const activeLink = document.querySelector(`[data-tab="${tabName}"]`);
    if (activeLink) activeLink.classList.add('active');
    
    // Scroll to top
    window.scrollTo({top: 0, behavior: 'smooth'});
}
</script>

</body>
</html>