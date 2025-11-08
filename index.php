<?php
session_start();
$is_logged_in = isset($_SESSION['user_id']);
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

// Fetch available pets from database
$available_pets = [];
try {
    $pdo = getDB();
    
    // Query using correct column names
    $stmt = $pdo->prepare("
        SELECT 
            p.id,
            p.name,
            p.breed,
            p.type,
            p.age_years,
            p.age_months,
            p.size,
            p.gender,
            p.color,
            p.description,
            p.image_url,
            p.images,
            p.status,
            p.provider_id,
            pp.organization_name as provider_name
        FROM pets p
        LEFT JOIN pet_providers_profile pp ON pp.id = p.provider_id
        WHERE p.status = 'available'
        ORDER BY p.created_at DESC
        LIMIT 12
    ");
    $stmt->execute();
    $available_pets = $stmt->fetchAll();
    
    error_log("Pets fetched: " . count($available_pets));
    
} catch (PDOException $e) {
    error_log("Error fetching pets: " . $e->getMessage());
    $available_pets = [];
}
$trainers = [];
try {
    $q = $pdo->query("SELECT trainer_id, full_name FROM trainers_profile ORDER BY full_name ASC");
    $trainers = $q->fetchAll();
} catch (PDOException $e) {
    error_log("Trainer list error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CutePets Kenya - Veterinary Services</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="styles.css">
    <style>
        /* DROPDOWN STYLES ONLY */
        .nav-item {
            position: relative;
        }

        .dropdown-menu {
            position: absolute;
            top: 100%;
            left: 0;
            background: white;
            list-style: none;
            border-radius: 8px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.15);
            min-width: 250px;
            opacity: 0;
            visibility: hidden;
            transform: translateY(-10px);
            transition: all 0.3s ease;
            padding: 10px 0;
            margin-top: -5px;
        }

        .nav-item:hover .dropdown-menu {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }

        .dropdown-item {
            color: #333;
            text-decoration: none;
            padding: 12px 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            transition: all 0.2s ease;
        }

        .dropdown-item:hover {
            background: #f39c12;
            color: white;
            padding-left: 25px;
        }

        .dropdown-item i {
            width: 20px;
            text-align: center;
            color: #f39c12;
        }

        .dropdown-item:hover i {
            color: white;
        }

        .dropdown-divider {
            height: 1px;
            background: #eee;
            margin: 8px 0;
        }
    </style>
</head>
<body>
    <!-- 1. Navigation bar -->
    <div class="emergency-header">
        <span class="phone-icon">📞</span>
        EMERGENCY 24/7 VET HOTLINE: +254113841411
    </div>

    <nav class="main-nav">
        <div class="nav-container">
            <a href="index.php" class="logo">CutePets Kenya</a>
            
            <ul class="nav-menu">
                <li class="nav-item"><a href="#home" class="nav-link">Home</a></li>
                
                <!-- Services Dropdown -->
                <li class="nav-item">
                    <a href="#services" class="nav-link">Services</a>
                    <ul class="dropdown-menu">
                        <li><a href="#vet-services" class="dropdown-item"><i class="fas fa-stethoscope"></i> Veterinary Care</a></li>
                        <li><a href="#training-services" class="dropdown-item"><i class="fas fa-graduation-cap"></i> Training Services</a></li>
                        <li><a href="#caregiving" class="dropdown-item"><i class="fas fa-heart"></i> Foster Caregiving</a></li>
                        <li class="dropdown-divider"></li>
                        <li><a href="#all-services" class="dropdown-item"><i class="fas fa-th"></i> View All Services</a></li>
                    </ul>
                </li>

                <!-- Adopt Dropdown -->
                <li class="nav-item">
                    <a href="#adopt" class="nav-link">Adopt</a>
                    <ul class="dropdown-menu">
                        <li><a href="#available-pets" class="dropdown-item"><i class="fas fa-paw"></i> Browse Pets</a></li>
                        <li><a href="#my-applications" class="dropdown-item"><i class="fas fa-file-alt"></i> My Applications</a></li>
                        <li><a href="#adoption-process" class="dropdown-item"><i class="fas fa-book"></i> Adoption Process</a></li>
                        <li class="dropdown-divider"></li>
                        <li><a href="#success-stories" class="dropdown-item"><i class="fas fa-heart"></i> Success Stories</a></li>
                    </ul>
                </li>

                <!-- Training Dropdown -->
                <li class="nav-item">
                    <a href="#training" class="nav-link">Training</a>
                    <ul class="dropdown-menu">
                        <li><a href="#book-training" class="dropdown-item"><i class="fas fa-calendar"></i> Book Training</a></li>
                        <li><a href="#find-trainers" class="dropdown-item"><i class="fas fa-chalkboard-user"></i> Find Trainers</a></li>
                        <li><a href="#training-programs" class="dropdown-item"><i class="fas fa-book"></i> Training Programs</a></li>
                        <li class="dropdown-divider"></li>
                        <li><a href="#book-caregiver" class="dropdown-item"><i class="fas fa-user-check"></i> Book Caregiver</a></li>
                    </ul>
                </li>

                <li class="nav-item"><a href="#contact" class="nav-link">Contact</a></li>
            </ul>

            <div class="auth-buttons">
                <?php if ($is_logged_in): ?>
                    <span class="welcome-message">Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?>!</span>
                    <a href="logout.php" class="btn btn-register">Logout</a>
                <?php else: ?>
                    <a href="login.php" class="btn btn-login">Log In</a>
                    <a href="register.php" class="btn btn-register">Register</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <!-- 2. Search section -->
    <section class="search-section">
        <div class="search-container">
            <div class="search-box">
                <input type="text" placeholder="Search for pets, services, or information..." class="search-input">
                <button class="search-btn">🔍 Search</button>
            </div>
        </div>
    </section>

    <!-- 3. Hero/stats section -->
    <section class="hero-section">
        <div class="hero-container">
            <h1 class="hero-title">Welcome to CutePets Kenya</h1>
            <p class="hero-subtitle">Creating loving homes for every pet across Kenya</p>
            
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-number">50</div>
                    <div class="stat-label">Pets Rescued</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number">20</div>
                    <div class="stat-label">Successful Adoptions</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number">10</div>
                    <div class="stat-label">Happy Families</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number">5</div>
                    <div class="stat-label">Volunteer Vets</div>
                </div>
            </div>
        </div>
    </section>

    <!-- 4. Info cards (Vision/Mission/Care) -->
    <section class="info-section">
        <div class="info-container">
            <div class="info-grid">
                <div class="info-card">
                    <h3 class="info-title">📋 Our Vision</h3>
                    <p class="info-text">At CutePets Kenya, our vision is to create a loving and safe home for every pet. We aim to be Kenya's leading platform for connecting rescued animals with kind, compassionate families.</p>
                </div>
                <div class="info-card">
                    <h3 class="info-title">📋 Our Mission</h3>
                    <p class="info-text">Our mission is to empower communities with responsible pet care practices. We foster adoptions, offer educational tools, and promote wellness through sustainable pet rescue, healthcare, and fostering initiatives across Kenya.</p>
                </div>
                <div class="info-card">
                    <h3 class="info-title">📋 We Care Because You Care Your Pet</h3>
                    <p class="info-text">A doctor that takes care of animals is called a Veterinarian. Animals can get sick just like you. Take your pet to the Veterinarian for regular checkups and when they're not feeling well.</p>
<a href="#schedule-visit">Schedule A Visit</a>
                </div>
            </div>
        </div>
    </section>

    <!-- 5. Adoption filters -->
    <section class="adoption-section">
        <div class="adoption-container">
            <h2 class="adoption-title">Pets Available for Adoption</h2>
            <p class="adoption-subtitle">Find your perfect companion today</p>
            
            <div class="filter-container">
                <div class="filter-group">
                    <label class="filter-label">Type</label>
                    <select class="filter-select" id="pet-type">
                        <option value="">All Pets</option>
                        <option value="dog">Dogs</option>
                        <option value="cat">Cats</option>
                        <option value="bird">Birds</option>
                        <option value="rabbit">Rabbits</option>
                        <option value="other">Other</option>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label class="filter-label">Age</label>
                    <select class="filter-select" id="pet-age">
                        <option value="">Any Age</option>
                        <option value="puppy">Puppy/Kitten</option>
                        <option value="young">Young (1-3 years)</option>
                        <option value="adult">Adult (3-7 years)</option>
                        <option value="senior">Senior (7+ years)</option>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label class="filter-label">Size</label>
                    <select class="filter-select" id="pet-size">
                        <option value="">Any Size</option>
                        <option value="small">Small</option>
                        <option value="medium">Medium</option>
                        <option value="large">Large</option>
                        <option value="extra-large">Extra Large</option>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label class="filter-label">Gender</label>
                    <select class="filter-select" id="pet-gender">
                        <option value="">Any Gender</option>
                        <option value="male">Male</option>
                        <option value="female">Female</option>
                    </select>
                </div>
            </div>
        </div>
    </section>

    <!-- 6. Pet cards -->

<section class="pets-grid-section">
    <div class="pets-container">
        <div class="pets-grid">
            <?php if (!empty($available_pets) && count($available_pets) > 0): ?>
                <?php foreach ($available_pets as $pet): ?>
                    <?php
                        // Determine status badge class
                        $status_class = 'available';
                        $status_text = 'Available';
                        if (isset($pet['status'])) {
                            if (strtolower($pet['status']) === 'pending') {
                                $status_class = 'pending';
                                $status_text = 'Pending';
                            } elseif (strtolower($pet['status']) === 'adopted') {
                                $status_class = 'adopted';
                                $status_text = 'Adopted';
                            }
                        }
                        
                        // Get pet image
                        $pet_image = 'https://images.unsplash.com/photo-1543466835-00a7907e9de1?ixlib=rb-4.0.3&auto=format&fit=crop&w=400&q=80';
                        
                        if (!empty($pet['image_url'])) {
                            if (filter_var($pet['image_url'], FILTER_VALIDATE_URL)) {
                                $pet_image = htmlspecialchars($pet['image_url']);
                            } else {
                                $pet_image = 'uploads/' . htmlspecialchars($pet['image_url']);
                            }
                        }
                        elseif (!empty($pet['images'])) {
                            $images_array = json_decode($pet['images'], true);
                            if (is_array($images_array) && count($images_array) > 0) {
                                $first_image = $images_array[0];
                                if (filter_var($first_image, FILTER_VALIDATE_URL)) {
                                    $pet_image = htmlspecialchars($first_image);
                                } else {
                                    $pet_image = 'uploads/' . htmlspecialchars($first_image);
                                }
                            }
                        }
                        
                        // Get age display
                        $age_display = 'Unknown age';
                        if (isset($pet['age_years']) && $pet['age_years'] > 0) {
                            $age_display = $pet['age_years'] . ' year' . ($pet['age_years'] != 1 ? 's' : '');
                            if (isset($pet['age_months']) && $pet['age_months'] > 0) {
                                $age_display .= ' ' . $pet['age_months'] . ' month' . ($pet['age_months'] != 1 ? 's' : '');
                            }
                        } elseif (isset($pet['age_months']) && $pet['age_months'] > 0) {
                            $age_display = $pet['age_months'] . ' month' . ($pet['age_months'] != 1 ? 's' : '');
                        }
                        
                        $breed = isset($pet['breed']) ? htmlspecialchars($pet['breed']) : 'Mixed Breed';
                        $type = isset($pet['type']) ? htmlspecialchars(ucfirst($pet['type'])) : 'Pet';
                        $size = isset($pet['size']) ? htmlspecialchars(ucfirst($pet['size'])) : 'Medium';
                        $gender = isset($pet['gender']) ? htmlspecialchars(ucfirst($pet['gender'])) : 'Unknown';
                        
                        $description = isset($pet['description']) ? $pet['description'] : 'A wonderful pet looking for a loving home.';
                        $short_description = substr($description, 0, 150);
                        if (strlen($description) > 150) {
                            $short_description .= '...';
                        }
                    ?>
                    
                    <div class="pet-card" 
                         data-type="<?= strtolower($type) ?>" 
                         data-age="young" 
                         data-size="<?= strtolower($size) ?>" 
                         data-gender="<?= strtolower($gender) ?>">
                        <div class="pet-image">
                            <img src="<?= $pet_image ?>" 
                                 alt="<?= htmlspecialchars($pet['name']) ?>"
                                 onerror="this.src='https://images.unsplash.com/photo-1543466835-00a7907e9de1?ixlib=rb-4.0.3&auto=format&fit=crop&w=400&q=80'">
                            <span class="status-badge <?= $status_class ?>"><?= $status_text ?></span>
                        </div>
                        <div class="pet-info">
                            <h3 class="pet-name"><?= htmlspecialchars($pet['name']) ?></h3>
                            <div class="pet-details">
                                <span class="detail-item">🐾 <?= $breed ?></span>
                                <span class="detail-item">📅 <?= $age_display ?></span>
                                <span class="detail-item">⚥ <?= $gender ?></span>
                                <span class="detail-item">📏 <?= $size ?></span>
                            </div>
                            <p class="pet-description">
                                "<?= htmlspecialchars($short_description) ?>"
                            </p>
                            <div class="pet-actions">
                                <?php if (strtolower($pet['status']) === 'available'): ?>
                                    <a href="adoption_form.php?pet_id=<?= $pet['id'] ?>" class="apply-btn">Apply to Adopt</a>
                                <?php elseif (strtolower($pet['status']) === 'pending'): ?>
                                    <button class="apply-btn pending" disabled>Application Pending</button>
                                <?php else: ?>
                                    <button class="apply-btn" disabled>Not Available</button>
                                <?php endif; ?>
                                <button class="favorite-btn" title="Add to favorites">♡</button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <!-- No pets available message -->
                <div style="grid-column: 1/-1; text-align: center; padding: 60px 20px; background: #f9f9f9; border-radius: 8px;">
                    <div style="font-size: 64px; margin-bottom: 20px;">🐾</div>
                    <h3 style="color: #333; font-size: 24px; margin-bottom: 10px;">No Pets Available</h3>
                    <p style="color: #666; font-size: 16px;">Check back soon for new pets looking for their forever homes!</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>
    <!-- 7. Success stories -->
    <section class="success-stories-section">
        <div class="success-container">
            <h2 class="success-title">Success Stories</h2>
            <p class="success-subtitle">See the joy our adoptions bring to families</p>
            
            <div class="stories-grid">
                <!-- Rocky's Story -->
                <div class="story-card">
                    <div class="before-after">
                        <div class="circle-container">
                            <div class="photo-circle">
                                <span class="circle-label">Before</span>
                                <img src="https://images.unsplash.com/photo-1583337130417-3346a1be7dee?ixlib=rb-4.0.3&auto=format&fit=crop&w=200&q=80" alt="Rocky before">
                            </div>
                            <div class="photo-circle">
                                <span class="circle-label">After</span>
                                <img src="https://images.unsplash.com/photo-1587300003388-59208cc962cb?ixlib=rb-4.0.3&auto=format&fit=crop&w=200&q=80" alt="Rocky after">
                            </div>
                        </div>
                    </div>
                    <h3 class="story-title">Rocky's Transformation</h3>
                    <p class="story-text">"From a scared rescue to a beloved family member in just 3 months!"</p>
                </div>

                <!-- Whiskers' Story -->
                <div class="story-card">
                    <div class="before-after">
                        <div class="circle-container">
                            <div class="photo-circle">
                                <span class="circle-label">Before</span>
                                <img src="https://images.unsplash.com/photo-1514888286974-6c03e2ca1dba?ixlib=rb-4.0.3&auto=format&fit=crop&w=200&q=80" alt="Whiskers before">
                            </div>
                            <div class="photo-circle">
                                <span class="circle-label">After</span>
                                <img src="https://images.unsplash.com/photo-1573865526739-10659fec78a5?ixlib=rb-4.0.3&auto=format&fit=crop&w=200&q=80" alt="Whiskers after">
                            </div>
                        </div>
                    </div>
                    <h3 class="story-title">Whiskers' New Home</h3>
                    <p class="story-text">"This little one found the purr-fect family and couldn't be happier!"</p>
                </div>

                <!-- Buddy's Story -->
                <div class="story-card">
                    <div class="before-after">
                        <div class="circle-container">
                            <div class="photo-circle">
                                <span class="circle-label">Before</span>
                                <img src="https://images.unsplash.com/photo-1561037404-61cd46aa615b?ixlib=rb-4.0.3&auto=format&fit=crop&w=200&q=80" alt="Buddy before">
                            </div>
                            <div class="photo-circle">
                                <span class="circle-label">After</span>
                                <img src="https://images.unsplash.com/photo-1552053831-71594a27632d?ixlib=rb-4.0.3&auto=format&fit=crop&w=200&q=80" alt="Buddy after">
                            </div>
                        </div>
                    </div>
                    <h3 class="story-title">Buddy's Journey</h3>
                    <p class="story-text">"From the streets to a loving home with kids who adore him!"</p>
                </div>
            </div>
        </div>
    </section>

    <!-- 8. Testimonials -->
    <section class="testimonials-section">
        <div class="testimonials-container">
            <h2 class="testimonials-title">What Our Families Say</h2>
            <div class="testimonial-content">
                <p class="testimonial-text">"CutePets Kenya helped us find the perfect companion"</p>
            </div>
        </div>
    </section>

    <!-- 9. Footer -->
    <footer class="footer">
        <div class="footer-container">
            <p class="copyright">© 2025 CutePets Kenya. All rights reserved. | Connecting hearts with paws across Kenya</p>
        </div>
    </footer>
    <!-- ADD THIS BEFORE THE CLOSING </body> TAG -->

<style>
    .page-section {
        display: none;
        padding: 60px 30px;
        background: white;
        min-height: 500px;
    }

    .page-section.active {
        display: block;
    }

    .page-container {
        max-width: 1200px;
        margin: 0 auto;
    }

    .page-title {
        font-size: 32px;
        color: #333;
        margin-bottom: 15px;
        display: flex;
        align-items: center;
        gap: 15px;
    }

    .page-title i {
        color: #f39c12;
        font-size: 36px;
    }

    .page-subtitle {
        font-size: 18px;
        color: #666;
        margin-bottom: 40px;
    }

    .services-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 30px;
        margin-top: 30px;
    }

    .service-box {
        background: #f9f9f9;
        padding: 30px;
        border-radius: 8px;
        border-left: 4px solid #f39c12;
        transition: all 0.3s ease;
    }

    .service-box:hover {
        transform: translateY(-5px);
        box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
    }

    .service-box h3 {
        font-size: 22px;
        color: #f39c12;
        margin-bottom: 12px;
    }

    .service-box p {
        color: #666;
        line-height: 1.6;
        font-size: 14px;
    }

    .back-button {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 10px 20px;
        background: #f39c12;
        color: white;
        border: none;
        border-radius: 5px;
        cursor: pointer;
        font-weight: 600;
        margin-bottom: 30px;
        transition: all 0.3s ease;
    }

    .back-button:hover {
        background: #e67e22;
        transform: translateX(-5px);
    }

    /* Hide original content sections when service pages are active */
    body.service-mode .search-section,
    body.service-mode .hero-section,
    body.service-mode .info-section,
    body.service-mode .adoption-section,
    body.service-mode .pets-grid-section,
    body.service-mode .success-stories-section,
    body.service-mode .testimonials-section {
        display: none;
    }
</style>
<!-- HOME PAGE -->

<section id="vet-services-page" class="page-section">
    <div class="page-container">
        <button class="back-button" onclick="goToHome()">
            <i class="fas fa-arrow-left"></i> Back
        </button>
        
        <div class="page-title">
            <i class="fas fa-stethoscope"></i>
            Veterinary Services
        </div>
        <p class="page-subtitle">Professional veterinary care for your beloved pets</p>
        
        <div class="services-grid">
            <div class="service-box">
                <h3>Health Checkups</h3>
                <p>Comprehensive health examinations and vaccinations to keep your pets healthy and protected against diseases.</p>
                <div class="service-actions">
                    <button class="service-btn btn-book" onclick="showServicePage('schedule-visit-page')">
                        <i class="fas fa-calendar-check"></i> Book Now
                    </button>
                    <button class="service-btn btn-info" onclick="alert('Starting at KSh 2,500 per visit')">
                        <i class="fas fa-info-circle"></i> Info
                    </button>
                </div>
            </div>
            
            <div class="service-box">
                <h3>Emergency Care</h3>
                <p>24/7 emergency veterinary services for urgent medical situations and critical care needs.</p>
                <div class="service-actions">
                    <button class="service-btn btn-book" onclick="window.location.href='tel:+254113841411'">
                        <i class="fas fa-phone"></i> Call Now
                    </button>
                    <button class="service-btn btn-secondary" onclick="showServicePage('schedule-visit-page')">
                        <i class="fas fa-calendar"></i> Schedule
                    </button>
                </div>
            </div>
            
            <div class="service-box">
                <h3>Surgical Services</h3>
                <p>Professional surgical procedures and treatments performed by experienced veterinarians.</p>
                <div class="service-actions">
                    <button class="service-btn btn-book" onclick="showServicePage('schedule-visit-page')">
                        <i class="fas fa-calendar-check"></i> Book Consultation
                    </button>
                    <button class="service-btn btn-info" onclick="alert('Consultation required for pricing')">
                        <i class="fas fa-info-circle"></i> Info
                    </button>
                </div>
            </div>
        </div>

        <!-- Why Choose Us Section -->
        <div style="background: #fafafa; padding: 40px; border-radius: 8px; margin-top: 50px; border-left: 6px solid #f39c12;">
            <h3 style="color: #333; font-size: 24px; margin-bottom: 25px; text-align: center;">Why Choose Our Veterinary Services?</h3>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 30px;">
                <div style="text-align: center;">
                    <div style="font-size: 48px; margin-bottom: 15px;">👨‍⚕️</div>
                    <h4 style="color: #f39c12; margin-bottom: 10px;">Certified Veterinarians</h4>
                    <p style="color: #666; font-size: 14px;">Licensed professionals with years of experience</p>
                </div>
                <div style="text-align: center;">
                    <div style="font-size: 48px; margin-bottom: 15px;">🏥</div>
                    <h4 style="color: #f39c12; margin-bottom: 10px;">Modern Facilities</h4>
                    <p style="color: #666; font-size: 14px;">State-of-the-art equipment and clean environment</p>
                </div>
                <div style="text-align: center;">
                    <div style="font-size: 48px; margin-bottom: 15px;">⏰</div>
                    <h4 style="color: #f39c12; margin-bottom: 10px;">24/7 Emergency</h4>
                    <p style="color: #666; font-size: 14px;">Round-the-clock emergency services available</p>
                </div>
                <div style="text-align: center;">
                    <div style="font-size: 48px; margin-bottom: 15px;">💰</div>
                    <h4 style="color: #f39c12; margin-bottom: 10px;">Affordable Pricing</h4>
                    <p style="color: #666; font-size: 14px;">Quality care at competitive prices</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- TRAINING SERVICES PAGE -->
<section id="training-services-page" class="page-section">
    <div class="page-container">
        <button class="back-button" onclick="goToHome()">
            <i class="fas fa-arrow-left"></i> Back
        </button>
        
        <div class="page-title">
            <i class="fas fa-graduation-cap"></i>
            Training Services
        </div>
        <p class="page-subtitle">Professional dog training and behavioral services</p>
        
        <div class="services-grid">
            <div class="service-box">
                <h3>Obedience Training</h3>
                <p>Basic commands and obedience classes to teach your pets good behavior and manners.</p>
                <div class="service-actions">
                    <button class="service-btn btn-book" onclick="showServicePage('book-training-page')">
                        <i class="fas fa-calendar-check"></i> Book Session
                    </button>
                    <button class="service-btn btn-info" onclick="showServicePage('training-programs-page')">
                        <i class="fas fa-list"></i> View Programs
                    </button>
                </div>
            </div>
            
            <div class="service-box">
                <h3>Behavioral Correction</h3>
                <p>Address behavioral issues and problems including aggression, anxiety, and destructive behavior.</p>
                <div class="service-actions">
                    <button class="service-btn btn-book" onclick="showServicePage('book-training-page')">
                        <i class="fas fa-calendar-check"></i> Book Session
                    </button>
                    <button class="service-btn btn-secondary" onclick="alert('Starting at KSh 15,000 for 8-week program')">
                        <i class="fas fa-money-bill"></i> Pricing
                    </button>
                </div>
            </div>
            
            <div class="service-box">
                <h3>Puppy Training</h3>
                <p>Specialized training for puppies and kittens to build a strong foundation for their future.</p>
                <div class="service-actions">
                    <button class="service-btn btn-book" onclick="showServicePage('book-training-page')">
                        <i class="fas fa-calendar-check"></i> Book Session
                    </button>
                    <button class="service-btn btn-info" onclick="showServicePage('training-programs-page')">
                        <i class="fas fa-list"></i> View Programs
                    </button>
                </div>
            </div>
        </div>

        <!-- Call to Action -->
        <div style="background: linear-gradient(135deg, #f39c12 0%, #e67e22 100%); padding: 40px; border-radius: 8px; margin-top: 50px; text-align: center; color: white;">
            <h3 style="font-size: 28px; margin-bottom: 15px;">Ready to Start Training?</h3>
            <p style="font-size: 16px; margin-bottom: 25px; opacity: 0.9;">Book your first session today and see the difference professional training makes!</p>
            <button class="service-btn" style="background: white; color: #f39c12; max-width: 300px; margin: 0 auto;" onclick="showServicePage('book-training-page')">
                <i class="fas fa-calendar-plus"></i> Schedule Your Session Now
            </button>
        </div>
    </div>
</section>

<!-- FOSTER CAREGIVING PAGE -->
<section id="caregiving-page" class="page-section">
    <div class="page-container">
        <button class="back-button" onclick="goToHome()">
            <i class="fas fa-arrow-left"></i> Back
        </button>
        
        <div class="page-title">
            <i class="fas fa-heart"></i>
            Foster Caregiving
        </div>
        <p class="page-subtitle">Temporary care and foster services for your pets</p>
        
        <div class="services-grid">
            <div class="service-box">
                <h3>Foster Care</h3>
                <p>Temporary housing and care for pets awaiting adoption or during transition periods.</p>
            </div>
            <div class="service-box">
                <h3>Pet Sitting</h3>
                <p>Daily care and companionship while you're away on vacation or business trips.</p>
            </div>
            <div class="service-box">
                <h3>Boarding Services</h3>
                <p>Safe and comfortable boarding facilities with professional care and monitoring.</p>
            </div>
        </div>
    </div>
</section>

<!-- ALL SERVICES PAGE -->
<section id="all-services-page" class="page-section">
    <div class="page-container">
        <button class="back-button" onclick="goToHome()">
            <i class="fas fa-arrow-left"></i> Back
        </button>
        
        <div class="page-title">
            <i class="fas fa-th"></i>
            All Services
        </div>
        <p class="page-subtitle">Complete list of services available on CutePets Kenya</p>
        
        <div class="services-grid">
            <div class="service-box">
                <h3>Veterinary Care</h3>
                <p>Professional health services including checkups, vaccinations, and emergency care.</p>
            </div>
            <div class="service-box">
                <h3>Training Programs</h3>
                <p>Behavioral and obedience training for dogs of all ages and temperaments.</p>
            </div>
            <div class="service-box">
                <h3>Foster Care</h3>
                <p>Temporary care solutions for pets awaiting adoption or needing temporary homes.</p>
            </div>
            <div class="service-box">
                <h3>Pet Adoption</h3>
                <p>Find your perfect companion from our rescued and rehabilitated pets.</p>
            </div>
        </div>
    </div>
</section>

<script>
    function showServicePage(pageId) {
        // Hide all page sections
        const sections = document.querySelectorAll('.page-section');
        sections.forEach(section => section.classList.remove('active'));
        
        // Show selected page
        const selectedPage = document.getElementById(pageId);
        if (selectedPage) {
            selectedPage.classList.add('active');
            document.body.classList.add('service-mode');
        }
        
        // Scroll to top
        window.scrollTo(0, 0);
    }

    function goToHome() {
        document.querySelectorAll('.page-section').forEach(section => section.classList.remove('active'));
        document.getElementById('home-page').classList.add('active');
        document.body.classList.remove('service-mode');
        window.scrollTo(0, 0);
    }

    // Wait for DOM to load
    document.addEventListener('DOMContentLoaded', function() {
        // Handle dropdown items
        document.querySelectorAll('.dropdown-item').forEach(item => {
            item.addEventListener('click', function(e) {
                const href = this.getAttribute('href');
                
                if (href === '#vet-services') {
                    e.preventDefault();
                    showServicePage('vet-services-page');
                } else if (href === '#training-services') {
                    e.preventDefault();
                    showServicePage('training-services-page');
                } else if (href === '#caregiving') {
                    e.preventDefault();
                    showServicePage('caregiving-page');
                } else if (href === '#all-services') {
                    e.preventDefault();
                    showServicePage('all-services-page');
                }
            });
        });

        // Handle home links
        document.querySelectorAll('a[href="#home"]').forEach(link => {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                goToHome();
            });
        });
    });
