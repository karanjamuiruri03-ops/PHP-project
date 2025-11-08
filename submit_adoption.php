<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    $_SESSION['error_message'] = "Please login first.";
    header('Location: login.php');
    exit();
}

// Check if form was submitted
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit();
}

// ⚠️ UPDATE THESE DATABASE CREDENTIALS
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "cutepets_kenya";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    $_SESSION['error_message'] = "Database connection failed. Please try again later.";
    header('Location: adoption_form.php?pet_id=' . intval($_POST['pet_id']));
    exit();
}

// Get and sanitize form data
$user_id = intval($_SESSION['user_id']);
$pet_id = intval($_POST['pet_id']);
$pet_name = mysqli_real_escape_string($conn, $_POST['pet_name']);
$applicant_name = mysqli_real_escape_string($conn, trim($_POST['applicant_name']));
$applicant_email = mysqli_real_escape_string($conn, trim($_POST['applicant_email']));
$applicant_phone = mysqli_real_escape_string($conn, trim($_POST['applicant_phone']));
$applicant_address = mysqli_real_escape_string($conn, trim($_POST['applicant_address']));
$housing_type = mysqli_real_escape_string($conn, trim($_POST['housing_type']));
$has_yard = intval($_POST['has_yard']);
$has_other_pets = intval($_POST['has_other_pets']);
$other_pets_description = mysqli_real_escape_string($conn, trim($_POST['other_pets_description'] ?? ''));
$experience_with_pets = mysqli_real_escape_string($conn, trim($_POST['experience_with_pets']));
$reason_for_adoption = mysqli_real_escape_string($conn, trim($_POST['reason_for_adoption']));
$admin_notes = mysqli_real_escape_string($conn, trim($_POST['admin_notes'] ?? ''));

// Validate required fields
if (empty($applicant_name) || empty($applicant_email) || empty($applicant_phone) || 
    empty($applicant_address) || empty($housing_type) || empty($experience_with_pets) || 
    empty($reason_for_adoption)) {
    $_SESSION['error_message'] = "Please fill in all required fields.";
    header('Location: adoption_form.php?pet_id=' . $pet_id);
    exit();
}

// Check for duplicate application
$check_sql = "SELECT id FROM adoption_applications 
              WHERE user_id = $user_id AND pet_id = $pet_id 
              AND application_status IN ('pending', 'approved')";
$check_result = $conn->query($check_sql);

if ($check_result && $check_result->num_rows > 0) {
    $_SESSION['error_message'] = "You already have a pending application for this pet.";
    header('Location: index.php');
    exit();
}

// Insert application
$sql = "INSERT INTO adoption_applications (
    user_id, pet_id, applicant_name, applicant_email, applicant_phone,
    applicant_address, housing_type, has_yard, has_other_pets,
    other_pets_description, experience_with_pets, reason_for_adoption,
    admin_notes, application_status, created_at
) VALUES (
    $user_id, $pet_id, '$applicant_name', '$applicant_email', '$applicant_phone',
    '$applicant_address', '$housing_type', $has_yard, $has_other_pets,
    '$other_pets_description', '$experience_with_pets', '$reason_for_adoption',
    '$admin_notes', 'pending', NOW()
)";

