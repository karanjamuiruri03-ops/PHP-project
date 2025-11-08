<?php
// dashboard/update_booking_status.php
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

// Check if request is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: caregiver_dashboard.php');
    exit;
}

// Get POST data
$booking_id = isset($_POST['booking_id']) ? (int)$_POST['booking_id'] : 0;
$status = isset($_POST['status']) ? trim($_POST['status']) : '';

// Validate input
if ($booking_id <= 0 || !in_array($status, ['confirmed', 'cancelled', 'completed'])) {
    $_SESSION['error'] = "Invalid booking or status";
    header('Location: caregiver_dashboard.php');
    exit;
}

// Get caregiver ID from session
if (!isset($_SESSION['caregiver_id'])) {
    $_SESSION['caregiver_id'] = 1; // Demo fallback
}
$caregiver_id = (int)$_SESSION['caregiver_id'];

$pdo = getDB();

try {
    // Verify that this booking belongs to this caregiver
    $stmt = $pdo->prepare("
        SELECT b.id, b.user_id, b.status, b.service_provider_id, u.full_name, u.email
        FROM bookings b
        INNER JOIN users u ON u.id = b.user_id
        WHERE b.id = ? AND b.service_provider_id = ?
    ");
    $stmt->execute([$booking_id, $caregiver_id]);
    $booking = $stmt->fetch();
    
    if (!$booking) {
        $_SESSION['error'] = "Booking not found or you don't have permission to update it";
        header('Location: caregiver_dashboard.php');
        exit;
    }
    
    // Don't allow updating completed or cancelled bookings to other statuses
    if (in_array($booking['status'], ['completed', 'cancelled']) && $status !== $booking['status']) {
        $_SESSION['error'] = "Cannot update a " . $booking['status'] . " booking";
        header('Location: caregiver_dashboard.php');
        exit;
    }
    
    // Update the booking status
    $updateStmt = $pdo->prepare("
        UPDATE bookings 
        SET status = ?, 
            updated_at = NOW()
        WHERE id = ?
    ");
    $updateStmt->execute([$status, $booking_id]);
    
    // Create notification for the customer
    $notification_messages = [
        'confirmed' => 'Your booking has been confirmed!',
        'cancelled' => 'Your booking has been declined by the caregiver.',
        'completed' => 'Your booking has been completed. Please leave a review!'
    ];
    
    try {
        $notifyStmt = $pdo->prepare("
            INSERT INTO service_notifications (
                user_id,
                booking_id,
                notification_type,
                message,
                is_read,
                created_at
            ) VALUES (?, ?, ?, ?, 0, NOW())
        ");
        
        $notifyStmt->execute([
            $booking['user_id'],
            $booking_id,
            'booking_status_update',
            $notification_messages[$status]
        ]);
    } catch (PDOException $e) {
        // Notification creation failed, but continue
        error_log("Notification Error: " . $e->getMessage());
    }
    
    // Send email notification (optional - implement if you have email setup)
    // sendBookingStatusEmail($booking['email'], $booking['full_name'], $status);
    
    $success_messages = [
        'confirmed' => "Booking confirmed successfully! The customer has been notified.",
        'cancelled' => "Booking declined. The customer has been notified.",
        'completed' => "Booking marked as completed!"
    ];
    
    $_SESSION['success'] = $success_messages[$status];
    
} catch (PDOException $e) {
    $_SESSION['error'] = "Database error: " . $e->getMessage();
    error_log("Booking Update Error: " . $e->getMessage());
}

// Redirect back to caregiver dashboard
header('Location: caregiver_dashboard.php');
exit;
?>