</script>
<!-- ADD THIS RIGHT AFTER YOUR EXISTING SERVICE PAGES -->

<style>
    /* Pet Cards Styling */
    .pets-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
        gap: 30px;
        margin-top: 30px;
    }

    .pet-card {
        background: #fafafa;
        border-radius: 0;
        overflow: hidden;
        border-left: 6px solid #f39c12;
        transition: all 0.3s ease;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
    }

    .pet-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
    }

    .pet-card-body {
        padding: 30px;
    }

    .pet-card h3 {
        font-size: 26px;
        color: #f39c12;
        margin-bottom: 12px;
        font-weight: 700;
    }

    .pet-details {
        color: #666;
        font-size: 16px;
        margin-bottom: 20px;
        line-height: 1.8;
    }

    .pet-details span {
        margin-right: 15px;
    }

    .adopt-btn {
        background: #f39c12;
        color: white;
        padding: 12px 25px;
        border: none;
        border-radius: 5px;
        cursor: pointer;
        font-weight: 600;
        transition: all 0.3s ease;
        display: inline-block;
        text-decoration: none;
        font-size: 15px;
    }

    .adopt-btn:hover {
        background: #e67e22;
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(243, 156, 18, 0.4);
    }

    /* Applications Styling */
    .empty-state {
        background: #e3f2fd;
        padding: 40px;
        border-radius: 8px;
        text-align: center;
        margin-top: 30px;
    }

    .empty-state p {
        font-size: 18px;
        color: #666;
        margin-bottom: 20px;
    }

    .empty-state a {
        color: #f39c12;
        font-weight: bold;
        text-decoration: none;
    }

    .empty-state a:hover {
        text-decoration: underline;
    }

    /* Adoption Process Steps */
    .process-steps {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 30px;
        margin-top: 40px;
    }

    .step-box {
        background: #f9f9f9;
        padding: 30px;
        border-radius: 8px;
        text-align: center;
        border-top: 4px solid #f39c12;
        transition: all 0.3s ease;
    }

    .step-box:hover {
        transform: translateY(-5px);
        box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
    }

    .step-number {
        width: 60px;
        height: 60px;
        background: linear-gradient(135deg, #f39c12 0%, #e67e22 100%);
        color: white;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 24px;
        font-weight: bold;
        margin: 0 auto 20px;
    }

    .step-box h3 {
        font-size: 20px;
        color: #333;
        margin-bottom: 12px;
    }

    .step-box p {
        color: #666;
        line-height: 1.6;
        font-size: 14px;
    }

    /* Success Stories */
    .stories-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
        gap: 30px;
        margin-top: 40px;
    }

    .story-card {
        background: white;
        border-radius: 12px;
        padding: 30px;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
        transition: all 0.3s ease;
    }

    .story-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
    }

    .story-images {
        display: flex;
        justify-content: center;
        gap: 15px;
        margin-bottom: 25px;
    }

    .story-image {
        width: 100px;
        height: 100px;
        border-radius: 50%;
        border: 4px solid #f39c12;
        object-fit: cover;
    }

    .story-card h3 {
        font-size: 22px;
        color: #333;
        text-align: center;
        margin-bottom: 15px;
    }

    .story-card blockquote {
        font-style: italic;
        color: #666;
        text-align: center;
        line-height: 1.8;
        margin: 0;
        font-size: 15px;
    }
