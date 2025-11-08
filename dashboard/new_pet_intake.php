<?php
// dashboard/new_pet_intake.php - Walk-in Pet Intake Form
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

$pdo = getDB();

/* Caregiver (demo fallback) */
if (!isset($_SESSION['caregiver_id'])) {
    $_SESSION['caregiver_id'] = 1;
}
$caregiver_id = (int) $_SESSION['caregiver_id'];

/* Get caregiver info */
$caregiver = null;
try {
    $st = $pdo->prepare("SELECT * FROM caregivers_profile WHERE caregiver_id = ?");
    $st->execute([$caregiver_id]);
    $caregiver = $st->fetch();
} catch (PDOException $e) { 
    error_log("Caregiver fetch error: " . $e->getMessage());
}

$caregiver_name = $caregiver['full_name'] ?? 'Caregiver';
$service_type = $caregiver['specialization'] ?? 'caregiving';
$hourly_rate = 500; // Fixed rate
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>New Pet Intake - CutePets Kenya</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
    *{margin:0;padding:0;box-sizing:border-box;font-family:system-ui,-apple-system,Segoe UI,Roboto,Helvetica,Arial}
    body{background:#f5f7fa}
    .container{display:flex;min-height:100vh}
    .sidebar{width:250px;background:linear-gradient(135deg,#17a2b8,#138496);color:#fff;padding:20px;position:fixed;height:100vh;overflow-y:auto}
    .sidebar-logo{font-size:20px;font-weight:700;margin-bottom:30px;display:flex;gap:10px;align-items:center}
    .back-btn{color:#fff;text-decoration:none;display:flex;gap:10px;align-items:center;padding:10px 15px;border-radius:8px;transition:.2s;cursor:pointer;background:rgba(255,255,255,.2);margin-bottom:20px}
    .back-btn:hover{background:rgba(255,255,255,.3);transform:translateX(-5px)}
    .main{margin-left:250px;flex:1;padding:30px;max-width:1400px}
    .card{background:#fff;border-radius:10px;box-shadow:0 2px 10px rgba(0,0,0,.05);margin-bottom:20px}
    .card-header{padding:24px;border-bottom:1px solid #f0f0f0}
    .card-body{padding:30px}
    .section-title{font-size:24px;color:#333;margin-bottom:8px}
    .section-subtitle{color:#666;font-size:14px}
    .form-section{margin-bottom:40px}
    .form-section-title{font-size:18px;color:#333;margin-bottom:20px;padding-bottom:10px;border-bottom:2px solid #17a2b8;display:flex;gap:10px;align-items:center}
    .form-row{display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:20px}
    .form-group{margin-bottom:20px}
    .form-group label{display:block;margin-bottom:8px;font-weight:600;color:#333;font-size:14px}
    .form-group label .required{color:#dc3545}
    .form-group input,.form-group select,.form-group textarea{width:100%;padding:12px;border:1px solid #ddd;border-radius:8px;font-size:14px;transition:.2s}
    .form-group input:focus,.form-group select:focus,.form-group textarea:focus{border-color:#17a2b8;outline:none;box-shadow:0 0 0 3px rgba(23,162,184,.1)}
    .form-group textarea{resize:vertical;min-height:100px}
    .form-group small{display:block;margin-top:4px;color:#666;font-size:12px}
    .btn{padding:12px 24px;border:none;border-radius:8px;font-weight:600;cursor:pointer;font-size:14px;display:inline-flex;align-items:center;gap:8px;transition:.2s}
    .btn:hover{transform:translateY(-2px);box-shadow:0 4px 12px rgba(0,0,0,.15)}
    .btn-primary{background:linear-gradient(135deg,#17a2b8,#138496);color:#fff}
    .btn-secondary{background:#6c757d;color:#fff}
    .actions{display:flex;gap:12px;justify-content:flex-end;margin-top:30px}
    .alert{padding:16px 20px;border-radius:8px;margin-bottom:20px;font-weight:600;animation:slideIn .3s}
    .alert-success{background:#d4edda;color:#155724;border:1px solid #c3e6cb}
    .alert-error{background:#f8d7da;color:#721c24;border:1px solid #f5c6cb}
    @keyframes slideIn{from{transform:translateY(-20px);opacity:0}to{transform:translateY(0);opacity:1}}
    .info-box{background:#e7f3ff;padding:16px;border-radius:8px;border-left:4px solid #17a2b8;margin-bottom:20px}
    .info-box strong{color:#0c5460}
    .cost-calculator{background:#f8f9fa;padding:20px;border-radius:8px;margin-top:20px}
    .cost-item{display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid #dee2e6}
    .cost-item:last-child{border-bottom:none;font-weight:700;font-size:16px;margin-top:8px;padding-top:16px;border-top:2px solid #17a2b8}
    .tab-container{display:flex;gap:10px;margin-bottom:20px;border-bottom:2px solid #e9ecef}
    .tab{padding:12px 24px;cursor:pointer;border:none;background:none;font-weight:600;color:#6c757d;transition:.2s;position:relative}
    .tab.active{color:#17a2b8}
    .tab.active::after{content:'';position:absolute;bottom:-2px;left:0;right:0;height:2px;background:#17a2b8}
    .tab-content{display:none}
    .tab-content.active{display:block}
    .search-result-item{padding:12px;border-bottom:1px solid #eee;cursor:pointer;transition:.2s}
    .search-result-item:hover{background:#f8f9fa}
    @media(max-width:768px){.sidebar{width:220px}.main{margin-left:0;padding:20px}.form-row{grid-template-columns:1fr}}
</style>
</head>
<body>
<div class="container">
    <aside class="sidebar">
        <div class="sidebar-logo"><i class="fas fa-heart"></i> CutePets Kenya</div>
        <a href="caregiver_dashboard.php" class="back-btn">
            <i class="fas fa-arrow-left"></i> Back to Dashboard
        </a>
        <div style="margin-top:24px;padding-top:16px;border-top:1px solid rgba(255,255,255,.25)">
            <div style="color:#fff;opacity:.8;font-size:13px;margin-bottom:4px">Caregiver</div>
            <div style="font-weight:700"><?= htmlspecialchars($caregiver_name) ?></div>
        </div>
    </aside>

    <main class="main">
        <?php
        if (isset($_SESSION['success'])) {
            echo '<div class="alert alert-success"><i class="fas fa-check-circle"></i> ' . htmlspecialchars($_SESSION['success']) . '</div>';
            unset($_SESSION['success']);
        }
        if (isset($_SESSION['error'])) {
            echo '<div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> ' . htmlspecialchars($_SESSION['error']) . '</div>';
            unset($_SESSION['error']);
        }
        ?>

        <div class="card">
            <div class="card-header">
                <h2 class="section-title"><i class="fas fa-plus-circle"></i> New Pet Intake</h2>
                <p class="section-subtitle">Register walk-in customer and create booking</p>
            </div>
            <div class="card-body">
                <div class="info-box">
                    <strong><i class="fas fa-info-circle"></i> Walk-in Customer Registration</strong>
                    <p style="margin-top:8px;font-size:14px;">Use this form to register customers who come in person.</p>
                </div>

                <!-- Tabs -->
                <div class="tab-container">
                    <button class="tab active" onclick="switchTab('existing')">
                        <i class="fas fa-search"></i> Existing Customer
                    </button>
                    <button class="tab" onclick="switchTab('new')">
                        <i class="fas fa-user-plus"></i> New Customer
                    </button>
                </div>

                <form method="POST" action="process_pet_intake.php" id="intakeForm">
                    <!-- Tab 1: Existing Customer -->
                    <div id="existing-tab" class="tab-content active">
                        <div class="form-section">
                            <h3 class="form-section-title">
                                <i class="fas fa-search"></i> Search Existing Customer
                            </h3>
                            
                            <div class="form-group">
                                <label>Search by Email or Phone</label>
                                <input type="text" id="customerSearch" placeholder="Enter email or phone number..." onkeyup="searchCustomer()">
                                <small>Start typing to search for existing customers</small>
                            </div>

                            <div id="searchResults" style="display:none;margin-top:12px;border:1px solid #ddd;border-radius:8px;max-height:200px;overflow-y:auto;"></div>

                            <input type="hidden" name="existing_user_id" id="existingUserId">
                            <div id="selectedCustomer" style="display:none;margin-top:16px;padding:16px;background:#e7f3ff;border-radius:8px;">
                                <strong>Selected Customer:</strong>
                                <div id="customerInfo" style="margin-top:8px"></div>
                            </div>
                        </div>
                    </div>

                    <!-- Tab 2: New Customer -->
                    <div id="new-tab" class="tab-content">
                        <div class="form-section">
                            <h3 class="form-section-title">
                                <i class="fas fa-user"></i> Customer Information
                            </h3>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label>Full Name <span class="required">*</span></label>
                                    <input type="text" name="customer_name" id="customerName" placeholder="e.g., John Doe">
                                </div>
                                <div class="form-group">
                                    <label>Email <span class="required">*</span></label>
                                    <input type="email" name="customer_email" id="customerEmail" placeholder="e.g., john@example.com">
                                </div>
                            </div>

                            <div class="form-row">
                                <div class="form-group">
                                    <label>Phone Number <span class="required">*</span></label>
                                    <input type="tel" name="customer_phone" id="customerPhone" placeholder="e.g., 0712345678">
                                </div>
                                <div class="form-group">
                                    <label>National ID (Optional)</label>
                                    <input type="text" name="customer_id_number" placeholder="e.g., 12345678">
                                </div>
                            </div>

                            <div class="form-group">
                                <label>Address</label>
                                <textarea name="customer_address" placeholder="Customer's address..."></textarea>
                            </div>
                        </div>

                        <div class="form-section">
                            <h3 class="form-section-title">
                                <i class="fas fa-paw"></i> Pet Information
                            </h3>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label>Pet Name <span class="required">*</span></label>
                                    <input type="text" name="pet_name" id="petName" placeholder="e.g., Max">
                                </div>
                                <div class="form-group">
                                    <label>Species <span class="required">*</span></label>
                                    <select name="pet_species" id="petSpecies">
                                        <option value="">Select species...</option>
                                        <option value="dog">Dog</option>
                                        <option value="cat">Cat</option>
                                        <option value="bird">Bird</option>
                                        <option value="rabbit">Rabbit</option>
                                        <option value="other">Other</option>
                                    </select>
                                </div>
                            </div>

                            <div class="form-row">
                                <div class="form-group">
                                    <label>Breed</label>
                                    <input type="text" name="pet_breed" placeholder="e.g., Golden Retriever">
                                </div>
                                <div class="form-group">
                                    <label>Age (years)</label>
                                    <input type="number" name="pet_age" min="0" step="0.1" placeholder="e.g., 2.5">
                                </div>
                            </div>

                            <div class="form-row">
                                <div class="form-group">
                                    <label>Gender <span class="required">*</span></label>
                                    <select name="pet_gender" id="petGender">
                                        <option value="">Select gender...</option>
                                        <option value="male">Male</option>
                                        <option value="female">Female</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label>Size</label>
                                    <select name="pet_size">
                                        <option value="">Select size...</option>
                                        <option value="small">Small</option>
                                        <option value="medium">Medium</option>
                                        <option value="large">Large</option>
                                    </select>
                                </div>
                            </div>

                            <div class="form-group">
                                <label>Special Needs / Medical Conditions</label>
                                <textarea name="pet_medical_notes" placeholder="Any allergies, medications, or special care requirements..."></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- Booking Details (Common) -->
                    <div class="form-section">
                        <h3 class="form-section-title">
                            <i class="fas fa-calendar-alt"></i> Booking Details
                        </h3>
                        
                        <input type="hidden" name="service_provider_id" value="<?= $caregiver_id ?>">
                        <input type="hidden" name="service_type" value="<?= htmlspecialchars($service_type) ?>">
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label>Check-in Date <span class="required">*</span></label>
                                <input type="date" name="booking_date" id="bookingDate" required min="<?= date('Y-m-d') ?>">
                            </div>
                            <div class="form-group">
                                <label>Check-in Time <span class="required">*</span></label>
                                <input type="time" name="booking_time" required value="09:00">
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label>Duration <span class="required">*</span></label>
                                <select name="duration_minutes" id="duration" required onchange="calculateCost()">
                                    <option value="">Select duration...</option>
                                    <option value="60">1 Hour</option>
                                    <option value="120">2 Hours</option>
                                    <option value="180">3 Hours</option>
                                    <option value="240">4 Hours</option>
                                    <option value="480">8 Hours (Full Day)</option>
                                    <option value="1440">24 Hours (Overnight)</option>
                                    <option value="2880">48 Hours (2 Days)</option>
                                    <option value="4320">72 Hours (3 Days)</option>
                                    <option value="10080">1 Week</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Payment Method <span class="required">*</span></label>
                                <select name="payment_method" required>
                                    <option value="">Select method...</option>
                                    <option value="cash">Cash</option>
                                    <option value="mpesa">M-Pesa</option>
                                    <option value="card">Card</option>
                                    <option value="bank_transfer">Bank Transfer</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Service Details / Special Instructions</label>
                            <textarea name="service_details" placeholder="Any special care instructions..."></textarea>
                        </div>

                        <!-- Cost Calculator -->
                        <div class="cost-calculator">
                            <h4 style="margin-bottom:16px;color:#333"><i class="fas fa-calculator"></i> Cost Breakdown</h4>
                            <div class="cost-item">
                                <span>Hourly Rate:</span>
                                <span>KES <?= number_format($hourly_rate, 2) ?></span>
                            </div>
                            <div class="cost-item">
                                <span>Duration:</span>
                                <span id="durationDisplay">0 hours</span>
                            </div>
                            <div class="cost-item">
                                <span>Total Cost:</span>
                                <span id="totalCostDisplay">KES 0.00</span>
                            </div>
                            <input type="hidden" name="total_cost" id="totalCostInput" value="0">
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="actions">
                        <button type="button" class="btn btn-secondary" onclick="window.location.href='caregiver_dashboard.php'">
                            <i class="fas fa-times"></i> Cancel
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-check"></i> Complete Intake & Create Booking
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </main>
</div>

<script>
const hourlyRate = <?= $hourly_rate ?>;

function switchTab(tab) {
    // Update tab buttons
    document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
    event.target.closest('.tab').classList.add('active');
    
    // Update tab content
    document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
    document.getElementById(tab + '-tab').classList.add('active');
    
    // Clear fields when switching tabs
    if (tab === 'existing') {
        // Clear new customer fields
        document.getElementById('customerName').value = '';
        document.getElementById('customerEmail').value = '';
        document.getElementById('customerPhone').value = '';
        document.getElementById('petName').value = '';
        document.getElementById('petSpecies').value = '';
        document.getElementById('petGender').value = '';
    } else {
        // Clear existing customer selection
        document.getElementById('existingUserId').value = '';
        document.getElementById('selectedCustomer').style.display = 'none';
        document.getElementById('customerSearch').value = '';
    }
}

function searchCustomer() {
    const query = document.getElementById('customerSearch').value.trim();
    const resultsDiv = document.getElementById('searchResults');
    
    if (query.length < 3) {
        resultsDiv.style.display = 'none';
        return;
    }
    
    fetch(`search_customer.php?q=${encodeURIComponent(query)}`)
        .then(response => response.json())
        .then(data => {
            if (data.length > 0) {
                let html = '';
                data.forEach(customer => {
                    html += `
                        <div class="search-result-item"
                             onclick="selectCustomer(${customer.id}, '${escapeHtml(customer.full_name)}', '${escapeHtml(customer.email)}', '${escapeHtml(customer.phone)}')">
                            <strong>${escapeHtml(customer.full_name)}</strong><br>
                            <small style="color:#666">${escapeHtml(customer.email)} | ${escapeHtml(customer.phone)}</small>
                        </div>
                    `;
                });
                resultsDiv.innerHTML = html;
                resultsDiv.style.display = 'block';
            } else {
                resultsDiv.innerHTML = '<div style="padding:12px;color:#999">No customers found</div>';
                resultsDiv.style.display = 'block';
            }
        })
        .catch(error => {
            console.error('Search error:', error);
            resultsDiv.innerHTML = '<div style="padding:12px;color:#dc3545">Search failed. Please try again.</div>';
            resultsDiv.style.display = 'block';
        });
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function selectCustomer(id, name, email, phone) {
    document.getElementById('existingUserId').value = id;
    document.getElementById('customerInfo').innerHTML = `
        <div><strong>Name:</strong> ${escapeHtml(name)}</div>
        <div><strong>Email:</strong> ${escapeHtml(email)}</div>
        <div><strong>Phone:</strong> ${escapeHtml(phone)}</div>
    `;
    document.getElementById('selectedCustomer').style.display = 'block';
    document.getElementById('searchResults').style.display = 'none';
    document.getElementById('customerSearch').value = name;
}

function calculateCost() {
    const duration = parseInt(document.getElementById('duration').value) || 0;
    const hours = duration / 60;
    const cost = hourlyRate * hours;
    
    document.getElementById('durationDisplay').textContent = hours + ' hours';
    document.getElementById('totalCostDisplay').textContent = 'KES ' + cost.toFixed(2);
    document.getElementById('totalCostInput').value = cost.toFixed(2);
}

// Form validation
document.getElementById('intakeForm').addEventListener('submit', function(e) {
    const activeTab = document.querySelector('.tab.active').textContent.trim();
    
    if (activeTab.includes('Existing')) {
        // Validate existing customer selection
        const userId = document.getElementById('existingUserId').value;
        if (!userId) {
            e.preventDefault();
            alert('Please select an existing customer from the search results');
            return false;
        }
    } else {
        // Validate new customer fields
        const name = document.getElementById('customerName').value.trim();
        const email = document.getElementById('customerEmail').value.trim();
        const phone = document.getElementById('customerPhone').value.trim();
        const petName = document.getElementById('petName').value.trim();
        const petSpecies = document.getElementById('petSpecies').value;
        const petGender = document.getElementById('petGender').value;
        
        if (!name || !email || !phone) {
            e.preventDefault();
            alert('Please fill in all required customer fields (Name, Email, Phone)');
            return false;
        }
        
        if (!petName || !petSpecies || !petGender) {
            e.preventDefault();
            alert('Please fill in all required pet fields (Name, Species, Gender)');
            return false;
        }
    }
    
    // Validate duration and cost
    const duration = document.getElementById('duration').value;
    if (!duration) {
        e.preventDefault();
        alert('Please select a duration');
        return false;
    }
    
    const cost = parseFloat(document.getElementById('totalCostInput').value);
    if (cost <= 0) {
        e.preventDefault();
        alert('Cost calculation error. Please select duration again.');
        calculateCost();
        return false;
    }
    
    return true;
});

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    // Set today's date
    document.getElementById('bookingDate').valueAsDate = new Date();
    
    // Trigger calculation if duration changes
    document.getElementById('duration').addEventListener('change', calculateCost);
});
</script>
</body>
</html>