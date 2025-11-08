<?php
// dashboard/booking_confirmation.php - Booking confirmation page
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();

/* DB Connection */
function getDB() {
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
        die("Connection Error: " . $e->getMessage());
    }
}

$pdo = getDB();

// Get booking ID from URL
$booking_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($booking_id <= 0) {
    $_SESSION['error'] = "Invalid booking ID";
    header('Location: caregiver_dashboard.php');
    exit;
}

// Fetch booking details
try {
    $stmt = $pdo->prepare("
        SELECT 
            b.*,
            u.full_name as customer_name,
            u.email as customer_email,
            u.phone as customer_phone,
            p.name as pet_name,
            p.species as pet_species,
            p.breed as pet_breed,
            cp.full_name as caregiver_name
        FROM bookings b
        LEFT JOIN users u ON b.user_id = u.id
        LEFT JOIN pets p ON b.pet_id = p.id
        LEFT JOIN caregivers_profile cp ON b.service_provider_id = cp.caregiver_id
        WHERE b.id = ?
    ");
    
    $stmt->execute([$booking_id]);
    $booking = $stmt->fetch();
    
    if (!$booking) {
        $_SESSION['error'] = "Booking not found";
        header('Location: caregiver_dashboard.php');
        exit;
    }
    
} catch (PDOException $e) {
    $_SESSION['error'] = "Error loading booking: " . $e->getMessage();
    header('Location: caregiver_dashboard.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Booking Confirmation - CutePets Kenya</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
    *{margin:0;padding:0;box-sizing:border-box;font-family:system-ui,-apple-system,Segoe UI,Roboto,Helvetica,Arial}
    body{background:#f5f7fa;padding:20px}
    .container{max-width:800px;margin:0 auto}
    .card{background:#fff;border-radius:10px;box-shadow:0 2px 10px rgba(0,0,0,.05);margin-bottom:20px;overflow:hidden}
    .card-header{background:linear-gradient(135deg,#17a2b8,#138496);color:#fff;padding:30px;text-align:center}
    .card-header i{font-size:48px;margin-bottom:16px;color:#fff}
    .card-header h1{font-size:28px;margin-bottom:8px}
    .card-header p{opacity:.9;font-size:16px}
    .card-body{padding:30px}
    .section{margin-bottom:30px}
    .section-title{font-size:18px;color:#333;margin-bottom:16px;padding-bottom:8px;border-bottom:2px solid #17a2b8;display:flex;gap:10px;align-items:center}
    .info-row{display:flex;padding:12px 0;border-bottom:1px solid #f0f0f0}
    .info-row:last-child{border-bottom:none}
    .info-label{font-weight:600;color:#666;width:180px}
    .info-value{color:#333;flex:1}
    .status-badge{display:inline-block;padding:6px 16px;border-radius:20px;font-size:14px;font-weight:600}
    .status-confirmed{background:#d4edda;color:#155724}
    .status-unpaid{background:#fff3cd;color:#856404}
    .cost-summary{background:#f8f9fa;padding:20px;border-radius:8px;margin-top:20px}
    .cost-row{display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid #dee2e6}
    .cost-row:last-child{border-bottom:none;font-weight:700;font-size:18px;margin-top:8px;padding-top:16px;border-top:2px solid #17a2b8}
    .actions{display:flex;gap:12px;justify-content:center;margin-top:30px}
    .btn{padding:12px 24px;border:none;border-radius:8px;font-weight:600;cursor:pointer;font-size:14px;display:inline-flex;align-items:center;gap:8px;transition:.2s;text-decoration:none}
    .btn:hover{transform:translateY(-2px);box-shadow:0 4px 12px rgba(0,0,0,.15)}
    .btn-primary{background:linear-gradient(135deg,#17a2b8,#138496);color:#fff}
    .btn-secondary{background:#6c757d;color:#fff}
    .btn-success{background:#28a745;color:#fff}
    .alert{padding:16px 20px;border-radius:8px;margin-bottom:20px;font-weight:600;animation:slideIn .3s}
    .alert-success{background:#d4edda;color:#155724;border:1px solid #c3e6cb}
    @keyframes slideIn{from{transform:translateY(-20px);opacity:0}to{transform:translateY(0);opacity:1}}
    @media print{.actions{display:none}}
</style>
</head>
<body>
<div class="container">
    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i> <?= htmlspecialchars($_SESSION['success']) ?>
        </div>
        <?php unset($_SESSION['success']); ?>
    <?php endif; ?>

    <div class="card">
        <div class="card-header">
            <i class="fas fa-check-circle"></i>
            <h1>Booking Confirmed!</h1>
            <p>Booking Reference: #<?= $booking['id'] ?></p>
        </div>
        
        <div class="card-body">
            <!-- Customer Information -->
            <div class="section">
                <h3 class="section-title">
                    <i class="fas fa-user"></i> Customer Information
                </h3>
                <div class="info-row">
                    <div class="info-label">Name:</div>
                    <div class="info-value"><?= htmlspecialchars($booking['customer_name']) ?></div>
                </div>
                <div class="info-row">
                    <div class="info-label">Email:</div>
                    <div class="info-value"><?= htmlspecialchars($booking['customer_email']) ?></div>
                </div>
                <div class="info-row">
                    <div class="info-label">Phone:</div>
                    <div class="info-value"><?= htmlspecialchars($booking['customer_phone']) ?></div>
                </div>
            </div>

            <!-- Pet Information -->
            <?php if ($booking['pet_name']): ?>
            <div class="section">
                <h3 class="section-title">
                    <i class="fas fa-paw"></i> Pet Information
                </h3>
                <div class="info-row">
                    <div class="info-label">Pet Name:</div>
                    <div class="info-value"><?= htmlspecialchars($booking['pet_name']) ?></div>
                </div>
                <div class="info-row">
                    <div class="info-label">Species:</div>
                    <div class="info-value"><?= htmlspecialchars($booking['pet_species']) ?></div>
                </div>
                <?php if ($booking['pet_breed']): ?>
                <div class="info-row">
                    <div class="info-label">Breed:</div>
                    <div class="info-value"><?= htmlspecialchars($booking['pet_breed']) ?></div>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <!-- Booking Details -->
            <div class="section">
                <h3 class="section-title">
                    <i class="fas fa-calendar-alt"></i> Booking Details
                </h3>
                <div class="info-row">
                    <div class="info-label">Service Type:</div>
                    <div class="info-value"><?= htmlspecialchars($booking['service_type']) ?></div>
                </div>
                <div class="info-row">
                    <div class="info-label">Caregiver:</div>
                    <div class="info-value"><?= htmlspecialchars($booking['caregiver_name']) ?></div>
                </div>
                <div class="info-row">
                    <div class="info-label">Check-in Date:</div>
                    <div class="info-value"><?= date('l, F j, Y', strtotime($booking['booking_date'])) ?></div>
                </div>
                <div class="info-row">
                    <div class="info-label">Check-in Time:</div>
                    <div class="info-value"><?= date('g:i A', strtotime($booking['booking_time'])) ?></div>
                </div>
                <div class="info-row">
                    <div class="info-label">Duration:</div>
                    <div class="info-value"><?= ($booking['duration_minutes'] / 60) ?> hours</div>
                </div>
                <div class="info-row">
                    <div class="info-label">Status:</div>
                    <div class="info-value">
                        <span class="status-badge status-confirmed"><?= strtoupper($booking['status']) ?></span>
                    </div>
                </div>
                <div class="info-row">
                    <div class="info-label">Payment Status:</div>
                    <div class="info-value">
                        <span class="status-badge status-unpaid"><?= strtoupper($booking['payment_status']) ?></span>
                    </div>
                </div>
                <?php if ($booking['service_details']): ?>
                <div class="info-row">
                    <div class="info-label">Special Instructions:</div>
                    <div class="info-value"><?= nl2br(htmlspecialchars($booking['service_details'])) ?></div>
                </div>
                <?php endif; ?>
            </div>

            <!-- Cost Summary -->
            <div class="cost-summary">
                <h4 style="margin-bottom:16px;color:#333">
                    <i class="fas fa-calculator"></i> Cost Summary
                </h4>
                <div class="cost-row">
                    <span>Total Amount:</span>
                    <span>KES <?= number_format($booking['total_cost'], 2) ?></span>
                </div>
            </div>

            <!-- Actions -->
            <div class="actions">
                <button onclick="window.print()" class="btn btn-secondary">
                    <i class="fas fa-print"></i> Print Receipt
                </button>
                <a href="caregiver_dashboard.php" class="btn btn-primary">
                    <i class="fas fa-home"></i> Back to Dashboard
                </a>
                <a href="new_pet_intake.php" class="btn btn-success">
                    <i class="fas fa-plus"></i> New Intake
                </a>
            </div>
        </div>
    </div>
</div>
</body>
</html>