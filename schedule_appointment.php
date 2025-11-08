<?php
session_start();
header('Content-Type: application/json');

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
        die(json_encode(['success' => false, 'message' => 'Database connection failed: ' . $e->getMessage()]));
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo = getDB();
        
        // Get form data
        $owner_name = trim($_POST['owner_name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $pet_name = trim($_POST['pet_name'] ?? '');
        $pet_type = trim($_POST['pet_type'] ?? '');
        $visit_type = trim($_POST['visit_type'] ?? '');
        $appointment_date = trim($_POST['appointment_date'] ?? '');
        $appointment_time = trim($_POST['appointment_time'] ?? '');
        $notes = trim($_POST['notes'] ?? '');
        
        // Validation
        if (empty($owner_name) || empty($phone) || empty($email) || empty($pet_name) || 
            empty($pet_type) || empty($visit_type) || empty($appointment_date) || empty($appointment_time)) {
            echo json_encode(['success' => false, 'message' => 'All required fields must be filled']);
            exit;
        }
        
        // Validate email
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            echo json_encode(['success' => false, 'message' => 'Invalid email address']);
            exit;
        }
        
        // Get user_id if logged in
        $user_id = $_SESSION['user_id'] ?? null;
        
        // IMPORTANT: Assign to vet_id = 1 (or get first available vet)
        $vet_id = 1;
        
        // Verify this vet exists
        $vetCheck = $pdo->prepare("SELECT id FROM veterinarians_profile WHERE id = ? LIMIT 1");
        $vetCheck->execute([$vet_id]);
        if (!$vetCheck->fetch()) {
            // If vet_id 1 doesn't exist, get the first available vet
            $vetStmt = $pdo->prepare("SELECT id FROM veterinarians_profile ORDER BY id ASC LIMIT 1");
            $vetStmt->execute();
            $vet = $vetStmt->fetch();
            $vet_id = $vet ? $vet['id'] : 1;
        }
        
        // Create scheduled_at datetime
        $scheduled_at = $appointment_date . ' ' . $appointment_time . ':00';
        
        // Insert into appointments table with ALL columns
        $stmt = $pdo->prepare("
            INSERT INTO appointments (
                user_id,
                vet_id,
                pet_id,
                pet_name,
                owner_name,
                owner_email,
                owner_phone,
                appointment_type,
                service_type,
                scheduled_at,
                appointment_date,
                appointment_time,
                description,
                vet_notes,
                status,
                created_at
            ) VALUES (?, ?, NULL, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NULL, 'scheduled', NOW())
        ");
        
        $stmt->execute([
            $user_id,
            $vet_id,
            $pet_name,
            $owner_name,
            $email,
            $phone,
            $visit_type,
            $visit_type,
            $scheduled_at,
            $appointment_date,
            $appointment_time,
            $notes
        ]);
        
        $appointment_id = $pdo->lastInsertId();
        
        // Store appointment details in session
        $_SESSION['last_appointment'] = [
            'id' => $appointment_id,
            'owner_name' => $owner_name,
            'pet_name' => $pet_name,
            'date' => $appointment_date,
            'time' => $appointment_time,
            'phone' => $phone,
            'email' => $email
        ];
        
        $scheduled_datetime = $appointment_date . ' ' . $appointment_time . ':00';
        
        // Send success response
        echo json_encode([
            'success' => true,
            'message' => 'Appointment scheduled successfully! The veterinarian will confirm your appointment shortly.',
            'appointment_id' => $appointment_id,
            'scheduled_at' => date('F j, Y \a\t g:i A', strtotime($scheduled_datetime)),
            'vet_id' => $vet_id
        ]);
        
    } catch (PDOException $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Error scheduling appointment: ' . $e->getMessage()
        ]);
    }
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid request method'
    ]);
}
?>