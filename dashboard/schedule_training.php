<?php
// dashboard/schedule_training.php — uses ONLY columns that exist
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

/* DB */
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

/* ---- Load trainer list safely (trainer_id only) ---- */
$trainers = $pdo->query("
  SELECT trainer_id, CONCAT('Trainer #', trainer_id) AS tname
  FROM trainers_profile
  ORDER BY trainer_id ASC
")->fetchAll();

$no_trainers = empty($trainers);

/* Resolve selected trainer_id:
   1) session value if exists in DB
   2) POST value if provided and valid
   3) fallback to first row
*/
$trainer_id = 0;
if (isset($_SESSION['trainer_id'])) {
  $try = (int)$_SESSION['trainer_id'];
  $st = $pdo->prepare("SELECT trainer_id FROM trainers_profile WHERE trainer_id=?");
  $st->execute([$try]);
  if ($st->fetchColumn()) $trainer_id = $try;
}
if ($_SERVER['REQUEST_METHOD']==='POST' && !empty($_POST['trainer_id'])) {
  $try = (int)$_POST['trainer_id'];
  $st = $pdo->prepare("SELECT trainer_id FROM trainers_profile WHERE trainer_id=?");
  $st->execute([$try]);
  if ($st->fetchColumn()) $trainer_id = $try;
}
if ($trainer_id===0 && !$no_trainers) $trainer_id = (int)$trainers[0]['trainer_id'];

$ok = $err = null;

/* ---- Handle create ---- */
if (!$no_trainers && $_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['create_session'])) {
  $session_name   = trim($_POST['session_name'] ?? 'Training');
  $session_type   = $_POST['session_type'] ?? 'individual';
  if (!in_array($session_type, ['individual','group','online'], true)) $session_type = 'individual';

  $specialization = trim($_POST['specialization'] ?? '');
  $session_date   = trim($_POST['session_date'] ?? '');   // YYYY-MM-DD
  $session_time   = trim($_POST['session_time'] ?? '');   // HH:MM (stored as VARCHAR in your table)
  $duration       = (int)($_POST['duration_minutes'] ?? 60);
  $location       = trim($_POST['location'] ?? '');
  $description    = trim($_POST['description'] ?? '');

  if ($trainer_id<=0)          $err = "Select a trainer.";
  elseif ($session_date==='')  $err = "Choose a date.";
  elseif ($session_time==='')  $err = "Choose a time.";
  elseif ($duration<=0)        $err = "Duration must be > 0.";
  else {
    try {
      // Columns EXACTLY as in your training_sessions schema
      $sql = "
        INSERT INTO training_sessions
          (trainer_id, session_name, session_type, specialization,
           session_date, session_time, duration_minutes, max_participants,
           current_participants, cost_per_participant, location, status, description, created_at)
        VALUES
          (:tid, :sname, :stype, :spec,
           :sdate, :stime, :dur, :maxp,
           :curp, :cost, :loc, 'scheduled', :descr, NOW())
      ";
      $st = $pdo->prepare($sql);
      $st->execute([
        ':tid'   => $trainer_id,
        ':sname' => ($session_name!=='' ? $session_name : 'Training'),
        ':stype' => $session_type,
        ':spec'  => ($specialization!=='' ? $specialization : null),
        ':sdate' => $session_date,
        ':stime' => $session_time,            // VARCHAR column in your table
        ':dur'   => $duration,
        ':maxp'  => 1,
        ':curp'  => 0,
        ':cost'  => null,                     // DECIMAL NULL is allowed
        ':loc'   => ($location!=='' ? $location : null),
        ':descr' => ($description!=='' ? $description : null),
      ]);
      $ok = "Session scheduled.";
    } catch (Throwable $e) {
      $err = "Error: ".$e->getMessage();
    }
  }
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Schedule Training</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
  :root { --pri:#6a4c93; }
  body{font-family:system-ui,Segoe UI,Roboto,Arial;background:#f5f7fa;margin:0}
  .wrap{max-width:780px;margin:28px auto;background:#fff;padding:22px;border-radius:12px;box-shadow:0 10px 24px rgba(0,0,0,.06)}
  h2{margin:0 0 12px}
  label{display:block;margin:10px 0 6px;font-weight:600}
  input,select,textarea{width:100%;padding:10px 12px;border:1px solid #e5e7eb;border-radius:8px;background:#fff}
  textarea{min-height:110px}
  .row{display:grid;grid-template-columns:1fr 1fr;gap:14px}
  .btn{display:inline-flex;gap:8px;align-items:center;padding:12px 16px;border:0;border-radius:10px;background:var(--pri);color:#fff;font-weight:700;cursor:pointer}
  .note{padding:11px 12px;border-radius:10px;margin-bottom:12px}
  .ok{background:#eafaf1;color:#14532d}
  .err{background:#fde8e8;color:#7f1d1d}
  .ghost{padding:10px 12px;border-radius:10px;background:#eef2f7;color:#333;text-decoration:none;display:inline-flex;align-items:center;gap:8px}
</style>
</head>
<body>
<div class="wrap">
  <div style="margin-bottom:10px">
    <a class="ghost" href="trainer_dashboard.php"><i class="fa-solid fa-arrow-left"></i> Back to Dashboard</a>
  </div>

  <h2><i class="fa-solid fa-calendar-plus"></i> Schedule Training Session</h2>

  <?php if ($ok): ?><div class="note ok"><?= htmlspecialchars($ok) ?></div><?php endif; ?>
  <?php if ($err): ?><div class="note err"><?= htmlspecialchars($err) ?></div><?php endif; ?>

  <?php if ($no_trainers): ?>
    <div class="note err">
      No rows found in <code>trainers_profile</code>. Create at least one trainer so
      <code>training_sessions.trainer_id</code> can satisfy the foreign key.
    </div>
  <?php else: ?>
  <form method="post" autocomplete="off">
    <label>Trainer</label>
    <select name="trainer_id" required>
      <?php foreach ($trainers as $t): ?>
        <option value="<?= (int)$t['trainer_id'] ?>" <?= ((int)$t['trainer_id']===$trainer_id)?'selected':'' ?>>
          <?= htmlspecialchars($t['tname']) ?>
        </option>
      <?php endforeach; ?>
    </select>

    <label>Session name</label>
    <input name="session_name" placeholder="Puppy Obedience">

    <label>Session type</label>
    <select name="session_type">
      <option value="individual">Individual</option>
      <option value="group">Group</option>
      <option value="online">Online</option>
    </select>

    <div class="row">
      <div>
        <label>Date</label>
        <input type="date" name="session_date" required>
      </div>
      <div>
        <label>Time</label>
        <input type="time" name="session_time" required>
      </div>
    </div>

    <div class="row">
      <div>
        <label>Duration (minutes)</label>
        <input type="number" name="duration_minutes" value="60" min="15" step="15">
      </div>
      <div>
        <label>Specialization (optional)</label>
        <input name="specialization" placeholder="Obedience / Puppy / Agility">
      </div>
    </div>

    <label>Location (optional)</label>
    <input name="location" placeholder="Trainer facility, Nairobi">

    <label>Description (optional)</label>
    <textarea name="description" placeholder="What this session covers…"></textarea>

    <div style="margin-top:14px">
      <button class="btn" name="create_session" value="1"><i class="fa-solid fa-check"></i> Create session</button>
    </div>
  </form>
  <?php endif; ?>
</div>
</body>
</html>
