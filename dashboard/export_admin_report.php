<?php
// export_admin_report.php — Admin Report with 5-row padding when empty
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

/* Helpers */
function fetchOne(PDO $pdo, string $sql, array $args = [], $default = 0) {
    try { $st=$pdo->prepare($sql); $st->execute($args); $v=$st->fetchColumn(); return $v!==false?$v:$default; }
    catch(Throwable $e){ return $default; }
}
function fetchAll(PDO $pdo, string $sql, array $args = [], $default = []) {
    try { $st=$pdo->prepare($sql); $st->execute($args); return $st->fetchAll(); }
    catch(Throwable $e){ return $default; }
}
function ensureMonths($arr) {
    $out = [];
    for ($i = 5; $i >= 0; $i--) {
        $m = date('M', strtotime("-$i months"));
        $out[$m] = isset($arr[$m]) ? (int)$arr[$m] : 0;
    }
    return $out;
}
/* Pads a list to at least $n rows with placeholder defaults */
function padList(array $rows, int $n, array $placeholder): array {
    $out = $rows;
    while (count($out) < $n) $out[] = $placeholder;
    return $out;
}
/* For showing count in header: if empty, show 5 */
function countOrFive(array $rows): int {
    return count($rows) > 0 ? count($rows) : 5;
}

/* ================================
   Filters (same as dashboard)
==================================*/
$date_from     = $_GET['date_from'] ?? date('Y-m-d', strtotime('-30 days'));
$date_to       = $_GET['date_to']   ?? date('Y-m-d');
$status_filter = $_GET['status']    ?? '';
$role_filter   = $_GET['role']      ?? '';
$limit         = (int)($_GET['limit'] ?? 10);
if ($limit <= 0) $limit = 10;

/* ================================
   1) USER MANAGEMENT
==================================*/
$total_users = fetchOne($pdo, "SELECT COUNT(*) FROM users");
$role_counts_raw = fetchAll($pdo, "SELECT role, COUNT(*) c FROM users GROUP BY role");

/* baseline to match dashboard visuals */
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
    if ($role === 'pet_seeker')        $role_counts['pet_seekers']   += $c;
    elseif ($role === 'pet_provider')  $role_counts['pet_providers'] += $c;
    elseif ($role === 'caregiver')     $role_counts['caregivers']    += $c;
    elseif ($role === 'veterinarian')  $role_counts['vets']          += $c;
    elseif ($role === 'trainer')       $role_counts['trainers']      += $c;
    elseif ($role === 'admin')         $role_counts['admins']        += $c;
}

/* Recent users */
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
$user_params = [$date_from, $date_to.' 23:59:59'];
if ($role_filter)   { $user_sql  .= " AND role = ?"; $user_params[] = $role_filter; }
if ($status_filter) { $user_sql  .= " AND COALESCE(status, account_status, 'active') = ?"; $user_params[] = $status_filter; }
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
$pet_params = [$date_from, $date_to.' 23:59:59'];
if ($status_filter) { $pet_sql .= " AND LOWER(p.status) = ?"; $pet_params[] = strtolower($status_filter); }
$pet_sql .= " ORDER BY COALESCE(p.created_at, p.id) DESC LIMIT ?";
$pet_params[] = $limit;
$recent_pets = fetchAll($pdo, $pet_sql, $pet_params);

/* ================================
   3) ORGANIZATIONS
==================================*/
$org_params = [$date_from, $date_to.' 23:59:59'];
$org_sqls = [
  "SELECT id, COALESCE(organization_name,name) AS name, 'Pet Provider'  AS type, COALESCE(verification_status,status,'verified') AS status, NULL AS rating, COALESCE(created_at,updated_at,NOW()) AS created FROM pet_providers_profile  WHERE COALESCE(created_at,updated_at,NOW()) BETWEEN ? AND ?",
  "SELECT id, COALESCE(organization_name,name) AS name, 'Veterinarian'  AS type, COALESCE(verification_status,status,'verified') AS status, NULL AS rating, COALESCE(created_at,updated_at,NOW()) AS created FROM veterinarians_profile WHERE COALESCE(created_at,updated_at,NOW()) BETWEEN ? AND ?",
  "SELECT id, COALESCE(organization_name,name) AS name, 'Trainer'       AS type, COALESCE(verification_status,status,'verified') AS status, NULL AS rating, COALESCE(created_at,updated_at,NOW()) AS created FROM trainers_profile      WHERE COALESCE(created_at,updated_at,NOW()) BETWEEN ? AND ?",
  "SELECT id, COALESCE(organization_name,name) AS name, 'Caregiver'     AS type, COALESCE(verification_status,status,'pending')  AS status, NULL AS rating, COALESCE(created_at,updated_at,NOW()) AS created FROM caregivers_profile    WHERE COALESCE(created_at,updated_at,NOW()) BETWEEN ? AND ?",
];
$organizations = [];
foreach ($org_sqls as $sql) {
    $p = $org_params;
    if ($status_filter) {
        if (str_contains($sql, "Caregiver"))
            $sql .= " AND COALESCE(verification_status, status, 'pending') = ?";
        else
            $sql .= " AND COALESCE(verification_status, status, 'verified') = ?";
        $p[] = $status_filter;
    }
    $organizations = array_merge($organizations, fetchAll($pdo, $sql, $p));
}
$organizations = array_slice($organizations, 0, $limit);

