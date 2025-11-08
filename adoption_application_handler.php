<?php
// adoption_application_handler.php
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

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    $_SESSION['error'] = "Please login to submit an adoption application.";
    header('Location: login.php');
    exit;
}

$user_id = (int) $_SESSION['user_id'];

// Validate POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

// Get form data
$pet_id = isset($_POST['pet_id']) ? (int)$_POST['pet_id'] : 0;
$applicant_name = isset($_POST['applicant_name']) ? trim($_POST['applicant_name']) : '';
$applicant_email = isset($_POST['applicant_email']) ? trim($_POST['applicant_email']) : '';
$applicant_phone = isset($_POST['applicant_phone']) ? trim($_POST['applicant_phone']) : '';
$applicant_age = isset($_POST['applicant_age']) ? (int)$_POST['applicant_age'] : 0;
$applicant_address = isset($_POST['applicant_address']) ? trim($_POST['applicant_address']) : '';
$housing_type = isset($_POST['housing_type']) ? trim($_POST['housing_type']) : '';
$has_yard = isset($_POST['has_yard']) ? 1 : 0;
$has_other_pets = isset($_POST['has_other_pets']) ? 1 : 0;
$other_pets_description = isset($_POST['other_pets_description']) ? trim($_POST['other_pets_description']) : '';
$experience_with_pets = isset($_POST['experience_with_pets']) ? trim($_POST['experience_with_pets']) : '';
$reason_for_adoption = isset($_POST['reason_for_adoption']) ? trim($_POST['reason_for_adoption']) : '';

// Validate required fields
if ($pet_id <= 0) {
    $_SESSION['error'] = "Invalid pet selection.";
    header('Location: index.php');
    exit;
}

if (empty($applicant_name) || empty($applicant_email) || empty($applicant_phone)) {
    $_SESSION['error'] = "Name, email, and phone are required.";
    header('Location: adoption_form.php?pet_id=' . $pet_id);
    exit;
}

// Validate email
if (!filter_var($applicant_email, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['error'] = "Invalid email format.";
    header('Location: adoption_form.php?pet_id=' . $pet_id);
    exit;
}

$pdo = getDB();

try {
    // Check if pet exists and is available
    $stmt = $pdo->prepare("SELECT id, name, status FROM pets WHERE id = ?");
    $stmt->execute([$pet_id]);
    $pet = $stmt->fetch();
    
    if (!$pet) {
        $_SESSION['error'] = "Pet not found.";
        header('Location: index.php');
        exit;
    }
    
    if ($pet['status'] !== 'available') {
        $_SESSION['error'] = "This pet is no longer available for adoption.";
        header('Location: index.php');
        exit;
    }
    
    // Check if user already has a pending application for this pet
    $stmt = $pdo->prepare("
        SELECT id FROM adoption_applications 
        WHERE user_id = ? AND pet_id = ? AND application_status = 'pending'
    ");
    $stmt->execute([$user_id, $pet_id]);
    
    if ($stmt->fetch()) {
        $_SESSION['error'] = "You already have a pending application for this pet.";
        header('Location: index.php');
        exit;
    }
    
    // Insert adoption application
    $stmt = $pdo->prepare("
        INSERT INTO adoption_applications (
            user_id,
            pet_id,
            applicant_name,
            applicant_email,
            applicant_phone,
            applicant_age,
            applicant_address,
            housing_type,
            has_yard,
            has_other_pets,
            other_pets_description,
            experience_with_pets,
            reason_for_adoption,
            application_status,
            created_at,
            updated_at
        ) VALUES (
            ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW(), NOW()
        )
    ");
    
    $stmt->execute([
        $user_id,
        $pet_id,
        $applicant_name,
        $applicant_email,
        $applicant_phone,
        $applicant_age,
        $applicant_address,
        $housing_type,
        $has_yard,
        $has_other_pets,
        $other_pets_description,
        $experience_with_pets,
        $reason_for_adoption
    ]);
    
    // Update pet status to pending (optional - you can keep it as available)
    // $pdo->prepare("UPDATE pets SET status = 'pending' WHERE id = ?")->execute([$pet_id]);
    
    $_SESSION['success'] = "Your adoption application has been submitted successfully! The pet provider will review it shortly.";
    header('Location: index.php');
    exit;
    
} catch (PDOException $e) {
    $_SESSION['error'] = "Error submitting application: " . $e->getMessage();
    header('Location: adoption_form.php?pet_id=' . $pet_id);
    exit;
}
?>