</style>

<!-- BROWSE PETS PAGE -->
<section id="browse-pets-page" class="page-section">
    <div class="page-container">
        <button class="back-button" onclick="goToHome()">
            <i class="fas fa-arrow-left"></i> Back
        </button>
        
        <h1 style="font-size: 36px; color: #333; margin-bottom: 10px; display: flex; align-items: center; gap: 10px;">
            <span style="font-size: 24px;">☐</span> Available Pets for Adoption
        </h1>
        <p style="font-size: 18px; color: #666; margin-bottom: 40px;">Browse and adopt your perfect companion</p>
        
        <div class="pets-grid">
            <!-- Pet 1 -->
            <div class="pet-card">
                <div class="pet-card-body">
                    <h3>Simba - German Shepherd</h3>
                    <div class="pet-details">
                        2 years old • Large • Male
                    </div>
                </div>
            </div>

            <!-- Pet 2 -->
            <div class="pet-card">
                <div class="pet-card-body">
                    <h3>Luna - Persian Cat</h3>
                    <div class="pet-details">
                        1 year old • Small • Female
                    </div>
                </div>
            </div>

            <!-- Pet 3 -->
            <div class="pet-card">
                <div class="pet-card-body">
                    <h3>Bella - Golden Retriever</h3>
                    <div class="pet-details">
                        6 months old • Large • Female
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- MY APPLICATIONS PAGE -->
<section id="my-applications-page" class="page-section">
    <div class="page-container">
        <button class="back-button" onclick="goToHome()">
            <i class="fas fa-arrow-left"></i> Back
        </button>
        
        <div class="page-title">
            <i class="fas fa-clipboard-list"></i>
            My Adoption Applications
        </div>
        <p class="page-subtitle">Track the status of your adoption applications</p>
        
        <div class="empty-state">
            <i class="fas fa-folder-open" style="font-size: 64px; color: #ccc; margin-bottom: 20px;"></i>
            <p>You have no pending applications. <a href="#" onclick="showServicePage('browse-pets-page'); return false;">Browse available pets</a></p>
        </div>
    </div>
</section>

