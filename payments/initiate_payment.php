<?php
/**
 * initiate_payment.php - M-Pesa Payment Form
 */
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

// Get payment details from session or URL
$amount = $_GET['amount'] ?? $_SESSION['payment_amount'] ?? 10;
$type = $_GET['type'] ?? $_SESSION['payment_type'] ?? 'other';
$ref_id = $_GET['ref_id'] ?? $_SESSION['payment_ref_id'] ?? null;
$description = $_GET['desc'] ?? $_SESSION['payment_description'] ?? 'Payment';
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
        .form-group input {width:100%;padding:12px;border:1px solid #ddd;border-radius:8px;font-size:14px}
        .form-group input:focus {outline:none;border-color:#17a2b8}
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
            const maxAttempts = 60;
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
                            window.location.href = 'payment_success.php?transaction_id=' + transactionId;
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
            }, 2000);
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