<?php
/**
 * mpesa_callback.php - M-Pesa Payment Callback Handler
 * 
 * This file receives payment confirmations from Safaricom
 * Place this file where your callback_url points to
 * 
 * URL: https://yourdomain.com/includes/mpesa/mpesa_callback.php
 */

// Prevent direct access in browser
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    die(json_encode(['error' => 'Method not allowed']));
}

// Include the MpesaAPI class
require_once(__DIR__ . '/MpesaAPI.php');

// Get the raw POST data
$raw_data = file_get_contents('php://input');

// Log the callback for debugging
$log_file = __DIR__ . '/../../logs/mpesa_callbacks.log';
$log_dir = dirname($log_file);
if (!is_dir($log_dir)) {
    mkdir($log_dir, 0755, true);
}
file_put_contents($log_file, date('Y-m-d H:i:s') . " - " . $raw_data . "\n\n", FILE_APPEND);

// Parse the callback data
$callback_data = json_decode($raw_data, true);

if (!$callback_data) {
    http_response_code(400);
    die(json_encode(['error' => 'Invalid JSON']));
}

try {
    $mpesa = new MpesaAPI();
    
    // Extract callback information
    $result_code = $callback_data['Body']['stkCallback']['ResultCode'] ?? null;
    $result_desc = $callback_data['Body']['stkCallback']['ResultDesc'] ?? null;
    $merchant_request_id = $callback_data['Body']['stkCallback']['MerchantRequestID'] ?? null;
    $checkout_request_id = $callback_data['Body']['stkCallback']['CheckoutRequestID'] ?? null;
    
    // Log to database
    $pdo = new PDO(
        "mysql:host=localhost;dbname=cutepets_kenya;charset=utf8mb4",
        "root",
        "",
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    
    $stmt = $pdo->prepare("
        INSERT INTO mpesa_callbacks (checkout_request_id, result_code, result_desc, raw_callback)
        VALUES (?, ?, ?, ?)
    ");
    $stmt->execute([$checkout_request_id, $result_code, $result_desc, $raw_data]);
    
    // Process based on result code
    if ($result_code === 0) {
        // Payment successful
        $callback_metadata = $callback_data['Body']['stkCallback']['CallbackMetadata']['Item'] ?? [];
        
        $mpesa_receipt = null;
        $phone = null;
        $amount = null;
        
        // Extract metadata
        foreach ($callback_metadata as $item) {
            if ($item['Name'] === 'MpesaReceiptNumber') {
                $mpesa_receipt = $item['Value'];
            }
            if ($item['Name'] === 'PhoneNumber') {
                $phone = $item['Value'];
            }
            if ($item['Name'] === 'Amount') {
                $amount = $item['Value'];
            }
        }
        
        // Update transaction status
        $mpesa->updateTransactionStatus(
            $checkout_request_id,
            'completed',
            $mpesa_receipt,
            'Payment completed successfully'
        );
        
        // Get transaction details to perform post-payment actions
        $transaction = $mpesa->getTransaction($checkout_request_id);
        
        if ($transaction) {
            // Get user email
            $user_stmt = $pdo->prepare("SELECT email, full_name, phone FROM users WHERE id = ?");
            $user_stmt->execute([$transaction['user_id']]);
            $user = $user_stmt->fetch();
            
            // Perform actions based on transaction type
            switch ($transaction['transaction_type']) {
                case 'adoption_fee':
                    // Update adoption application status
                    $stmt = $pdo->prepare("
                        UPDATE adoption_applications 
                        SET payment_status = 'paid', application_status = 'approved'
                        WHERE id = ?
                    ");
                    $stmt->execute([$transaction['reference_id']]);
                    
                    // Get pet name
                    $pet_stmt = $pdo->prepare("SELECT name FROM pets WHERE id = (SELECT pet_id FROM adoption_applications WHERE id = ?)");
                    $pet_stmt->execute([$transaction['reference_id']]);
                    $pet = $pet_stmt->fetch();
                    
                    // Send confirmation
                    sendPaymentEmail(
                        $user['email'],
                        $user['full_name'],
                        "Adoption Fee Payment Confirmed",
                        "Your payment of KES " . number_format($amount, 2) . " for adopting " . ($pet['name'] ?? 'pet') . " has been received. M-Pesa Receipt: " . $mpesa_receipt
                    );
                    
                    sendSMS(
                        $phone,
                        "Payment confirmed! Your adoption application for " . ($pet['name'] ?? 'pet') . " has been approved. Receipt: " . $mpesa_receipt
                    );
                    break;
                    
                case 'vet_appointment':
                    // Update vet appointment payment status
                    $stmt = $pdo->prepare("
                        UPDATE vet_appointments 
                        SET payment_status = 'paid'
                        WHERE id = ?
                    ");
                    $stmt->execute([$transaction['reference_id']]);
                    
                    sendPaymentEmail(
                        $user['email'],
                        $user['full_name'],
                        "Vet Appointment Payment Confirmed",
                        "Your payment of KES " . number_format($amount, 2) . " for vet appointment has been received. M-Pesa Receipt: " . $mpesa_receipt
                    );
                    break;
                    
                case 'training_session':
                    // Update training enrollment payment status
                    $stmt = $pdo->prepare("
                        UPDATE training_enrollments 
                        SET payment_status = 'paid', status = 'confirmed'
                        WHERE id = ?
                    ");
                    $stmt->execute([$transaction['reference_id']]);
                    
                    sendPaymentEmail(
                        $user['email'],
                        $user['full_name'],
                        "Training Session Payment Confirmed",
                        "Your payment of KES " . number_format($amount, 2) . " for training session has been received. M-Pesa Receipt: " . $mpesa_receipt
                    );
                    break;
            }
        }
        
    } else {
        // Payment failed or cancelled
        $mpesa->updateTransactionStatus(
            $checkout_request_id,
            'failed',
            null,
            $result_desc ?? 'Payment failed'
        );
    }
    
    // Send success response to Safaricom
    http_response_code(200);
    echo json_encode([
        'ResultCode' => 0,
        'ResultDesc' => 'Callback processed successfully'
    ]);
    
} catch (Exception $e) {
    error_log("Callback processing error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'ResultCode' => 1,
        'ResultDesc' => 'Internal server error'
    ]);
}

/**
 * Send email notification using PHP's built-in mail() function
 */
function sendPaymentEmail($to, $name, $subject, $message) {
    $headers = "From: CutePets Kenya <noreply@cutepetskenya.com>\r\n";
    $headers .= "Reply-To: support@cutepetskenya.com\r\n";
    $headers .= "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    
    $html_message = "
    <!DOCTYPE html>
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: #17a2b8; color: white; padding: 20px; text-align: center; }
            .content { background: #f9f9f9; padding: 20px; margin-top: 20px; }
            .footer { text-align: center; padding: 20px; color: #666; font-size: 12px; }
            .button { display: inline-block; padding: 10px 20px; background: #17a2b8; color: white; text-decoration: none; border-radius: 5px; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h2>CutePets Kenya</h2>
            </div>
            <div class='content'>
                <h3>Hello " . htmlspecialchars($name) . ",</h3>
                <p>" . nl2br(htmlspecialchars($message)) . "</p>
                <p>Thank you for using CutePets Kenya!</p>
                <p><a href='https://cutepetskenya.com/dashboard' class='button'>View Dashboard</a></p>
            </div>
            <div class='footer'>
                <p>&copy; " . date('Y') . " CutePets Kenya. All rights reserved.</p>
                <p>If you have any questions, contact us at support@cutepetskenya.com</p>
            </div>
        </div>
    </body>
    </html>
    ";
    
    return mail($to, $subject, $html_message, $headers);
}

/**
 * Send SMS notification using Africa's Talking API
 * Sign up at: https://africastalking.com/
 */
function sendSMS($phone, $message) {
    // Option 1: Africa's Talking (Recommended for Kenya)
    // Sign up at https://africastalking.com/ and get API key
    
    $username = "sandbox"; // Use your username in production
    $apiKey = "your_api_key_here"; // Get from Africa's Talking dashboard
    
    // Format phone number
    if (substr($phone, 0, 1) === '+') {
        $phone = substr($phone, 1);
    }
    
    $url = "https://api.africastalking.com/version1/messaging";
    
    $data = [
        'username' => $username,
        'to' => '+' . $phone,
        'message' => $message,
        'from' => 'CutePets' // Your sender ID (requires approval)
    ];
    
    $headers = [
        'apiKey: ' . $apiKey,
        'Content-Type: application/x-www-form-urlencoded',
        'Accept: application/json'
    ];
    
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode === 201) {
        return true;
    } else {
        error_log("SMS sending failed: " . $response);
        return false;
    }
    
    // Option 2: Using Safaricom's own SMS API (if you have access)
    // Option 3: Use other SMS gateways like Twilio, Nexmo, etc.
}
?>

<?php
/**
 * =====================================================
 * PAYMENT FORM EXAMPLE
 * =====================================================
 * 
 * Save this as: payments/initiate_payment.php
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>M-Pesa Payment - CutePets Kenya</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {margin:0;padding:0;box-sizing:border-box;font-family:'Segoe UI',Tahoma,Geneva,Verdana,sans-serif}
        body {background:#f5f7fa;padding:40px 20px}
        .payment-container {max-width:500px;margin:0 auto;background:#fff;border-radius:10px;box-shadow:0 2px 20px rgba(0,0,0,.1);overflow:hidden}
        .payment-header {background:linear-gradient(135deg,#17a2b8 0%,#138496 100%);color:#fff;padding:30px;text-align:center}
        .payment-header h2 {margin-bottom:10px}
        .payment-body {padding:30px}
        .form-group {margin-bottom:20px}
        .form-group label {display:block;margin-bottom:8px;font-weight:600;color:#333}
        .form-group input, .form-group select, .form-group textarea {width:100%;padding:12px;border:1px solid #ddd;border-radius:8px;font-size:14px}
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus {outline:none;border-color:#17a2b8}
        .amount-display {background:#f9f9f9;padding:20px;border-radius:8px;text-align:center;margin-bottom:20px}
        .amount-display .label {color:#666;font-size:14px;margin-bottom:5px}
        .amount-display .amount {font-size:32px;font-weight:700;color:#17a2b8}
        .btn {width:100%;padding:15px;border:none;border-radius:8px;font-size:16px;font-weight:600;cursor:pointer;transition:.2s}
        .btn-primary {background:#17a2b8;color:#fff}
        .btn-primary:hover {background:#138496;transform:translateY(-2px);box-shadow:0 5px 15px rgba(23,162,184,.3)}
        .btn-primary:disabled {background:#ccc;cursor:not-allowed;transform:none}
        .alert {padding:15px;border-radius:8px;margin-bottom:20px}
        .alert-success {background:#d4edda;color:#155724;border:1px solid #c3e6cb}
        .alert-danger {background:#f8d7da;color:#721c24;border:1px solid #f5c6cb}
        .alert-info {background:#d1ecf1;color:#0c5460;border:1px solid #bee5eb}
        .payment-info {background:#fff3cd;padding:15px;border-radius:8px;margin-bottom:20px;font-size:13px}
        .payment-info i {color:#856404;margin-right:5px}
        .loader {border:4px solid #f3f3f3;border-top:4px solid #17a2b8;border-radius:50%;width:40px;height:40px;animation:spin 1s linear infinite;margin:20px auto}
        @keyframes spin {0%{transform:rotate(0deg)}100%{transform:rotate(360deg)}}
        .hidden {display:none}
    </style>
</head>
<body>
    <div class="payment-container">
        <div class="payment-header">
            <i class="fas fa-mobile-alt" style="font-size:48px;margin-bottom:10px"></i>
            <h2>M-Pesa Payment</h2>
            <p>Lipa Na M-Pesa</p>
        </div>
        
        <div class="payment-body">
            <div id="alertContainer"></div>
            
            <?php
            // Get payment details from URL or session
            session_start();
            $amount = $_GET['amount'] ?? $_SESSION['payment_amount'] ?? 0;
            $type = $_GET['type'] ?? $_SESSION['payment_type'] ?? 'other';
            $ref_id = $_GET['ref_id'] ?? $_SESSION['payment_ref_id'] ?? null;
            $description = $_GET['desc'] ?? $_SESSION['payment_description'] ?? 'Payment';
            
            if (!isset($_SESSION['user_id'])) {
                echo '<div class="alert alert-danger">Please log in to make a payment.</div>';
                exit;
            }
            ?>
            
            <div class="amount-display">
                <div class="label">Amount to Pay</div>
                <div class="amount">KES <?php echo number_format($amount, 2); ?></div>
                <div style="color:#666;font-size:14px;margin-top:5px"><?php echo htmlspecialchars($description); ?></div>
            </div>
            
            <div class="payment-info">
                <i class="fas fa-info-circle"></i>
                <strong>How it works:</strong><br>
                1. Enter your M-Pesa registered phone number<br>
                2. Click "Pay Now"<br>
                3. You'll receive an STK push prompt on your phone<br>
                4. Enter your M-Pesa PIN to complete payment
            </div>
            
            <form id="paymentForm">
                <div class="form-group">
                    <label><i class="fas fa-phone"></i> M-Pesa Phone Number</label>
                    <input type="tel" id="phoneNumber" name="phone" placeholder="0712345678 or 254712345678" required>
                    <small style="color:#666">Enter your M-Pesa registered number</small>
                </div>
                
                <input type="hidden" name="amount" value="<?php echo $amount; ?>">
                <input type="hidden" name="type" value="<?php echo $type; ?>">
                <input type="hidden" name="ref_id" value="<?php echo $ref_id; ?>">
                <input type="hidden" name="description" value="<?php echo htmlspecialchars($description); ?>">
                
                <button type="submit" class="btn btn-primary" id="payButton">
                    <i class="fas fa-lock"></i> Pay Now with M-Pesa
                </button>
            </form>
            
            <div id="loadingContainer" class="hidden" style="text-align:center;padding:20px">
                <div class="loader"></div>
                <p style="color:#666;margin-top:15px">Processing payment...</p>
                <p style="color:#999;font-size:13px">Please check your phone for M-Pesa prompt</p>
            </div>
            
            <div style="text-align:center;margin-top:20px;padding-top:20px;border-top:1px solid #eee">
                <p style="color:#666;font-size:13px">
                    <i class="fas fa-shield-alt"></i> Secure payment powered by M-Pesa
                </p>
            </div>
        </div>
    </div>

    <script>
        document.getElementById('paymentForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const payButton = document.getElementById('payButton');
            const loadingContainer = document.getElementById('loadingContainer');
            const formData = new FormData(this);
            
            // Validate phone number
            const phone = document.getElementById('phoneNumber').value.trim();
            if (!phone.match(/^(0|254|\+254)?[17]\d{8}$/)) {
                showAlert('Please enter a valid Safaricom phone number (07XX or 01XX)', 'danger');
                return;
            }
            
            // Disable form and show loading
            payButton.disabled = true;
            this.style.display = 'none';
            loadingContainer.classList.remove('hidden');
            
            try {
                const response = await fetch('process_payment.php', {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
                if (result.success) {
                    showAlert(result.message, 'success');
                    
                    // Poll for payment status
                    const transactionId = result.transaction_id;
                    pollPaymentStatus(transactionId);
                } else {
                    showAlert(result.message, 'danger');
                    resetForm();
                }
            } catch (error) {
                showAlert('An error occurred. Please try again.', 'danger');
                resetForm();
            }
        });
        
        function pollPaymentStatus(transactionId) {
            const maxAttempts = 60; // Poll for 60 seconds
            let attempts = 0;
            
            const interval = setInterval(async () => {
                attempts++;
                
                try {
                    const response = await fetch(`check_payment_status.php?transaction_id=${transactionId}`);
                    const result = await response.json();
                    
                    if (result.status === 'completed') {
                        clearInterval(interval);
                        showAlert('Payment successful! Redirecting...', 'success');
                        setTimeout(() => {
                            window.location.href = result.redirect_url || 'payment_success.php';
                        }, 2000);
                    } else if (result.status === 'failed') {
                        clearInterval(interval);
                        showAlert('Payment failed: ' + result.message, 'danger');
                        resetForm();
                    } else if (attempts >= maxAttempts) {
                        clearInterval(interval);
                        showAlert('Payment timeout. Please check your transaction history.', 'info');
                        resetForm();
                    }
                } catch (error) {
                    console.error('Status check error:', error);
                }
            }, 2000); // Check every 2 seconds
        }
        
        function showAlert(message, type) {
            const alertContainer = document.getElementById('alertContainer');
            alertContainer.innerHTML = `
                <div class="alert alert-${type}">
                    <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'danger' ? 'exclamation-circle' : 'info-circle'}"></i>
                    ${message}
                </div>
            `;
        }
        
        function resetForm() {
            document.getElementById('payButton').disabled = false;
            document.getElementById('paymentForm').style.display = 'block';
            document.getElementById('loadingContainer').classList.add('hidden');
        }
    </script>
</body>
</html>