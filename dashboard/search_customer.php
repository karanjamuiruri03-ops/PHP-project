<?php
// dashboard/search_customer.php - Search for existing customers
error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Content-Type: application/json');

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
        die(json_encode(['error' => 'Connection Error: ' . $e->getMessage()]));
    }
}

// Get search query
$query = $_GET['q'] ?? '';
$query = trim($query);

if (strlen($query) < 3) {
    echo json_encode([]);
    exit;
}

try {
    $pdo = getDB();
    
    // Search by email or phone
    $stmt = $pdo->prepare("
        SELECT id, full_name, email, phone 
        FROM users 
        WHERE role = 'customer' 
        AND (
            email LIKE ? 
            OR phone LIKE ? 
            OR full_name LIKE ?
        )
        LIMIT 10
    ");
    
    $searchTerm = "%{$query}%";
    $stmt->execute([$searchTerm, $searchTerm, $searchTerm]);
    
    $customers = $stmt->fetchAll();
    
    echo json_encode($customers);
    
} catch (PDOException $e) {
    error_log("Search error: " . $e->getMessage());
    echo json_encode(['error' => $e->getMessage()]);
}
?>