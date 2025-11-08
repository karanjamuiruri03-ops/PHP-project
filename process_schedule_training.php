<?php
// dashboard/view_session.php - View training session details
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

/* ---------------- DB Connection ---------------- */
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

/* Get logged-in trainer */
if (!isset($_SESSION['trainer_id'])) {
    $_SESSION['trainer_id'] = 1;
}
$trainer_id = (int)$_SESSION['trainer_id'];

/* Get session ID from URL */
$session_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$session_id) {
    header('Location: trainer_dashboard.php');
    exit;
}

/* ---------------- Fetch Session Details ---------------- */
$session = null;
try {
    $sql = "
        SELECT 
            ts.*,
            COALESCE(u.full_name, u.name, u.email, 'Walk-in Client') AS client_name,
            u.email AS client_email,
            u.phone AS client_phone,
            p.name AS pet_name,
            p.breed AS pet_breed,
            p.age AS pet_age,
            t.name AS trainer_name,
            t.organization_name
        FROM training_sessions ts
        LEFT JOIN users u ON u.id = ts.user_id
        LEFT JOIN pets p ON p.id = ts.pet_id
        LEFT JOIN trainers_profile t ON t.id = ts.trainer_id
        WHERE ts.id = :session_id AND ts.trainer_id = :trainer_id
    ";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':session_id' => $session_id,
        ':trainer_id' => $trainer_id
    ]);
    $session = $stmt->fetch();
    
    if (!$session) {
        $_SESSION['error_message'] = "Session not found or you don't have permission to view it.";
        header('Location: trainer_dashboard.php');
        exit;
    }
} catch (PDOException $e) {
    $_SESSION['error_message'] = "Error loading session: " . $e->getMessage();
    header('Location: trainer_dashboard.php');
    exit;
}

/* ---------------- Fetch Enrollment Details ---------------- */
$enrollments = [];
try {
    $enroll_sql = "
        SELECT 
            te.*,
            COALESCE(u.full_name, u.name, u.email) AS enrollee_name,
            p.name AS pet_name
        FROM training_enrollments te
        LEFT JOIN users u ON u.id = te.user_id
        LEFT JOIN pets p ON p.id = te.pet_id
        WHERE te.session_id = :session_id
    ";
    
    $enroll_stmt = $pdo->prepare($enroll_sql);
    $enroll_stmt->execute([':session_id' => $session_id]);
    $enrollments = $enroll_stmt->fetchAll();
} catch (PDOException $e) {
    $enrollments = [];
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>View Training Session - CutePets Kenya</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
}

body {
    background: #f5f7fa;
    min-height: 100vh;
    padding: 20px;
}

.container {
    max-width: 1000px;
    margin: 0 auto;
}

.header {
    background: #fff;
    padding: 25px;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0,0,0,.05);
    margin-bottom: 30px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.header h1 {
    font-size: 28px;
    color: #333;
    display: flex;
    align-items: center;
    gap: 12px;
}

.btn {
    padding: 10px 20px;
    border: none;
    border-radius: 8px;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
    transition: .2s;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 8px;
}

.btn-secondary {
    background: #e4edf5;
    color: #333;
}

.btn-secondary:hover {
    background: #d4dde5;
}

.btn-primary {
    background: #6a4c93;
    color: #fff;
}

.btn-primary:hover {
    background: #4a3c73;
}

.btn-warning {
    background: #ffc107;
    color: #333;
}

.btn-warning:hover {
    background: #e0a800;
}

.content-card {
    background: #fff;
    padding: 30px;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0,0,0,.05);
    margin-bottom: 20px;
}

.section-title {
    font-size: 20px;
    color: #333;
    margin-bottom: 20px;
    padding-bottom: 10px;
    border-bottom: 2px solid #6a4c93;
    display: flex;
    align-items: center;
    gap: 10px;
}

.info-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
    margin-bottom: 20px;
}

.info-item {
    padding: 15px;
    background: #f9f9f9;
    border-radius: 8px;
}

.info-item label {
    display: block;
    font-weight: 600;
    color: #666;
    font-size: 13px;
    margin-bottom: 8px;
    text-transform: uppercase;
}

.info-item .value {
    font-size: 16px;
    color: #333;
    font-weight: 500;
}

.badge {
    display: inline-block;
    padding: 5px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
}

.badge-scheduled {
    background: #d1ecf1;
    color: #0c5460;
}

.badge-completed {
    background: #d4edda;
    color: #155724;
}

.badge-cancelled {
    background: #f8d7da;
    color: #721c24;
}

.badge-in-progress {
    background: #fff3cd;
    color: #856404;
}

.status-badge {
    font-size: 14px;
    padding: 8px 16px;
}

.action-buttons {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 15px;
}

thead {
    background: #f9f9f9;
}

th {
    padding: 12px;
    text-align: left;
    font-weight: 600;
    color: #666;
    font-size: 13px;
    border-bottom: 2px solid #e4edf5;
}

td {
    padding: 12px;
    border-bottom: 1px solid #f0f0f0;
    color: #333;
}

@media (max-width: 768px) {
    .header {
        flex-direction: column;
        gap: 15px;
        text-align: center;
    }
    
    .info-grid {
        grid-template-columns: 1fr;
    }
    
    .action-buttons {
        flex-direction: column;
    }
    
    .action-buttons .btn {
        width: 100%;
        justify-content: center;
    }
}
</style>
</head>
<body>

