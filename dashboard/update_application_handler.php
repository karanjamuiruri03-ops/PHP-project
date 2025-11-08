<?php
// dashboard/update_application_handler.php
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
    header('Location: pet_provider_dashboard.php');
    exit;
}

// Get POST data
$application_id = isset($_POST['application_id']) ? (int)$_POST['application_id'] : 0;
$status = isset($_POST['status']) ? trim($_POST['status']) : '';

// Validate input
if ($application_id <= 0 || !in_array($status, ['approved', 'rejected'])) {
    $_SESSION['error'] = "Invalid application or status";
    header('Location: pet_provider_dashboard.php');
    exit;
}

// Get provider ID from session
if (!isset($_SESSION['provider_id'])) {
    $_SESSION['provider_id'] = 1; // Demo fallback
}
$provider_id = (int)$_SESSION['provider_id'];

$pdo = getDB();

try {
    // Verify that this application belongs to a pet owned by this provider
    $stmt = $pdo->prepare("
        SELECT aa.id, aa.pet_id, p.provider_id
        FROM adoption_applications aa
        INNER JOIN pets p ON p.id = aa.pet_id
        WHERE aa.id = ? AND p.provider_id = ?
    ");
    $stmt->execute([$application_id, $provider_id]);
    $application = $stmt->fetch();
    
    if (!$application) {
        $_SESSION['error'] = "Application not found or you don't have permission to update it";
        header('Location: pet_provider_dashboard.php');
        exit;
    }
    
    // Update the application status
    $updateStmt = $pdo->prepare("
        UPDATE adoption_applications 
        SET application_status = ?, 
            updated_at = NOW()
        WHERE id = ?
    ");
    $updateStmt->execute([$status, $application_id]);
    
    // If approved, optionally update pet status to 'adopted'
    if ($status === 'approved') {
        $petUpdateStmt = $pdo->prepare("
            UPDATE pets 
            SET status = 'adopted',
                updated_at = NOW()
            WHERE id = ?
        ");
        $petUpdateStmt->execute([$application['pet_id']]);
    }
    
    $_SESSION['success'] = "Application " . ucfirst($status) . " successfully!";
    
} catch (PDOException $e) {
    $_SESSION['error'] = "Database error: " . $e->getMessage();
}

// Redirect back to dashboard
header('Location: pet_provider_dashboard.php');
exit;
?>