<!-- ADOPTION PROCESS PAGE -->
<section id="adoption-process-page" class="page-section">
    <div class="page-container">
        <button class="back-button" onclick="goToHome()">
            <i class="fas fa-arrow-left"></i> Back
        </button>
        
        <div class="page-title">
            <i class="fas fa-list-ol"></i>
            Adoption Process
        </div>
        <p class="page-subtitle">Simple steps to adopt your new companion</p>
        
        <div class="process-steps">
            <!-- Step 1 -->
            <div class="step-box">
                <div class="step-number">1</div>
                <h3>Browse Pets</h3>
                <p>Explore our available pets and find the one that matches your lifestyle and preferences.</p>
            </div>

            <!-- Step 2 -->
            <div class="step-box">
                <div class="step-number">2</div>
                <h3>Submit Application</h3>
                <p>Fill out the adoption application form with your details and why you'd be a great pet parent.</p>
            </div>

            <!-- Step 3 -->
            <div class="step-box">
                <div class="step-number">3</div>
                <h3>Home Visit</h3>
                <p>Our team will schedule a home visit to ensure your home is safe and suitable for your new pet.</p>
            </div>

            <!-- Step 4 -->
            <div class="step-box">
                <div class="step-number">4</div>
                <h3>Meet & Greet</h3>
                <p>Come meet your potential new companion! Spend time together to ensure it's the perfect match.</p>
            </div>

            <!-- Step 5 -->
            <div class="step-box">
                <div class="step-number">5</div>
                <h3>Adoption Approval</h3>
                <p>Once approved, complete the adoption paperwork and pay the adoption fee.</p>
            </div>

            <!-- Step 6 -->
            <div class="step-box">
                <div class="step-number">6</div>
                <h3>Take Home</h3>
                <p>Welcome your new family member home! We provide ongoing support and advice.</p>
            </div>
        </div>

        <!-- Additional Info -->
        <div style="background: #f9f9f9; padding: 30px; border-radius: 8px; margin-top: 40px; border-left: 4px solid #f39c12;">
            <h3 style="color: #333; margin-bottom: 15px; font-size: 22px;">📋 What You'll Need</h3>
            <ul style="color: #666; line-height: 2; font-size: 15px;">
                <li>Valid government-issued ID</li>
                <li>Proof of residence</li>
                <li>Landlord approval (if renting)</li>
                <li>Veterinary references (if you've owned pets before)</li>
                <li>Adoption fee (varies by pet)</li>
            </ul>
        </div>
    </div>
</section>

<!-- SUCCESS STORIES PAGE -->
<section id="success-stories-page" class="page-section">
    <div class="page-container">
        <button class="back-button" onclick="goToHome()">
            <i class="fas fa-arrow-left"></i> Back
        </button>
        
        <div class="page-title">
            <i class="fas fa-heart"></i>
            Success Stories
        </div>
        <p class="page-subtitle">See the joy our adoptions bring to families</p>
        
        <div class="stories-grid">
            <!-- Story 1 -->
            <div class="story-card">
                <div class="story-images">
                    <div style="width: 100px; height: 100px; border-radius: 50%; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border: 4px solid #f39c12; display: flex; align-items: center; justify-content: center; color: white; font-size: 40px;">🐕</div>
                    <div style="width: 100px; height: 100px; border-radius: 50%; background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); border: 4px solid #f39c12; display: flex; align-items: center; justify-content: center; color: white; font-size: 40px;">🐕</div>
                </div>
                <h3>Rocky's Transformation</h3>
                <blockquote>
                    "From a scared rescue to a beloved family member in just 3 months!"
                </blockquote>
                <p style="text-align: center; color: #999; margin-top: 15px; font-size: 13px;">- The Johnson Family</p>
            </div>

            <!-- Story 2 -->
            <div class="story-card">
                <div class="story-images">
                    <div style="width: 100px; height: 100px; border-radius: 50%; background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%); border: 4px solid #f39c12; display: flex; align-items: center; justify-content: center; color: white; font-size: 40px;">🐱</div>
                    <div style="width: 100px; height: 100px; border-radius: 50%; background: linear-gradient(135deg, #ee9ca7 0%, #ffdde1 100%); border: 4px solid #f39c12; display: flex; align-items: center; justify-content: center; color: white; font-size: 40px;">🐱</div>
                </div>
                <h3>Whiskers' New Home</h3>
                <blockquote>
                    "This little one found the purr-fect family and couldn't be happier!"
                </blockquote>
                <p style="text-align: center; color: #999; margin-top: 15px; font-size: 13px;">- The Kamau Family</p>
            </div>

            <!-- Story 3 -->
            <div class="story-card">
                <div class="story-images">
                    <div style="width: 100px; height: 100px; border-radius: 50%; background: linear-gradient(135deg, #fa709a 0%, #fee140 100%); border: 4px solid #f39c12; display: flex; align-items: center; justify-content: center; color: white; font-size: 40px;">🐕</div>
                    <div style="width: 100px; height: 100px; border-radius: 50%; background: linear-gradient(135deg, #30cfd0 0%, #330867 100%); border: 4px solid #f39c12; display: flex; align-items: center; justify-content: center; color: white; font-size: 40px;">🐕</div>
                </div>
                <h3>Buddy's Journey</h3>
                <blockquote>
                    "From the streets to a loving home with kids who adore him!"
                </blockquote>
                <p style="text-align: center; color: #999; margin-top: 15px; font-size: 13px;">- The Ochieng Family</p>
            </div>

            <!-- Story 4 -->
            <div class="story-card">
                <div class="story-images">
                    <div style="width: 100px; height: 100px; border-radius: 50%; background: linear-gradient(135deg, #a8edea 0%, #fed6e3 100%); border: 4px solid #f39c12; display: flex; align-items: center; justify-content: center; color: white; font-size: 40px;">🐱</div>
                    <div style="width: 100px; height: 100px; border-radius: 50%; background: linear-gradient(135deg, #ff9a9e 0%, #fecfef 100%); border: 4px solid #f39c12; display: flex; align-items: center; justify-content: center; color: white; font-size: 40px;">🐱</div>
                </div>
                <h3>Luna's Happy Ending</h3>
                <blockquote>
                    "She was shy at first, but now she rules the house with love!"
                </blockquote>
                <p style="text-align: center; color: #999; margin-top: 15px; font-size: 13px;">- The Wanjiru Family</p>
            </div>

            <!-- Story 5 -->
            <div class="story-card">
                <div class="story-images">
                    <div style="width: 100px; height: 100px; border-radius: 50%; background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); border: 4px solid #f39c12; display: flex; align-items: center; justify-content: center; color: white; font-size: 40px;">🐕</div>
                    <div style="width: 100px; height: 100px; border-radius: 50%; background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%); border: 4px solid #f39c12; display: flex; align-items: center; justify-content: center; color: white; font-size: 40px;">🐕</div>
                </div>
                <h3>Max's New Beginning</h3>
                <blockquote>
                    "Best decision ever! Max has brought so much joy to our lives."
                </blockquote>
                <p style="text-align: center; color: #999; margin-top: 15px; font-size: 13px;">- The Mwangi Family</p>
            </div>

            <!-- Story 6 -->
            <div class="story-card">
                <div class="story-images">
                    <div style="width: 100px; height: 100px; border-radius: 50%; background: linear-gradient(135deg, #f83600 0%, #f9d423 100%); border: 4px solid #f39c12; display: flex; align-items: center; justify-content: center; color: white; font-size: 40px;">🐕</div>
                    <div style="width: 100px; height: 100px; border-radius: 50%; background: linear-gradient(135deg, #e14fad 0%, #f9d423 100%); border: 4px solid #f39c12; display: flex; align-items: center; justify-content: center; color: white; font-size: 40px;">🐕</div>
                </div>
                <h3>Bella's Forever Home</h3>
                <blockquote>
                    "Our family is complete! Bella fits in perfectly with everyone."
                </blockquote>
                <p style="text-align: center; color: #999; margin-top: 15px; font-size: 13px;">- The Ndungu Family</p>
            </div>
        </div>
    </div>
</section>

<script>
    // Update the existing script to handle new adoption pages
    document.addEventListener('DOMContentLoaded', function() {
        // Handle all dropdown items including adoption pages
        document.querySelectorAll('.dropdown-item').forEach(item => {
            item.addEventListener('click', function(e) {
                const href = this.getAttribute('href');
                
                // Service pages
                if (href === '#vet-services') {
                    e.preventDefault();
                    showServicePage('vet-services-page');
                } else if (href === '#training-services') {
                    e.preventDefault();
                    showServicePage('training-services-page');
                } else if (href === '#caregiving') {
                    e.preventDefault();
                    showServicePage('caregiving-page');
                } else if (href === '#all-services') {
                    e.preventDefault();
                    showServicePage('all-services-page');
                }
                // Adoption pages
                else if (href === '#browse-pets') {
                    e.preventDefault();
                    showServicePage('browse-pets-page');
                } else if (href === '#my-applications') {
                    e.preventDefault();
                    showServicePage('my-applications-page');
                } else if (href === '#adoption-process') {
                    e.preventDefault();
                    showServicePage('adoption-process-page');
                } else if (href === '#success-stories') {
                    e.preventDefault();
                    showServicePage('success-stories-page');
                }
            });
        });

        // Handle home links
        document.querySelectorAll('a[href="#home"]').forEach(link => {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                goToHome();
            });
        });
    });
</script>
<!-- ADD THIS AFTER YOUR ADOPTION PAGES -->

