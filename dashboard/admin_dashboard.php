<?php
// admin_dashboard.php — Enhanced with dynamic filtering and menu navigation
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

/* ================================
   DB
==================================*/
function db() {
    $host = "localhost";
    $db   = "cutepets_kenya";
    $user = "root";
    $pass = "";
    try {
        return new PDO("mysql:host={$host};dbname={$db};charset=utf8mb4", $user, $pass, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    } catch (PDOException $e) {
        die("DB connection failed: ".$e->getMessage());
    }
}
$pdo = db();

/* Small helpers */
function fetchOne(PDO $pdo, string $sql, array $args = [], $default = 0) {
    try {
        $st = $pdo->prepare($sql);
        $st->execute($args);
        $v = $st->fetchColumn();
        return $v !== false ? $v : $default;
    } catch (Throwable $e) { return $default; }
}
function fetchAll(PDO $pdo, string $sql, array $args = [], $default = []) {
    try {
        $st = $pdo->prepare($sql);
        $st->execute($args);
        return $st->fetchAll();
    } catch (Throwable $e) { return $default; }
}

/* ================================
   Get filter parameters
==================================*/
$date_from = $_GET['date_from'] ?? date('Y-m-d', strtotime('-30 days'));
$date_to = $_GET['date_to'] ?? date('Y-m-d');
$status_filter = $_GET['status'] ?? '';
$role_filter = $_GET['role'] ?? '';
$type_filter = $_GET['type'] ?? '';
$limit = (int)($_GET['limit'] ?? 10);

/* ================================
   1) USER MANAGEMENT
==================================*/
$total_users = fetchOne($pdo, "SELECT COUNT(*) FROM users");
$role_counts_raw = fetchAll($pdo, "SELECT role, COUNT(*) c FROM users GROUP BY role");

$role_counts = [
    'pet_seekers'    => 20,
    'pet_providers'  => 15,
    'caregivers'     => 10,
    'vets'           => 8,
    'trainers'       => 8,
    'admins'         => 1,
];
foreach ($role_counts_raw as $r) {
    $role = strtolower($r['role'] ?? '');
    $c    = (int)($r['c'] ?? 0);
    if ($role === 'pet_seeker')     $role_counts['pet_seekers']   += $c;
    elseif ($role === 'pet_provider') $role_counts['pet_providers'] += $c;
    elseif ($role === 'caregiver')  $role_counts['caregivers']    += $c;
    elseif ($role === 'veterinarian') $role_counts['vets']        += $c;
    elseif ($role === 'trainer')    $role_counts['trainers']      += $c;
    elseif ($role === 'admin')      $role_counts['admins']        += $c;
}

// Recent users with filters
$user_sql = "
    SELECT 
        id,
        COALESCE(full_name, name, username, email) AS name,
        email,
        role,
        COALESCE(status, account_status, 'active') AS status,
        COALESCE(created_at, registered_at, NOW()) AS joined
    FROM users
    WHERE COALESCE(created_at, registered_at, NOW()) BETWEEN ? AND ?
";
$user_params = [$date_from, $date_to . ' 23:59:59'];
if ($role_filter) {
    $user_sql .= " AND role = ?";
    $user_params[] = $role_filter;
}
if ($status_filter) {
    $user_sql .= " AND COALESCE(status, account_status, 'active') = ?";
    $user_params[] = $status_filter;
}
$user_sql .= " ORDER BY COALESCE(created_at, registered_at, NOW()) DESC LIMIT ?";
$user_params[] = $limit;
$recent_users = fetchAll($pdo, $user_sql, $user_params);

/* ================================
   2) PET DATA
==================================*/
$total_pets   = fetchOne($pdo, "SELECT COUNT(*) FROM pets");
$available    = fetchOne($pdo, "SELECT COUNT(*) FROM pets WHERE LOWER(status) = 'available'");
$pending_pets = fetchOne($pdo, "SELECT COUNT(*) FROM pets WHERE LOWER(status) = 'pending'");
$adopted      = fetchOne($pdo, "SELECT COUNT(*) FROM pets WHERE LOWER(status) = 'adopted'");

// Recent pets with filters
$pet_sql = "
    SELECT 
        p.id, p.name, 
        COALESCE(p.species, 'Pet') AS species,
        COALESCE(p.breed, '') AS breed,
        COALESCE(p.age_years, NULL) AS age_years,
        COALESCE(p.status, 'available') AS status,
        COALESCE(pp.organization_name, pp.name, 'Provider') AS provider,
        COALESCE(p.created_at, NOW()) AS created
    FROM pets p
    LEFT JOIN pet_providers_profile pp ON pp.id = p.provider_id
    WHERE COALESCE(p.created_at, NOW()) BETWEEN ? AND ?
";
$pet_params = [$date_from, $date_to . ' 23:59:59'];
if ($status_filter) {
    $pet_sql .= " AND LOWER(p.status) = ?";
    $pet_params[] = strtolower($status_filter);
}
$pet_sql .= " ORDER BY COALESCE(p.created_at, p.id) DESC LIMIT ?";
$pet_params[] = $limit;
$recent_pets = fetchAll($pdo, $pet_sql, $pet_params);

/* ================================
   3) ORGANIZATION VERIFICATION
==================================*/
$org_sql = "
    SELECT id, COALESCE(organization_name,name) AS name, 'Pet Provider' AS type,
           COALESCE(verification_status, status, 'verified') AS status,
           NULL AS rating,
           COALESCE(created_at, updated_at, NOW()) AS created
    FROM pet_providers_profile
    WHERE COALESCE(created_at, updated_at, NOW()) BETWEEN ? AND ?
";
$org_params = [$date_from, $date_to . ' 23:59:59'];
if ($status_filter) {
    $org_sql .= " AND COALESCE(verification_status, status, 'verified') = ?";
    $org_params[] = $status_filter;
}

$org_sql2 = "
    SELECT id, COALESCE(organization_name,name) AS name, 'Veterinarian' AS type,
           COALESCE(verification_status, status, 'verified') AS status,
           NULL AS rating,
           COALESCE(created_at, updated_at, NOW()) AS created
    FROM veterinarians_profile
    WHERE COALESCE(created_at, updated_at, NOW()) BETWEEN ? AND ?
";
if ($status_filter) {
    $org_sql2 .= " AND COALESCE(verification_status, status, 'verified') = ?";
}

$org_sql3 = "
    SELECT id, COALESCE(organization_name,name) AS name, 'Trainer' AS type,
           COALESCE(verification_status, status, 'verified') AS status,
           NULL AS rating,
           COALESCE(created_at, updated_at, NOW()) AS created
    FROM trainers_profile
    WHERE COALESCE(created_at, updated_at, NOW()) BETWEEN ? AND ?
";
if ($status_filter) {
    $org_sql3 .= " AND COALESCE(verification_status, status, 'verified') = ?";
}

$org_sql4 = "
    SELECT id, COALESCE(organization_name,name) AS name, 'Caregiver' AS type,
           COALESCE(verification_status, status, 'pending') AS status,
           NULL AS rating,
           COALESCE(created_at, updated_at, NOW()) AS created
    FROM caregivers_profile
    WHERE COALESCE(created_at, updated_at, NOW()) BETWEEN ? AND ?
";
if ($status_filter) {
    $org_sql4 .= " AND COALESCE(verification_status, status, 'pending') = ?";
}

$orgs1 = fetchAll($pdo, $org_sql, $org_params);
$orgs2 = fetchAll($pdo, $org_sql2, $org_params);
$orgs3 = fetchAll($pdo, $org_sql3, $org_params);
$orgs4 = fetchAll($pdo, $org_sql4, $org_params);
$organizations = array_slice(array_merge($orgs1, $orgs2, $orgs3, $orgs4), 0, $limit);

/* ================================
   4) APPLICATIONS & BOOKINGS
==================================*/
$apps_adoption = fetchAll($pdo, "
    SELECT
        aa.id,
        'Adoption' AS type,
        COALESCE(u.full_name, u.email, 'User') AS applicant,
        p.name AS pet_or_service,
        COALESCE(aa.application_status, 'pending') AS status,
        COALESCE(aa.created_at, NOW()) AS date_at
    FROM adoption_applications aa
    LEFT JOIN users u ON u.id = aa.user_id
    LEFT JOIN pets p ON p.id = aa.pet_id
    WHERE COALESCE(aa.created_at, NOW()) BETWEEN ? AND ?
    ORDER BY date_at DESC
    LIMIT ?
", [$date_from, $date_to . ' 23:59:59', $limit]);

$apps_vet = fetchAll($pdo, "
    SELECT
        va.id,
        'Vet Appointment' AS type,
        COALESCE(u.full_name, va.owner_name, 'User') AS applicant,
        COALESCE(va.pet_name, 'Pet') AS pet_or_service,
        COALESCE(va.status, 'scheduled') AS status,
        COALESCE(va.created_at, va.appointment_date, NOW()) AS date_at
    FROM vet_appointments va
    LEFT JOIN users u ON u.id = va.user_id
    WHERE COALESCE(va.created_at, va.appointment_date, NOW()) BETWEEN ? AND ?
    ORDER BY date_at DESC
    LIMIT ?
", [$date_from, $date_to . ' 23:59:59', $limit]);

$apps_train = fetchAll($pdo, "
    SELECT
        te.id,
        'Training Session' AS type,
        COALESCE(u.full_name, 'User') AS applicant,
        COALESCE(ts.title, 'Training') AS pet_or_service,
        COALESCE(te.status, 'scheduled') AS status,
        COALESCE(te.created_at, NOW()) AS date_at
    FROM training_enrollments te
    LEFT JOIN users u ON u.id = te.user_id
    LEFT JOIN training_sessions ts ON ts.id = te.session_id
    WHERE COALESCE(te.created_at, NOW()) BETWEEN ? AND ?
    ORDER BY date_at DESC
    LIMIT ?
", [$date_from, $date_to . ' 23:59:59', $limit]);

$applications = array_slice(array_merge($apps_adoption, $apps_vet, $apps_train), 0, $limit);

/* ================================
   5) REVIEWS & RATINGS
==================================*/
$reviews = fetchAll($pdo, "
    SELECT rr.id,
           COALESCE(u.full_name, 'User') AS reviewer,
           rr.reviewee_type,
           rr.reviewee_id,
           rr.rating,
           rr.comment,
           rr.created_at
    FROM reviews_ratings rr
    LEFT JOIN users u ON u.id = rr.reviewer_user_id
    WHERE rr.created_at BETWEEN ? AND ?
    ORDER BY rr.created_at DESC
    LIMIT ?
", [$date_from, $date_to . ' 23:59:59', $limit]);

foreach ($reviews as &$rv) {
    $type = strtolower($rv['reviewee_type'] ?? '');
    $name = '—';
    if ($type === 'veterinarian') {
        $row = fetchAll($pdo, "SELECT COALESCE(organization_name,name) n FROM veterinarians_profile WHERE id = ? LIMIT 1", [$rv['reviewee_id']]);
        $name = $row[0]['n'] ?? $name;
        $rv['type'] = 'Veterinarian';
    } elseif ($type === 'trainer') {
        $row = fetchAll($pdo, "SELECT COALESCE(organization_name,name) n FROM trainers_profile WHERE id = ? LIMIT 1", [$rv['reviewee_id']]);
        $name = $row[0]['n'] ?? $name;
        $rv['type'] = 'Trainer';
    } elseif ($type === 'caregiver') {
        $row = fetchAll($pdo, "SELECT COALESCE(organization_name,name) n FROM caregivers_profile WHERE id = ? LIMIT 1", [$rv['reviewee_id']]);
        $name = $row[0]['n'] ?? $name;
        $rv['type'] = 'Caregiver';
    } elseif ($type === 'provider' || $type === 'pet_provider') {
        $row = fetchAll($pdo, "SELECT COALESCE(organization_name,name) n FROM pet_providers_profile WHERE id = ? LIMIT 1", [$rv['reviewee_id']]);
        $name = $row[0]['n'] ?? $name;
        $rv['type'] = 'Pet Provider';
    } else {
        $rv['type'] = ucfirst($rv['reviewee_type'] ?? '—');
    }
    $rv['reviewee'] = $name;
}
unset($rv);

/* ================================
   6) DISPUTES
==================================*/
$disputes = fetchAll($pdo, "
    SELECT 
        id,
        COALESCE(category, type, 'Issue') AS type,
        COALESCE(complainant, reporter_name, 'User') AS complainant,
        COALESCE(respondent, target_name, '—') AS respondent,
        COALESCE(status, 'open') AS status,
        COALESCE(created_at, NOW()) AS date_at
    FROM reports
    WHERE COALESCE(created_at, NOW()) BETWEEN ? AND ?
    ORDER BY date_at DESC
    LIMIT ?
", [$date_from, $date_to . ' 23:59:59', $limit]);

/* ================================
   7) CONTENT MODERATION
==================================*/
$moderation_queue = fetchAll($pdo, "
    SELECT 
        id,
        COALESCE(category, type, 'Content') AS type,
        COALESCE(content, details, description, '—') AS content,
        COALESCE(reporter_name, 'System') AS reported_by,
        COALESCE(status, 'pending') AS status,
        COALESCE(created_at, NOW()) AS date_at
    FROM reports
    WHERE COALESCE(created_at, NOW()) BETWEEN ? AND ?
    ORDER BY date_at DESC
    LIMIT ?
", [$date_from, $date_to . ' 23:59:59', $limit]);

/* ================================
   8) ANALYTICS
==================================*/
function ensureMonths($arr) {
    $out = [];
    for ($i = 5; $i >= 0; $i--) {
        $m = date('M', strtotime("-$i months"));
        $out[$m] = isset($arr[$m]) ? $arr[$m] : 0;
    }
    return $out;
}

$monthly_adoptions_rows = fetchAll($pdo, "
    SELECT DATE_FORMAT(COALESCE(created_at, NOW()), '%b') m, COUNT(*) c
    FROM adoption_applications
    WHERE application_status = 'approved'
      AND COALESCE(created_at, NOW()) >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    GROUP BY m
");
$monthly_adoptions = [];
foreach ($monthly_adoptions_rows as $r) $monthly_adoptions[$r['m']] = (int)$r['c'];

$user_growth_rows = fetchAll($pdo, "
    SELECT DATE_FORMAT(COALESCE(created_at, NOW()), '%b') m, COUNT(*) c
    FROM users
    WHERE COALESCE(created_at, NOW()) >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    GROUP BY m
");
$user_growth = [];
$running = 0;
foreach ($user_growth_rows as $r) {
    $running += (int)$r['c'];
    $user_growth[$r['m']] = $running;
}

$tx_rows = fetchAll($pdo, "
    SELECT DATE_FORMAT(COALESCE(created_at, NOW()), '%b') m, SUM(amount) s
    FROM transactions
    WHERE COALESCE(created_at, NOW()) >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    GROUP BY m
");
$transactions = [];
foreach ($tx_rows as $r) $transactions[$r['m']] = (int)($r['s'] ?? 0);

$monthly_adoptions = ensureMonths($monthly_adoptions);
$user_growth       = ensureMonths($user_growth);
$transactions      = ensureMonths($transactions);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - CutePets Kenya</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        *{margin:0;padding:0;box-sizing:border-box;font-family:'Segoe UI', Tahoma, Geneva, Verdana, sans-serif}
        body{background:#f5f7fa;min-height:100vh}
        .container{display:flex;min-height:100vh}
        .sidebar{width:260px;background:linear-gradient(135deg,#1f3a93 0%,#1a2f7c 100%);color:#fff;padding:20px;position:fixed;height:100vh;overflow-y:auto}
        .sidebar-logo{font-size:20px;font-weight:700;margin-bottom:30px;display:flex;align-items:center;gap:10px}
        .sidebar-section{margin-bottom:25px}
        .sidebar-section-title{font-size:11px;font-weight:700;text-transform:uppercase;color:rgba(255,255,255,.5);margin-bottom:10px;padding-left:15px}
        .sidebar-menu{list-style:none}
        .sidebar-menu li{margin-bottom:8px}
        .sidebar-menu a{color:#fff;text-decoration:none;display:flex;align-items:center;gap:10px;padding:10px 15px;border-radius:8px;transition:.2s;cursor:pointer}
        .sidebar-menu a:hover{background:rgba(255,255,255,.2);transform:translateX(5px)}
        .sidebar-menu a.active{background:rgba(255,255,255,.3)}
        .main-content{margin-left:260px;flex:1;padding:30px}
        .header{display:flex;justify-content:space-between;align-items:center;margin-bottom:30px;background:#fff;padding:20px;border-radius:10px;box-shadow:0 2px 10px rgba(0,0,0,.05)}
        .header-title h1{font-size:28px;color:#333;margin-bottom:5px}
        .filter-bar{background:#fff;padding:20px;border-radius:10px;box-shadow:0 2px 10px rgba(0,0,0,.05);margin-bottom:30px}
        .filter-row{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:15px;margin-bottom:15px}
        .filter-group{display:flex;flex-direction:column;gap:5px}
        .filter-group label{font-size:12px;font-weight:600;color:#666;text-transform:uppercase}
        .filter-group input, .filter-group select{padding:10px;border:1px solid #ddd;border-radius:8px;font-size:14px}
        .filter-actions{display:flex;gap:10px;justify-content:flex-end}
        .btn{padding:10px 20px;border:none;border-radius:8px;font-size:14px;font-weight:600;cursor:pointer;transition:.2s;text-decoration:none;display:inline-flex;align-items:center;gap:8px}
        .btn-primary{background:#1f3a93;color:#fff}
        .btn-primary:hover{background:#1a2f7c;transform:translateY(-2px);box-shadow:0 5px 15px rgba(31,58,147,.3)}
        .btn-secondary{background:#e4edf5;color:#333}
        .btn-secondary:hover{background:#d4dde5}
        .stats-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:15px;margin-bottom:30px}
        .stat-card{background:#fff;padding:20px;border-radius:10px;box-shadow:0 2px 10px rgba(0,0,0,.05);text-align:center}
        .stat-card h3{font-size:28px;color:#1f3a93;margin-bottom:5px}
        .stat-card p{color:#666;font-size:13px}
        .section{display:none;animation:fadeIn .3s}
        .section.active{display:block}
        @keyframes fadeIn{from{opacity:0}to{opacity:1}}
        .section-title{font-size:20px;color:#333;margin:30px 0 20px;display:flex;align-items:center;gap:10px}
        .table-container{background:#fff;border-radius:10px;box-shadow:0 2px 10px rgba(0,0,0,.05);overflow:hidden;margin-bottom:30px}
        table{width:100%;border-collapse:collapse;font-size:13px}
        thead{background:#f9f9f9;border-bottom:2px solid #e4edf5}
        th{padding:12px 15px;text-align:left;font-weight:600;color:#666}
        td{padding:12px 15px;border-bottom:1px solid #f0f0f0;color:#333}
        tbody tr:hover{background:#f9f9f9}
        .badge{display:inline-block;padding:4px 10px;border-radius:20px;font-size:11px;font-weight:600}
        .badge-active{background:#d4edda;color:#155724}
        .badge-verified{background:#d1ecf1;color:#0c5460}
        .badge-pending{background:#fff3cd;color:#856404}
        .badge-available{background:#d4edda;color:#155724}
        .badge-adopted{background:#d1ecf1;color:#0c5460}
        .badge-open{background:#f8d7da;color:#721c24}
        .badge-approved{background:#d4edda;color:#155724}
        .badge-rejected{background:#f8d7da;color:#721c24}
        .badge-scheduled{background:#cfe2ff;color:#084298}
        .action-buttons{display:flex;gap:5px}
        .btn-small{padding:4px 8px;font-size:11px;border-radius:4px;border:none;cursor:pointer;transition:.2s}
        .btn-view{background:#1f3a93;color:#fff}
        .btn-approve{background:#28a745;color:#fff}
        .btn-reject{background:#dc3545;color:#fff}
        .role-distribution{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:12px;margin:20px 0}
        .role-item{background:#f9f9f9;padding:15px;border-radius:8px;border-left:4px solid #1f3a93}
        .role-item strong{display:block;color:#333;margin-bottom:5px}
        .role-item span{color:#1f3a93;font-size:20px;font-weight:700}
        .empty-state{text-align:center;padding:40px;color:#999}
        .empty-state i{font-size:48px;margin-bottom:15px;opacity:.5}
        @media (max-width:768px){.sidebar{width:200px}.main-content{margin-left:0;padding:15px}.filter-row{grid-template-columns:1fr}}
    </style>
</head>
<body>
    <div class="container">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-logo">
                <i class="fas fa-shield-alt"></i> CutePets Admin
            </div>

            <div class="sidebar-section">
                <div class="sidebar-section-title">Dashboard</div>
                <ul class="sidebar-menu">
                    <li><a onclick="showSection('dashboard')" class="menu-link active" data-section="dashboard"><i class="fas fa-chart-line"></i> Overview</a></li>
                </ul>
            </div>

            <div class="sidebar-section">
                <div class="sidebar-section-title">Management</div>
                <ul class="sidebar-menu">
                    <li><a onclick="showSection('users')" class="menu-link" data-section="users"><i class="fas fa-users"></i> Users</a></li>
                    <li><a onclick="showSection('pets')" class="menu-link" data-section="pets"><i class="fas fa-paw"></i> Pets</a></li>
                    <li><a onclick="showSection('organizations')" class="menu-link" data-section="organizations"><i class="fas fa-building"></i> Organizations</a></li>
                    <li><a onclick="showSection('applications')" class="menu-link" data-section="applications"><i class="fas fa-file-alt"></i> Applications</a></li>
                </ul>
            </div>

            <div class="sidebar-section">
                <div class="sidebar-section-title">Moderation</div>
                <ul class="sidebar-menu">
                    <li><a onclick="showSection('reviews')" class="menu-link" data-section="reviews"><i class="fas fa-star"></i> Reviews</a></li>
                    <li><a onclick="showSection('disputes')" class="menu-link" data-section="disputes"><i class="fas fa-exclamation-triangle"></i> Disputes</a></li>
                    <li><a onclick="showSection('content')" class="menu-link" data-section="content"><i class="fas fa-flag"></i> Content</a></li>
                </ul>
            </div>

            <div class="sidebar-section">
                <div class="sidebar-section-title">Analytics</div>
                <ul class="sidebar-menu">
                    <li><a onclick="showSection('analytics')" class="menu-link" data-section="analytics"><i class="fas fa-bar-chart"></i> Reports</a></li>
                </ul>
            </div>

            <div class="logout-section" style="margin-top:auto;border-top:1px solid rgba(255,255,255,.2);padding-top:20px">
                <div style="display:flex;align-items:center;gap:10px;margin-bottom:15px;background:rgba(255,255,255,.1);padding:10px;border-radius:8px">
                    <i class="fas fa-user-shield" style="font-size:20px"></i>
                    <div>
                        <div style="font-size:12px">Administrator</div>
                        <div style="font-weight:600">Super Admin</div>
                    </div>
                </div>
                <a href="../index.php" class="btn btn-secondary" style="width:100%;justify-content:center;font-size:12px">
                    <i class="fas fa-home"></i> Home
                </a>
            </div>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Header -->
            <div class="header">
                <div class="header-title">
                    <h1 id="page-title">Dashboard Overview</h1>
                    <p style="color:#999;font-size:14px;margin-top:5px">Manage and monitor your platform</p>
                </div>
                <button class="btn btn-primary" onclick="document.getElementById('filterBar').style.display = document.getElementById('filterBar').style.display === 'none' ? 'block' : 'none'">
                    <i class="fas fa-filter"></i> Filters
                </button>
            </div>

            <!-- Filter Bar -->
            <div class="filter-bar" id="filterBar">
                <form method="GET" action="">
                    <div class="filter-row">
                        <div class="filter-group">
                            <label>Date From</label>
                            <input type="date" name="date_from" value="<?= htmlspecialchars($date_from) ?>">
                        </div>
                        <div class="filter-group">
                            <label>Date To</label>
                            <input type="date" name="date_to" value="<?= htmlspecialchars($date_to) ?>">
                        </div>
                        <div class="filter-group">
                            <label>Status</label>
                            <select name="status">
                                <option value="">All Statuses</option>
                                <option value="active" <?= $status_filter === 'active' ? 'selected' : '' ?>>Active</option>
                                <option value="pending" <?= $status_filter === 'pending' ? 'selected' : '' ?>>Pending</option>
                                <option value="verified" <?= $status_filter === 'verified' ? 'selected' : '' ?>>Verified</option>
                                <option value="available" <?= $status_filter === 'available' ? 'selected' : '' ?>>Available</option>
                                <option value="adopted" <?= $status_filter === 'adopted' ? 'selected' : '' ?>>Adopted</option>
                                <option value="approved" <?= $status_filter === 'approved' ? 'selected' : '' ?>>Approved</option>
                                <option value="rejected" <?= $status_filter === 'rejected' ? 'selected' : '' ?>>Rejected</option>
                            </select>
                        </div>
                        <div class="filter-group">
                            <label>Show Results</label>
                            <select name="limit">
                                <option value="5" <?= $limit === 5 ? 'selected' : '' ?>>5 Results</option>
                                <option value="10" <?= $limit === 10 ? 'selected' : '' ?>>10 Results</option>
                                <option value="25" <?= $limit === 25 ? 'selected' : '' ?>>25 Results</option>
                                <option value="50" <?= $limit === 50 ? 'selected' : '' ?>>50 Results</option>
                                <option value="100" <?= $limit === 100 ? 'selected' : '' ?>>100 Results</option>
                            </select>
                        </div>
                    </div>
                    <div class="filter-actions">
                        <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Apply Filters</button>
                        <a href="?" class="btn btn-secondary"><i class="fas fa-redo"></i> Reset</a>
                    </div>
                </form>
            </div>

            <!-- DASHBOARD SECTION -->
            <div class="section active" id="section-dashboard">
                <div class="stats-grid">
                    <div class="stat-card">
                        <h3><?= (int)$total_users ?></h3>
                        <p>Total Users</p>
                    </div>
                    <div class="stat-card">
                        <h3><?= (int)$total_pets ?></h3>
                        <p>Total Pets</p>
                    </div>
                    <div class="stat-card">
                        <h3><?= (int)$adopted ?></h3>
                        <p>Adoptions</p>
                    </div>
                    <div class="stat-card">
                        <h3><?= count($applications) ?></h3>
                        <p>Active Bookings</p>
                    </div>
                </div>

                <h2 class="section-title"><i class="fas fa-chart-bar"></i> Quick Stats</h2>
                <div class="stats-grid">
                    <div class="stat-card">
                        <h3><?= (int)$available ?></h3>
                        <p>Available Pets</p>
                    </div>
                    <div class="stat-card">
                        <h3><?= (int)$pending_pets ?></h3>
                        <p>Pending Pets</p>
                    </div>
                    <div class="stat-card">
                        <h3><?= count($reviews) ?></h3>
                        <p>Recent Reviews</p>
                    </div>
                    <div class="stat-card">
                        <h3><?= count($disputes) ?></h3>
                        <p>Open Disputes</p>
                    </div>
                </div>

                <h2 class="section-title"><i class="fas fa-users"></i> User Distribution</h2>
                <div class="table-container">
                    <div class="role-distribution">
                        <div class="role-item"><strong>Pet Seekers</strong><span><?= $role_counts['pet_seekers'] ?></span></div>
                        <div class="role-item"><strong>Pet Providers</strong><span><?= $role_counts['pet_providers'] ?></span></div>
                        <div class="role-item"><strong>Caregivers</strong><span><?= $role_counts['caregivers'] ?></span></div>
                        <div class="role-item"><strong>Veterinarians</strong><span><?= $role_counts['vets'] ?></span></div>
                        <div class="role-item"><strong>Trainers</strong><span><?= $role_counts['trainers'] ?></span></div>
                        <div class="role-item"><strong>Admins</strong><span><?= $role_counts['admins'] ?></span></div>
                    </div>
                </div>
            </div>

            <!-- USERS SECTION -->
            <div class="section" id="section-users">
                <h2 class="section-title"><i class="fas fa-users"></i> User Management</h2>
                <div class="table-container">
                    <?php if (empty($recent_users)): ?>
                        <div class="empty-state">
                            <i class="fas fa-users"></i>
                            <p>No users found for the selected filters</p>
                        </div>
                    <?php else: ?>
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Joined</th><th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_users as $u): ?>
                            <tr>
                                <td>#<?= $u['id'] ?></td>
                                <td><?= htmlspecialchars($u['name']) ?></td>
                                <td><?= htmlspecialchars($u['email']) ?></td>
                                <td><?= htmlspecialchars(ucfirst(str_replace('_',' ',$u['role'] ?? ''))) ?></td>
                                <td><span class="badge badge-<?= strtolower($u['status']) ?>"><?= ucfirst($u['status']) ?></span></td>
                                <td><?= date('M d, Y H:i', strtotime($u['joined'])) ?></td>
                                <td><div class="action-buttons"><button class="btn-small btn-view">View</button></div></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php endif; ?>
                </div>
            </div>

            <!-- PETS SECTION -->
            <div class="section" id="section-pets">
                <h2 class="section-title"><i class="fas fa-paw"></i> Pet Management</h2>
                <div class="table-container">
                    <?php if (empty($recent_pets)): ?>
                        <div class="empty-state">
                            <i class="fas fa-paw"></i>
                            <p>No pets found for the selected filters</p>
                        </div>
                    <?php else: ?>
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th><th>Pet Name</th><th>Species/Breed</th><th>Age</th><th>Status</th><th>Provider</th><th>Listed</th><th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_pets as $pet): ?>
                            <tr>
                                <td>#<?= $pet['id'] ?></td>
                                <td><?= htmlspecialchars($pet['name']) ?></td>
                                <td><?= htmlspecialchars(($pet['species'] ?: 'Pet') . ($pet['breed'] ? ' - '.$pet['breed'] : '')) ?></td>
                                <td><?= $pet['age_years'] !== null ? htmlspecialchars($pet['age_years']).' yrs' : '—' ?></td>
                                <td><span class="badge badge-<?= strtolower($pet['status']) ?>"><?= ucfirst($pet['status']) ?></span></td>
                                <td><?= htmlspecialchars($pet['provider']) ?></td>
                                <td><?= date('M d, Y', strtotime($pet['created'])) ?></td>
                                <td><div class="action-buttons"><button class="btn-small btn-view">View</button></div></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php endif; ?>
                </div>
            </div>

            <!-- ORGANIZATIONS SECTION -->
            <div class="section" id="section-organizations">
                <h2 class="section-title"><i class="fas fa-building"></i> Organization Verification</h2>
                <div class="table-container">
                    <?php if (empty($organizations)): ?>
                        <div class="empty-state">
                            <i class="fas fa-building"></i>
                            <p>No organizations found for the selected filters</p>
                        </div>
                    <?php else: ?>
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th><th>Organization</th><th>Type</th><th>Status</th><th>Rating</th><th>Created</th><th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($organizations as $org): ?>
                            <tr>
                                <td>#<?= $org['id'] ?></td>
                                <td><?= htmlspecialchars($org['name']) ?></td>
                                <td><?= htmlspecialchars($org['type']) ?></td>
                                <td><span class="badge badge-<?= strtolower($org['status']) ?>"><?= ucfirst($org['status']) ?></span></td>
                                <td><?= $org['rating'] ? htmlspecialchars($org['rating']).' ⭐' : 'N/A' ?></td>
                                <td><?= date('M d, Y', strtotime($org['created'])) ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <?php if (strtolower($org['status']) === 'pending'): ?>
                                            <button class="btn-small btn-approve">Verify</button>
                                            <button class="btn-small btn-reject">Reject</button>
                                        <?php else: ?>
                                            <button class="btn-small btn-view">View</button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php endif; ?>
                </div>
            </div>

            <!-- APPLICATIONS SECTION -->
            <div class="section" id="section-applications">
                <h2 class="section-title"><i class="fas fa-file-alt"></i> Applications & Bookings</h2>
                <div class="table-container">
                    <?php if (empty($applications)): ?>
                        <div class="empty-state">
                            <i class="fas fa-file-alt"></i>
                            <p>No applications found for the selected filters</p>
                        </div>
                    <?php else: ?>
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th><th>Type</th><th>Applicant</th><th>Pet/Service</th><th>Status</th><th>Date</th><th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($applications as $app): ?>
                            <tr>
                                <td>#<?= $app['id'] ?></td>
                                <td><?= htmlspecialchars($app['type']) ?></td>
                                <td><?= htmlspecialchars($app['applicant']) ?></td>
                                <td><?= htmlspecialchars($app['pet_or_service']) ?></td>
                                <td><span class="badge badge-<?= strtolower($app['status']) ?>"><?= ucfirst($app['status']) ?></span></td>
                                <td><?= date('M d, Y H:i', strtotime($app['date_at'])) ?></td>
                                <td><div class="action-buttons"><button class="btn-small btn-view">Review</button></div></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php endif; ?>
                </div>
            </div>

            <!-- REVIEWS SECTION -->
            <div class="section" id="section-reviews">
                <h2 class="section-title"><i class="fas fa-star"></i> Reviews & Ratings</h2>
                <div class="table-container">
                    <?php if (empty($reviews)): ?>
                        <div class="empty-state">
                            <i class="fas fa-star"></i>
                            <p>No reviews found for the selected filters</p>
                        </div>
                    <?php else: ?>
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th><th>Reviewer</th><th>Organization/Service</th><th>Type</th><th>Rating</th><th>Comment</th><th>Date</th><th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($reviews as $review): ?>
                            <tr>
                                <td>#<?= $review['id'] ?></td>
                                <td><?= htmlspecialchars($review['reviewer']) ?></td>
                                <td><?= htmlspecialchars($review['reviewee']) ?></td>
                                <td><?= htmlspecialchars($review['type']) ?></td>
                                <td><span style="color:#ffc107;"><?= str_repeat('★', (int)$review['rating']) ?></span></td>
                                <td><?= htmlspecialchars(mb_strimwidth($review['comment'] ?? '', 0, 50, '...')) ?></td>
                                <td><?= date('M d, Y', strtotime($review['created_at'])) ?></td>
                                <td><div class="action-buttons"><button class="btn-small btn-view">View</button></div></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php endif; ?>
                </div>
            </div>

            <!-- DISPUTES SECTION -->
            <div class="section" id="section-disputes">
                <h2 class="section-title"><i class="fas fa-exclamation-triangle"></i> Disputes & Issues</h2>
                <div class="table-container">
                    <?php if (empty($disputes)): ?>
                        <div class="empty-state">
                            <i class="fas fa-exclamation-triangle"></i>
                            <p>No disputes found for the selected filters</p>
                        </div>
                    <?php else: ?>
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th><th>Dispute Type</th><th>Complainant</th><th>Respondent</th><th>Status</th><th>Date</th><th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($disputes as $d): ?>
                            <tr>
                                <td>#<?= $d['id'] ?></td>
                                <td><?= htmlspecialchars($d['type']) ?></td>
                                <td><?= htmlspecialchars($d['complainant']) ?></td>
                                <td><?= htmlspecialchars($d['respondent']) ?></td>
                                <td><span class="badge badge-<?= strtolower($d['status']) ?>"><?= ucfirst($d['status']) ?></span></td>
                                <td><?= date('M d, Y H:i', strtotime($d['date_at'])) ?></td>
                                <td><div class="action-buttons"><button class="btn-small btn-view">Investigate</button></div></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php endif; ?>
                </div>
            </div>

            <!-- CONTENT MODERATION SECTION -->
            <div class="section" id="section-content">
                <h2 class="section-title"><i class="fas fa-flag"></i> Content Moderation Queue</h2>
                <div class="table-container">
                    <?php if (empty($moderation_queue)): ?>
                        <div class="empty-state">
                            <i class="fas fa-flag"></i>
                            <p>No content reports found for the selected filters</p>
                        </div>
                    <?php else: ?>
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th><th>Type</th><th>Content Preview</th><th>Reported By</th><th>Status</th><th>Date</th><th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($moderation_queue as $mod): ?>
                            <tr>
                                <td>#<?= $mod['id'] ?></td>
                                <td><?= htmlspecialchars($mod['type']) ?></td>
                                <td><?= htmlspecialchars(mb_strimwidth($mod['content'] ?? '', 0, 50, '...')) ?></td>
                                <td><?= htmlspecialchars($mod['reported_by']) ?></td>
                                <td><span class="badge badge-<?= strtolower($mod['status']) ?>"><?= ucfirst($mod['status']) ?></span></td>
                                <td><?= date('M d, Y H:i', strtotime($mod['date_at'])) ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <?php if (strtolower($mod['status']) === 'pending'): ?>
                                            <button class="btn-small btn-approve">Approve</button>
                                            <button class="btn-small btn-reject">Remove</button>
                                        <?php else: ?>
                                            <button class="btn-small btn-view">View</button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php endif; ?>
                </div>
            </div>

            <!-- ANALYTICS SECTION -->
            <div class="section" id="section-analytics">
<div style="display:flex;justify-content:flex-end;align-items:center;margin:10px 0 5px;">
  <form action="export_admin_report.php" method="get" target="_blank">
    <input type="hidden" name="date_from" value="<?= htmlspecialchars($date_from) ?>">
    <input type="hidden" name="date_to"   value="<?= htmlspecialchars($date_to) ?>">
    <input type="hidden" name="status"    value="<?= htmlspecialchars($status_filter) ?>">
    <input type="hidden" name="role"      value="<?= htmlspecialchars($role_filter) ?>">
    <input type="hidden" name="limit"     value="<?= (int)$limit ?>">
    <button type="submit" class="btn btn-primary" title="Generate & Download PDF">
      <i class="fas fa-file-pdf"></i> Download Report (PDF)
    </button>
  </form>
</div>
                <h2 class="section-title"><i class="fas fa-chart-bar"></i> Analytics & Reports</h2>
                
                <h3 class="section-title"><i class="fas fa-heart"></i> Monthly Adoption Trends</h3>
                <div class="table-container">
                    <div style="padding:20px;">
                        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(120px,1fr));gap:15px;">
                            <?php foreach ($monthly_adoptions as $month => $count): ?>
                            <div style="text-align:center;">
                                <div style="font-weight:600;margin-bottom:10px;"><?= $month ?></div>
                                <div style="background:linear-gradient(180deg,#1f3a93 0%, rgba(31,58,147,.3) 100%);height:<?= max(10, min(120, ($count/ max(1,array_sum($monthly_adoptions)))*120*3)) ?>px;border-radius:8px;display:flex;align-items:flex-end;justify-content:center;color:#1f3a93;font-weight:700;min-height:100px;">
                                    <span style="margin-bottom:5px;"><?= (int)$count ?></span>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <h3 class="section-title"><i class="fas fa-users"></i> User Growth Trend</h3>
                <div class="table-container">
                    <table>
                        <thead><tr><th>Month</th><th>Total Users</th><th>Growth</th></tr></thead>
                        <tbody>
                            <?php $prev=0; foreach ($user_growth as $m=>$tot): $growth = $prev?($tot-$prev):0; ?>
                            <tr>
                                <td><?= $m ?></td>
                                <td><?= (int)$tot ?></td>
                                <td><?= $growth>0 ? '<span style="color:#28a745;">+'.(int)$growth.' ↑</span>' : '—' ?></td>
                            </tr>
                            <?php $prev=$tot; endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <h3 class="section-title"><i class="fas fa-credit-card"></i> Transaction Revenue</h3>
                <div class="table-container">
                    <table>
                        <thead><tr><th>Month</th><th>Revenue (KES)</th><th>Growth</th></tr></thead>
                        <tbody>
                            <?php $prev=0; foreach ($transactions as $m=>$rev): 
                                $pct = $prev>0 ? round((($rev-$prev)/$prev)*100,1) : 0; ?>
                            <tr>
                                <td><?= $m ?></td>
                                <td>KES <?= number_format((int)$rev) ?></td>
                                <td><?= $pct>0 ? '<span style="color:#28a745;">+'.$pct.'% ↑</span>' : ($pct<0 ? '<span style="color:#dc3545;">'.$pct.'% ↓</span>' : '—') ?></td>
                            </tr>
                            <?php $prev=$rev; endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Section navigation
        function showSection(section) {
            // Hide all sections
            document.querySelectorAll('.section').forEach(s => s.classList.remove('active'));
            
            // Show selected section
            document.getElementById('section-' + section).classList.add('active');
            
            // Update menu active state
            document.querySelectorAll('.menu-link').forEach(link => link.classList.remove('active'));
            document.querySelector(`[data-section="${section}"]`).classList.add('active');
            
            // Update page title
            const titles = {
                'dashboard': 'Dashboard Overview',
                'users': 'User Management',
                'pets': 'Pet Management',
                'organizations': 'Organization Verification',
                'applications': 'Applications & Bookings',
                'reviews': 'Reviews & Ratings',
                'disputes': 'Disputes & Issues',
                'content': 'Content Moderation',
                'analytics': 'Analytics & Reports'
            };
            document.getElementById('page-title').textContent = titles[section] || 'Dashboard';
        }

        // Initialize: Show section from URL hash or default to dashboard
        window.addEventListener('DOMContentLoaded', () => {
            const hash = window.location.hash.replace('#', '');
            if (hash && document.getElementById('section-' + hash)) {
                showSection(hash);
            }
        });

        // Update URL hash when section changes
        document.querySelectorAll('.menu-link').forEach(link => {
            link.addEventListener('click', function() {
                const section = this.dataset.section;
                window.location.hash = section;
            });
        });
    </script>
</body>
</html>