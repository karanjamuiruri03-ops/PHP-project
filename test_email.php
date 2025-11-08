<?php
/**
 * Test Email Sending
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once(__DIR__ . '/includes/EmailHelper.php');

echo "<h2>Testing Email System</h2>";

try {
    $email = new EmailHelper();
    
    echo "<p>Email helper initialized successfully!</p>";
    
    // Test 1: Send simple test email
    echo "<h3>Test 1: Sending test email...</h3>";
    
    $result = $email->sendEmail(
        'petsscute09@gmail.com',  // Send to yourself for testing
        'Test User',
        'Test Email from CutePets Kenya 🐾',
        '<h2>Hello!</h2><p>This is a test email from CutePets Kenya.</p><p>If you receive this, <strong>email is working perfectly!</strong> ✅</p>'
    );
    
    if ($result) {
        echo "<p style='color: green; font-size: 20px;'>✅ Test email sent successfully!</p>";
        echo "<p>Check your inbox: petsscute09@gmail.com</p>";
    } else {
        echo "<p style='color: red; font-size: 20px;'>❌ Email failed to send.</p>";
        echo "<p>Check the error logs above.</p>";
    }
    
    // Test 2: Send welcome email
    echo "<hr>";
    echo "<h3>Test 2: Sending welcome email template...</h3>";
    
    $result2 = $email->sendWelcomeEmail(
        'petsscute09@gmail.com',
        'Rita Situma'
    );
    
    if ($result2) {
        echo "<p style='color: green; font-size: 20px;'>✅ Welcome email sent successfully!</p>";
    } else {
        echo "<p style='color: red; font-size: 20px;'>❌ Welcome email failed.</p>";
    }
    
    // Test 3: Send adoption approval email
    echo "<hr>";
    echo "<h3>Test 3: Sending adoption approval email...</h3>";
    
    $result3 = $email->sendAdoptionApproval(
        'petsscute09@gmail.com',
        'Rita Situma',
        'Max the Golden Retriever'
    );
    
    if ($result3) {
        echo "<p style='color: green; font-size: 20px;'>✅ Adoption email sent successfully!</p>";
    } else {
        echo "<p style='color: red; font-size: 20px;'>❌ Adoption email failed.</p>";
    }
    
    echo "<hr>";
    echo "<h2>✅ All Tests Complete!</h2>";
    echo "<p>Check your email inbox at: <strong>petsscute09@gmail.com</strong></p>";
    echo "<p><em>Note: Emails might take 1-2 minutes to arrive. Check spam folder if not in inbox.</em></p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'><strong>Error:</strong> " . $e->getMessage() . "</p>";
}
?>