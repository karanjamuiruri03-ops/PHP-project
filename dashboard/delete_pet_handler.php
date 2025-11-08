<?php
// dashboard/delete_pet_handler.php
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
$pet_id = isset($_POST['pet_id']) ? (int)$_POST['pet_id'] : 0;

// Validate input
if ($pet_id <= 0) {
    $_SESSION['error'] = "Invalid pet ID.";
    header('Location: pet_provider_dashboard.php');
    exit;
}

$pdo = getDB();

try {
    // Verify that this pet belongs to the provider
    $stmt = $pdo->prepare("SELECT id, photo FROM pets WHERE id = ? AND provider_id = ?");
    $stmt->execute([$pet_id, $provider_id]);
    $pet = $stmt->fetch();

    if (!$pet) {
        $_SESSION['error'] = "Pet not found or access denied.";
        header('Location: pet_provider_dashboard.php');
        exit;
    }

    // Check if pet has any approved applications
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as count 
        FROM adoption_applications 
        WHERE pet_id = ? AND application_status = 'approved'
    ");
    $stmt->execute([$pet_id]);
    $result = $stmt->fetch();

    if ($result['count'] > 0) {
        $_SESSION['error'] = "Cannot delete pet with approved adoption applications.";
        header('Location: pet_provider_dashboard.php');
        exit;
    }

    // Start transaction
    $pdo->beginTransaction();

    // Delete related applications first (foreign key constraint)
    $stmt = $pdo->prepare("DELETE FROM adoption_applications WHERE pet_id = ?");
    $stmt->execute([$pet_id]);

    // Delete the pet
    $stmt = $pdo->prepare("DELETE FROM pets WHERE id = ?");
    $stmt->execute([$pet_id]);

    // Delete pet photo if exists
    if (!empty($pet['photo']) && file_exists("../uploads/" . $pet['photo'])) {
        unlink("../uploads/" . $pet['photo']);
    }

    // Commit transaction
    $pdo->commit();

    $_SESSION['success'] = "Pet deleted successfully!";
    
} catch (PDOException $e) {
    // Rollback on error
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $_SESSION['error'] = "Error deleting pet: " . $e->getMessage();
}

header('Location: pet_provider_dashboard.php');
exit;
?>