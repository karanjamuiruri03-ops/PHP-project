<?php
// dashboard/pet_provider_dashboard.php — Updated with working status changes
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();

/* DB */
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

$pdo = getDB();

/* Provider (demo fallback) */
if (!isset($_SESSION['provider_id'])) {
    $_SESSION['provider_id'] = 1;
}
$provider_id = (int) $_SESSION['provider_id'];

/* Provider info */
$provider = null;
try {
    $st = $pdo->prepare("SELECT * FROM pet_providers_profile WHERE id = ?");
    $st->execute([$provider_id]);
    $provider = $st->fetch();
} catch (PDOException $e) { /* ignore */ }

$organization_name = $provider['organization_name']
    ?? $provider['name']
    ?? $provider['contact_name']
    ?? 'Pet Provider';

/* Counts */
try {
    $st = $pdo->prepare("SELECT COUNT(*) AS c FROM pets WHERE provider_id = ?");
    $st->execute([$provider_id]);
    $total_pets = (int) ($st->fetch()['c'] ?? 0);

    $st = $pdo->prepare("
        SELECT COUNT(*) AS c
        FROM adoption_applications aa
        INNER JOIN pets p ON p.id = aa.pet_id
        WHERE p.provider_id = ? AND aa.application_status = 'pending'
    ");
    $st->execute([$provider_id]);
    $pending_apps = (int) ($st->fetch()['c'] ?? 0);

    $st = $pdo->prepare("
        SELECT COUNT(*) AS c
        FROM adoption_applications aa
        INNER JOIN pets p ON p.id = aa.pet_id
        WHERE p.provider_id = ? AND aa.application_status = 'approved'
    ");
    $st->execute([$provider_id]);
    $approved_apps = (int) ($st->fetch()['c'] ?? 0);
} catch (PDOException $e) {
    die("Database Query Error: {$e->getMessage()}");
}

/* All pets */
$all_pets = [];
try {
    $st = $pdo->prepare("
        SELECT id, name, breed, age_years, size, gender, status, created_at
        FROM pets
        WHERE provider_id = ?
        ORDER BY created_at DESC
    ");
    $st->execute([$provider_id]);
    $all_pets = $st->fetchAll();
} catch (PDOException $e) {
    die("Database Query Error: {$e->getMessage()}");
}

/* All applications */
$all_applications = [];
try {
    $st = $pdo->prepare("
        SELECT 
            aa.id,
            aa.application_status,
            aa.created_at,
            u.full_name   AS adopter_name,
            u.email       AS adopter_email,
            p.name        AS pet_name,
            p.id          AS pet_id
        FROM adoption_applications aa
        INNER JOIN pets  p ON p.id = aa.pet_id
        INNER JOIN users u ON u.id = aa.user_id
        WHERE p.provider_id = ?
        ORDER BY aa.created_at DESC
    ");
    $st->execute([$provider_id]);
    $all_applications = $st->fetchAll();
} catch (PDOException $e) {
    die("Database Query Error: {$e->getMessage()}");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Pet Provider Dashboard - CutePets Kenya</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
    *{margin:0;padding:0;box-sizing:border-box;font-family:system-ui,-apple-system,Segoe UI,Roboto,Helvetica,Arial}
    body{background:#f5f7fa}
    .container{display:flex;min-height:100vh}
    .sidebar{width:250px;background:linear-gradient(135deg,#4a69bd,#3c5aa8);color:#fff;padding:20px;position:fixed;height:100vh;overflow-y:auto}
    .sidebar-logo{font-size:20px;font-weight:700;margin-bottom:30px;display:flex;gap:10px;align-items:center}
    .sidebar-menu{list-style:none}
    .sidebar-menu a{color:#fff;text-decoration:none;display:flex;gap:10px;align-items:center;padding:10px 15px;border-radius:8px;transition:.2s;cursor:pointer}
    .sidebar-menu a:hover{background:rgba(255,255,255,.2);transform:translateX(5px)}
    .sidebar-menu a.active{background:rgba(255,255,255,.3)}
    .main{margin-left:250px;flex:1;padding:30px}
    .card{background:#fff;border-radius:10px;box-shadow:0 2px 10px rgba(0,0,0,.05)}
    .header{display:flex;justify-content:space-between;align-items:center;margin-bottom:30px}
    .header .card{padding:20px;width:100%}
    .btn{padding:10px 16px;border:none;border-radius:8px;font-weight:600;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;gap:8px}
    .btn-primary{background:#4a69bd;color:#fff}
    .btn-secondary{background:#e8eef6;color:#333}
    .btn-success{background:#28a745;color:#fff}
    .btn-danger{background:#dc3545;color:#fff}
    .btn-sm{padding:6px 12px;font-size:13px}
    .grid{display:grid;gap:20px}
    .stats{grid-template-columns:repeat(auto-fit,minmax(240px,1fr));margin-bottom:30px}
    .stat{display:flex;gap:16px;align-items:center;padding:22px}
    .stat .icon{width:56px;height:56px;border-radius:10px;background:linear-gradient(135deg,#6a89cc,#4a69bd);color:#fff;display:flex;align-items:center;justify-content:center;font-size:24px}
    .table-wrap{overflow:hidden}
    table{width:100%;border-collapse:collapse}
    th,td{padding:14px;border-bottom:1px solid #f0f0f0;font-size:14px}
    thead{background:#f9f9f9}
    .section-title{font-size:18px;color:#333;margin:24px 0 12px;display:flex;gap:8px;align-items:center}
    .badge{display:inline-block;padding:4px 10px;border-radius:999px;font-size:12px;font-weight:700}
    .badge-pending{background:#fff3cd;color:#856404}
    .badge-approved{background:#d4edda;color:#155724}
    .badge-rejected{background:#f8d7da;color:#721c24}
    .badge-available{background:#d1ecf1;color:#0c5460}
    .badge-pending-pet{background:#fdebd0;color:#a04000}
    .badge-adopted{background:#d4edda;color:#155724}
    .muted{color:#666}
    .actions{display:flex;gap:8px}
    .section{display:none}
    .section.active{display:block}
    .form-group{margin-bottom:20px}
    .form-group label{display:block;margin-bottom:8px;font-weight:600;color:#333}
    .form-group input,.form-group select,.form-group textarea{width:100%;padding:10px;border:1px solid #ddd;border-radius:8px;font-size:14px}
    .form-group textarea{resize:vertical;min-height:100px}
    .form-row{display:grid;grid-template-columns:1fr 1fr;gap:20px}
    .alert {
        padding: 16px 20px;
        border-radius: 8px;
        margin-bottom: 20px;
        font-weight: 600;
        animation: slideIn 0.3s ease-out;
    }
    .alert-success {
        background: #d4edda;
        color: #155724;
        border: 1px solid #c3e6cb;
    }
    .alert-error {
        background: #f8d7da;
        color: #721c24;
        border: 1px solid #f5c6cb;
    }
    @keyframes slideIn {
        from { transform: translateY(-20px); opacity: 0; }
        to { transform: translateY(0); opacity: 1; }
    }
    @media(max-width:768px){.sidebar{position:absolute;width:220px}.main{margin-left:0;padding:20px}.form-row{grid-template-columns:1fr}}
    html{scroll-behavior:smooth}
</style>
</head>
<body>
<div class="container">
    <aside class="sidebar">
        <div class="sidebar-logo"><i class="fas fa-paw"></i> CutePets Kenya</div>
        <ul class="sidebar-menu">
            <li><a onclick="showSection('dashboard')" class="menu-link active" data-section="dashboard"><i class="fas fa-chart-line"></i>Dashboard</a></li>
            <li><a onclick="showSection('pets')" class="menu-link" data-section="pets"><i class="fas fa-list"></i>My Pets</a></li>
            <li><a onclick="showSection('add-pet')" class="menu-link" data-section="add-pet"><i class="fas fa-plus"></i>Add New Pet</a></li>
            <li><a onclick="showSection('applications')" class="menu-link" data-section="applications"><i class="fas fa-file-alt"></i>Applications</a></li>
            <li><a onclick="showSection('profile')" class="menu-link" data-section="profile"><i class="fas fa-user-circle"></i>Profile</a></li>
        </ul>
        <div style="margin-top:24px;border-top:1px solid rgba(255,255,255,.25);padding-top:16px">
            <div class="muted" style="color:#fff">Provider</div>
            <div style="font-weight:700"><?= htmlspecialchars($organization_name) ?></div>
        </div>
    </aside>

    <main class="main">
        <?php
        // Display success/error messages
        if (isset($_SESSION['success'])) {
            echo '<div class="alert alert-success"><i class="fas fa-check-circle"></i> ' . htmlspecialchars($_SESSION['success']) . '</div>';
            unset($_SESSION['success']);
        }
        if (isset($_SESSION['error'])) {
            echo '<div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> ' . htmlspecialchars($_SESSION['error']) . '</div>';
            unset($_SESSION['error']);
        }
        ?>

        <!-- DASHBOARD SECTION -->
        <div id="dashboard" class="section active">
            <div class="header">
                <div class="card" style="padding:20px;">
                    <div class="muted">Welcome back</div>
                    <h2>Pet Provider Dashboard</h2>
                </div>
            </div>

            <!-- Stats -->
            <div class="grid stats">
                <div class="card stat">
                    <div class="icon"><i class="fas fa-paw"></i></div>
                    <div>
                        <div style="font-size:28px;font-weight:800"><?= $total_pets ?></div>
                        <div class="muted">Total Pets Listed</div>
                    </div>
                </div>
                <div class="card stat">
                    <div class="icon"><i class="fas fa-file-alt"></i></div>
                    <div>
                        <div style="font-size:28px;font-weight:800"><?= $pending_apps ?></div>
                        <div class="muted">Pending Applications</div>
                    </div>
                </div>
                <div class="card stat">
                    <div class="icon"><i class="fas fa-check-circle"></i></div>
                    <div>
                        <div style="font-size:28px;font-weight:800"><?= $approved_apps ?></div>
                        <div class="muted">Approved Adoptions</div>
                    </div>
                </div>
            </div>

            <!-- Recent Pets -->
            <h3 class="section-title"><i class="fas fa-list"></i> Recent Pet Listings (Last 5)</h3>
            <div class="card table-wrap">
                <?php 
                $recent_pets = array_slice($all_pets, 0, 5);
                if ($recent_pets): ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Breed</th>
                                <th>Age (yrs)</th>
                                <th>Size</th>
                                <th>Gender</th>
                                <th>Status</th>
                                <th>Listed</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_pets as $p): ?>
                                <tr>
                                    <td><?= htmlspecialchars($p['name']) ?></td>
                                    <td><?= htmlspecialchars($p['breed'] ?? '—') ?></td>
                                    <td><?= htmlspecialchars($p['age_years'] ?? '—') ?></td>
                                    <td><?= htmlspecialchars(ucfirst($p['size'] ?? '—')) ?></td>
                                    <td><?= htmlspecialchars(ucfirst($p['gender'] ?? '—')) ?></td>
                                    <td>
                                        <?php
                                            $petStatus = strtolower($p['status'] ?? '');
                                            $cls = 'badge-available';
                                            if ($petStatus === 'pending') $cls = 'badge-pending-pet';
                                            if ($petStatus === 'adopted') $cls = 'badge-adopted';
                                        ?>
                                        <span class="badge <?= $cls ?>"><?= htmlspecialchars(ucfirst($petStatus ?: 'unknown')) ?></span>
                                    </td>
                                    <td><?= $p['created_at'] ? date('M d, Y', strtotime($p['created_at'])) : '—' ?></td>
                                    <td class="actions">
                                        <button class="btn btn-secondary btn-sm" onclick="editPet(<?= (int)$p['id'] ?>)">
                                            <i class="fas fa-pen"></i> Edit
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div style="padding:28px" class="muted">No pets listed yet.</div>
                <?php endif; ?>
            </div>
        </div>

        <!-- MY PETS SECTION -->
        <div id="pets" class="section">
            <div class="header">
                <div class="card" style="padding:20px;">
                    <h2><i class="fas fa-list"></i> My Pets</h2>
                    <div class="muted">Manage all your pet listings</div>
                </div>
            </div>

            <div class="card table-wrap">
                <?php if ($all_pets): ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Breed</th>
                                <th>Age (yrs)</th>
                                <th>Size</th>
                                <th>Gender</th>
                                <th>Status</th>
                                <th>Listed</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($all_pets as $p): ?>
                                <tr>
                                    <td><?= htmlspecialchars($p['name']) ?></td>
                                    <td><?= htmlspecialchars($p['breed'] ?? '—') ?></td>
                                    <td><?= htmlspecialchars($p['age_years'] ?? '—') ?></td>
                                    <td><?= htmlspecialchars(ucfirst($p['size'] ?? '—')) ?></td>
                                    <td><?= htmlspecialchars(ucfirst($p['gender'] ?? '—')) ?></td>
                                    <td>
                                        <?php
                                            $petStatus = strtolower($p['status'] ?? '');
                                            $cls = 'badge-available';
                                            if ($petStatus === 'pending') $cls = 'badge-pending-pet';
                                            if ($petStatus === 'adopted') $cls = 'badge-adopted';
                                        ?>
                                        <span class="badge <?= $cls ?>"><?= htmlspecialchars(ucfirst($petStatus ?: 'unknown')) ?></span>
                                    </td>
                                    <td><?= $p['created_at'] ? date('M d, Y', strtotime($p['created_at'])) : '—' ?></td>
                                    <td class="actions">
                                        <button class="btn btn-secondary btn-sm" onclick="editPet(<?= (int)$p['id'] ?>)">
                                            <i class="fas fa-pen"></i> Edit
                                        </button>
                                        <button class="btn btn-danger btn-sm" onclick="deletePet(<?= (int)$p['id'] ?>)">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div style="padding:28px" class="muted">No pets listed yet. Add your first pet!</div>
                <?php endif; ?>
            </div>
        </div>

        <!-- ADD PET SECTION -->
        <div id="add-pet" class="section">
            <div class="header">
                <div class="card" style="padding:20px;">
                    <h2><i class="fas fa-plus"></i> Add New Pet</h2>
                    <div class="muted">List a new pet for adoption</div>
                </div>
            </div>

            <div class="card" style="padding:30px;">
                <form id="addPetForm" method="POST" action="add_pet_handler.php" enctype="multipart/form-data">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Pet Name *</label>
                            <input type="text" name="name" required placeholder="e.g., Max">
                        </div>
                        <div class="form-group">
                            <label>Breed</label>
                            <input type="text" name="breed" placeholder="e.g., Golden Retriever">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Age (years)</label>
                            <input type="number" name="age_years" min="0" step="0.1" placeholder="e.g., 2.5">
                        </div>
                        <div class="form-group">
                            <label>Gender *</label>
                            <select name="gender" required>
                                <option value="">Select Gender</option>
                                <option value="male">Male</option>
                                <option value="female">Female</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Size *</label>
                            <select name="size" required>
                                <option value="">Select Size</option>
                                <option value="small">Small</option>
                                <option value="medium">Medium</option>
                                <option value="large">Large</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Color</label>
                            <input type="text" name="color" placeholder="e.g., Brown">
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Description</label>
                        <textarea name="description" placeholder="Tell us about this pet..."></textarea>
                    </div>

                    <div class="form-group">
                        <label>Pet Photo</label>
                        <input type="file" name="photo" accept="image/*">
                    </div>

                    <div class="actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Add Pet
                        </button>
                        <button type="button" class="btn btn-secondary" onclick="showSection('dashboard')">
                            <i class="fas fa-times"></i> Cancel
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- APPLICATIONS SECTION -->
        <div id="applications" class="section">
            <div class="header">
                <div class="card" style="padding:20px;">
                    <h2><i class="fas fa-file-alt"></i> Adoption Applications</h2>
                    <div class="muted">Review and manage adoption requests</div>
                </div>
            </div>

            <div class="card table-wrap">
                <?php if ($all_applications): ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Adopter</th>
                                <th>Email</th>
                                <th>Pet</th>
                                <th>Date</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($all_applications as $row): ?>
                            <tr>
                                <td><?= htmlspecialchars($row['adopter_name']) ?></td>
                                <td><?= htmlspecialchars($row['adopter_email']) ?></td>
                                <td><?= htmlspecialchars($row['pet_name']) ?></td>
                                <td><?= date('M d, Y', strtotime($row['created_at'])) ?></td>
                                <td>
                                    <?php
                                        $status = strtolower($row['application_status']);
                                        $cls = 'badge-pending';
                                        if ($status === 'approved') $cls = 'badge-approved';
                                        if ($status === 'rejected') $cls = 'badge-rejected';
                                    ?>
                                    <span class="badge <?= $cls ?>"><?= ucfirst($row['application_status']) ?></span>
                                </td>
                                <td class="actions">
                                    <button class="btn btn-primary btn-sm" onclick="reviewApplication(<?= (int)$row['id'] ?>)">
                                        <i class="fas fa-eye"></i> Review
                                    </button>
                                    <?php if ($status === 'pending'): ?>
                                        <button class="btn btn-success btn-sm" onclick="updateApplication(<?= (int)$row['id'] ?>, 'approved')">
                                            <i class="fas fa-check"></i> Approve
                                        </button>
                                        <button class="btn btn-danger btn-sm" onclick="updateApplication(<?= (int)$row['id'] ?>, 'rejected')">
                                            <i class="fas fa-times"></i> Reject
                                        </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div style="padding:28px" class="muted">No applications yet.</div>
                <?php endif; ?>
            </div>
        </div>

        <!-- PROFILE SECTION -->
        <div id="profile" class="section">
            <div class="header">
                <div class="card" style="padding:20px;">
                    <h2><i class="fas fa-user-circle"></i> Provider Profile</h2>
                    <div class="muted">Update your organization information</div>
                </div>
            </div>

            <div class="card" style="padding:30px;">
                <form id="profileForm" method="POST" action="update_profile_handler.php">
                    <div class="form-group">
                        <label>Organization Name *</label>
                        <input type="text" name="organization_name" value="<?= htmlspecialchars($organization_name) ?>" required>
                    </div>

                    <div class="form-group">
                        <label>Contact Email *</label>
                        <input type="email" name="email" value="<?= htmlspecialchars($provider['email'] ?? '') ?>" required>
                    </div>

                    <div class="form-group">
                        <label>Phone Number</label>
                        <input type="tel" name="phone" value="<?= htmlspecialchars($provider['phone'] ?? '') ?>">
                    </div>

                    <div class="form-group">
                        <label>Address</label>
                        <textarea name="address"><?= htmlspecialchars($provider['address'] ?? '') ?></textarea>
                    </div>

                    <div class="actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Update Profile
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </main>
</div>

<script>
function showSection(sectionId) {
    document.querySelectorAll('.section').forEach(s => s.classList.remove('active'));
    document.getElementById(sectionId).classList.add('active');
    
    document.querySelectorAll('.menu-link').forEach(link => {
        link.classList.remove('active');
        if (link.dataset.section === sectionId) {
            link.classList.add('active');
        }
    });
    
    // Scroll to top when changing sections
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function editPet(petId) {
    alert('Edit functionality for pet ID: ' + petId + '\nYou can implement this as a modal or separate section.');
}

function deletePet(petId) {
    if (confirm('Are you sure you want to delete this pet?')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = 'delete_pet_handler.php';
        
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'pet_id';
        input.value = petId;
        
        form.appendChild(input);
        document.body.appendChild(form);
        form.submit();
    }
}

function reviewApplication(appId) {
    alert('Review application ID: ' + appId + '\nYou can implement a modal to show full application details.');
}

function updateApplication(appId, status) {
    const actionText = status === 'approved' ? 'approve' : 'reject';
    
    if (confirm(`Are you sure you want to ${actionText} this application?\n\n${status === 'approved' ? 'The pet will be marked as adopted.' : 'This application will be rejected.'}`)) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = 'update_application_handler.php';
        
        const inputId = document.createElement('input');
        inputId.type = 'hidden';
        inputId.name = 'application_id';
        inputId.value = appId;
        
        const inputStatus = document.createElement('input');
        inputStatus.type = 'hidden';
        inputStatus.name = 'status';
        inputStatus.value = status;
        
        form.appendChild(inputId);
        form.appendChild(inputStatus);
        document.body.appendChild(form);
        form.submit();
    }
}

// Auto-hide alerts after 5 seconds
document.addEventListener('DOMContentLoaded', function() {
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.transition = 'opacity 0.5s ease-out';
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 500);
        }, 5000);
    });
});
</script>
</body>
</html>