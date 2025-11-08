<?php
// dashboard/schedule_appointment.php - Manual appointment creation by vet
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

function getDB() {
    $host = "localhost"; $db="cutepets_kenya"; $user="root"; $pass="";
    return new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4",$user,$pass,[
        PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,
    ]);
}
$pdo = getDB();

// Get vet_id from session
if (!isset($_SESSION['vet_id'])) { $_SESSION['vet_id'] = 1; }
$vet_id = (int)$_SESSION['vet_id'];

// Handle form submission
$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $owner_name = trim($_POST['owner_name'] ?? '');
        $owner_phone = trim($_POST['owner_phone'] ?? '');
        $owner_email = trim($_POST['owner_email'] ?? '');
        $pet_name = trim($_POST['pet_name'] ?? '');
        $pet_species = trim($_POST['pet_species'] ?? '');
        $appointment_type = trim($_POST['appointment_type'] ?? '');
        $appointment_date = trim($_POST['appointment_date'] ?? '');
        $appointment_time = trim($_POST['appointment_time'] ?? '');
        $notes = trim($_POST['notes'] ?? '');
        
        if (empty($owner_name) || empty($pet_name) || empty($appointment_date) || empty($appointment_time)) {
            throw new Exception('Please fill in all required fields');
        }
        
        $scheduled_at = $appointment_date . ' ' . $appointment_time . ':00';
        
        // Insert into appointments table
        $stmt = $pdo->prepare("
            INSERT INTO appointments (
                vet_id, 
                pet_name,
                owner_name,
                owner_email,
                owner_phone,
                appointment_type, 
                status, 
                scheduled_at,
                appointment_date,
                appointment_time,
                service_type,
                description,
                created_at
            ) VALUES (?, ?, ?, ?, ?, ?, 'scheduled', ?, ?, ?, ?, ?, NOW())
        ");
        
        $stmt->execute([
            $vet_id,
            $pet_name,
            $owner_name,
            $owner_email,
            $owner_phone,
            $appointment_type,
            $scheduled_at,
            $appointment_date,
            $appointment_time,
            $appointment_type,
            $notes
        ]);
        
        $success_message = 'Appointment scheduled successfully!';
        
        // Clear form data
        $_POST = [];
        
    } catch (Exception $e) {
        $error_message = 'Error: ' . $e->getMessage();
    }
}

