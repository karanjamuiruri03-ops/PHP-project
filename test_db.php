<?php
// Enable error reporting
ini_set('display_errors', 1);
error_reporting(E_ALL);

echo "<h2>Database Connection Test</h2>";

// Database credentials
$host = 'localhost';
$dbname = 'cutepets_kenya';
$username = 'root';
$password = '';

try {
    // Create connection
    $conn = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "✅ <strong>Database connection successful!</strong><br><br>";
    
    // Test users table
    $stmt = $conn->query("SELECT COUNT(*) as count FROM users");
    $result = $stmt->fetch();
    echo "✅ Users table: " . $result['count'] . " users<br>";
    
    // Test all new tables
    $tables = [
        'caregivers_profile',
        'caregiver_pets', 
        'caregiver_reviews',
        'veterinarians_profile',
        'vet_appointments',
        'medical_records',
        'vet_reviews',
        'trainers_profile',
        'training_sessions',
        'training_enrollments',
        'training_progress',
        'trainer_reviews'
    ];
    
    echo "<br><h3>Checking New Tables:</h3>";
    
    foreach($tables as $table) {
        try {
            $stmt = $conn->query("SELECT COUNT(*) as count FROM $table");
            $result = $stmt->fetch();
            echo "✅ $table: " . $result['count'] . " records<br>";
        } catch(PDOException $e) {
            echo "❌ $table: NOT FOUND<br>";
        }
    }
    
} catch(PDOException $e) {
    echo "❌ <strong>Connection failed:</strong> " . $e->getMessage();
}
?>