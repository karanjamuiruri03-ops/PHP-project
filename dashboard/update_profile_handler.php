<?php
// dashboard/update_application_handler.php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();

// Database connection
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

// Check if provider is logged in
if (!isset($_SESSION['provider_id'])) {
    $_SESSION['provider_id'] = 1; // Demo fallback
}
$provider_id = (int) $_SESSION['provider_id'];

// Validate POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: pet_provider_dashboard.php');
    exit;
}

// Get form data
$application_id = isset($_POST['application_id']) ? (int)$_POST['application_id'] : 0;
$status = isset($_POST['status']) ? trim($_POST['status']) : '';

// Validate inputs
if ($application_id <= 0 || !in_array($status, ['approved', 'rejected'])) {
    $_SESSION['error'] = "Invalid application data.";
    header('Location: pet_provider_dashboard.php');
    exit;
}

$pdo = getDB();

try {
    // Verify that this application belongs to the provider's pet
    $stmt = $pdo->prepare("
        SELECT aa.id, aa.pet_id, aa.user_id
        FROM adoption_applications aa
        INNER JOIN pets p ON p.id = aa.pet_id
        WHERE aa.id = ? AND p.provider_id = ?
    ");
    $stmt->execute([$application_id, $provider_id]);
    $application = $stmt->fetch();

    if (!$application) {
        $_SESSION['error'] = "Application not found or access denied.";
        header('Location: pet_provider_dashboard.php');
        exit;
    }

    // Start transaction
    $pdo->beginTransaction();

    // Update application status
    $stmt = $pdo->prepare("
        UPDATE adoption_applications 
        SET application_status = ?, updated_at = NOW() 
        WHERE id = ?
    ");
    $stmt->execute([$status, $application_id]);

    // If approved, update pet status to adopted and reject other applications
    if ($status === 'approved') {
        // Update pet status
        $stmt = $pdo->prepare("
            UPDATE pets 
            SET status = 'adopted', updated_at = NOW() 
            WHERE id = ?
        ");
        $stmt->execute([$application['pet_id']]);

        // Reject all other pending applications for this pet
        $stmt = $pdo->prepare("
            UPDATE adoption_applications 
            SET application_status = 'rejected', updated_at = NOW() 
            WHERE pet_id = ? AND id != ? AND application_status = 'pending'
        ");
        $stmt->execute([$application['pet_id'], $application_id]);
    }

    // Commit transaction
    $pdo->commit();

    $_SESSION['success'] = "Application " . ($status === 'approved' ? 'approved' : 'rejected') . " successfully!";
    
} catch (PDOException $e) {
    // Rollback on error
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $_SESSION['error'] = "Error updating application: " . $e->getMessage();
}

header('Location: pet_provider_dashboard.php');
exit;
?>