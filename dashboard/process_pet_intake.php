<?php
// dashboard/process_pet_intake.php - Process walk-in customer intake - FIXED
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
    header('Location: new_pet_intake.php');
    exit;
}

// Get caregiver ID from session
if (!isset($_SESSION['caregiver_id'])) {
    $_SESSION['caregiver_id'] = 1; // Demo fallback
}
$caregiver_id = (int)$_SESSION['caregiver_id'];

$pdo = getDB();
$pdo->beginTransaction();

try {
    $user_id = null;
    $pet_id = null;
    
    // Check if using existing customer or creating new one
    $existing_user_id = isset($_POST['existing_user_id']) ? (int)$_POST['existing_user_id'] : 0;
    
    if ($existing_user_id > 0) {
        // Using existing customer
        $user_id = $existing_user_id;
        
        // Verify user exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        if (!$stmt->fetch()) {
            throw new Exception("Selected customer not found");
        }
    } else {
        // Create new customer
        $customer_name = trim($_POST['customer_name'] ?? '');
        $customer_email = trim($_POST['customer_email'] ?? '');
        $customer_phone = trim($_POST['customer_phone'] ?? '');
        $customer_address = trim($_POST['customer_address'] ?? '');
        
        // Validate required fields
        if (empty($customer_name) || empty($customer_email) || empty($customer_phone)) {
            throw new Exception("Customer name, email, and phone are required");
        }
        
        // Validate email format
        if (!filter_var($customer_email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception("Invalid email format");
        }
        
        // Check if email already exists
        $checkEmail = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $checkEmail->execute([$customer_email]);
        if ($checkEmail->fetch()) {
            throw new Exception("A customer with this email already exists. Please use 'Search Existing Customer'");
        }
        
        // Generate a temporary password
        $temp_password = bin2hex(random_bytes(8));
        $hashed_password = password_hash($temp_password, PASSWORD_DEFAULT);
        
        // Insert new user WITHOUT id_number (column doesn't exist)
        $insertUser = $pdo->prepare("
            INSERT INTO users (
                full_name, 
                email, 
                phone, 
                password,
                address,
                created_at
            ) VALUES (?, ?, ?, ?, ?, 'customer', NOW())
        ");
        
        $insertUser->execute([
            $customer_name,
            $customer_email,
            $customer_phone,
            $hashed_password,
            $customer_address
        ]);
        
        $user_id = $pdo->lastInsertId();
        
        // Store temp password in session for display (optional - for sending to customer)
        $_SESSION['new_customer_password'] = $temp_password;
        
        // Create new pet if provided
        $pet_name = trim($_POST['pet_name'] ?? '');
        $pet_species = trim($_POST['pet_species'] ?? '');
        $pet_gender = trim($_POST['pet_gender'] ?? '');
        
        if (!empty($pet_name) && !empty($pet_species) && !empty($pet_gender)) {
            $pet_breed = trim($_POST['pet_breed'] ?? '');
            $pet_age = !empty($_POST['pet_age']) ? (float)$_POST['pet_age'] : null;
            $pet_size = trim($_POST['pet_size'] ?? '');
            $pet_medical_notes = trim($_POST['pet_medical_notes'] ?? '');
            
            $insertPet = $pdo->prepare("
                INSERT INTO pets (
                    owner_id,
                    name,
                    species,
                    breed,
                    age_years,
                    gender,
                    size,
                    medical_notes,
                    status,
                    created_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'owned', NOW())
            ");
            
            $insertPet->execute([
                $user_id,
                $pet_name,
                $pet_species,
                $pet_breed,
                $pet_age,
                $pet_gender,
                $pet_size,
                $pet_medical_notes
            ]);
            
            $pet_id = $pdo->lastInsertId();
        }
    }
    
    // Get booking details
    $service_provider_id = (int)($_POST['service_provider_id'] ?? $caregiver_id);
    $service_type = trim($_POST['service_type'] ?? '');
    $booking_date = trim($_POST['booking_date'] ?? '');
    $booking_time = trim($_POST['booking_time'] ?? '');
    $duration_minutes = (int)($_POST['duration_minutes'] ?? 0);
    $service_details = trim($_POST['service_details'] ?? '');
    $total_cost = (float)($_POST['total_cost'] ?? 0);
    $payment_method = trim($_POST['payment_method'] ?? 'cash');
    
    // Validate booking fields
    if (empty($booking_date) || empty($booking_time) || $duration_minutes <= 0) {
        throw new Exception("Booking date, time, and duration are required");
    }
    
    // Validate date is not in the past
    $selected_date = new DateTime($booking_date);
    $today = new DateTime('today');
    if ($selected_date < $today) {
        throw new Exception("Booking date cannot be in the past");
    }
    
    // Insert booking with 'confirmed' status (walk-in is pre-confirmed)
    $insertBooking = $pdo->prepare("
        INSERT INTO bookings (
            user_id,
            service_provider_id,
            service_type,
            pet_id,
            booking_date,
            booking_time,
            duration_minutes,
            status,
            service_details,
            total_cost,
            payment_status,
            notes,
            created_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, 'confirmed', ?, ?, 'unpaid', '', NOW())
    ");
    
    $insertBooking->execute([
        $user_id,
        $service_provider_id,
        $service_type,
        $pet_id,
        $booking_date,
        $booking_time,
        $duration_minutes,
        $service_details,
        $total_cost
    ]);
    
    $booking_id = $pdo->lastInsertId();
    
    // Create payment record (if transactions table exists)
    try {
        $insertPayment = $pdo->prepare("
            INSERT INTO transactions (
                user_id,
                booking_id,
                amount,
                payment_method,
                transaction_status,
                created_at
            ) VALUES (?, ?, ?, ?, 'pending', NOW())
        ");
        
        $insertPayment->execute([
            $user_id,
            $booking_id,
            $total_cost,
            $payment_method
        ]);
    } catch (PDOException $e) {
        // If transactions table doesn't exist, continue without payment record
        error_log("Payment record error: " . $e->getMessage());
    }
    
    // Commit transaction
    $pdo->commit();
    
    // Success message
    $success_msg = "Pet intake completed successfully! Booking #$booking_id has been created and confirmed.";
    if (isset($_SESSION['new_customer_password'])) {
        $success_msg .= " New customer account created. Temporary password: " . $_SESSION['new_customer_password'];
    }
    
    $_SESSION['success'] = $success_msg;
    $_SESSION['last_booking_id'] = $booking_id;
    
    // Redirect to booking confirmation page or back to dashboard
    header('Location: booking_confirmation.php?id=' . $booking_id);
    exit;
    
} catch (Exception $e) {
    $pdo->rollBack();
    $_SESSION['error'] = $e->getMessage();
    error_log("Pet Intake Error: " . $e->getMessage());
    header('Location: new_pet_intake.php');
    exit;
} catch (PDOException $e) {
    $pdo->rollBack();
    $_SESSION['error'] = "Database error: " . $e->getMessage();
    error_log("Pet Intake DB Error: " . $e->getMessage());
    header('Location: new_pet_intake.php');
    exit;
}
?>