<style>
    /* Booking Form Styling */
    .booking-container {
        max-width: 800px;
        margin: 0 auto;
        background: #fafafa;
        padding: 40px;
        border-radius: 8px;
        border-left: 6px solid #f39c12;
        margin-top: 30px;
    }

    .form-group {
        margin-bottom: 25px;
    }

    .form-group label {
        display: block;
        font-size: 18px;
        font-weight: 600;
        color: #333;
        margin-bottom: 10px;
    }

    .form-group select,
    .form-group input[type="date"] {
        width: 100%;
        padding: 15px;
        border: 2px solid #e0e0e0;
        border-radius: 5px;
        font-size: 16px;
        background: white;
        transition: all 0.3s ease;
    }

    .form-group select:focus,
    .form-group input[type="date"]:focus {
        outline: none;
        border-color: #f39c12;
    }

    .book-btn {
        background: #f39c12;
        color: white;
        padding: 15px 40px;
        border: none;
        border-radius: 5px;
        font-size: 16px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s ease;
    }

    .book-btn:hover {
        background: #e67e22;
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(243, 156, 18, 0.4);
    }

    /* Training Programs Grid */
    .programs-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
        gap: 30px;
        margin-top: 30px;
    }

    .program-card {
        background: white;
        border-radius: 8px;
        overflow: hidden;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
        transition: all 0.3s ease;
        border-top: 4px solid #f39c12;
    }

    .program-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
    }

    .program-header {
        background: linear-gradient(135deg, #f39c12 0%, #e67e22 100%);
        color: white;
        padding: 25px;
        text-align: center;
    }

    .program-header h3 {
        font-size: 24px;
        margin-bottom: 10px;
    }

    .program-price {
        font-size: 32px;
        font-weight: bold;
        margin-bottom: 5px;
    }

    .program-duration {
        font-size: 14px;
        opacity: 0.9;
    }

    .program-body {
        padding: 30px;
    }

    .program-features {
        list-style: none;
        padding: 0;
        margin: 0 0 25px 0;
    }

    .program-features li {
        padding: 12px 0;
        border-bottom: 1px solid #f0f0f0;
        color: #666;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .program-features li:last-child {
        border-bottom: none;
    }

    .program-features li::before {
        content: "✓";
        color: #f39c12;
        font-weight: bold;
        font-size: 18px;
    }

    .enroll-btn {
        width: 100%;
        background: #f39c12;
        color: white;
        padding: 12px;
        border: none;
        border-radius: 5px;
        font-size: 16px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s ease;
    }

    .enroll-btn:hover {
        background: #e67e22;
        transform: translateY(-2px);
    }
</style>

<!-- BOOK A CAREGIVER PAGE -->



<!-- BOOK TRAINING SESSION PAGE -->
<!-- BOOK TRAINING SESSION PAGE -->
<section id="book-training-page" class="page-section">
  <div class="page-container">
    <button class="back-button" onclick="goToHome()">
      <i class="fas fa-arrow-left"></i> Back
    </button>

    <h1 style="font-size:36px;color:#333;margin-bottom:10px;display:flex;align-items:center;gap:10px;">
      <span style="font-size:24px;">☐</span> Book Training Session
    </h1>
    <p style="font-size:18px;color:#666;margin-bottom:40px;">Schedule a training session with one of our professional trainers</p>

    <div class="booking-container">
      <form id="book-training-form" action="dashboard/book_session_handler.php" method="POST">

        <input type="hidden" name="session_type" value="individual"><!-- fits enum in training_sessions -->

        <div class="form-group">
          <label>Select Trainer:</label>
          <select name="trainer_id" required>
            <option value="">Choose a trainer...</option>
            <?php foreach ($trainers as $t): ?>
              <option value="<?= (int)$t['trainer_id'] ?>">
                <?= htmlspecialchars($t['full_name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label>Training Type:</label>
          <select name="specialization" required>
            <option value="">Select training type...</option>
            <option value="Obedience Training">Obedience Training</option>
            <option value="Puppy Training">Puppy Training</option>
            <option value="Behavioral Correction">Behavioral Correction</option>
            <option value="Advanced Training">Advanced Training</option>
            <option value="Agility Training">Agility Training</option>
          </select>
        </div>

        <div class="form-group">
          <label>Preferred Date:</label>
          <input type="date" name="session_date" required>
        </div>

        <div class="form-group">
          <label>Preferred Time:</label>
          <input type="time" name="session_time" required> <!-- your table stores time as varchar; we pass HH:MM -->
        </div>

        <button type="submit" class="book-btn">Book Now</button>
      </form>
    </div>
  </div>
</section>

<script>
// set today as min date
document.addEventListener('DOMContentLoaded', () => {
  const d = document.querySelector('#bookTrainingForm input[name="session_date"]');
  if (d) d.min = new Date().toISOString().split('T')[0];
});
</script>


<!-- TRAINING PROGRAMS PAGE -->
<section id="training-programs-page" class="page-section">
    <div class="page-container">
        <button class="back-button" onclick="goToHome()">
            <i class="fas fa-arrow-left"></i> Back
        </button>
        
        <h1 style="font-size: 36px; color: #333; margin-bottom: 10px; display: flex; align-items: center; gap: 10px;">
            <span style="font-size: 24px;">☐</span> Training Programs
        </h1>
        <p style="font-size: 18px; color: #666; margin-bottom: 40px;">Choose the perfect training program for your pet</p>
        
        <div class="programs-grid">
            <!-- Basic Training Program -->
            <div class="program-card">
                <div class="program-header">
                    <h3>Basic Obedience</h3>
                    <div class="program-price">KSh 8,000</div>
                    <div class="program-duration">4 weeks program</div>
                </div>
                <div class="program-body">
                    <ul class="program-features">
                        <li>8 one-hour sessions</li>
                        <li>Basic commands (sit, stay, come)</li>
                        <li>Leash training</li>
                        <li>House manners</li>
                        <li>Socialization basics</li>
                        <li>Certificate upon completion</li>
                    </ul>
                    <button class="enroll-btn">Enroll Now</button>
                </div>
            </div>

            <!-- Intermediate Training Program -->
            <div class="program-card">
                <div class="program-header">
                    <h3>Intermediate Training</h3>
                    <div class="program-price">KSh 12,000</div>
                    <div class="program-duration">6 weeks program</div>
                </div>
                <div class="program-body">
                    <ul class="program-features">
                        <li>12 one-hour sessions</li>
                        <li>Advanced commands</li>
                        <li>Off-leash training</li>
                        <li>Behavioral correction</li>
                        <li>Distraction training</li>
                        <li>Public manners</li>
                        <li>Certificate upon completion</li>
                    </ul>
                    <button class="enroll-btn">Enroll Now</button>
                </div>
            </div>

            <!-- Puppy Training Program -->
            <div class="program-card">
                <div class="program-header">
                    <h3>Puppy Foundations</h3>
                    <div class="program-price">KSh 6,500</div>
                    <div class="program-duration">4 weeks program</div>
                </div>
                <div class="program-body">
                    <ul class="program-features">
                        <li>8 puppy classes</li>
                        <li>Potty training guidance</li>
                        <li>Bite inhibition</li>
                        <li>Early socialization</li>
                        <li>Basic commands introduction</li>
                        <li>Puppy play sessions</li>
                    </ul>
                    <button class="enroll-btn">Enroll Now</button>
                </div>
            </div>

            <!-- Behavioral Training Program -->
            <div class="program-card">
                <div class="program-header">
                    <h3>Behavioral Correction</h3>
                    <div class="program-price">KSh 15,000</div>
                    <div class="program-duration">8 weeks program</div>
                </div>
                <div class="program-body">
                    <ul class="program-features">
                        <li>16 specialized sessions</li>
                        <li>Aggression management</li>
                        <li>Anxiety reduction</li>
                        <li>Destructive behavior correction</li>
                        <li>Fear rehabilitation</li>
                        <li>One-on-one attention</li>
                        <li>Follow-up support</li>
                    </ul>
                    <button class="enroll-btn">Enroll Now</button>
                </div>
            </div>

            <!-- Advanced Training Program -->
            <div class="program-card">
                <div class="program-header">
                    <h3>Advanced Training</h3>
                    <div class="program-price">KSh 18,000</div>
                    <div class="program-duration">10 weeks program</div>
                </div>
                <div class="program-body">
                    <ul class="program-features">
                        <li>20 advanced sessions</li>
                        <li>Competition preparation</li>
                        <li>Complex command sequences</li>
                        <li>Specialized skills training</li>
                        <li>Performance evaluation</li>
                        <li>Advanced certification</li>
                    </ul>
                    <button class="enroll-btn">Enroll Now</button>
                </div>
            </div>

            <!-- Group Classes Program -->
            <div class="program-card">
                <div class="program-header">
                    <h3>Group Classes</h3>
                    <div class="program-price">KSh 5,000</div>
                    <div class="program-duration">4 weeks program</div>
                </div>
                <div class="program-body">
                    <ul class="program-features">
                        <li>8 group sessions</li>
                        <li>Maximum 6 dogs per class</li>
                        <li>Socialization focus</li>
                        <li>Basic obedience</li>
                        <li>Group exercises</li>
                        <li>Fun and interactive</li>
                    </ul>
                    <button class="enroll-btn">Enroll Now</button>
                </div>
            </div>
        </div>

        <!-- Additional Information -->
        <div style="background: #f9f9f9; padding: 30px; border-radius: 8px; margin-top: 40px; border-left: 4px solid #f39c12;">
            <h3 style="color: #333; margin-bottom: 15px; font-size: 22px;">💡 Why Choose Our Training Programs?</h3>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-top: 20px;">
                <div>
                    <h4 style="color: #f39c12; margin-bottom: 8px;">✓ Certified Trainers</h4>
                    <p style="color: #666; font-size: 14px;">All our trainers are professionally certified with years of experience</p>
                </div>
                <div>
                    <h4 style="color: #f39c12; margin-bottom: 8px;">✓ Positive Methods</h4>
                    <p style="color: #666; font-size: 14px;">We use reward-based training techniques that are safe and effective</p>
                </div>
                <div>
                    <h4 style="color: #f39c12; margin-bottom: 8px;">✓ Flexible Scheduling</h4>
                    <p style="color: #666; font-size: 14px;">Choose times that work best for you and your pet</p>
                </div>
                <div>
                    <h4 style="color: #f39c12; margin-bottom: 8px;">✓ Lifetime Support</h4>
                    <p style="color: #666; font-size: 14px;">Get ongoing advice and support even after program completion</p>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
    // Update the existing script to handle training pages
    document.addEventListener('DOMContentLoaded', function() {
        // Handle all dropdown items including training pages
        document.querySelectorAll('.dropdown-item').forEach(item => {
            item.addEventListener('click', function(e) {
                const href = this.getAttribute('href');
                
                // Training pages
                if (href === '#book-caregiver') {
                    e.preventDefault();
                    showServicePage('book-caregiver-page');
                } else if (href === '#book-training') {
                    e.preventDefault();
                    showServicePage('book-training-page');
                } else if (href === '#training-programs') {
                    e.preventDefault();
                    showServicePage('training-programs-page');
                }
                // Keep existing service and adoption page handlers...
            });
        });
    });
</script>
<!-- ADD THIS AFTER YOUR TRAINING PAGES -->

<style>
    /* Contact Page Styling */
    .contact-info-box {
        background: #fafafa;
        padding: 40px;
        border-radius: 8px;
        border-left: 6px solid #f39c12;
        margin-top: 30px;
    }

    .contact-item {
        display: flex;
        align-items: center;
        gap: 15px;
        padding: 20px 0;
        border-bottom: 1px solid #e0e0e0;
    }

    .contact-item:last-child {
        border-bottom: none;
    }

    .contact-item-icon {
        font-size: 20px;
        color: #666;
    }

    .contact-item-label {
        font-weight: 600;
        color: #333;
        font-size: 18px;
        margin-right: 10px;
    }

    .contact-item-value {
        color: #666;
        font-size: 18px;
    }

    .contact-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 40px;
        margin-top: 40px;
    }

    @media (max-width: 768px) {
        .contact-grid {
            grid-template-columns: 1fr;
        }
    }

    .contact-form-container {
        background: white;
        padding: 40px;
        border-radius: 8px;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
    }

    .contact-form-container h3 {
        color: #333;
        font-size: 24px;
        margin-bottom: 20px;
    }

    .contact-form-group {
        margin-bottom: 20px;
    }

    .contact-form-group label {
        display: block;
        color: #333;
        font-weight: 600;
        margin-bottom: 8px;
    }

    .contact-form-group input,
    .contact-form-group textarea {
        width: 100%;
        padding: 12px;
        border: 2px solid #e0e0e0;
        border-radius: 5px;
        font-size: 15px;
        transition: all 0.3s ease;
    }

    .contact-form-group input:focus,
    .contact-form-group textarea:focus {
        outline: none;
        border-color: #f39c12;
    }

    .contact-form-group textarea {
        resize: vertical;
        min-height: 120px;
    }

    .submit-btn {
        background: #f39c12;
        color: white;
        padding: 12px 30px;
        border: none;
        border-radius: 5px;
        font-size: 16px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s ease;
    }

    .submit-btn:hover {
        background: #e67e22;
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(243, 156, 18, 0.4);
    }

    .map-container {
        background: white;
        padding: 30px;
        border-radius: 8px;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
    }

    .map-container h3 {
        color: #333;
        font-size: 24px;
        margin-bottom: 20px;
    }

    .map-placeholder {
        width: 100%;
        height: 350px;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 20px;
        font-weight: 600;
    }

    .social-links {
        display: flex;
        gap: 20px;
        margin-top: 30px;
    }

    .social-link {
        width: 50px;
        height: 50px;
        border-radius: 50%;
        background: #f39c12;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        text-decoration: none;
        font-size: 22px;
        transition: all 0.3s ease;
    }

    .social-link:hover {
        background: #e67e22;
        transform: translateY(-3px);
        box-shadow: 0 5px 15px rgba(243, 156, 18, 0.4);
    }
</style>

<!-- CONTACT US PAGE -->
<section id="contact-page" class="page-section">
    <div class="page-container">
        <button class="back-button" onclick="goToHome()">
            <i class="fas fa-arrow-left"></i> Back
        </button>
        
        <h1 style="font-size: 36px; color: #333; margin-bottom: 10px; display: flex; align-items: center; gap: 10px;">
            <span style="font-size: 24px;">☐</span> Contact Us
        </h1>
        <p style="font-size: 18px; color: #666; margin-bottom: 40px;">Get in touch with CutePets Kenya</p>
        
        <!-- Contact Information Box -->
        <div class="contact-info-box">
            <div class="contact-item">
                <span class="contact-item-icon">☐</span>
                <span class="contact-item-label">Emergency Hotline:</span>
                <span class="contact-item-value">+254113841411</span>
            </div>
            
            <div class="contact-item">
                <span class="contact-item-icon">☐</span>
                <span class="contact-item-label">Email:</span>
                <span class="contact-item-value">info@cutepetskenya.com</span>
            </div>
            
            <div class="contact-item">
                <span class="contact-item-icon">☐</span>
                <span class="contact-item-label">Location:</span>
                <span class="contact-item-value">Nairobi, Kenya</span>
            </div>
        </div>

        <!-- Contact Form and Map Grid -->
        <div class="contact-grid">
            <!-- Contact Form -->
            <div class="contact-form-container">
                <h3>Send us a Message</h3>
                <form>
                    <div class="contact-form-group">
                        <label>Your Name *</label>
                        <input type="text" placeholder="Enter your full name" required>
                    </div>

                    <div class="contact-form-group">
                        <label>Email Address *</label>
                        <input type="email" placeholder="your.email@example.com" required>
                    </div>

                    <div class="contact-form-group">
                        <label>Phone Number</label>
                        <input type="tel" placeholder="+254...">
                    </div>

                    <div class="contact-form-group">
                        <label>Subject *</label>
                        <input type="text" placeholder="What is this regarding?" required>
                    </div>

                    <div class="contact-form-group">
                        <label>Message *</label>
                        <textarea placeholder="Tell us more about your inquiry..." required></textarea>
                    </div>

                    <button type="submit" class="submit-btn">Send Message</button>
                </form>
            </div>

            <!-- Map and Additional Info -->
            <div>
                <div class="map-container">
                    <h3>Our Location</h3>
                    <div class="map-placeholder">
                        📍 Nairobi, Kenya<br>
                        <small style="font-size: 14px; margin-top: 10px;">Map View</small>
                    </div>
                </div>

                <!-- Social Media Links -->
                <div style="margin-top: 30px;">
                    <h3 style="color: #333; font-size: 20px; margin-bottom: 15px;">Follow Us</h3>
                    <div class="social-links">
                        <a href="#" class="social-link" title="Facebook">
                            <i class="fab fa-facebook-f"></i>
                        </a>
                        <a href="#" class="social-link" title="Twitter">
                            <i class="fab fa-twitter"></i>
                        </a>
                        <a href="#" class="social-link" title="Instagram">
                            <i class="fab fa-instagram"></i>
                        </a>
                        <a href="#" class="social-link" title="WhatsApp">
                            <i class="fab fa-whatsapp"></i>
                        </a>
                    </div>
                </div>

                <!-- Business Hours -->
                <div style="background: #fafafa; padding: 25px; border-radius: 8px; margin-top: 30px; border-left: 4px solid #f39c12;">
                    <h3 style="color: #333; font-size: 20px; margin-bottom: 15px;">Business Hours</h3>
                    <div style="color: #666; line-height: 2;">
                        <div style="display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid #e0e0e0;">
                            <span>Monday - Friday</span>
                            <span style="font-weight: 600;">8:00 AM - 6:00 PM</span>
                        </div>
                        <div style="display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid #e0e0e0;">
                            <span>Saturday</span>
                            <span style="font-weight: 600;">9:00 AM - 4:00 PM</span>
                        </div>
                        <div style="display: flex; justify-content: space-between; padding: 8px 0;">
                            <span>Sunday</span>
                            <span style="font-weight: 600;">Closed</span>
                        </div>
                        <div style="margin-top: 15px; padding-top: 15px; border-top: 2px solid #f39c12;">
                            <span style="color: #f39c12; font-weight: 600;">🚨 Emergency Hotline: 24/7</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- FAQ Section -->
        <div style="background: white; padding: 40px; border-radius: 8px; margin-top: 40px; box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);">
            <h3 style="color: #333; font-size: 28px; margin-bottom: 25px; text-align: center;">Frequently Asked Questions</h3>
            
            <div style="max-width: 900px; margin: 0 auto;">
                <div style="margin-bottom: 25px; padding: 20px; background: #fafafa; border-radius: 8px; border-left: 4px solid #f39c12;">
                    <h4 style="color: #f39c12; margin-bottom: 10px; font-size: 18px;">How do I adopt a pet?</h4>
                    <p style="color: #666; line-height: 1.6;">Browse our available pets, submit an application, and our team will guide you through the adoption process including home visits and meet-and-greets.</p>
                </div>

                <div style="margin-bottom: 25px; padding: 20px; background: #fafafa; border-radius: 8px; border-left: 4px solid #f39c12;">
                    <h4 style="color: #f39c12; margin-bottom: 10px; font-size: 18px;">What are your adoption fees?</h4>
                    <p style="color: #666; line-height: 1.6;">Adoption fees vary by pet and include vaccinations, health checks, and initial care. Contact us for specific pricing.</p>
                </div>

                <div style="margin-bottom: 25px; padding: 20px; background: #fafafa; border-radius: 8px; border-left: 4px solid #f39c12;">
                    <h4 style="color: #f39c12; margin-bottom: 10px; font-size: 18px;">Do you offer emergency veterinary services?</h4>
                    <p style="color: #666; line-height: 1.6;">Yes! Our emergency hotline (+254113841411) is available 24/7 for urgent pet care needs.</p>
                </div>

                <div style="padding: 20px; background: #fafafa; border-radius: 8px; border-left: 4px solid #f39c12;">
                    <h4 style="color: #f39c12; margin-bottom: 10px; font-size: 18px;">Can I schedule a training session for my pet?</h4>
                    <p style="color: #666; line-height: 1.6;">Absolutely! Navigate to our Training section to view available programs and book a session with our certified trainers.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
    // Update the existing script to handle contact page
    document.addEventListener('DOMContentLoaded', function() {
        // Handle contact link
        document.querySelectorAll('a[href="#contact"]').forEach(link => {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                showServicePage('contact-page');
            });
        });
    });
