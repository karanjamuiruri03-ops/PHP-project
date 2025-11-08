<?php
// adoption_form.php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    $_SESSION['error'] = "Please login to submit an adoption application.";
    header('Location: login.php');
    exit;
}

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

// Get pet ID from URL
$pet_id = isset($_GET['pet_id']) ? (int)$_GET['pet_id'] : 0;

if ($pet_id <= 0) {
    $_SESSION['error'] = "Invalid pet selection.";
    header('Location: index.php');
    exit;
}

$pdo = getDB();

// Fetch pet details
try {
    $stmt = $pdo->prepare("
        SELECT p.*, pp.organization_name 
        FROM pets p
        LEFT JOIN pet_providers_profile pp ON pp.id = p.provider_id
        WHERE p.id = ?
    ");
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
    
} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}

// Get user info for pre-filling
$user_info = [];
try {
    $stmt = $pdo->prepare("SELECT full_name, email, phone FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user_info = $stmt->fetch();
} catch (PDOException $e) {
    // Continue without pre-filled data
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Adoption Application - <?= htmlspecialchars($pet['name']) ?> | CutePets Kenya</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: system-ui, -apple-system, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
        }
        
        body {
            background: #f5f7fa;
            padding: 20px;
        }
        
        .container {
            max-width: 900px;
            margin: 0 auto;
        }
        
        .card {
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 2px 15px rgba(0, 0, 0, 0.1);
            padding: 40px;
            margin-bottom: 30px;
        }
        
        .pet-header {
            display: flex;
            gap: 30px;
            margin-bottom: 40px;
            padding-bottom: 30px;
            border-bottom: 2px solid #f0f0f0;
        }
        
        .pet-image {
            width: 200px;
            height: 200px;
            border-radius: 10px;
            object-fit: cover;
            border: 3px solid #f39c12;
        }
        
        .pet-info h1 {
            font-size: 32px;
            color: #333;
            margin-bottom: 10px;
        }
        
        .pet-details {
            color: #666;
            font-size: 16px;
            line-height: 1.8;
        }
        
        .pet-details span {
            display: inline-block;
            margin-right: 20px;
        }
        
        h2 {
            color: #333;
            font-size: 24px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        h2 i {
            color: #f39c12;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 20px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group.full-width {
            grid-column: 1 / -1;
        }
        
        .form-group label {
            display: block;
            font-weight: 600;
            color: #333;
            margin-bottom: 8px;
            font-size: 15px;
        }
        
        .required {
            color: #e74c3c;
        }
        
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 15px;
            transition: all 0.3s ease;
        }
        
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #f39c12;
        }
        
        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }
        
        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-top: 10px;
        }
        
        .checkbox-group input[type="checkbox"] {
            width: auto;
            cursor: pointer;
        }
        
        .checkbox-group label {
            margin: 0;
            font-weight: normal;
            cursor: pointer;
        }
        
        .btn {
            padding: 15px 30px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }
        
        .btn-primary {
            background: #f39c12;
            color: white;
        }
        
        .btn-primary:hover {
            background: #e67e22;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(243, 156, 18, 0.4);
        }
        
        .btn-secondary {
            background: #e8eef6;
            color: #333;
        }
        
        .btn-secondary:hover {
            background: #d5dde8;
        }
        
        .actions {
            display: flex;
            gap: 15px;
            margin-top: 30px;
        }
        
        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .info-box {
            background: #e3f2fd;
            border-left: 4px solid #2196f3;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 30px;
        }
        
        .info-box h3 {
            color: #1976d2;
            margin-bottom: 10px;
        }
        
        .info-box p {
            color: #555;
            line-height: 1.6;
        }
        
        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .pet-header {
                flex-direction: column;
            }
            
            .pet-image {
                width: 100%;
                height: auto;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <!-- Pet Information -->
            <div class="pet-header">
                <?php
                    // Get pet image
                    $pet_image = 'https://images.unsplash.com/photo-1543466835-00a7907e9de1?w=400';
                    if (!empty($pet['image_url'])) {
                        if (filter_var($pet['image_url'], FILTER_VALIDATE_URL)) {
                            $pet_image = htmlspecialchars($pet['image_url']);
                        } else {
                            $pet_image = 'uploads/' . htmlspecialchars($pet['image_url']);
                        }
                    }
                ?>
                <img src="<?= $pet_image ?>" alt="<?= htmlspecialchars($pet['name']) ?>" class="pet-image" onerror="this.src='https://images.unsplash.com/photo-1543466835-00a7907e9de1?w=400'">
                
                <div class="pet-info">
                    <h1><?= htmlspecialchars($pet['name']) ?></h1>
                    <div class="pet-details">
                        <span><i class="fas fa-paw"></i> <?= htmlspecialchars($pet['breed'] ?? 'Mixed Breed') ?></span><br>
                        <span><i class="fas fa-calendar"></i> <?= $pet['age_years'] ? $pet['age_years'] . ' years old' : 'Age unknown' ?></span><br>
                        <span><i class="fas fa-venus-mars"></i> <?= htmlspecialchars(ucfirst($pet['gender'] ?? 'Unknown')) ?></span><br>
                        <span><i class="fas fa-ruler"></i> <?= htmlspecialchars(ucfirst($pet['size'] ?? 'Medium')) ?></span><br>
                        <span><i class="fas fa-home"></i> <?= htmlspecialchars($pet['organization_name'] ?? 'Pet Shelter') ?></span>
                    </div>
                </div>
            </div>
            
            <!-- Alerts -->
            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?= htmlspecialchars($_SESSION['error']) ?>
                </div>
                <?php unset($_SESSION['error']); ?>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?= htmlspecialchars($_SESSION['success']) ?>
                </div>
                <?php unset($_SESSION['success']); ?>
            <?php endif; ?>
            
            <!-- Info Box -->
            <div class="info-box">
                <h3><i class="fas fa-info-circle"></i> Before You Apply</h3>
                <p>Please ensure you meet all requirements for pet adoption. Our team will review your application and may conduct a home visit to ensure the pet's safety and well-being.</p>
            </div>
            
            <!-- Application Form -->
            <form action="adoption_application_handler.php" method="POST">
                <input type="hidden" name="pet_id" value="<?= $pet['id'] ?>">
                
                <h2><i class="fas fa-user"></i> Your Information</h2>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Full Name <span class="required">*</span></label>
                        <input type="text" name="applicant_name" value="<?= htmlspecialchars($user_info['full_name'] ?? '') ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Age <span class="required">*</span></label>
                        <input type="number" name="applicant_age" min="18" max="120" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Email Address <span class="required">*</span></label>
                        <input type="email" name="applicant_email" value="<?= htmlspecialchars($user_info['email'] ?? '') ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Phone Number <span class="required">*</span></label>
                        <input type="tel" name="applicant_phone" value="<?= htmlspecialchars($user_info['phone'] ?? '') ?>" placeholder="+254..." required>
                    </div>
                </div>
                
                <div class="form-group full-width">
                    <label>Home Address <span class="required">*</span></label>
                    <textarea name="applicant_address" rows="3" required></textarea>
                </div>
                
                <h2><i class="fas fa-home"></i> Housing Information</h2>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Housing Type <span class="required">*</span></label>
                        <select name="housing_type" required>
                            <option value="">Select housing type</option>
                            <option value="house">House</option>
                            <option value="apartment">Apartment</option>
                            <option value="condo">Condo</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Do you have other pets?</label>
                        <div class="checkbox-group">
                            <input type="checkbox" name="has_other_pets" id="has_other_pets" value="1">
                            <label for="has_other_pets">Yes, I have other pets</label>
                        </div>
                        <div class="checkbox-group">
                            <input type="checkbox" name="has_yard" id="has_yard" value="1">
                            <label for="has_yard">I have a yard/outdoor space</label>
                        </div>
                    </div>
                </div>
                
                <div class="form-group full-width">
                    <label>If you have other pets, please describe them</label>
                    <textarea name="other_pets_description" rows="3" placeholder="Type of pets, ages, temperament, etc."></textarea>
                </div>
                
                <h2><i class="fas fa-heart"></i> Pet Experience & Motivation</h2>
                
                <div class="form-group full-width">
                    <label>What is your experience with pets? <span class="required">*</span></label>
                    <textarea name="experience_with_pets" rows="4" placeholder="Tell us about your previous experience with pets..." required></textarea>
                </div>
                
                <div class="form-group full-width">
                    <label>Why do you want to adopt <?= htmlspecialchars($pet['name']) ?>? <span class="required">*</span></label>
                    <textarea name="reason_for_adoption" rows="4" placeholder="Tell us why you're interested in adopting this pet..." required></textarea>
                </div>
                
                <div class="actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-paper-plane"></i> Submit Application
                    </button>
                    <a href="index.php" class="btn btn-secondary">
                        <i class="fas fa-times"></i> Cancel
                    </a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>