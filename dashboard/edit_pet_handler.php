<?php
// dashboard/edit_pet_handler.php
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

$pdo = getDB();

// Handle GET request - Display edit form
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $pet_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    
    if ($pet_id <= 0) {
        $_SESSION['error'] = "Invalid pet ID.";
        header('Location: pet_provider_dashboard.php');
        exit;
    }
    
    // Fetch pet data
    try {
        $stmt = $pdo->prepare("
            SELECT * FROM pets 
            WHERE id = ? AND provider_id = ?
        ");
        $stmt->execute([$pet_id, $provider_id]);
        $pet = $stmt->fetch();
        
        if (!$pet) {
            $_SESSION['error'] = "Pet not found or access denied.";
            header('Location: pet_provider_dashboard.php');
            exit;
        }
    } catch (PDOException $e) {
        $_SESSION['error'] = "Error loading pet: " . $e->getMessage();
        header('Location: pet_provider_dashboard.php');
        exit;
    }
    
    // Display edit form
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Edit Pet - CutePets Kenya</title>
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
        <style>
            *{margin:0;padding:0;box-sizing:border-box;font-family:system-ui,-apple-system,Segoe UI,Roboto,Helvetica,Arial}
            body{background:#f5f7fa;padding:20px}
            .container{max-width:800px;margin:0 auto}
            .card{background:#fff;border-radius:10px;box-shadow:0 2px 10px rgba(0,0,0,.05);padding:30px}
            .header{margin-bottom:30px}
            .header h2{color:#333;display:flex;gap:10px;align-items:center}
            .muted{color:#666;font-size:14px;margin-top:5px}
            .form-group{margin-bottom:20px}
            .form-group label{display:block;margin-bottom:8px;font-weight:600;color:#333}
            .form-group input,.form-group select,.form-group textarea{width:100%;padding:10px;border:1px solid #ddd;border-radius:8px;font-size:14px}
            .form-group textarea{resize:vertical;min-height:100px}
            .form-row{display:grid;grid-template-columns:1fr 1fr;gap:20px}
            .btn{padding:10px 16px;border:none;border-radius:8px;font-weight:600;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;gap:8px}
            .btn-primary{background:#4a69bd;color:#fff}
            .btn-secondary{background:#e8eef6;color:#333}
            .actions{display:flex;gap:10px;margin-top:20px}
            .current-photo{margin-top:10px;max-width:200px;border-radius:8px;border:1px solid #ddd}
            @media(max-width:768px){.form-row{grid-template-columns:1fr}}
        </style>
    </head>
    <body>
        <div class="container">
            <div class="card">
                <div class="header">
                    <h2><i class="fas fa-pen"></i> Edit Pet</h2>
                    <div class="muted">Update pet information</div>
                </div>
                
                <form method="POST" action="edit_pet_handler.php" enctype="multipart/form-data">
                    <input type="hidden" name="pet_id" value="<?= $pet['id'] ?>">
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Pet Name *</label>
                            <input type="text" name="name" value="<?= htmlspecialchars($pet['name']) ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Breed</label>
                            <input type="text" name="breed" value="<?= htmlspecialchars($pet['breed'] ?? '') ?>">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Age (years)</label>
                            <input type="number" name="age_years" value="<?= htmlspecialchars($pet['age_years'] ?? '') ?>" min="0" step="0.1">
                        </div>
                        <div class="form-group">
                            <label>Gender *</label>
                            <select name="gender" required>
                                <option value="">Select Gender</option>
                                <option value="male" <?= ($pet['gender'] === 'male') ? 'selected' : '' ?>>Male</option>
                                <option value="female" <?= ($pet['gender'] === 'female') ? 'selected' : '' ?>>Female</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Size *</label>
                            <select name="size" required>
                                <option value="">Select Size</option>
                                <option value="small" <?= ($pet['size'] === 'small') ? 'selected' : '' ?>>Small</option>
                                <option value="medium" <?= ($pet['size'] === 'medium') ? 'selected' : '' ?>>Medium</option>
                                <option value="large" <?= ($pet['size'] === 'large') ? 'selected' : '' ?>>Large</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Color</label>
                            <input type="text" name="color" value="<?= htmlspecialchars($pet['color'] ?? '') ?>">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Status *</label>
                            <select name="status" required>
                                <option value="available" <?= ($pet['status'] === 'available') ? 'selected' : '' ?>>Available</option>
                                <option value="pending" <?= ($pet['status'] === 'pending') ? 'selected' : '' ?>>Pending</option>
                                <option value="adopted" <?= ($pet['status'] === 'adopted') ? 'selected' : '' ?>>Adopted</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Vaccination Status</label>
                            <select name="vaccination_status">
                                <option value="">Not specified</option>
                                <option value="up_to_date" <?= ($pet['vaccination_status'] === 'up_to_date') ? 'selected' : '' ?>>Up to Date</option>
                                <option value="partial" <?= ($pet['vaccination_status'] === 'partial') ? 'selected' : '' ?>>Partial</option>
                                <option value="none" <?= ($pet['vaccination_status'] === 'none') ? 'selected' : '' ?>>None</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Description</label>
                        <textarea name="description"><?= htmlspecialchars($pet['description'] ?? '') ?></textarea>
                    </div>

                    <div class="form-group">
                        <label>Pet Photo</label>
                        <?php if (!empty($pet['photo'])): ?>
                            <img src="../uploads/<?= htmlspecialchars($pet['photo']) ?>" alt="Current photo" class="current-photo">
                            <div class="muted" style="margin-top:8px">Current photo (upload new to replace)</div>
                        <?php endif; ?>
                        <input type="file" name="photo" accept="image/*" style="margin-top:10px">
                    </div>

                    <div class="actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Update Pet
                        </button>
                        <a href="pet_provider_dashboard.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Cancel
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// Handle POST request - Update pet
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pet_id = isset($_POST['pet_id']) ? (int)$_POST['pet_id'] : 0;
    
    if ($pet_id <= 0) {
        $_SESSION['error'] = "Invalid pet ID.";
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
    $status = isset($_POST['status']) ? trim($_POST['status']) : 'available';
    $vaccination_status = isset($_POST['vaccination_status']) ? trim($_POST['vaccination_status']) : null;
    
    // Validate required fields
    if (empty($name) || empty($gender) || empty($size)) {
        $_SESSION['error'] = "Pet name, gender, and size are required.";
        header('Location: edit_pet_handler.php?id=' . $pet_id);
        exit;
    }
    
    // Validate values
    $valid_genders = ['male', 'female'];
    $valid_sizes = ['small', 'medium', 'large'];
    $valid_statuses = ['available', 'pending', 'adopted'];
    
    if (!in_array(strtolower($gender), $valid_genders)) {
        $_SESSION['error'] = "Invalid gender value.";
        header('Location: edit_pet_handler.php?id=' . $pet_id);
        exit;
    }
    
    if (!in_array(strtolower($size), $valid_sizes)) {
        $_SESSION['error'] = "Invalid size value.";
        header('Location: edit_pet_handler.php?id=' . $pet_id);
        exit;
    }
    
    if (!in_array(strtolower($status), $valid_statuses)) {
        $_SESSION['error'] = "Invalid status value.";
        header('Location: edit_pet_handler.php?id=' . $pet_id);
        exit;
    }
    
    try {
        // Verify ownership
        $stmt = $pdo->prepare("SELECT photo FROM pets WHERE id = ? AND provider_id = ?");
        $stmt->execute([$pet_id, $provider_id]);
        $existing_pet = $stmt->fetch();
        
        if (!$existing_pet) {
            $_SESSION['error'] = "Pet not found or access denied.";
            header('Location: pet_provider_dashboard.php');
            exit;
        }
        
        // Handle file upload
        $photo_filename = $existing_pet['photo']; // Keep existing photo by default
        
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
            $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
            $max_size = 5 * 1024 * 1024; // 5MB

            $file_type = $_FILES['photo']['type'];
            $file_size = $_FILES['photo']['size'];
            $file_tmp = $_FILES['photo']['tmp_name'];
            $file_ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));

            // Validate file type
            if (!in_array($file_type, $allowed_types)) {
                $_SESSION['error'] = "Invalid file type. Only JPG, PNG, and GIF are allowed.";
                header('Location: edit_pet_handler.php?id=' . $pet_id);
                exit;
            }

            // Validate file size
            if ($file_size > $max_size) {
                $_SESSION['error'] = "File size exceeds 5MB limit.";
                header('Location: edit_pet_handler.php?id=' . $pet_id);
                exit;
            }

            // Create uploads directory if it doesn't exist
            $upload_dir = "../uploads/";
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }

            // Generate unique filename
            $new_photo_filename = uniqid('pet_', true) . '.' . $file_ext;
            $upload_path = $upload_dir . $new_photo_filename;

            // Move uploaded file
            if (move_uploaded_file($file_tmp, $upload_path)) {
                // Delete old photo if exists and is different
                if (!empty($existing_pet['photo']) && file_exists($upload_dir . $existing_pet['photo'])) {
                    unlink($upload_dir . $existing_pet['photo']);
                }
                $photo_filename = $new_photo_filename;
            } else {
                $_SESSION['error'] = "Failed to upload photo.";
                header('Location: edit_pet_handler.php?id=' . $pet_id);
                exit;
            }
        }
        
        // Update pet
        $stmt = $pdo->prepare("
            UPDATE pets 
            SET 
                name = ?,
                breed = ?,
                age_years = ?,
                gender = ?,
                size = ?,
                color = ?,
                description = ?,
                photo = ?,
                status = ?,
                vaccination_status = ?,
                updated_at = NOW()
            WHERE id = ? AND provider_id = ?
        ");
        
        $stmt->execute([
            $name,
            $breed,
            $age_years,
            strtolower($gender),
            strtolower($size),
            $color,
            $description,
            $photo_filename,
            strtolower($status),
            $vaccination_status,
            $pet_id,
            $provider_id
        ]);

        $_SESSION['success'] = "Pet updated successfully!";
        
    } catch (PDOException $e) {
        $_SESSION['error'] = "Error updating pet: " . $e->getMessage();
    }
    
    header('Location: pet_provider_dashboard.php');
    exit;
}
?>