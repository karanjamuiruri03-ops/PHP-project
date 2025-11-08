<?php
// booking_confirmation.php — Shows booking confirmation
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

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
$booking_id = (int)($_GET['id'] ?? 0);

// Get booking details
$booking = null;
if ($booking_id > 0) {
    try {
        $stmt = $pdo->prepare("
            SELECT 
                b.*,
                COALESCE(cg.organization_name, cg.full_name, cg.name, 'Caregiver') AS caregiver_name,
                COALESCE(cg.phone, cg.mobile, '—') AS caregiver_phone,
                COALESCE(cg.email, '—') AS caregiver_email,
                COALESCE(p.name, '—') AS pet_name,
                COALESCE(u.full_name, u.name, 'Guest') AS client_name
            FROM bookings b
            LEFT JOIN caregivers_profile cg ON cg.id = b.service_provider_id
            LEFT JOIN pets p ON p.id = b.pet_id
            LEFT JOIN users u ON u.id = b.user_id
            WHERE b.booking_id = ?
            LIMIT 1
        ");
        $stmt->execute([$booking_id]);
        $booking = $stmt->fetch();
    } catch (PDOException $e) {}
}

if (!$booking) {
    header("Location: index.php");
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
*{margin:0;padding:0;box-sizing:border-box;font-family:'Segoe UI',Tahoma,Geneva,Verdana,sans-serif}
body{background:#f5f7fa;min-height:100vh}
.top-bar{background:#dc3545;color:#fff;text-align:center;padding:10px;font-size:14px;font-weight:600}
.navbar{background:linear-gradient(135deg,#ff8c42 0%,#ff6b35 100%);padding:15px 30px;display:flex;justify-content:space-between;align-items:center;box-shadow:0 2px 10px rgba(0,0,0,.1)}
.logo{font-size:24px;font-weight:700;color:#fff}
.container{max-width:700px;margin:40px auto;padding:0 20px}
.success-icon{text-align:center;margin-bottom:30px}
.success-icon i{font-size:80px;color:#28a745}
.confirmation-card{background:#fff;padding:40px;border-radius:10px;box-shadow:0 2px 10px rgba(0,0,0,.05);text-align:center}
.confirmation-card h1{color:#333;margin-bottom:10px}
.confirmation-card .subtitle{color:#666;margin-bottom:30px;font-size:16px}
.booking-id{background:#e7f3ff;border-left:4px solid #0066cc;padding:15px;border-radius:8px;margin:20px 0;text-align:left}
.booking-id strong{color:#0066cc;font-size:18px}
.booking-details{background:#f9f9f9;border-radius:8px;padding:20px;margin:20px 0;text-align:left}
.detail-row{display:flex;justify-content:space-between;padding:12px 0;border-bottom:1px solid #e0e0e0}
.detail-row:last-child{border-bottom:none}
.detail-label{font-weight:600;color:#666}
.detail-value{color:#333}
.status-badge{display:inline-block;padding:8px 16px;border-radius:20px;font-weight:600;margin:20px 0}
.status-pending{background:#fff3cd;color:#856404}
.status-confirmed{background:#d4edda;color:#155724}
.alert-info{background:#e7f3ff;border-left:4px solid #0066cc;padding:15px;border-radius:8px;margin:20px 0;text-align:left}
.btn{padding:12px 30px;border:none;border-radius:8px;font-size:16px;font-weight:600;cursor:pointer;transition:.2s;text-decoration:none;display:inline-flex;align-items:center;gap:10px;margin:10px 5px}
.btn-primary{background:linear-gradient(135deg,#ff8c42 0%,#ff6b35 100%);color:#fff}
.btn-primary:hover{transform:translateY(-2px);box-shadow:0 5px 15px rgba(255,107,53,.3)}
.btn-secondary{background:#6c757d;color:#fff}
.footer{background:#2c3e50;color:#fff;text-align:center;padding:20px;margin-top:40px}
</style>
</head>
<body>

<div class="top-bar">
    <i class="fas fa-phone-alt"></i> EMERGENCY 24/7 VET HOTLINE: +254113841411
</div>

<div class="navbar">
    <div class="logo">CutePets Kenya</div>
</div>

<div class="container">
    <div class="success-icon">
        <i class="fas fa-check-circle"></i>
    </div>

    <div class="confirmation-card">
        <h1>Booking Request Sent Successfully!</h1>
        <p class="subtitle">Thank you for choosing CutePets Kenya</p>

        <div class="booking-id">
            <i class="fas fa-receipt"></i>
            <strong>Booking Reference: #<?= $booking['booking_id'] ?></strong>
        </div>

        <div class="status-badge status-<?= $booking['status'] ?>">
            <?php if ($booking['status'] === 'pending'): ?>
                <i class="fas fa-clock"></i> Awaiting Caregiver Approval
            <?php elseif ($booking['status'] === 'confirmed'): ?>
                <i class="fas fa-check"></i> Confirmed
            <?php endif; ?>
        </div>

        <div class="booking-details">
            <div class="detail-row">
                <span class="detail-label"><i class="fas fa-user"></i> Client Name:</span>
                <span class="detail-value"><?= htmlspecialchars($booking['client_name']) ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label"><i class="fas fa-heart"></i> Caregiver:</span>
                <span class="detail-value"><?= htmlspecialchars($booking['caregiver_name']) ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label"><i class="fas fa-briefcase"></i> Service Type:</span>
                <span class="detail-value"><?= htmlspecialchars(ucfirst($booking['service_type'])) ?></span>
            </div>
            <?php if ($booking['pet_name'] !== '—'): ?>
            <div class="detail-row">
                <span class="detail-label"><i class="fas fa-paw"></i> Pet:</span>
                <span class="detail-value"><?= htmlspecialchars($booking['pet_name']) ?></span>
            </div>
            <?php endif; ?>
            <div class="detail-row">
                <span class="detail-label"><i class="fas fa-calendar"></i> Date:</span>
                <span class="detail-value"><?= date('F j, Y', strtotime($booking['booking_date'])) ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label"><i class="fas fa-clock"></i> Time:</span>
                <span class="detail-value"><?= date('h:i A', strtotime($booking['booking_time'])) ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label"><i class="fas fa-hourglass-half"></i> Duration:</span>
                <span class="detail-value"><?= (int)$booking['duration_minutes'] ?> minutes</span>
            </div>
        </div>

        <div class="alert-info">
            <strong><i class="fas fa-info-circle"></i> What's Next?</strong>
            <ul style="margin-top:10px;margin-left:20px;text-align:left;">
                <li>The caregiver will review your booking request</li>
                <li>You will be notified once they accept or decline</li>
                <li>We will send you a confirmation email with details</li>
                <li>If accepted, the caregiver will contact you directly</li>
            </ul>
        </div>

        <?php if ($booking['caregiver_phone'] !== '—'): ?>
        <div style="margin:20px 0;padding:15px;background:#f0f0f0;border-radius:8px;text-align:left;">
            <strong>Caregiver Contact:</strong><br>
            <i class="fas fa-phone"></i> <?= htmlspecialchars($booking['caregiver_phone']) ?><br>
            <?php if ($booking['caregiver_email'] !== '—'): ?>
                <i class="fas fa-envelope"></i> <?= htmlspecialchars($booking['caregiver_email']) ?>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <div style="margin-top:30px;">
            <a href="index.php" class="btn btn-primary">
                <i class="fas fa-home"></i> Back to Home
            </a>
            <a href="my_bookings.php" class="btn btn-secondary">
                <i class="fas fa-list"></i> View My Bookings
            </a>
        </div>

        <p style="margin-top:20px;color:#666;font-size:14px;">
            <i class="fas fa-question-circle"></i> Questions? Contact us at support@cutepetskenya.com
        </p>
    </div>
</div>

<div class="footer">
    © 2025 CutePets Kenya. All rights reserved. | Connecting hearts with paws across Kenya
</div>

</body>
</html>