</script>
<!-- ADD THIS AFTER YOUR CONTACT PAGE -->

<style>
    /* Search Results Page Styling */
    .search-results-container {
        max-width: 1200px;
        margin: 0 auto;
        padding: 40px 20px;
    }

    .search-header {
        margin-bottom: 30px;
    }

    .search-query-display {
        font-size: 24px;
        color: #333;
        margin-bottom: 10px;
    }

    .search-query-display .query {
        color: #f39c12;
        font-weight: 700;
    }

    .results-count {
        color: #666;
        font-size: 16px;
    }

    .results-section {
        margin-bottom: 40px;
    }

    .section-title {
        font-size: 22px;
        color: #333;
        margin-bottom: 20px;
        padding-bottom: 10px;
        border-bottom: 3px solid #f39c12;
        display: inline-block;
    }

    .results-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
        gap: 25px;
        margin-top: 20px;
    }

    .result-card {
        background: white;
        border-radius: 8px;
        padding: 25px;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
        border-left: 4px solid #f39c12;
        transition: all 0.3s ease;
        cursor: pointer;
    }

    .result-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 5px 20px rgba(0, 0, 0, 0.15);
    }

    .result-card h3 {
        color: #f39c12;
        font-size: 20px;
        margin-bottom: 10px;
    }

    .result-card p {
        color: #666;
        line-height: 1.6;
        margin-bottom: 10px;
    }

    .result-type-badge {
        display: inline-block;
        padding: 5px 12px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
        margin-top: 10px;
    }

    .badge-pet {
        background: #e3f2fd;
        color: #1976d2;
    }

    .badge-service {
        background: #f3e5f5;
        color: #7b1fa2;
    }

    .badge-trainer {
        background: #e8f5e9;
        color: #388e3c;
    }

    .badge-vet {
        background: #fff3e0;
        color: #f57c00;
    }

    .badge-caregiver {
        background: #fce4ec;
        color: #c2185b;
    }

    .no-results {
        text-align: center;
        padding: 60px 20px;
        background: #fafafa;
        border-radius: 8px;
        margin-top: 30px;
    }

    .no-results-icon {
        font-size: 64px;
        color: #ccc;
        margin-bottom: 20px;
    }

    .no-results h3 {
        color: #333;
        font-size: 24px;
        margin-bottom: 10px;
    }

    .no-results p {
        color: #666;
        font-size: 16px;
    }

    .view-details-btn {
        background: #f39c12;
        color: white;
        padding: 8px 20px;
        border: none;
        border-radius: 5px;
        font-size: 14px;
        font-weight: 600;
        cursor: pointer;
        margin-top: 10px;
        transition: all 0.3s ease;
    }

    .view-details-btn:hover {
        background: #e67e22;
    }
</style>

<!-- SEARCH RESULTS PAGE -->
<section id="search-results-page" class="page-section">
    <div class="page-container">
        <button class="back-button" onclick="goToHome()">
            <i class="fas fa-arrow-left"></i> Back
        </button>
        
        <div class="search-results-container">
            <div class="search-header">
                <h1 class="search-query-display">
                    Search results for: <span class="query" id="search-query-text">""</span>
                </h1>
                <p class="results-count" id="results-count">0 results found</p>
            </div>

            <!-- Results will be dynamically inserted here -->
            <div id="search-results-content"></div>
        </div>
    </div>
</section>

<script>
    // Search Data - All searchable content
    const searchData = {
        pets: [
            {
                name: "Simba",
                breed: "German Shepherd",
                age: "2 years old",
                size: "Large",
                gender: "Male",
                description: "Energetic and loyal German Shepherd looking for an active family. Great with children and loves outdoor activities.",
                type: "pet"
            },
            {
                name: "Luna",
                breed: "Persian Cat",
                age: "1 year old",
                size: "Small",
                gender: "Female",
                description: "Beautiful Persian cat with silky fur. Calm and affectionate, perfect for apartment living.",
                type: "pet"
            },
            {
                name: "Bella",
                breed: "Golden Retriever",
                age: "6 months old",
                size: "Large",
                gender: "Female",
                description: "Playful Golden Retriever puppy. Friendly, gentle, and already house-trained.",
                type: "pet"
            },
            {
                name: "Max",
                breed: "Labrador Mix",
                age: "3 years old",
                size: "Medium",
                gender: "Male",
                description: "Sweet Labrador mix, great with kids and other pets. Well-trained and ready for his forever home.",
                type: "pet"
            },
            {
                name: "Whiskers",
                breed: "Tabby Cat",
                age: "2 years old",
                size: "Small",
                gender: "Male",
                description: "Independent but affectionate tabby. Loves to cuddle and play.",
                type: "pet"
            },
            {
                name: "Charlie",
                breed: "Beagle",
                age: "4 years old",
                size: "Medium",
                gender: "Male",
                description: "Friendly Beagle with a gentle temperament. Great with families.",
                type: "pet"
            }
        ],
        services: [
            {
                name: "Veterinary Services",
                description: "Professional health services including checkups, vaccinations, surgery, and emergency care for your pets.",
                features: "Health checkups, vaccinations, surgery, emergency care",
                type: "service"
            },
            {
                name: "Training Programs",
                description: "Professional training services including obedience, behavioral correction, and puppy training.",
                features: "Obedience training, behavioral correction, puppy training, advanced training",
                type: "service"
            },
            {
                name: "Foster Care",
                description: "Temporary care solutions for pets awaiting adoption or needing temporary homes.",
                features: "Foster care, pet sitting, boarding services",
                type: "service"
            },
            {
                name: "Pet Adoption",
                description: "Find your perfect companion from our rescued and rehabilitated pets.",
                features: "Browse pets, adoption applications, success stories",
                type: "service"
            },
            {
                name: "Obedience Training",
                description: "Basic commands and obedience classes to teach your pets good behavior and manners.",
                features: "Basic commands, leash training, house manners",
                type: "service"
            },
            {
                name: "Emergency Care",
                description: "24/7 emergency veterinary services for urgent medical situations.",
                features: "Emergency hotline, critical care, urgent treatment",
                type: "service"
            }
        ],
        trainers: [
            {
                name: "Kenya Dog Trainers Academy",
                specialization: "All types of training",
                description: "Professional dog training academy with certified trainers and comprehensive programs.",
                type: "trainer"
            },
            {
                name: "Pawsitive K9 Training - Sarah Muthoni",
                specialization: "Positive reinforcement training",
                description: "Certified trainer specializing in positive reinforcement methods for all breeds.",
                type: "trainer"
            },
            {
                name: "Elite Pet Training - James Kipchoge",
                specialization: "Advanced training and behavioral correction",
                description: "Expert trainer with 10+ years experience in behavioral issues and advanced training.",
                type: "trainer"
            },
            {
                name: "Happy Tails Training Center",
                specialization: "Puppy and group classes",
                description: "Family-friendly training center offering group classes and puppy socialization.",
                type: "trainer"
            }
        ],
        vets: [
            {
                name: "Dr. Jane Wanjiru - Nairobi Animal Hospital",
                specialization: "General veterinary care",
                description: "Experienced veterinarian providing comprehensive health care for all pets.",
                type: "vet"
            },
            {
                name: "Dr. Michael Omondi - Emergency Vet Clinic",
                specialization: "Emergency and critical care",
                description: "24/7 emergency veterinary services with state-of-the-art facilities.",
                type: "vet"
            },
            {
                name: "Dr. Susan Akinyi - Pet Wellness Center",
                specialization: "Preventive care and vaccinations",
                description: "Focus on preventive health care, vaccinations, and wellness programs.",
                type: "vet"
            }
        ],
        caregivers: [
            {
                name: "Grace Njeri - Foster Care Specialist",
                rating: "4.7",
                specialization: "Foster care and temporary housing",
                description: "Experienced caregiver specializing in foster care for pets awaiting adoption.",
                type: "caregiver"
            },
            {
                name: "John Kamau - Pet Boarding Expert",
                rating: "4.9",
                specialization: "Pet boarding and daycare",
                description: "Professional pet boarder with spacious facilities and excellent care.",
                type: "caregiver"
            },
            {
                name: "Mary Wanjiku - Home Pet Sitting",
                rating: "4.8",
                specialization: "In-home pet sitting",
                description: "Reliable pet sitter providing care in your home while you're away.",
                type: "caregiver"
            },
            {
                name: "David Ochieng - Dog Daycare Specialist",
                rating: "4.6",
                specialization: "Dog daycare and socialization",
                description: "Active daycare services with play sessions and socialization.",
                type: "caregiver"
            }
        ]
    };

    // Search function
    function performSearch(query) {
        if (!query || query.trim() === '') return;

        const searchTerm = query.toLowerCase().trim();
        const results = {
            pets: [],
            services: [],
            trainers: [],
            vets: [],
            caregivers: []
        };

        // Search through all data
        searchData.pets.forEach(item => {
            if (
                item.name.toLowerCase().includes(searchTerm) ||
                item.breed.toLowerCase().includes(searchTerm) ||
                item.description.toLowerCase().includes(searchTerm)
            ) {
                results.pets.push(item);
            }
        });

        searchData.services.forEach(item => {
            if (
                item.name.toLowerCase().includes(searchTerm) ||
                item.description.toLowerCase().includes(searchTerm) ||
                item.features.toLowerCase().includes(searchTerm)
            ) {
                results.services.push(item);
            }
        });

        searchData.trainers.forEach(item => {
            if (
                item.name.toLowerCase().includes(searchTerm) ||
                item.specialization.toLowerCase().includes(searchTerm) ||
                item.description.toLowerCase().includes(searchTerm)
            ) {
                results.trainers.push(item);
            }
        });

        searchData.vets.forEach(item => {
            if (
                item.name.toLowerCase().includes(searchTerm) ||
                item.specialization.toLowerCase().includes(searchTerm) ||
                item.description.toLowerCase().includes(searchTerm)
            ) {
                results.vets.push(item);
            }
        });

        searchData.caregivers.forEach(item => {
            if (
                item.name.toLowerCase().includes(searchTerm) ||
                item.specialization.toLowerCase().includes(searchTerm) ||
                item.description.toLowerCase().includes(searchTerm)
            ) {
                results.caregivers.push(item);
            }
        });

        return results;
    }

    // Display search results
    function displaySearchResults(query, results) {
        document.getElementById('search-query-text').textContent = `"${query}"`;
        
        const totalResults = 
            results.pets.length + 
            results.services.length + 
            results.trainers.length + 
            results.vets.length + 
            results.caregivers.length;
        
        document.getElementById('results-count').textContent = `${totalResults} result${totalResults !== 1 ? 's' : ''} found`;
        
        const contentDiv = document.getElementById('search-results-content');
        contentDiv.innerHTML = '';

        if (totalResults === 0) {
            contentDiv.innerHTML = `
                <div class="no-results">
                    <div class="no-results-icon">🔍</div>
                    <h3>No results found</h3>
                    <p>Try searching for different keywords like pet names, services, or trainers.</p>
                </div>
            `;
            return;
        }

        // Display Pets
        if (results.pets.length > 0) {
            const petsSection = document.createElement('div');
            petsSection.className = 'results-section';
            petsSection.innerHTML = `
                <h2 class="section-title">🐾 Pets (${results.pets.length})</h2>
                <div class="results-grid">
                    ${results.pets.map(pet => `
                        <div class="result-card">
                            <h3>${pet.name} - ${pet.breed}</h3>
                            <p>${pet.age} • ${pet.size} • ${pet.gender}</p>
                            <p>${pet.description}</p>
                            <span class="result-type-badge badge-pet">Pet</span>
                            <button class="view-details-btn" onclick="showServicePage('browse-pets-page')">View Details</button>
                        </div>
                    `).join('')}
                </div>
            `;
            contentDiv.appendChild(petsSection);
        }

        // Display Services
        if (results.services.length > 0) {
            const servicesSection = document.createElement('div');
            servicesSection.className = 'results-section';
            servicesSection.innerHTML = `
                <h2 class="section-title">💼 Services (${results.services.length})</h2>
                <div class="results-grid">
                    ${results.services.map(service => `
                        <div class="result-card">
                            <h3>${service.name}</h3>
                            <p>${service.description}</p>
                            <p><strong>Features:</strong> ${service.features}</p>
                            <span class="result-type-badge badge-service">Service</span>
                            <button class="view-details-btn" onclick="showServicePage('all-services-page')">Learn More</button>
                        </div>
                    `).join('')}
                </div>
            `;
            contentDiv.appendChild(servicesSection);
        }

        // Display Trainers
        if (results.trainers.length > 0) {
            const trainersSection = document.createElement('div');
            trainersSection.className = 'results-section';
            trainersSection.innerHTML = `
                <h2 class="section-title">🎓 Trainers (${results.trainers.length})</h2>
                <div class="results-grid">
                    ${results.trainers.map(trainer => `
                        <div class="result-card">
                            <h3>${trainer.name}</h3>
                            <p><strong>Specialization:</strong> ${trainer.specialization}</p>
                            <p>${trainer.description}</p>
                            <span class="result-type-badge badge-trainer">Trainer</span>
                            <button class="view-details-btn" onclick="showServicePage('book-training-page')">Book Session</button>
                        </div>
                    `).join('')}
                </div>
            `;
            contentDiv.appendChild(trainersSection);
        }

        // Display Vets
        if (results.vets.length > 0) {
            const vetsSection = document.createElement('div');
            vetsSection.className = 'results-section';
            vetsSection.innerHTML = `
                <h2 class="section-title">👨‍⚕️ Veterinarians (${results.vets.length})</h2>
                <div class="results-grid">
                    ${results.vets.map(vet => `
                        <div class="result-card">
                            <h3>${vet.name}</h3>
                            <p><strong>Specialization:</strong> ${vet.specialization}</p>
                            <p>${vet.description}</p>
                            <span class="result-type-badge badge-vet">Veterinarian</span>
                            <button class="view-details-btn" onclick="showServicePage('vet-services-page')">Book Appointment</button>
                        </div>
                    `).join('')}
                </div>
            `;
            contentDiv.appendChild(vetsSection);
        }

        // Display Caregivers
        if (results.caregivers.length > 0) {
            const caregiversSection = document.createElement('div');
            caregiversSection.className = 'results-section';
            caregiversSection.innerHTML = `
                <h2 class="section-title">❤️ Caregivers (${results.caregivers.length})</h2>
                <div class="results-grid">
                    ${results.caregivers.map(caregiver => `
                        <div class="result-card">
                            <h3>${caregiver.name}</h3>
                            <p>⭐ Rating: ${caregiver.rating}/5.0</p>
                            <p><strong>Specialization:</strong> ${caregiver.specialization}</p>
                            <p>${caregiver.description}</p>
                            <span class="result-type-badge badge-caregiver">Caregiver</span>
                            <button class="view-details-btn" onclick="showServicePage('book-caregiver-page')">Book Caregiver</button>
                        </div>
                    `).join('')}
                </div>
            `;
            contentDiv.appendChild(caregiversSection);
        }
    }

    // Handle search form submission
    document.addEventListener('DOMContentLoaded', function() {
        const searchForm = document.querySelector('.search-form');
        const searchInput = document.querySelector('.search-input');
        const searchButton = document.querySelector('.search-btn');

        if (searchForm && searchInput) {
            searchForm.addEventListener('submit', function(e) {
                e.preventDefault();
                const query = searchInput.value;
                if (query.trim()) {
                    const results = performSearch(query);
                    displaySearchResults(query, results);
                    showServicePage('search-results-page');
                }
            });
        }

        if (searchButton && searchInput) {
            searchButton.addEventListener('click', function(e) {
                e.preventDefault();
                const query = searchInput.value;
                if (query.trim()) {
                    const results = performSearch(query);
                    displaySearchResults(query, results);
                    showServicePage('search-results-page');
                }
            });
        }
    });