// Fetch existing users/owners for quick selection
$existing_owners = [];
try {
    $stmt = $pdo->query("SELECT DISTINCT owner_name, owner_email, owner_phone 
                         FROM appointments 
                         WHERE owner_name IS NOT NULL AND owner_name != ''
                         ORDER BY owner_name ASC 
                         LIMIT 50");
    $existing_owners = $stmt->fetchAll();
} catch (Throwable $e) {}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Schedule Appointment - CutePets Kenya</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
    *{margin:0;padding:0;box-sizing:border-box;font-family:system-ui,-apple-system,Segoe UI,Roboto,Helvetica,Arial}
    body{background:#f5f7fa;min-height:100vh;padding:20px}
    .container{max-width:800px;margin:0 auto}
    .header{background:#fff;padding:20px;border-radius:10px;box-shadow:0 2px 10px rgba(0,0,0,.05);margin-bottom:20px;display:flex;justify-content:space-between;align-items:center}
    .btn{padding:10px 16px;border:none;border-radius:8px;font-weight:600;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;gap:8px;transition:.3s}
    .btn-secondary{background:#6c757d;color:#fff}
    .btn-secondary:hover{background:#5a6268}
    .form-container{background:#fff;padding:30px;border-radius:10px;box-shadow:0 2px 10px rgba(0,0,0,.05)}
    .form-group{margin-bottom:20px}
    .form-group label{display:block;font-weight:600;color:#333;margin-bottom:8px;font-size:14px}
    .form-group input,.form-group select,.form-group textarea{width:100%;padding:12px;border:2px solid #e4edf5;border-radius:8px;font-size:14px;transition:.3s}
    .form-group input:focus,.form-group select:focus,.form-group textarea:focus{outline:none;border-color:#dc3545}
    .form-row{display:grid;grid-template-columns:1fr 1fr;gap:15px}
    textarea{resize:vertical;min-height:100px}
    .btn-primary{background:#dc3545;color:#fff;width:100%;padding:14px;font-size:16px}
    .btn-primary:hover{background:#c82333}
    .alert{padding:15px;border-radius:8px;margin-bottom:20px}
    .alert-success{background:#d4edda;color:#155724;border:1px solid #c3e6cb}
    .alert-error{background:#f8d7da;color:#721c24;border:1px solid #f5c6cb}
    .required{color:#dc3545}
    @media(max-width:768px){.form-row{grid-template-columns:1fr}}
</style>
</head>
<body>
<div class="container">
    <!-- Header -->
    <div class="header">
        <div>
            <h2 style="color:#333;margin-bottom:5px">Schedule Appointment</h2>
            <div style="color:#666;font-size:14px">Add a new appointment manually</div>
        </div>
        <a href="veterinarian_dashboard.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Back to Dashboard
        </a>
    </div>

    <!-- Success/Error Messages -->
    <?php if ($success_message): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i> <?= htmlspecialchars($success_message) ?>
        </div>
    <?php endif; ?>
    
    <?php if ($error_message): ?>
        <div class="alert alert-error">
            <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error_message) ?>
        </div>
    <?php endif; ?>

    <!-- Appointment Form -->
    <div class="form-container">
        <form method="POST" action="" id="appointmentForm">
            <h3 style="color:#333;margin-bottom:20px;border-bottom:2px solid #dc3545;padding-bottom:10px">
                <i class="fas fa-user"></i> Owner Information
            </h3>
            
            <div class="form-row">
                <div class="form-group">
                    <label>Owner Name <span class="required">*</span></label>
                    <input type="text" name="owner_name" id="owner_name" required 
                           list="owner-list" placeholder="Enter owner name">
                    <datalist id="owner-list">
                        <?php foreach ($existing_owners as $owner): ?>
                            <option value="<?= htmlspecialchars($owner['owner_name']) ?>">
                        <?php endforeach; ?>
                    </datalist>
                </div>
                
                <div class="form-group">
                    <label>Phone Number</label>
                    <input type="tel" name="owner_phone" id="owner_phone" placeholder="+254...">
                </div>
            </div>
            
            <div class="form-group">
                <label>Email Address</label>
                <input type="email" name="owner_email" id="owner_email" placeholder="owner@example.com">
            </div>

            <h3 style="color:#333;margin:30px 0 20px;border-bottom:2px solid #dc3545;padding-bottom:10px">
                <i class="fas fa-paw"></i> Pet Information
            </h3>
            
            <div class="form-row">
                <div class="form-group">
                    <label>Pet Name <span class="required">*</span></label>
                    <input type="text" name="pet_name" required placeholder="e.g., Max">
                </div>
                
                <div class="form-group">
                    <label>Species</label>
                    <select name="pet_species">
                        <option value="dog">Dog</option>
                        <option value="cat">Cat</option>
                        <option value="bird">Bird</option>
                        <option value="rabbit">Rabbit</option>
                        <option value="other">Other</option>
                    </select>
                </div>
            </div>

            <h3 style="color:#333;margin:30px 0 20px;border-bottom:2px solid #dc3545;padding-bottom:10px">
                <i class="fas fa-calendar"></i> Appointment Details
            </h3>
            
            <div class="form-group">
                <label>Appointment Type <span class="required">*</span></label>
                <select name="appointment_type" required>
                    <option value="">Select type</option>
                    <option value="checkup">General Checkup</option>
                    <option value="vaccination">Vaccination</option>
                    <option value="surgery">Surgery</option>
                    <option value="consult">Consultation</option>
                    <option value="emergency">Emergency</option>
                    <option value="grooming">Grooming</option>
                    <option value="followup">Follow-up Visit</option>
                    <option value="other">Other</option>
                </select>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>Date <span class="required">*</span></label>
                    <input type="date" name="appointment_date" required>
                </div>
                
                <div class="form-group">
                    <label>Time <span class="required">*</span></label>
                    <input type="time" name="appointment_time" required>
                </div>
            </div>
            
            <div class="form-group">
                <label>Notes / Reason for Visit</label>
                <textarea name="notes" placeholder="Add any relevant notes about the appointment..."></textarea>
            </div>
            
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-calendar-check"></i> Schedule Appointment
            </button>
        </form>
    </div>
</div>

<script>
// Set minimum date to today
document.addEventListener('DOMContentLoaded', function() {
    const dateInput = document.querySelector('input[type="date"]');
    if (dateInput) {
        const today = new Date().toISOString().split('T')[0];
        dateInput.setAttribute('min', today);
        dateInput.value = today; // Default to today
    }
    
    // Set default time to next hour
    const timeInput = document.querySelector('input[type="time"]');
    if (timeInput && !timeInput.value) {
        const now = new Date();
        now.setHours(now.getHours() + 1);
        const hours = String(now.getHours()).padStart(2, '0');
        timeInput.value = hours + ':00';
    }
    
    // Auto-fill phone and email when selecting existing owner
    const ownerNameInput = document.getElementById('owner_name');
    const ownerPhoneInput = document.getElementById('owner_phone');
    const ownerEmailInput = document.getElementById('owner_email');
    
    const existingOwners = <?= json_encode($existing_owners) ?>;
    
    ownerNameInput.addEventListener('change', function() {
        const selectedName = this.value;
        const owner = existingOwners.find(o => o.owner_name === selectedName);
        
        if (owner) {
            if (owner.owner_phone && !ownerPhoneInput.value) {
                ownerPhoneInput.value = owner.owner_phone;
            }
            if (owner.owner_email && !ownerEmailInput.value) {
                ownerEmailInput.value = owner.owner_email;
            }
        }
    });
});
</script>
</body>
</html>