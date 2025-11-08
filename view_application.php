w<?php
session_start();
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Get application ID
$application_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($application_id === 0) {
    header('Location: my_applications.php');
    exit();
}

// Fetch application details with pet info
$stmt = $conn->prepare("
    SELECT aa.*, p.name as pet_name, p.breed, p.type, p.age_years, p.age_months, 
           p.gender, p.size, p.color, p.description, p.images, p.good_with_kids, p.good_with_pets
    FROM adoption_applications aa
    JOIN pets p ON aa.pet_id = p.id
    WHERE aa.id = ? AND aa.user_id = ?
");
$stmt->bind_param("ii", $application_id, $_SESSION['user_id']);
$stmt->execute();
$application = $stmt->get_result()->fetch_assoc();

if (!$application) {
    $_SESSION['error_message'] = "Application not found.";
    header('Location: my_applications.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Application #<?php echo str_pad($application['id'], 6, '0', STR_PAD_LEFT); ?> - CutePets Kenya</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="styles.css">
    <style>
        .view-container {
            max-width: 1000px;
            margin: 40px auto;
            padding: 20px;
        }

        .back-button {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: #f39c12;
            text-decoration: none;
            font-weight: 600;
            margin-bottom: 20px;
            transition: all 0.3s ease;
        }

        .back-button:hover {
            gap: 12px;
        }

        .application-header {
            background: white;
            border-radius: 8px;
            padding: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 25px;
            border-left: 6px solid #f39c12;
        }

        .header-top {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 20px;
            flex-wrap: wrap;
            gap: 15px;
        }

        .header-top h1 {
            color: #333;
            font-size: 28px;
            margin: 0;
        }

        .header-top .app-id {
            color: #999;
            font-size: 16px;
            margin-top: 5px;
        }

        .status-badge {
            padding: 10px 20px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 15px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .status-pending {
            background: #fff3cd;
            color: #856404;
        }

        .status-approved {
            background: #d4edda;
            color: #155724;
        }

        .status-rejected {
            background: #f8d7da;
            color: #721c24;
        }

        .content-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 25px;
        }

        @media (max-width: 768px) {
            .content-grid {
                grid-template-columns: 1fr;
            }
        }

        .section-card {
            background: white;
            border-radius: 8px;
            padding: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .section-card.full-width {
            grid-column: 1 / -1;
        }

        .section-card h2 {
            color: #333;
            font-size: 22px;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 3px solid #f39c12;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .info-row {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid #f0f0f0;
        }

        .info-row:last-child {
            border-bottom: none;
        }

        .info-label {
            font-weight: 600;
            color: #666;
        }

        .info-value {
            color: #333;
            text-align: right;
        }

        .text-content {
            background: #f9f9f9;
            padding: 15px;
            border-radius: 5px;
            color: #666;
            line-height: 1.8;
            margin-top: 10px;
        }

        .pet-preview {
            background: linear-gradient(135deg, #f39c12 0%, #e67e22 100%);
            color: white;
            padding: 25px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .pet-preview h3 {
            font-size: 24px;
            margin-bottom: 10px;
        }

        .pet-preview p {
            opacity: 0.95;
            line-height: 1.6;
        }

        .action-buttons {
            display: flex;
            gap: 15px;
            margin-top: 30px;
            flex-wrap: wrap;
        }

        .btn {
            padding: 12px 25px;
            border-radius: 5px;
            text-decoration: none;
            font-weight: 600;
            font-size: 15px;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            border: none;
            cursor: pointer;
        }

        .btn-primary {
            background: #f39c12;
            color: white;
        }

        .btn-primary:hover {
            background: #e67e22;
            transform: translateY(-2px);
        }

        .btn-danger {
            background: #e74c3c;
            color: white;
        }

        .btn-danger:hover {
            background: #c0392b;
        }

        .btn-secondary {
            background: #95a5a6;
            color: white;
        }

        .btn-secondary:hover {
            background: #7f8c8d;
        }

        .icon-badge {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #e3f2fd;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #2196f3;
            font-size: 18px;
        }

        .yes-no-badge {
            padding: 4px 12px;
            border-radius: 15px;
            font-size: 13px;
            font-weight: 600;
        }

        .badge-yes {
            background: #d4edda;
            color: #155724;
        }

        .badge-no {
            background: #f8d7da;
            color: #721c24;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <div class="emergency-header">
        <span class="phone-icon">📞</span>
        EMERGENCY 24/7 VET HOTLINE: +254113841411
    </div>

    <nav class="main-nav">
        <div class="nav-container">
            <a href="index.php" class="logo">CutePets Kenya</a>
            <div class="auth-buttons">
                <span class="welcome-message">Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?>!</span>
                <a href="logout.php" class="btn btn-register">Logout</a>
            </div>
        </div>
    </nav>

    <div class="view-container">
        <a href="my_applications.php" class="back-button">
            <i class="fas fa-arrow-left"></i> Back to My Applications
        </a>

        <!-- Application Header -->
        <div class="application-header">
            <div class="header-top">
                <div>
                    <h1>Adoption Application</h1>
                    <p class="app-id">Application #<?php echo str_pad($application['id'], 6, '0', STR_PAD_LEFT); ?></p>
                </div>
                <span class="status-badge status-<?php echo $application['application_status']; ?>">
                    <?php if ($application['application_status'] === 'pending'): ?>
                        <i class="fas fa-clock"></i> Pending Review
                    <?php elseif ($application['application_status'] === 'approved'): ?>
                        <i class="fas fa-check-circle"></i> Approved
                    <?php else: ?>
                        <i class="fas fa-times-circle"></i> Rejected
                    <?php endif; ?>
                </span>
            </div>
        </div>

        <!-- Content Grid -->
        <div class="content-grid">
            <!-- Pet Information Card -->
            <div class="section-card">
                <h2><i class="fas fa-paw"></i> Pet Information</h2>
                <div class="pet-preview">
                    <h3><?php echo htmlspecialchars($application['pet_name']); ?></h3>
                    <p><?php echo htmlspecialchars($application['description']); ?></p>
                </div>
                <div class="info-row">
                    <span class="info-label">Breed:</span>
                    <span class="info-value"><?php echo htmlspecialchars($application['breed']); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Age:</span>
                    <span class="info-value"><?php echo $application['age_years']; ?> years, <?php echo $application['age_months']; ?> months</span>
                </div>
                <div class="info-row">
                    <span class="info-label">Size:</span>
                    <span class="info-value"><?php echo ucfirst($application['size']); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Color:</span>
                    <span class="info-value"><?php echo ucfirst($application['color']); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Good with Kids:</span>
                    <span class="info-value">
                        <span class="yes-no-badge <?php echo $application['good_with_kids'] ? 'badge-yes' : 'badge-no'; ?>">
                            <?php echo $application['good_with_kids'] ? 'Yes' : 'No'; ?>
                        </span>
                    </span>
                </div>
                <div class="info-row">
                    <span class="info-label">Good with Pets:</span>
                    <span class="info-value">
                        <span class="yes-no-badge <?php echo $application['good_with_pets'] ? 'badge-yes' : 'badge-no'; ?>">
                            <?php echo $application['good_with_pets'] ? 'Yes' : 'No'; ?>
                        </span>
                    </span>
                </div>
            </div>

            <!-- Applicant Information Card -->
            <div class="section-card">
                <h2><i class="fas fa-user"></i> Applicant Information</h2>
                <div class="info-row">
                    <span class="info-label">Name:</span>
                    <span class="info-value"><?php echo htmlspecialchars($application['applicant_name']); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Email:</span>
                    <span class="info-value"><?php echo htmlspecialchars($application['applicant_email']); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Phone:</span>
                    <span class="info-value"><?php echo htmlspecialchars($application['applicant_phone']); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Address:</span>
                    <span class="info-value"><?php echo htmlspecialchars($application['applicant_address']); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Submitted:</span>
                    <span class="info-value"><?php echo date('F j, Y', strtotime($application['created_at'])); ?></span>
                </div>
            </div>

            <!-- Housing Information -->
            <div class="section-card full-width">
                <h2><i class="fas fa-home"></i> Housing Information</h2>
                <div class="info-row">
                    <span class="info-label">Housing Type:</span>
                    <span class="info-value"><?php echo ucfirst($application['housing_type']); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Has Yard:</span>
                    <span class="info-value">
                        <span class="yes-no-badge <?php echo $application['has_yard'] ? 'badge-yes' : 'badge-no'; ?>">
                            <?php echo $application['has_yard'] ? 'Yes' : 'No'; ?>
                        </span>
                    </span>
                </div>
                <div class="info-row">
                    <span class="info-label">Has Other Pets:</span>
                    <span class="info-value">
                        <span class="yes-no-badge <?php echo $application['has_other_pets'] ? 'badge-yes' : 'badge-no'; ?>">
                            <?php echo $application['has_other_pets'] ? 'Yes' : 'No'; ?>
                        </span>
                    </span>
                </div>
                <?php if ($application['has_other_pets'] && !empty($application['other_pets_description'])): ?>
                    <div class="text-content">
                        <strong>Other Pets Description:</strong><br>
                        <?php echo nl2br(htmlspecialchars($application['other_pets_description'])); ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Experience & Commitment -->
            <div class="section-card full-width">
                <h2><i class="fas fa-heart"></i> Experience & Commitment</h2>
                <div class="text-content">
                    <strong>Experience with Pets:</strong><br>
                    <?php echo nl2br(htmlspecialchars($application['experience_with_pets'])); ?>
                </div>
                <div class="text-content">
                    <strong>Reason for Adoption:</strong><br>
                    <?php echo nl2br(htmlspecialchars($application['reason_for_adoption'])); ?>
                </div>
                <?php if (!empty($application['admin_notes'])): ?>
                    <div class="text-content">
                        <strong>Additional Notes:</strong><br>
                        <?php echo nl2br(htmlspecialchars($application['admin_notes'])); ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="action-buttons">
            <?php if ($application['application_status'] === 'pending'): ?>
                <button onclick="confirmCancel(<?php echo $application['id']; ?>)" class="btn btn-danger">
                    <i class="fas fa-times"></i> Cancel Application
                </button>
            <?php endif; ?>
            <a href="my_applications.php" class="btn btn-secondary">
                <i class="fas fa-list"></i> Back to All Applications
            </a>
            <a href="index.php#contact" class="btn btn-primary">
                <i class="fas fa-envelope"></i> Contact Us
            </a>
        </div>
    </div>

    <script>
        function confirmCancel(applicationId) {
            if (confirm('Are you sure you want to cancel this application? This action cannot be undone.')) {
                window.location.href = 'cancel_application.php?id=' + applicationId;
            }
        }
    </script>
</body>
</html>