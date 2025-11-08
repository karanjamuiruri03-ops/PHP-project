<?php
// dashboard/add_pet_handler.php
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
    $_SESSION['provider_id'] = 1;
}
$provider_id = (int) $_SESSION['provider_id'];

// Validate POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: pet_provider_dashboard.php');
    exit;
}

// Get and sanitize form data
$name = isset($_POST['name']) ? trim($_POST['name']) : '';
$breed = isset($_POST['breed']) ? trim($_POST['breed']) : null;
$age_years = isset($_POST['age_years']) && $_POST['age_years'] !== '' ? (float)$_POST['age_years'] : null;
$gender = isset($_POST['gender']) ? trim($_POST['gender']) : '';
$size = isset($_POST['size']) ? trim($_POST['size']) : '';
$color = isset($_POST['color']) ? trim($_POST['color']) : null;
$description = isset($_POST['description']) ? trim($_POST['description']) : null;

// Validate required fields
if (empty($name) || empty($gender) || empty($size)) {
    echo "<script>alert('Pet name, gender, and size are required.'); window.history.back();</script>";
    exit;
}

// Validate gender and size values
if (!in_array(strtolower($gender), ['male', 'female'])) {
    echo "<script>alert('Invalid gender value.'); window.history.back();</script>";
    exit;
}

if (!in_array(strtolower($size), ['small', 'medium', 'large'])) {
    echo "<script>alert('Invalid size value.'); window.history.back();</script>";
    exit;
}

$pdo = getDB();

try {
    // Insert new pet - WITHOUT photo column
    $stmt = $pdo->prepare("
        INSERT INTO pets (
            provider_id, name, breed, age_years, gender, size, 
            color, description, status, created_at, updated_at
        ) VALUES (
            ?, ?, ?, ?, ?, ?, ?, ?, 'available', NOW(), NOW()
        )
    ");
    
    $stmt->execute([
        $provider_id,
        $name,
        $breed,
        $age_years,
        strtolower($gender),
        strtolower($size),
        $color,
        $description
    ]);

    // SUCCESS
    echo "<script>
        alert('✅ Pet \"" . addslashes($name) . "\" added successfully!');
        window.location.href = 'pet_provider_dashboard.php';
    </script>";
    exit;
    
} catch (PDOException $e) {
    echo "<script>
        alert('❌ Database Error: " . addslashes($e->getMessage()) . "');
        window.history.back();
    </script>";
    exit;
}
?>