</script>
<!-- ADD THIS AFTER YOUR SEARCH FUNCTIONALITY -->

<style>
    /* Schedule Visit Page Styling */
    .schedule-container {
        max-width: 900px;
        margin: 0 auto;
        padding: 40px 20px;
    }

    .schedule-intro {
        text-align: center;
        margin-bottom: 40px;
    }

    .schedule-intro h2 {
        color: #f39c12;
        font-size: 28px;
        margin-bottom: 15px;
    }

    .schedule-intro p {
        color: #666;
        font-size: 16px;
        line-height: 1.8;
    }

    .appointment-form {
        background: white;
        padding: 40px;
        border-radius: 8px;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
        border-left: 6px solid #f39c12;
    }

    .form-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
        margin-bottom: 25px;
    }

    @media (max-width: 768px) {
        .form-row {
            grid-template-columns: 1fr;
        }
    }

    .form-field {
        display: flex;
        flex-direction: column;
    }

    .form-field.full-width {
        grid-column: 1 / -1;
    }

    .form-field label {
        color: #333;
        font-weight: 600;
        margin-bottom: 8px;
        font-size: 15px;
    }

    .form-field input,
    .form-field select,
    .form-field textarea {
        padding: 12px;
        border: 2px solid #e0e0e0;
        border-radius: 5px;
        font-size: 15px;
        transition: all 0.3s ease;
    }

    .form-field input:focus,
    .form-field select:focus,
    .form-field textarea:focus {
        outline: none;
        border-color: #f39c12;
    }

    .form-field textarea {
        resize: vertical;
        min-height: 100px;
    }

    .required {
        color: #e74c3c;
    }

    .submit-appointment-btn {
        background: #f39c12;
        color: white;
        padding: 15px 40px;
        border: none;
        border-radius: 5px;
        font-size: 16px;
        font-weight: 600;
        cursor: pointer;
        width: 100%;
        transition: all 0.3s ease;
        margin-top: 10px;
    }

    .submit-appointment-btn:hover {
        background: #e67e22;
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(243, 156, 18, 0.4);
    }

    .info-boxes {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 20px;
        margin-bottom: 40px;
    }

    .info-box {
        background: #fafafa;
        padding: 25px;
        border-radius: 8px;
        border-left: 4px solid #f39c12;
        text-align: center;
    }

    .info-box-icon {
        font-size: 36px;
        margin-bottom: 10px;
    }

    .info-box h3 {
        color: #333;
        font-size: 18px;
        margin-bottom: 8px;
    }

    .info-box p {
        color: #666;
        font-size: 14px;
        line-height: 1.6;
    }

    .success-message {
        background: #d4edda;
        border: 2px solid #28a745;
        color: #155724;
        padding: 20px;
        border-radius: 8px;
        margin-bottom: 30px;
        display: none;
    }

    .success-message.show {
        display: block;
        animation: slideDown 0.5s ease;
    }

    @keyframes slideDown {
        from {
            opacity: 0;
            transform: translateY(-20px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .success-message h3 {
        margin-bottom: 10px;
        font-size: 20px;
    }

    .success-message p {
        margin: 0;
        font-size: 15px;
    }
</style>

<!-- SCHEDULE A VISIT PAGE -->
<section id="schedule-visit-page" class="page-section">
    <div class="page-container">
        <button class="back-button" onclick="goToHome()">
            <i class="fas fa-arrow-left"></i> Back
        </button>
        
        <div class="schedule-container">
            <div class="schedule-intro">
                <h1 style="font-size: 36px; color: #333; margin-bottom: 10px; display: flex; align-items: center; justify-content: center; gap: 10px;">
                    <span style="font-size: 24px;">☐</span> Schedule a Visit
                </h1>
                <p>Book an appointment with our veterinary professionals for your pet's health and wellness</p>
            </div>

            <!-- Success Message -->
            <div id="success-message" class="success-message">
                <h3>✅ Appointment Scheduled Successfully!</h3>
                <p>We've received your appointment request. Our team will contact you shortly to confirm the details.</p>
            </div>

            <!-- Info Boxes -->
            <div class="info-boxes">
                <div class="info-box">
                    <div class="info-box-icon">🕒</div>
                    <h3>Quick Response</h3>
                    <p>We'll confirm your appointment within 24 hours</p>
                </div>
                <div class="info-box">
                    <div class="info-box-icon">👨‍⚕️</div>
                    <h3>Expert Vets</h3>
                    <p>Certified veterinarians with years of experience</p>
                </div>
                <div class="info-box">
                    <div class="info-box-icon">💰</div>
                    <h3>Fair Pricing</h3>
                    <p>Transparent pricing with no hidden fees</p>
                </div>
            </div>

            <!-- Appointment Form -->
            <form id="appointment-form" class="appointment-form">
                <h2 style="color: #333; margin-bottom: 25px; font-size: 24px;">Appointment Details</h2>

                <div class="form-row">
                    <div class="form-field">
                        <label>Your Name <span class="required">*</span></label>
                        <input type="text" name="owner_name" placeholder="Enter your full name" required>
                    </div>
                    <div class="form-field">
                        <label>Phone Number <span class="required">*</span></label>
                        <input type="tel" name="phone" placeholder="+254..." required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-field">
                        <label>Email Address <span class="required">*</span></label>
                        <input type="email" name="email" placeholder="your.email@example.com" required>
                    </div>
                    <div class="form-field">
                        <label>Pet Name <span class="required">*</span></label>
                        <input type="text" name="pet_name" placeholder="Enter your pet's name" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-field">
                        <label>Pet Type <span class="required">*</span></label>
                        <select name="pet_type" required>
                            <option value="">Select pet type</option>
                            <option value="dog">Dog</option>
                            <option value="cat">Cat</option>
                            <option value="bird">Bird</option>
                            <option value="rabbit">Rabbit</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    <div class="form-field">
                        <label>Visit Type <span class="required">*</span></label>
                        <select name="visit_type" required>
                            <option value="">Select visit type</option>
                            <option value="checkup">General Checkup</option>
                            <option value="vaccination">Vaccination</option>
                            <option value="emergency">Emergency</option>
                            <option value="surgery">Surgery Consultation</option>
                            <option value="grooming">Grooming</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-field">
                        <label>Preferred Date <span class="required">*</span></label>
                        <input type="date" name="appointment_date" required>
                    </div>
                    <div class="form-field">
                        <label>Preferred Time <span class="required">*</span></label>
                        <select name="appointment_time" required>
                            <option value="">Select time</option>
                            <option value="09:00">9:00 AM</option>
                            <option value="10:00">10:00 AM</option>
                            <option value="11:00">11:00 AM</option>
                            <option value="12:00">12:00 PM</option>
                            <option value="14:00">2:00 PM</option>
                            <option value="15:00">3:00 PM</option>
                            <option value="16:00">4:00 PM</option>
                            <option value="17:00">5:00 PM</option>
                        </select>
                    </div>
                </div>

                <div class="form-field full-width">
                    <label>Additional Notes</label>
                    <textarea name="notes" placeholder="Tell us more about your pet's condition or any special requirements..."></textarea>
                </div>

                <button type="submit" class="submit-appointment-btn">Schedule Appointment</button>
            </form>

            <!-- Additional Information -->
            <div style="background: #fff3cd; padding: 25px; border-radius: 8px; margin-top: 30px; border-left: 4px solid #ffc107;">
                <h3 style="color: #856404; margin-bottom: 15px; font-size: 20px;">📋 What to Bring</h3>
                <ul style="color: #856404; line-height: 2; margin-left: 20px;">
                    <li>Previous medical records (if available)</li>
                    <li>List of current medications</li>
                    <li>Vaccination certificates</li>
                    <li>Pet's favorite toy or treat (to keep them calm)</li>
                    <li>Valid ID for registration</li>
                </ul>
            </div>

            <!-- Emergency Contact -->
            <div style="background: #f8d7da; padding: 25px; border-radius: 8px; margin-top: 20px; border-left: 4px solid #e74c3c; text-align: center;">
                <h3 style="color: #721c24; margin-bottom: 10px; font-size: 20px;">🚨 Emergency?</h3>
                <p style="color: #721c24; margin-bottom: 15px;">For immediate veterinary assistance, call our 24/7 emergency hotline:</p>
                <a href="tel:+254113841411" style="background: #e74c3c; color: white; padding: 12px 30px; border-radius: 5px; text-decoration: none; font-weight: 600; display: inline-block; transition: all 0.3s ease;">
                    📞 +254113841411
                </a>
            </div>
        </div>
    </div>
</section>

<script>
    // Handle appointment form submission
    document.addEventListener('DOMContentLoaded', function() {
        const appointmentForm = document.getElementById('appointment-form');
        const successMessage = document.getElementById('success-message');

        if (appointmentForm) {
            appointmentForm.addEventListener('submit', function(e) {
                e.preventDefault();

                // Get form data
                const formData = new FormData(appointmentForm);
                const data = {};
                formData.forEach((value, key) => {
                    data[key] = value;
                });

                // In a real application, you would send this data to your backend
                console.log('Appointment Data:', data);

                // Show success message
                successMessage.classList.add('show');
                
                // Scroll to success message
                successMessage.scrollIntoView({ behavior: 'smooth', block: 'center' });

                // Reset form
                appointmentForm.reset();

                // Hide success message after 10 seconds
                setTimeout(() => {
                    successMessage.classList.remove('show');
                }, 10000);

                // Optional: You can also redirect to a confirmation page
                // setTimeout(() => {
                //     goToHome();
                // }, 3000);
            });
        }

        // Handle "Schedule A Visit" button clicks
        document.querySelectorAll('[href="#schedule-visit"], .schedule-visit-btn').forEach(btn => {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                showServicePage('schedule-visit-page');
            });
        });

        // Set minimum date to today
        const dateInput = document.querySelector('input[type="date"]');
        if (dateInput) {
            const today = new Date().toISOString().split('T')[0];
            dateInput.setAttribute('min', today);
        }
    });
</script>
<section id="book-caregiver" class="page-section">
    <div class="page-container">
        <button class="back-button" onclick="goToHome()">
            <i class="fas fa-arrow-left"></i> Back to Home
        </button>
        
        <div style="max-width: 800px; margin: 0 auto;">
            <div style="text-align: center; margin-bottom: 40px;">
                <h2 style="font-size: 36px; color: #333; margin-bottom: 10px;">
                    <i class="fas fa-calendar-check"></i> Book a Caregiver
                </h2>
                <p style="color: #666; font-size: 18px;">
                    Find and book professional pet caregivers for temporary care
                </p>
            </div>

            <div style="background: white; padding: 40px; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,0.1);">
                <?php
                // Display success/error messages
                if (isset($_SESSION['success'])) {
                    echo '<div style="padding: 16px; background: #d4edda; color: #155724; border-radius: 8px; margin-bottom: 20px; border: 1px solid #c3e6cb;">
                        <i class="fas fa-check-circle"></i> ' . htmlspecialchars($_SESSION['success']) . '
                    </div>';
                    unset($_SESSION['success']);
                }
                if (isset($_SESSION['error'])) {
                    echo '<div style="padding: 16px; background: #f8d7da; color: #721c24; border-radius: 8px; margin-bottom: 20px; border: 1px solid #f5c6cb;">
                        <i class="fas fa-exclamation-circle"></i> ' . htmlspecialchars($_SESSION['error']) . '
                    </div>';
                    unset($_SESSION['error']);
                }
                ?>

                <form method="POST" action="book_caregiver_handler.php" id="bookingForm">
                    <!-- Select Caregiver -->
                    <div style="margin-bottom: 24px;">
                        <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">
                            Select Caregiver: <span style="color: #dc3545;">*</span>
                        </label>
                        <select name="caregiver_id" id="caregiverId" required style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px; font-size: 15px;">
                            <option value="">Choose a caregiver...</option>
                            <?php
                            // Fetch available caregivers
                            try {
                                $caregivers_query = $pdo->query("
                                    SELECT 
                                        caregiver_id,
                                        full_name,
                                        specialization,
                                        experience_years,
                                        availability_status
                                    FROM caregivers_profile 
                                    WHERE availability_status = 'available'
                                    ORDER BY experience_years DESC, full_name ASC
                                ");
                                
                                $caregiver_count = 0;
                                while ($caregiver = $caregivers_query->fetch()) {
                                    $caregiver_count++;
                                    $experience = $caregiver['experience_years'] . ' years exp';
                                    echo '<option value="' . $caregiver['caregiver_id'] . '">';
                                    echo htmlspecialchars($caregiver['full_name']) . ' - ' . htmlspecialchars($caregiver['specialization']) . ' (' . $experience . ')';
                                    echo '</option>';
                                }
                                
                                if ($caregiver_count == 0) {
                                    echo '<option value="">No caregivers available at this time</option>';
                                }
                            } catch (PDOException $e) {
                                echo '<option value="">Error loading caregivers</option>';
                                error_log("Caregiver query error: " . $e->getMessage());
                            }
                            ?>
                        </select>
                    </div>

                    <!-- Service Type -->
                    <div style="margin-bottom: 24px;">
                        <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">
                            Service Type: <span style="color: #dc3545;">*</span>
                        </label>
                        <select name="service_type" id="serviceType" required style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px; font-size: 15px;">
                            <option value="">Select service type...</option>
                            <option value="caregiving">Pet Boarding / Foster Care</option>
                            <option value="training">Pet Training</option>
                            <option value="veterinary">Veterinary Care</option>
                        </select>
                    </div>

                    <!-- Date and Time Row -->
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 24px;">
                        <div>
                            <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">
                                Start Date: <span style="color: #dc3545;">*</span>
                            </label>
                            <input type="date" name="start_date" id="startDate" required 
                                   min="<?= date('Y-m-d') ?>"
                                   style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px; font-size: 15px;">
                        </div>
                        <div>
                            <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">
                                Time: <span style="color: #dc3545;">*</span>
                            </label>
                            <input type="time" name="booking_time" id="bookingTime" required value="09:00"
                                   style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px; font-size: 15px;">
                        </div>
                    </div>

                    <!-- Duration -->
                    <div style="margin-bottom: 24px;">
                        <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">
                            Duration: <span style="color: #dc3545;">*</span>
                        </label>
                        <select name="duration_minutes" id="duration" required style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px; font-size: 15px;">
                            <option value="">Select duration...</option>
                            <option value="60">1 Hour</option>
                            <option value="120">2 Hours</option>
                            <option value="180">3 Hours</option>
                            <option value="240">4 Hours</option>
                            <option value="480">8 Hours (Full Day)</option>
                            <option value="1440">24 Hours (Overnight)</option>
                        </select>
                    </div>

                    <!-- Service Details -->
                    <div style="margin-bottom: 24px;">
                        <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">
                            Special Requirements / Notes:
                        </label>
                        <textarea name="service_details" rows="4" 
                                  placeholder="Any special instructions or requirements for your pet..."
                                  style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px; font-size: 15px; resize: vertical;"></textarea>
                    </div>

                    <!-- Submit Buttons -->
                    <div style="display: flex; gap: 12px; justify-content: flex-end;">
                        <button type="button" onclick="goToHome()" 
                                style="padding: 14px 28px; border: 2px solid #6c757d; background: white; color: #6c757d; border-radius: 8px; font-weight: 600; cursor: pointer; font-size: 15px;">
                            <i class="fas fa-times"></i> Cancel
                        </button>
                        <button type="submit" id="submitBtn"
                                style="padding: 14px 28px; border: none; background: linear-gradient(135deg, #f39c12, #e67e22); color: white; border-radius: 8px; font-weight: 600; cursor: pointer; font-size: 15px; box-shadow: 0 4px 12px rgba(243, 156, 18, 0.3);">
                            <i class="fas fa-calendar-check"></i> Book Caregiver
                        </button>
                    </div>
                </form>
            </div>

            <!-- Available Caregivers Display -->
            <div style="margin-top: 50px;">
                <h3 style="font-size: 24px; color: #333; margin-bottom: 20px; text-align: center;">Available Caregivers</h3>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px;">
                    <?php
                    try {
                        $caregivers_display = $pdo->query("
                            SELECT 
                                caregiver_id,
                                full_name,
                                specialization,
                                experience_years,
                                max_capacity,
                                current_capacity,
                                certifications,
                                bio,
                                availability_status
                            FROM caregivers_profile 
                            WHERE availability_status IN ('available', 'temporarily_unavailable')
                            ORDER BY availability_status DESC, experience_years DESC
                            LIMIT 6
                        ");
                        
                        while ($cg = $caregivers_display->fetch()) {
                            $available_slots = $cg['max_capacity'] - $cg['current_capacity'];
                            $is_available = $cg['availability_status'] === 'available';
                            ?>
                            <div style="background: white; padding: 25px; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.08); <?= !$is_available ? 'opacity: 0.7;' : '' ?>">
                                <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 15px;">
                                    <h4 style="font-size: 20px; color: #333; margin: 0;"><?= htmlspecialchars($cg['full_name']) ?></h4>
                                    <span style="padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; <?= $is_available ? 'background: #d4edda; color: #155724;' : 'background: #fff3cd; color: #856404;' ?>">
                                        <?= $is_available ? 'Available' : 'Busy' ?>
                                    </span>
                                </div>
                                <p style="color: #f39c12; font-weight: 600; margin-bottom: 10px;">
                                    <i class="fas fa-award"></i> <?= htmlspecialchars($cg['specialization']) ?>
                                </p>
                                <p style="color: #666; font-size: 14px; margin-bottom: 10px;">
                                    <i class="fas fa-clock"></i> <?= $cg['experience_years'] ?> years experience
                                </p>
                                <p style="color: #666; font-size: 14px; margin-bottom: 10px;">
                                    <i class="fas fa-users"></i> <?= $available_slots ?> slots available (<?= $cg['current_capacity'] ?>/<?= $cg['max_capacity'] ?>)
                                </p>
                                <?php if ($cg['certifications']): ?>
                                <p style="color: #666; font-size: 13px; margin-bottom: 10px;">
                                    <i class="fas fa-certificate"></i> <?= htmlspecialchars($cg['certifications']) ?>
                                </p>
                                <?php endif; ?>
                                <?php if ($cg['bio']): ?>
                                <p style="color: #666; font-size: 13px; line-height: 1.5; margin-top: 12px;">
                                    <?= htmlspecialchars(substr($cg['bio'], 0, 100)) . (strlen($cg['bio']) > 100 ? '...' : '') ?>
                                </p>
                                <?php endif; ?>
                            </div>
                            <?php
                        }
                    } catch (PDOException $e) {
                        echo '<div style="grid-column: 1/-1; text-align: center; padding: 20px; background: #f8d7da; color: #721c24; border-radius: 8px;">
                            Error loading caregivers: ' . htmlspecialchars($e->getMessage()) . '
                        </div>';
                    }
                    ?>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Form validation JavaScript -->
<script>
// Form validation for booking
document.getElementById('bookingForm').addEventListener('submit', function(e) {
    const caregiverId = document.getElementById('caregiverId').value;
    const serviceType = document.getElementById('serviceType').value;
    const startDate = document.getElementById('startDate').value;
    const bookingTime = document.getElementById('bookingTime').value;
    const duration = document.getElementById('duration').value;
    
    // Validate all required fields
    if (!caregiverId) {
        e.preventDefault();
        alert('Please select a caregiver');
        return false;
    }
    
    if (!serviceType) {
        e.preventDefault();
        alert('Please select a service type');
        return false;
    }
    
    if (!startDate) {
        e.preventDefault();
        alert('Please select a start date');
        return false;
    }
    
    if (!bookingTime) {
        e.preventDefault();
        alert('Please select a time');
        return false;
    }
    
    if (!duration) {
        e.preventDefault();
        alert('Please select a duration');
        return false;
    }
    
    // All validations passed
    return true;
});

// Handle dropdown navigation to book-caregiver
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('a[href="#book-caregiver"]').forEach(link => {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            showServicePage('book-caregiver');
        });
    });
});
</script>
</body>
</html>