if ($conn->query($sql) === TRUE) {
    $application_id = $conn->insert_id;
    
    // ==========================================
    // SEND EMAIL NOTIFICATION
    // ==========================================
    $to = $applicant_email;
    $subject = "Adoption Application Received - CutePets Kenya (#$application_id)";
    
    $message = "
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.8; color: #333; background: #f5f5f5; margin: 0; padding: 0; }
            .email-container { max-width: 600px; margin: 20px auto; background: white; border-radius: 10px; overflow: hidden; box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
            .header { background: linear-gradient(135deg, #f39c12 0%, #e67e22 100%); color: white; padding: 40px 30px; text-align: center; }
            .header h1 { margin: 0; font-size: 28px; }
            .content { padding: 40px 30px; }
            .info-box { background: #e3f2fd; padding: 20px; border-left: 5px solid #2196f3; margin: 25px 0; border-radius: 5px; }
            .info-box strong { color: #1976d2; display: block; margin-bottom: 10px; font-size: 16px; }
            .steps { background: #f9f9f9; padding: 20px; border-radius: 5px; margin: 20px 0; }
            .steps ol { margin: 10px 0; padding-left: 20px; }
            .steps li { margin: 10px 0; }
            .contact-box { background: #fff3cd; padding: 20px; border-left: 5px solid #ffc107; border-radius: 5px; margin: 25px 0; }
            .footer { background: #f9f9f9; padding: 20px; text-align: center; color: #666; font-size: 14px; }
            .icon { font-size: 50px; margin-bottom: 15px; }
        </style>
    </head>
    <body>
        <div class='email-container'>
            <div class='header'>
                <div class='icon'>🐾</div>
                <h1>Application Received!</h1>
            </div>
            
            <div class='content'>
                <p>Dear <strong>$applicant_name</strong>,</p>
                
                <p>Thank you for your interest in adopting <strong>$pet_name</strong> from CutePets Kenya! We're excited that you want to give this wonderful pet a loving home.</p>
                
                <div class='info-box'>
                    <strong>📋 Your Application Details:</strong>
                    Application ID: <strong>#$application_id</strong><br>
                    Pet Name: <strong>$pet_name</strong><br>
                    Status: <strong>Pending Review</strong><br>
                    Submitted: <strong>" . date('l, F j, Y \a\t g:i A') . "</strong>
                </div>
                
                <div class='steps'>
                    <h3 style='color: #333; margin-top: 0;'>📌 What Happens Next?</h3>
                    <ol>
                        <li><strong>Application Review:</strong> Our adoption team will carefully review your application within 2-3 business days.</li>
                        <li><strong>Phone Call:</strong> We'll contact you at <strong>$applicant_phone</strong> to discuss your application.</li>
                        <li><strong>Home Visit:</strong> If approved, we'll schedule a home visit to ensure a safe environment for $pet_name.</li>
                        <li><strong>Meet & Greet:</strong> You'll have the chance to meet $pet_name in person and spend quality time together.</li>
                        <li><strong>Final Steps:</strong> Complete adoption paperwork and welcome your new family member home!</li>
                    </ol>
                </div>
                
                <div class='contact-box'>
                    <h3 style='color: #856404; margin-top: 0;'>📞 Need Help or Have Questions?</h3>
                    <p style='margin: 5px 0;'><strong>24/7 Emergency Hotline:</strong> +254113841411</p>
                    <p style='margin: 5px 0;'><strong>Email:</strong> adoptions@cutepetskenya.com</p>
                    <p style='margin: 5px 0;'><strong>Office Hours:</strong> Mon-Fri: 8:00 AM - 6:00 PM</p>
                </div>
                
                <p>We appreciate your patience and look forward to helping you find your perfect companion!</p>
                
                <p>Warm regards,<br>
                <strong>The CutePets Kenya Team</strong></p>
            </div>
            
            <div class='footer'>
                <p><strong>CutePets Kenya</strong><br>
                Connecting hearts with paws across Kenya 🐾</p>
                <p style='margin-top: 10px; font-size: 12px;'>
                This is an automated message. Please do not reply to this email.<br>
                For inquiries, contact us at adoptions@cutepetskenya.com
                </p>
            </div>
        </div>
    </body>
    </html>
    ";
    
    // Plain text version for email clients that don't support HTML
    $plain_text = "Dear $applicant_name,\n\n";
    $plain_text .= "Thank you for your adoption application for $pet_name!\n\n";
    $plain_text .= "Application ID: #$application_id\n";
    $plain_text .= "Status: Pending Review\n";
    $plain_text .= "Submitted: " . date('F j, Y \a\t g:i A') . "\n\n";
    $plain_text .= "What's Next:\n";
    $plain_text .= "1. We'll review your application within 2-3 days\n";
    $plain_text .= "2. We'll contact you at $applicant_phone\n";
    $plain_text .= "3. Home visit (if approved)\n";
    $plain_text .= "4. Meet $pet_name in person\n\n";
    $plain_text .= "Contact us: +254113841411 or adoptions@cutepetskenya.com\n\n";
    $plain_text .= "Best regards,\nCutePets Kenya Team";
    
    // Email headers
    $headers = "MIME-Version: 1.0\r\n";
    $headers .= "Content-type: text/html; charset=UTF-8\r\n";
    $headers .= "From: CutePets Kenya <noreply@cutepetskenya.com>\r\n";
    $headers .= "Reply-To: adoptions@cutepetskenya.com\r\n";
    $headers .= "X-Mailer: PHP/" . phpversion();
    
    // Try to send email
    $email_sent = @mail($to, $subject, $message, $headers);
    
    // Store email status in session
    $_SESSION['email_sent'] = $email_sent;
    $_SESSION['success_message'] = "Your adoption application for $pet_name has been submitted successfully!";
    
    // Close connection
    $conn->close();
    
    // Redirect to success page
    header("Location: application_success_simple.php?pet=" . urlencode($pet_name) . "&id=" . $application_id);
    exit();
    
} else {
    $_SESSION['error_message'] = "Error submitting application: " . $conn->error;
    $conn->close();
    header('Location: adoption_form.php?pet_id=' . $pet_id);
    exit();
}
?>