/* ================================
   4) APPLICATIONS & BOOKINGS
==================================*/
$apps_adoption = fetchAll($pdo, "
    SELECT aa.id, 'Adoption' AS type, COALESCE(u.full_name,u.email,'User') AS applicant,
           p.name AS pet_or_service, COALESCE(aa.application_status,'pending') AS status,
           COALESCE(aa.created_at,NOW()) AS date_at
    FROM adoption_applications aa
    LEFT JOIN users u ON u.id=aa.user_id
    LEFT JOIN pets  p ON p.id=aa.pet_id
    WHERE COALESCE(aa.created_at,NOW()) BETWEEN ? AND ?
    ORDER BY date_at DESC LIMIT ?", [$date_from, $date_to.' 23:59:59', $limit]);

$apps_vet = fetchAll($pdo, "
    SELECT va.id, 'Vet Appointment' AS type, COALESCE(u.full_name,va.owner_name,'User') AS applicant,
           COALESCE(va.pet_name,'Pet') AS pet_or_service, COALESCE(va.status,'scheduled') AS status,
           COALESCE(va.created_at,va.appointment_date,NOW()) AS date_at
    FROM vet_appointments va
    LEFT JOIN users u ON u.id=va.user_id
    WHERE COALESCE(va.created_at,va.appointment_date,NOW()) BETWEEN ? AND ?
    ORDER BY date_at DESC LIMIT ?", [$date_from, $date_to.' 23:59:59', $limit]);

$apps_train = fetchAll($pdo, "
    SELECT te.id, 'Training Session' AS type, COALESCE(u.full_name,'User') AS applicant,
           COALESCE(ts.title,'Training') AS pet_or_service, COALESCE(te.status,'scheduled') AS status,
           COALESCE(te.created_at,NOW()) AS date_at
    FROM training_enrollments te
    LEFT JOIN users u ON u.id=te.user_id
    LEFT JOIN training_sessions ts ON ts.id=te.session_id
    WHERE COALESCE(te.created_at,NOW()) BETWEEN ? AND ?
    ORDER BY date_at DESC LIMIT ?", [$date_from, $date_to.' 23:59:59', $limit]);

$applications = array_slice(array_merge($apps_adoption,$apps_vet,$apps_train), 0, $limit);

/* ================================
   5) REVIEWS
==================================*/
$reviews = fetchAll($pdo, "
    SELECT rr.id, COALESCE(u.full_name,'User') AS reviewer, rr.reviewee_type, rr.reviewee_id,
           rr.rating, rr.comment, rr.created_at
    FROM reviews_ratings rr
    LEFT JOIN users u ON u.id = rr.reviewer_user_id
    WHERE rr.created_at BETWEEN ? AND ?
    ORDER BY rr.created_at DESC LIMIT ?", [$date_from, $date_to.' 23:59:59', $limit]);

foreach ($reviews as &$rv) {
    $type = strtolower($rv['reviewee_type'] ?? '');
    $name = '—'; $label = ucfirst($rv['reviewee_type'] ?? '—');
    if ($type === 'veterinarian') { $row = fetchAll($pdo,"SELECT COALESCE(organization_name,name) n FROM veterinarians_profile WHERE id=? LIMIT 1",[$rv['reviewee_id']]); $name=$row[0]['n']??$name; $label='Veterinarian'; }
    elseif ($type === 'trainer') { $row = fetchAll($pdo,"SELECT COALESCE(organization_name,name) n FROM trainers_profile WHERE id=? LIMIT 1",[$rv['reviewee_id']]); $name=$row[0]['n']??$name; $label='Trainer'; }
    elseif ($type === 'caregiver') { $row = fetchAll($pdo,"SELECT COALESCE(organization_name,name) n FROM caregivers_profile WHERE id=? LIMIT 1",[$rv['reviewee_id']]); $name=$row[0]['n']??$name; $label='Caregiver'; }
    elseif ($type === 'provider' || $type === 'pet_provider') { $row = fetchAll($pdo,"SELECT COALESCE(organization_name,name) n FROM pet_providers_profile WHERE id=? LIMIT 1",[$rv['reviewee_id']]); $name=$row[0]['n']??$name; $label='Pet Provider'; }
    $rv['reviewee'] = $name; $rv['type'] = $label;
} unset($rv);

/* ================================
   6) DISPUTES & 7) CONTENT
==================================*/
$disputes = fetchAll($pdo, "
    SELECT id, COALESCE(category,type,'Issue') AS type, COALESCE(complainant,reporter_name,'User') AS complainant,
           COALESCE(respondent,target_name,'—') AS respondent, COALESCE(status,'open') AS status,
           COALESCE(created_at,NOW()) AS date_at
    FROM reports
    WHERE COALESCE(created_at,NOW()) BETWEEN ? AND ?
    ORDER BY date_at DESC LIMIT ?", [$date_from, $date_to.' 23:59:59', $limit]);

$moderation_queue = fetchAll($pdo, "
    SELECT id, COALESCE(category,type,'Content') AS type, COALESCE(content,details,description,'—') AS content,
           COALESCE(reporter_name,'System') AS reported_by, COALESCE(status,'pending') AS status,
           COALESCE(created_at,NOW()) AS date_at
    FROM reports
    WHERE COALESCE(created_at,NOW()) BETWEEN ? AND ?
    ORDER BY date_at DESC LIMIT ?", [$date_from, $date_to.' 23:59:59', $limit]);

/* ================================
   8) ANALYTICS (last 6 months)
==================================*/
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
foreach ($user_growth_rows as $r) { $running += (int)$r['c']; $user_growth[$r['m']] = $running; }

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

/* ================================
   Build padded display lists
==================================*/
$users_display = padList($recent_users, 5, [
    'id' => '—','name' => '—','email' => '—','role' => '—','status' => '—','joined' => date('Y-m-d 00:00')
]);
$pets_display = padList($recent_pets, 5, [
    'id'=>'—','name'=>'—','species'=>'—','breed'=>'','age_years'=>null,'status'=>'—','provider'=>'—','created'=>date('Y-m-d')
]);
$orgs_display = padList($organizations, 5, [
    'id'=>'—','name'=>'—','type'=>'—','status'=>'—','rating'=>null,'created'=>date('Y-m-d')
]);
$apps_display = padList($applications, 5, [
    'id'=>'—','type'=>'—','applicant'=>'—','pet_or_service'=>'—','status'=>'—','date_at'=>date('Y-m-d 00:00')
]);
$reviews_display = padList($reviews, 5, [
    'id'=>'—','reviewer'=>'—','reviewee'=>'—','type'=>'—','rating'=>0,'comment'=>'—','created_at'=>date('Y-m-d')
]);
$disputes_display = padList($disputes, 5, [
    'id'=>'—','type'=>'—','complainant'=>'—','respondent'=>'—','status'=>'—','date_at'=>date('Y-m-d 00:00')
]);
$mods_display = padList($moderation_queue, 5, [
    'id'=>'—','type'=>'—','content'=>'—','reported_by'=>'—','status'=>'—','date_at'=>date('Y-m-d 00:00')
]);
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>CutePets Kenya — Full Admin Report</title>
<style>
  @media print { @page { size: A4; margin: 12mm; } .noprint{display:none!important} .page-break{page-break-before:always} }
  body{font-family:Arial,Helvetica,sans-serif;color:#222;margin:0;background:#fff}
  .wrap{padding:22px 24px}
  h1{font-size:20px;margin:0 0 6px}
  h2{font-size:16px;margin:18px 0 8px;border-bottom:2px solid #eee;padding-bottom:4px}
  h3{font-size:14px;margin:14px 0 6px}
  .muted{color:#666;font-size:12px}
  .grid4{display:grid;grid-template-columns:repeat(4,1fr);gap:10px;margin:10px 0 6px}
  .card{border:1px solid #eee;border-radius:8px;padding:10px}
  .big{font-weight:700;font-size:18px;color:#1f3a93}
  .small{font-size:12px;color:#555}
  table{width:100%;border-collapse:collapse;font-size:12px;margin-top:6px}
  th,td{border:1px solid #eee;padding:7px 8px;vertical-align:top}
  th{background:#f7f9fc;text-align:left}
  .badge{display:inline-block;padding:2px 8px;border-radius:12px;font-size:11px;border:1px solid #ddd}
  .row{display:flex;justify-content:space-between;align-items:center}
  .foot{margin-top:16px;font-size:11px;color:#666}
  .nowrap{white-space:nowrap}
  .print-btn{margin:10px 0 0}
</style>
</head>
<body>
<div class="wrap">
  <div class="row">
    <div>
      <h1>CutePets Kenya — Admin Activity & Platform Report</h1>
      <div class="muted">
        Period: <strong><?= htmlspecialchars($date_from) ?></strong> to <strong><?= htmlspecialchars($date_to) ?></strong>
        <?php if($status_filter): ?> • Status: <strong><?= htmlspecialchars(ucfirst($status_filter)) ?></strong><?php endif; ?>
        <?php if($role_filter):   ?> • Role: <strong><?= htmlspecialchars(ucfirst($role_filter)) ?></strong><?php endif; ?>
      </div>
    </div>
    <div class="muted">Generated: <?= date('Y-m-d H:i') ?></div>
  </div>

  <div class="noprint print-btn">
    <button onclick="window.print()">Print / Save as PDF</button>
  </div>

  <!-- Summary -->
  <h2>Summary</h2>
  <div class="grid4">
    <div class="card"><div class="big"><?= (int)$total_users ?></div><div class="small">Total Users</div></div>
    <div class="card"><div class="big"><?= (int)$total_pets ?></div><div class="small">Total Pets</div></div>
    <div class="card"><div class="big"><?= (int)$adopted ?></div><div class="small">Adoptions</div></div>
    <div class="card"><div class="big"><?= count($applications) ?></div><div class="small">Active Bookings</div></div>
  </div>

  <h2>User Distribution</h2>
  <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:8px">
    <div class="card"><strong>Pet Seekers</strong><div class="big"><?= (int)$role_counts['pet_seekers'] ?></div></div>
    <div class="card"><strong>Pet Providers</strong><div class="big"><?= (int)$role_counts['pet_providers'] ?></div></div>
    <div class="card"><strong>Caregivers</strong><div class="big"><?= (int)$role_counts['caregivers'] ?></div></div>
    <div class="card"><strong>Veterinarians</strong><div class="big"><?= (int)$role_counts['vets'] ?></div></div>
    <div class="card"><strong>Trainers</strong><div class="big"><?= (int)$role_counts['trainers'] ?></div></div>
    <div class="card"><strong>Admins</strong><div class="big"><?= (int)$role_counts['admins'] ?></div></div>
  </div>

  <!-- Users -->
  <div class="page-break"></div>
  <h2>Users (<?= countOrFive($recent_users) ?>)</h2>
  <table>
    <thead><tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Joined</th></tr></thead>
    <tbody>
      <?php foreach ($users_display as $u): ?>
        <tr>
          <td class="nowrap"><?= is_numeric($u['id']) ? '#'.$u['id'] : '—' ?></td>
          <td><?= htmlspecialchars($u['name']) ?></td>
          <td><?= htmlspecialchars($u['email']) ?></td>
          <td><?= htmlspecialchars(ucfirst(str_replace('_',' ',$u['role'] ?? ''))) ?></td>
          <td><span class="badge"><?= htmlspecialchars($u['status']==='—'?'—':ucfirst($u['status'])) ?></span></td>
          <td class="nowrap"><?= htmlspecialchars(is_numeric(strtotime($u['joined'])) ? date('Y-m-d H:i', strtotime($u['joined'])) : '—') ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>

  <!-- Pets -->
  <h2>Pets (<?= countOrFive($recent_pets) ?>)</h2>
  <table>
    <thead><tr><th>ID</th><th>Pet Name</th><th>Species / Breed</th><th>Age</th><th>Status</th><th>Provider</th><th>Listed</th></tr></thead>
    <tbody>
      <?php foreach ($pets_display as $p): ?>
        <tr>
          <td class="nowrap"><?= is_numeric($p['id']) ? '#'.$p['id'] : '—' ?></td>
          <td><?= htmlspecialchars($p['name']) ?></td>
          <td><?= htmlspecialchars(($p['species'] ?: '—') . (isset($p['breed']) && $p['breed'] ? ' - '.$p['breed'] : '')) ?></td>
          <td><?= $p['age_years']!==null && $p['age_years']!=='—' ? (int)$p['age_years'].' yrs' : '—' ?></td>
          <td><span class="badge"><?= htmlspecialchars($p['status']==='—'?'—':ucfirst($p['status'])) ?></span></td>
          <td><?= htmlspecialchars($p['provider']) ?></td>
          <td class="nowrap"><?= htmlspecialchars(is_numeric(strtotime($p['created'])) ? date('Y-m-d', strtotime($p['created'])) : '—') ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>

  <!-- Organizations -->
  <div class="page-break"></div>
  <h2>Organizations (<?= countOrFive($organizations) ?>)</h2>
  <table>
    <thead><tr><th>ID</th><th>Name</th><th>Type</th><th>Status</th><th>Rating</th><th>Created/Updated</th></tr></thead>
    <tbody>
      <?php foreach ($orgs_display as $o): ?>
        <tr>
          <td class="nowrap"><?= is_numeric($o['id']) ? '#'.$o['id'] : '—' ?></td>
          <td><?= htmlspecialchars($o['name']) ?></td>
          <td><?= htmlspecialchars($o['type']) ?></td>
          <td><span class="badge"><?= htmlspecialchars($o['status']==='—'?'—':ucfirst($o['status'])) ?></span></td>
          <td><?= $o['rating'] ? htmlspecialchars($o['rating']).' ⭐' : 'N/A' ?></td>
          <td class="nowrap"><?= htmlspecialchars(is_numeric(strtotime($o['created'])) ? date('Y-m-d', strtotime($o['created'])) : '—') ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>

  <!-- Applications & Bookings -->
  <h2>Applications & Bookings (<?= countOrFive($applications) ?>)</h2>
  <table>
    <thead><tr><th>ID</th><th>Type</th><th>Applicant</th><th>Pet/Service</th><th>Status</th><th>Date</th></tr></thead>
    <tbody>
      <?php foreach ($apps_display as $a): ?>
        <tr>
          <td class="nowrap"><?= is_numeric($a['id']) ? '#'.$a['id'] : '—' ?></td>
          <td><?= htmlspecialchars($a['type']) ?></td>
          <td><?= htmlspecialchars($a['applicant']) ?></td>
          <td><?= htmlspecialchars($a['pet_or_service']) ?></td>
          <td><span class="badge"><?= htmlspecialchars($a['status']==='—'?'—':ucfirst($a['status'])) ?></span></td>
          <td class="nowrap"><?= htmlspecialchars(is_numeric(strtotime($a['date_at'])) ? date('Y-m-d H:i', strtotime($a['date_at'])) : '—') ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>

  <!-- Reviews -->
  <div class="page-break"></div>
  <h2>Reviews (<?= countOrFive($reviews) ?>)</h2>
  <table>
    <thead><tr><th>ID</th><th>Reviewer</th><th>Reviewee</th><th>Type</th><th>Rating</th><th>Comment</th><th>Date</th></tr></thead>
    <tbody>
      <?php foreach ($reviews_display as $r): ?>
        <tr>
          <td class="nowrap"><?= is_numeric($r['id']) ? '#'.$r['id'] : '—' ?></td>
          <td><?= htmlspecialchars($r['reviewer']) ?></td>
          <td><?= htmlspecialchars($r['reviewee']) ?></td>
          <td><?= htmlspecialchars($r['type']) ?></td>
          <td><?= isset($r['rating']) && $r['rating'] ? (int)$r['rating'].'/5' : '—' ?></td>
          <td><?= htmlspecialchars(isset($r['comment']) ? mb_strimwidth($r['comment'], 0, 80, '…') : '—') ?></td>
          <td class="nowrap"><?= htmlspecialchars(is_numeric(strtotime($r['created_at'])) ? date('Y-m-d', strtotime($r['created_at'])) : '—') ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>

  <!-- Disputes -->
  <h2>Disputes & Reports (<?= countOrFive($disputes) ?>)</h2>
  <table>
    <thead><tr><th>ID</th><th>Type</th><th>Complainant</th><th>Respondent</th><th>Status</th><th>Date</th></tr></thead>
    <tbody>
      <?php foreach ($disputes_display as $d): ?>
        <tr>
          <td class="nowrap"><?= is_numeric($d['id']) ? '#'.$d['id'] : '—' ?></td>
          <td><?= htmlspecialchars($d['type']) ?></td>
          <td><?= htmlspecialchars($d['complainant']) ?></td>
          <td><?= htmlspecialchars($d['respondent']) ?></td>
          <td><span class="badge"><?= htmlspecialchars($d['status']==='—'?'—':ucfirst($d['status'])) ?></span></td>
          <td class="nowrap"><?= htmlspecialchars(is_numeric(strtotime($d['date_at'])) ? date('Y-m-d H:i', strtotime($d['date_at'])) : '—') ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>

  <!-- Content Moderation -->
  <h2>Content Moderation Queue (<?= countOrFive($moderation_queue) ?>)</h2>
  <table>
    <thead><tr><th>ID</th><th>Type</th><th>Content Preview</th><th>Reported By</th><th>Status</th><th>Date</th></tr></thead>
    <tbody>
      <?php foreach ($mods_display as $m): ?>
        <tr>
          <td class="nowrap"><?= is_numeric($m['id']) ? '#'.$m['id'] : '—' ?></td>
          <td><?= htmlspecialchars($m['type']) ?></td>
          <td><?= htmlspecialchars(isset($m['content']) ? mb_strimwidth($m['content'], 0, 80, '…') : '—') ?></td>
          <td><?= htmlspecialchars($m['reported_by']) ?></td>
          <td><span class="badge"><?= htmlspecialchars($m['status']==='—'?'—':ucfirst($m['status'])) ?></span></td>
          <td class="nowrap"><?= htmlspecialchars(is_numeric(strtotime($m['date_at'])) ? date('Y-m-d H:i', strtotime($m['date_at'])) : '—') ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>

  <!-- Analytics -->
  <div class="page-break"></div>
  <h2>Analytics — Last 6 Months</h2>

  <h3>Monthly Adoption Trends</h3>
  <div style="display:grid;grid-template-columns:repeat(2,1fr);gap:14px; margin:10px 0 4px;">
    <?php
      $sum = array_sum($monthly_adoptions) ?: 1;
      foreach ($monthly_adoptions as $month => $count):
        $h = max(10, min(120, ($count / $sum) * 120 * 3));
    ?>
      <div class="card" style="text-align:center">
        <div style="font-weight:600;margin-bottom:8px;"><?= $month ?></div>
        <div style="background:linear-gradient(180deg,#1f3a93 0%, rgba(31,58,147,.25) 100%); border-radius:8px; height:<?= (int)$h ?>px; display:flex; align-items:flex-end; justify-content:center; color:#1f3a93; font-weight:700">
          <span style="margin-bottom:4px;"><?= (int)$count ?></span>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

  <h3>User Growth Trend</h3>
  <table>
    <thead><tr><th>Month</th><th>Total Users</th><th>Growth</th></tr></thead>
    <tbody>
      <?php $prev=0; foreach ($user_growth as $m=>$tot): $growth=$prev?($tot-$prev):0; ?>
      <tr>
        <td><?= $m ?></td>
        <td><?= (int)$tot ?></td>
        <td><?= $growth>0 ? '+'.(int)$growth : '—' ?></td>
      </tr>
      <?php $prev=$tot; endforeach; ?>
    </tbody>
  </table>

  <h3>Transaction Revenue</h3>
  <table>
    <thead><tr><th>Month</th><th>Revenue (KES)</th><th>Growth</th></tr></thead>
    <tbody>
      <?php $prev=0; foreach ($transactions as $m=>$rev):
        $pct = $prev>0 ? round((($rev-$prev)/$prev)*100,1) : 0; ?>
      <tr>
        <td><?= $m ?></td>
        <td>KES <?= number_format((int)$rev) ?></td>
        <td><?= $prev===0 ? '—' : ($pct>0 ? '+'.$pct.'% ↑' : ($pct<0 ? $pct.'% ↓' : '—')) ?></td>
      </tr>
      <?php $prev=$rev; endforeach; ?>
    </tbody>
  </table>

  <div class="foot">CutePets Kenya • Confidential Administrative Report</div>
</div>
</body>
</html>
