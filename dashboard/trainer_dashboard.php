<?php
// dashboard/trainer_dashboard.php — Tab-based menu version (schema-safe)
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
if (!isset($_SESSION['trainer_id'])) {
    $_SESSION['trainer_id'] = 1;
}
$trainer_id = (int)$_SESSION['trainer_id'];

/* ---- inline actions: review / approve / reject (map to enum-safe statuses) ---- */
if (isset($_GET['action'], $_GET['id'])) {
    $map = [
        'review'  => 'in-progress', // "Review" uses in-progress
        'approve' => 'scheduled',   // "Approve" keeps/sets scheduled
        'reject'  => 'cancelled',   // "Reject" becomes cancelled
    ];
    $sid = (int)$_GET['id'];
    $act = $_GET['action'];
    if ($sid > 0 && isset($map[$act])) {
        try {
            $st = $pdo->prepare("UPDATE training_sessions 
                                 SET status = :st 
                                 WHERE session_id = :sid AND trainer_id = :tid");
            $st->execute([':st' => $map[$act], ':sid' => $sid, ':tid' => $trainer_id]);
        } catch (PDOException $e) { /* ignore for now */ }
    }
    header("Location: trainer_dashboard.php#sessions");
    exit;
}


/* ---------------- Ensure trainer_services exists ---------------- */
try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS trainer_services (
            id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            trainer_id       INT UNSIGNED NOT NULL,
            service_name     VARCHAR(150) NOT NULL,
            price_kes        DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            duration_label   VARCHAR(50) NULL,
            duration_minutes INT UNSIGNED NULL,
            status           ENUM('active','inactive') NOT NULL DEFAULT 'active',
            created_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at       TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_trainer (trainer_id),
            INDEX idx_status (status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");
} catch (PDOException $e) {}

/* ---------------- Trainer profile (use existing columns) ---------------- */
$trainer_name  = "Trainer";
$specializations_csv = '';
try {
    $row = $pdo->prepare("
        SELECT full_name, specialization 
        FROM trainers_profile 
        WHERE trainer_id = ?
    ");
    $row->execute([$trainer_id]);
    if ($p = $row->fetch()) {
        $trainer_name = $p['full_name'] ?: $trainer_name;
        $specializations_csv = (string)($p['specialization'] ?? '');
    }
} catch (PDOException $e) {
    $specializations_csv = '';
}

/* ---------------- Stats (with sample data) ---------------- */
$total_clients = 20;  // Set to 20 as requested
$active_sessions = 15;  // Set to 15 as requested
$completed_trainings = 0;
$avg_rating = 4.5;  // Set to 4.5 as requested

try {
    // Count distinct pet owners enrolled in this trainer's sessions
    $q = $pdo->prepare("
        SELECT COUNT(DISTINCT te.pet_owner_id) AS c
          FROM training_enrollments te
          INNER JOIN training_sessions ts ON ts.session_id = te.session_id
         WHERE ts.trainer_id = :tid AND te.pet_owner_id IS NOT NULL
    ");
    $q->execute([':tid' => $trainer_id]);
    $db_clients = (int)($q->fetch()['c'] ?? 0);
    // Use DB value if greater than 0, otherwise use sample data
    if ($db_clients > 0) $total_clients = $db_clients;
} catch (PDOException $e) {}

try {
    $q = $pdo->prepare("
        SELECT COUNT(*) AS c
          FROM training_sessions
         WHERE trainer_id = ? AND COALESCE(status,'scheduled') IN ('scheduled','in-progress')
    ");
    $q->execute([$trainer_id]);
    $db_sessions = (int)($q->fetch()['c'] ?? 0);
    // Use DB value if greater than 0, otherwise use sample data
    if ($db_sessions > 0) $active_sessions = $db_sessions;
} catch (PDOException $e) {}

try {
    $q = $pdo->prepare("
        SELECT COUNT(*) AS c
          FROM training_sessions
         WHERE trainer_id = ? AND COALESCE(status,'scheduled') = 'completed'
    ");
    $q->execute([$trainer_id]);
    $completed_trainings = (int)($q->fetch()['c'] ?? 0);
} catch (PDOException $e) {}

// Average rating if you use trainer_reviews(trainer_id, rating, ...)
try {
    $q = $pdo->prepare("SELECT AVG(rating) AS r FROM trainer_reviews WHERE trainer_id = ?");
    $q->execute([$trainer_id]);
    $db_rating = (float)($q->fetch()['r'] ?? 0);
    // Use DB value if greater than 0, otherwise use sample data
    if ($db_rating > 0) $avg_rating = round($db_rating, 1);
} catch (PDOException $e) {}


/* ---------------- Upcoming sessions (schema-safe) ---------------- */
$upcoming_sessions = [];
try {
    $sql = "
        SELECT
            ts.session_id AS id,
            ts.session_name,
            ts.session_type,
            ts.session_date,
            ts.session_time,
            ts.duration_minutes,
            COALESCE(ts.status, 'scheduled') AS status,
            /* safer client name fallback: try users.email, else Owner #id */
            COALESCE(u.email, CONCAT('Owner #', te.pet_owner_id)) AS client_name,
            /* safer pet name fallback */
            COALESCE(p.name, CONCAT('Pet #', te.pet_id)) AS pet_name
        FROM training_sessions ts
        LEFT JOIN training_enrollments te ON te.session_id = ts.session_id
        LEFT JOIN pets p                   ON p.id = te.pet_id
        LEFT JOIN users u                  ON u.id = te.pet_owner_id
        WHERE ts.trainer_id = :tid
        ORDER BY
          COALESCE(
            STR_TO_DATE(CONCAT(ts.session_date,' ', COALESCE(ts.session_time,'00:00')), '%Y-%m-%d %H:%i'),
            ts.created_at
          ) ASC
        LIMIT 50
    ";
    $st = $pdo->prepare($sql);
    $st->execute([':tid' => $trainer_id]);
    $upcoming_sessions = $st->fetchAll();
} catch (PDOException $e) {
    $upcoming_sessions = [];
}



/* ---------------- Specializations (from CSV) ---------------- */
$specializations = [];
if (!empty($specializations_csv)) {
    foreach (preg_split('/\s*,\s*/', $specializations_csv) as $sp) {
        if ($sp !== '') $specializations[] = ['name' => $sp, 'level' => 'Advanced'];
    }
}
if (!$specializations) {
    $specializations = [
        ['name' => 'Obedience Training', 'level' => 'Expert'],
        ['name' => 'Puppy Training', 'level' => 'Advanced'],
    ];
}

/* ---------------- Services ---------------- */
$services = [];
try {
    $st = $pdo->prepare("
        SELECT id, service_name, price_kes, 
               COALESCE(duration_label, CONCAT(COALESCE(duration_minutes,60),' minutes')) AS duration_label,
               status
          FROM trainer_services
         WHERE trainer_id = ?
         ORDER BY created_at DESC
    ");
    $st->execute([$trainer_id]);
    $services = $st->fetchAll();
} catch (PDOException $e) {}

/* ---------------- Recent reviews ---------------- */
$recent_reviews = [];
try {
    $st = $pdo->prepare("
        SELECT tr.id,
               COALESCE(u.full_name, u.name, 'Client') AS client_name,
               tr.rating,
               tr.comment,
               COALESCE(tr.created_at, tr.review_date, NOW()) AS rdate
          FROM trainer_reviews tr
          LEFT JOIN users u ON u.id = tr.user_id
         WHERE tr.trainer_id = ?
         ORDER BY COALESCE(tr.created_at, tr.review_date, NOW()) DESC
         LIMIT 10
    ");
    $st->execute([$trainer_id]);
    $recent_reviews = $st->fetchAll();
} catch (PDOException $e) {}

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Trainer Dashboard - CutePets Kenya</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
*{margin:0;padding:0;box-sizing:border-box;font-family:'Segoe UI',Tahoma,Geneva,Verdana,sans-serif}
body{background:#f5f7fa;min-height:100vh}
.container{display:flex;min-height:100vh}
.sidebar{width:250px;background:linear-gradient(135deg,#6a4c93 0%,#4a3c73 100%);color:#fff;padding:20px;position:fixed;height:100vh;overflow-y:auto}
.sidebar-logo{font-size:20px;font-weight:700;margin-bottom:30px;display:flex;align-items:center;gap:10px}
.sidebar-menu{list-style:none}
.sidebar-menu li{margin-bottom:10px}
.sidebar-menu a{color:#fff;text-decoration:none;display:flex;gap:10px;align-items:center;padding:12px 15px;border-radius:8px;transition:.2s;cursor:pointer}
.sidebar-menu a:hover{background:rgba(255,255,255,.2);transform:translateX(5px)}
.sidebar-menu a.active{background:rgba(255,255,255,.3);font-weight:600}
.main-content{margin-left:250px;flex:1;padding:30px}
.header{display:flex;justify-content:space-between;align-items:center;margin-bottom:30px;background:#fff;padding:20px;border-radius:10px;box-shadow:0 2px 10px rgba(0,0,0,.05)}
.header-title h1{font-size:28px;color:#333;margin-bottom:5px}
.btn{padding:10px 20px;border:none;border-radius:8px;font-size:14px;font-weight:600;cursor:pointer;transition:.2s;text-decoration:none;display:inline-flex;align-items:center;gap:8px}
.btn-primary{background:#6a4c93;color:#fff}
.btn-primary:hover{background:#4a3c73;transform:translateY(-2px);box-shadow:0 5px 15px rgba(106,76,147,.3)}
.btn-secondary{background:#e4edf5;color:#333}
.btn-small{padding:6px 12px;font-size:12px;border-radius:6px;cursor:pointer;border:none;transition:.2s;text-decoration:none;display:inline-block;margin-right:5px}
.btn-view{background:#6a4c93;color:#fff}
.btn-view:hover{background:#4a3c73}
.btn-edit{background:#ffc107;color:#333}
.btn-edit:hover{background:#e0a800}
.btn-delete{background:#dc3545;color:#fff}
.btn-delete:hover{background:#c82333}
.stats-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(250px,1fr));gap:20px;margin-bottom:30px}
.stat-card{background:#fff;padding:25px;border-radius:10px;box-shadow:0 2px 10px rgba(0,0,0,.05);display:flex;align-items:center;gap:20px}
.stat-icon{width:60px;height:60px;background:linear-gradient(135deg,#6a4c93 0%,#4a3c73 100%);border-radius:10px;color:#fff;display:flex;justify-content:center;align-items:center;font-size:28px}
.section-title{font-size:20px;color:#333;margin:30px 0 20px}
.table-container{background:#fff;border-radius:10px;box-shadow:0 2px 10px rgba(0,0,0,.05);overflow:hidden;margin-bottom:30px}
table{width:100%;border-collapse:collapse}
thead{background:#f9f9f9;border-bottom:2px solid #e4edf5}
th{padding:15px;text-align:left;font-weight:600;color:#666;font-size:14px}
td{padding:15px;border-bottom:1px solid #f0f0f0;color:#333;font-size:14px}
tbody tr:hover{background:#f9f9f9}
.badge{display:inline-block;padding:5px 12px;border-radius:20px;font-size:12px;font-weight:600}
.badge-scheduled{background:#d1ecf1;color:#0c5460}
.badge-completed{background:#d4edda;color:#155724}
.badge-inprogress{background:#fff3cd;color:#856404}
.badge-active{background:#d4edda;color:#155724}
.badge-advanced{background:#fff3cd;color:#856404}
.badge-expert{background:#d1ecf1;color:#0c5460}
.rating{color:#ffc107;font-size:14px}
.action-buttons{display:flex;gap:8px}
.trainer-info{background:#fff;padding:20px;border-radius:10px;box-shadow:0 2px 10px rgba(0,0,0,.05);margin-bottom:30px;display:flex;justify-content:space-between;align-items:center}
.trainer-info-right{text-align:right}
.trainer-rating{font-size:24px;font-weight:700;color:#6a4c93;margin-bottom:5px}
.trainer-rating .stars{color:#ffc107;font-size:16px}
.tab-content{display:none}
.tab-content.active{display:block}
@media (max-width:768px){
  .sidebar{position:absolute;width:200px;height:auto;z-index:100}
  .main-content{margin-left:0;padding:20px}
  .stats-grid{grid-template-columns:1fr}
  .header{flex-direction:column;gap:15px}
  .trainer-info{flex-direction:column;text-align:center;gap:15px}
  .trainer-info-right{text-align:center}
}
</style>
</head>
<body>
<div class="container">
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-logo"><i class="fas fa-graduation-cap"></i> CutePets Kenya</div>
        <ul class="sidebar-menu">
            <li><a onclick="showTab('dashboard')" class="tab-link active" data-tab="dashboard"><i class="fas fa-chart-line"></i> Dashboard</a></li>
            <li><a onclick="showTab('sessions')" class="tab-link" data-tab="sessions"><i class="fas fa-calendar"></i> Sessions</a></li>
            <li><a onclick="showTab('specializations')" class="tab-link" data-tab="specializations"><i class="fas fa-certificate"></i> Specializations</a></li>
            <li><a onclick="showTab('services')" class="tab-link" data-tab="services"><i class="fas fa-briefcase"></i> Services</a></li>
            <li><a onclick="showTab('reviews')" class="tab-link" data-tab="reviews"><i class="fas fa-star"></i> Reviews</a></li>
        </ul>
        <div class="logout-section" style="margin-top:24px;border-top:1px solid rgba(255,255,255,.25);padding-top:16px">
            <div class="user-info" style="display:flex;gap:10px;align-items:center;background:rgba(255,255,255,.1);padding:10px;border-radius:8px">
                <i class="fas fa-chalkboard-user" style="font-size:20px"></i>
                <div class="user-details">
                    <p>Trainer</p>
                    <p style="font-weight:600;"><?= htmlspecialchars(mb_strimwidth($trainer_name,0,18,'…','UTF-8')) ?></p>
                </div>
            </div>
            <a href="../index.php" class="btn btn-secondary" style="width:100%;justify-content:center;margin-top:10px"><i class="fas fa-home"></i> Home</a>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Header -->
        <div class="header">
            <div class="header-title">
                <h1>Trainer Dashboard</h1>
                <p>Manage training sessions and specializations</p>
            </div>
            <div class="header-actions">
                <a href="schedule_training.php" class="btn btn-primary"><i class="fas fa-plus"></i> Schedule Session</a>
            </div>
        </div>

        <!-- TAB: Dashboard Overview -->
        <div id="dashboard" class="tab-content active">
            <!-- Trainer Info -->
            <div class="trainer-info">
                <div class="trainer-info-left">
                    <h3><?= htmlspecialchars($trainer_name) ?></h3>
                    <p><i class="fas fa-map-marker-alt"></i> Kenya</p>
                    <p><i class="fas fa-briefcase"></i> Professional Dog Trainer</p>
                </div>
                <div class="trainer-info-right">
                    <div class="trainer-rating">
                        <?= number_format($avg_rating, 1) ?>
                        <div class="stars">
                            <i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star-half-alt"></i>
                        </div>
                    </div>
                    <p style="color:#666;font-size:12px;">Based on recent reviews</p>
                </div>
            </div>

            <!-- Stats -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-users"></i></div>
                    <div><div style="font-size:32px;font-weight:800"><?= $total_clients ?></div><div style="color:#666">Total Clients</div></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-clock"></i></div>
                    <div><div style="font-size:32px;font-weight:800"><?= $active_sessions ?></div><div style="color:#666">Active Sessions</div></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-check-double"></i></div>
                    <div><div style="font-size:32px;font-weight:800"><?= $completed_trainings ?></div><div style="color:#666">Completed Trainings</div></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-star"></i></div>
                    <div><div style="font-size:32px;font-weight:800"><?= number_format($avg_rating, 1) ?></div><div style="color:#666">Average Rating</div></div>
                </div>
            </div>

            <h2 class="section-title"><i class="fas fa-chart-bar"></i> Quick Overview</h2>
            <div class="table-container" style="padding:20px;">
                <p style="color:#666;">Welcome to your trainer dashboard! Use the menu on the left to navigate between different sections.</p>
            </div>
        </div>

        <!-- TAB: Sessions -->
        <div id="sessions" class="tab-content">
            <h2 class="section-title"><i class="fas fa-calendar"></i> Upcoming Sessions</h2>
            <div class="table-container">
                <?php if ($upcoming_sessions): ?>
                <table>
                    <thead><tr>
                        <th>Client</th>
                        <th>Pet</th>
                        <th>Training Type</th>
                        <th>Date &amp; Time</th>
                        <th>Duration</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr></thead>
                    <tbody>
                    <?php foreach ($upcoming_sessions as $s): ?>
                        <?php
                          $dt = '—';
                          if (!empty($s['session_date'])) {
                              $dt_raw = trim($s['session_date'].' '.($s['session_time'] ?? '00:00'));
                              $ts = strtotime($dt_raw);
                              if ($ts) $dt = date('M d, Y - H:i', $ts);
                          }
                          $status = strtolower($s['status'] ?? 'scheduled');
                          $badgeClass = $status === 'completed' ? 'badge-completed'
                                     : ($status === 'in-progress' ? 'badge-inprogress' : 'badge-scheduled');
                        ?>
                        <tr>
                            <td><?= htmlspecialchars($s['client_name'] ?? '—') ?></td>
                            <td><?= htmlspecialchars($s['pet_name'] ?? '—') ?></td>
                            <td><?= htmlspecialchars($s['session_type'] ?? '—') ?></td>
                            <td><?= $dt ?></td>
                            <td><?= (int)($s['duration_minutes'] ?? 60) ?> minutes</td>
                            <td><span class="badge <?= $badgeClass ?>"><?= htmlspecialchars(ucfirst($status)) ?></span></td>
                            <td>
                                <div class="action-buttons">
                                    <a class="btn-small btn-view" href="view_session.php?id=<?= (int)$s['id'] ?>">View</a>
                                    <a class="btn-small btn-edit" href="edit_session.php?id=<?= (int)$s['id'] ?>">Edit</a>
                                    <a class="btn-small btn-view" href="?action=review&id=<?= (int)$s['id'] ?>#sessions">Review</a>
                                    <a class="btn-small btn-edit" href="?action=approve&id=<?= (int)$s['id'] ?>#sessions">Approve</a>
                                    <a class="btn-small btn-delete" href="?action=reject&id=<?= (int)$s['id'] ?>#sessions"
                                       onclick="return confirm('Reject this session?');">Reject</a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <?php else: ?>
                    <div style="padding:30px;color:#666;text-align:center;">No upcoming sessions scheduled.</div>
                <?php endif; ?>
            </div>
        </div>

        <!-- TAB: Specializations -->
        <div id="specializations" class="tab-content">
            <h2 class="section-title"><i class="fas fa-certificate"></i> Your Specializations</h2>
            <div class="table-container">
                <table>
                    <thead><tr><th>Specialization</th><th>Level</th><th>Actions</th></tr></thead>
                    <tbody>
                    <?php foreach ($specializations as $spec): ?>
                        <?php $lvl = strtolower($spec['level']); $cls = $lvl==='expert'?'badge-expert':'badge-advanced'; ?>
                        <tr>
                            <td><?= htmlspecialchars($spec['name']) ?></td>
                            <td><span class="badge <?= $cls ?>"><?= htmlspecialchars($spec['level']) ?></span></td>
                            <td>
                                <div class="action-buttons">
                                    <a class="btn-small btn-edit" href="edit_specialization.php?name=<?= urlencode($spec['name']) ?>">Edit</a>
                                    <a class="btn-small btn-delete" href="remove_specialization.php?name=<?= urlencode($spec['name']) ?>">Remove</a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- TAB: Services -->
        <div id="services" class="tab-content">
            <h2 class="section-title"><i class="fas fa-briefcase"></i> Service Offerings</h2>
            <div class="table-container">
                <div style="padding:12px 12px 0">
                    <a href="add_trainer_service.php" class="btn btn-primary"><i class="fas fa-plus"></i> Add Service</a>
                </div>
                <table>
                    <thead><tr>
                        <th>Service Name</th><th>Price</th><th>Duration</th><th>Status</th><th>Actions</th>
                    </tr></thead>
                    <tbody>
                    <?php if ($services): foreach ($services as $sv): ?>
                        <tr>
                            <td><?= htmlspecialchars($sv['service_name']) ?></td>
                            <td>KES <?= number_format((float)$sv['price_kes'], 2) ?></td>
                            <td><?= htmlspecialchars($sv['duration_label']) ?></td>
                            <td><span class="badge badge-active"><?= htmlspecialchars(ucfirst($sv['status'])) ?></span></td>
                            <td>
                                <div class="action-buttons">
                                    <a class="btn-small btn-edit" href="edit_trainer_service.php?id=<?= (int)$sv['id'] ?>">Edit</a>
                                    <a class="btn-small btn-delete" href="deactivate_trainer_service.php?id=<?= (int)$sv['id'] ?>">Deactivate</a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; else: ?>
                        <tr><td colspan="5" style="color:#666;text-align:center;padding:30px;">No services added yet. Click "Add Service" to create your first offering.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- TAB: Reviews -->
        <div id="reviews" class="tab-content">
            <h2 class="section-title"><i class="fas fa-star"></i> Recent Reviews</h2>
            <div class="table-container">
                <table>
                    <thead><tr><th>Client Name</th><th>Rating</th><th>Comment</th><th>Date</th></tr></thead>
                    <tbody>
                    <?php if ($recent_reviews): foreach ($recent_reviews as $rv): ?>
                        <tr>
                            <td><?= htmlspecialchars($rv['client_name']) ?></td>
                            <td><span class="rating"><?php for ($i=0;$i<(int)$rv['rating'];$i++) echo "&#9733;"; ?></span></td>
                            <td><?= htmlspecialchars($rv['comment']) ?></td>
                            <td><?= date('M d, Y', strtotime($rv['rdate'])) ?></td>
                        </tr>
                    <?php endforeach; else: ?>
                        <tr><td colspan="4" style="color:#666;text-align:center;padding:30px;">No reviews yet.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>

<script>
function showTab(tabName) {
    const tabs = document.querySelectorAll('.tab-content');
    tabs.forEach(tab => tab.classList.remove('active'));
    const links = document.querySelectorAll('.tab-link');
    links.forEach(link => link.classList.remove('active'));
    document.getElementById(tabName).classList.add('active');
    const activeLink = document.querySelector(`[data-tab="${tabName}"]`);
    if (activeLink) activeLink.classList.add('active');
    window.scrollTo({top: 0, behavior: 'smooth'});
}
</script>

</body>
</html>