<div class="container">
    <!-- Header -->
    <div class="header">
        <h1><i class="fas fa-calendar-alt"></i> Training Session Details</h1>
        <div class="action-buttons">
            <a href="edit_session.php?id=<?= $session_id ?>" class="btn btn-warning">
                <i class="fas fa-edit"></i> Edit Session
            </a>
            <a href="trainer_dashboard.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>
        </div>
    </div>

    <!-- Session Information -->
    <div class="content-card">
        <div class="section-title">
            <i class="fas fa-info-circle"></i> Session Information
        </div>
        
        <div class="info-grid">
            <div class="info-item">
                <label>Session Type</label>
                <div class="value"><?= htmlspecialchars($session['session_type'] ?? 'N/A') ?></div>
            </div>
            
            <div class="info-item">
                <label>Session Name</label>
                <div class="value"><?= htmlspecialchars($session['session_name'] ?? $session['session_type'] ?? 'N/A') ?></div>
            </div>
            
            <div class="info-item">
                <label>Status</label>
                <div class="value">
                    <?php
                    $status = $session['status'] ?? 'scheduled';
                    $badge_class = 'badge-' . str_replace('_', '-', $status);
                    ?>
                    <span class="badge status-badge <?= $badge_class ?>">
                        <?= htmlspecialchars(ucfirst(str_replace('_', ' ', $status))) ?>
                    </span>
                </div>
            </div>
            
            <div class="info-item">
                <label>Specialization</label>
                <div class="value"><?= htmlspecialchars($session['specialization'] ?: 'General Training') ?></div>
            </div>
        </div>
        
        <div class="info-grid">
            <div class="info-item">
                <label>Date</label>
                <div class="value">
                    <?= $session['session_date'] ? date('l, F j, Y', strtotime($session['session_date'])) : 'Not set' ?>
                </div>
            </div>
            
            <div class="info-item">
                <label>Time</label>
                <div class="value">
                    <?= $session['session_time'] ? date('g:i A', strtotime($session['session_time'])) : 'Not set' ?>
                </div>
            </div>
            
            <div class="info-item">
                <label>Duration</label>
                <div class="value"><?= (int)$session['duration_minutes'] ?> minutes</div>
            </div>
            
            <div class="info-item">
                <label>Cost</label>
                <div class="value">KES <?= number_format((float)($session['cost_per_participant'] ?? 0), 2) ?></div>
            </div>
        </div>
        
        <div class="info-grid">
            <div class="info-item">
                <label>Location</label>
                <div class="value"><?= htmlspecialchars($session['location'] ?: 'Not specified') ?></div>
            </div>
            
            <div class="info-item">
                <label>Max Participants</label>
                <div class="value"><?= (int)($session['max_participants'] ?? 1) ?></div>
            </div>
            
            <div class="info-item">
                <label>Current Participants</label>
                <div class="value"><?= (int)($session['current_participants'] ?? 0) ?></div>
            </div>
        </div>
        
        <?php if ($session['description']): ?>
        <div class="info-item" style="grid-column: 1/-1; margin-top: 10px;">
            <label>Description / Notes</label>
            <div class="value"><?= nl2br(htmlspecialchars($session['description'])) ?></div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Client Information -->
    <div class="content-card">
        <div class="section-title">
            <i class="fas fa-user"></i> Client Information
        </div>
        
        <div class="info-grid">
            <div class="info-item">
                <label>Client Name</label>
                <div class="value"><?= htmlspecialchars($session['client_name']) ?></div>
            </div>
            
            <?php if ($session['client_email']): ?>
            <div class="info-item">
                <label>Email</label>
                <div class="value">
                    <a href="mailto:<?= htmlspecialchars($session['client_email']) ?>">
                        <?= htmlspecialchars($session['client_email']) ?>
                    </a>
                </div>
            </div>
            <?php endif; ?>
            
            <?php if ($session['client_phone']): ?>
            <div class="info-item">
                <label>Phone</label>
                <div class="value">
                    <a href="tel:<?= htmlspecialchars($session['client_phone']) ?>">
                        <?= htmlspecialchars($session['client_phone']) ?>
                    </a>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Pet Information -->
    <?php if ($session['pet_id']): ?>
    <div class="content-card">
        <div class="section-title">
            <i class="fas fa-paw"></i> Pet Information
        </div>
        
        <div class="info-grid">
            <div class="info-item">
                <label>Pet Name</label>
                <div class="value"><?= htmlspecialchars($session['pet_name'] ?? 'N/A') ?></div>
            </div>
            
            <div class="info-item">
                <label>Breed</label>
                <div class="value"><?= htmlspecialchars($session['pet_breed'] ?? 'Not specified') ?></div>
            </div>
            
            <?php if ($session['pet_age']): ?>
            <div class="info-item">
                <label>Age</label>
                <div class="value"><?= htmlspecialchars($session['pet_age']) ?></div>
            </div>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Enrollments -->
    <?php if ($enrollments): ?>
    <div class="content-card">
        <div class="section-title">
            <i class="fas fa-users"></i> Enrolled Participants
        </div>
        
        <table>
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Pet</th>
                    <th>Enrollment Date</th>
                    <th>Attendance</th>
                    <th>Payment</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($enrollments as $enrollment): ?>
                <tr>
                    <td><?= htmlspecialchars($enrollment['enrollee_name'] ?? 'N/A') ?></td>
                    <td><?= htmlspecialchars($enrollment['pet_name'] ?? 'N/A') ?></td>
                    <td><?= date('M d, Y', strtotime($enrollment['enrollment_date'])) ?></td>
                    <td><span class="badge badge-scheduled"><?= ucfirst($enrollment['attendance_status']) ?></span></td>
                    <td><span class="badge badge-scheduled"><?= ucfirst($enrollment['payment_status']) ?></span></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

</body>
</html>