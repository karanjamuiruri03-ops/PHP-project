<?php
/**
 * =====================================================
 * payment_success.php - Payment Success Page
 * =====================================================
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Successful - CutePets Kenya</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {margin:0;padding:0;box-sizing:border-box;font-family:'Segoe UI',Tahoma,Geneva,Verdana,sans-serif}
        body {background:#f5f7fa;padding:40px 20px}
        .success-container {max-width:600px;margin:0 auto;background:#fff;border-radius:10px;box-shadow:0 2px 20px rgba(0,0,0,.1);overflow:hidden;text-align:center}
        .success-icon {background:#d4edda;padding:40px}
        .success-icon i {font-size:80px;color:#28a745}
        .success-body {padding:40px}
        .success-body h2 {color:#28a745;margin-bottom:15px}
        .success-body p {color:#666;margin-bottom:20px;line-height:1.6}
        .transaction-details {background:#f9f9f9;padding:20px;border-radius:8px;margin:20px 0;text-align:left}
        .transaction-details .row {display:flex;justify-content:space-between;padding:10px 0;border-bottom:1px solid #eee}
        .transaction-details .row:last-child {border-bottom:none}
        .transaction-details .label {color:#666;font-weight:600}
        .transaction-details .value {color:#333}
        .btn {display:inline-block;padding:12px 30px;margin:10px;background:#17a2b8;color:#fff;text-decoration:none;border-radius:8px;font-weight:600;transition:.2s}
        .btn:hover {background:#138496;transform:translateY(-2px)}
        .btn-secondary {background:#6c757d}
        .btn-secondary:hover {background:#5a6268}
    </style>
</head>
<body>
    <div class="success-container">
        <div class="success-icon">
            <i class="fas fa-check-circle"></i>
        </div>
        <div class="success-body">
            <h2>Payment Successful!</h2>
            <p>Your payment has been processed successfully. You will receive an SMS confirmation from M-Pesa shortly.</p>
            
            <?php
            session_start();
            if (isset($_GET['transaction_id'])) {
                require_once(__DIR__ . '/../includes/mpesa/MpesaAPI.php');
                
                $mpesa = new MpesaAPI();
                $transaction = $mpesa->getTransactionById($_GET['transaction_id']);
                
                if ($transaction && $transaction['user_id'] == $_SESSION['user_id']):
            ?>
            
            <div class="transaction-details">
                <div class="row">
                    <span class="label">M-Pesa Receipt:</span>
                    <span class="value"><strong><?php echo htmlspecialchars($transaction['mpesa_receipt_number']); ?></strong></span>
                </div>
                <div class="row">
                    <span class="label">Amount Paid:</span>
                    <span class="value">KES <?php echo number_format($transaction['amount'], 2); ?></span>
                </div>
                <div class="row">
                    <span class="label">Phone Number:</span>
                    <span class="value"><?php echo htmlspecialchars($transaction['phone_number']); ?></span>
                </div>
                <div class="row">
                    <span class="label">Transaction Date:</span>
                    <span class="value"><?php echo date('F d, Y h:i A', strtotime($transaction['transaction_date'] ?? $transaction['created_at'])); ?></span>
                </div>
                <div class="row">
                    <span class="label">Transaction Type:</span>
                    <span class="value"><?php echo ucfirst(str_replace('_', ' ', $transaction['transaction_type'])); ?></span>
                </div>
            </div>
            
            <?php 
                endif;
            }
            ?>
            
            <div style="margin-top:30px">
                <a href="../dashboard/" class="btn"><i class="fas fa-home"></i> Go to Dashboard</a>
                <a href="transaction_history.php" class="btn btn-secondary"><i class="fas fa-receipt"></i> View Transactions</a>
            </div>
            
            <div style="margin-top:30px;padding-top:30px;border-top:1px solid #eee">
                <p style="color:#666;font-size:13px">
                    <i class="fas fa-envelope"></i> A confirmation email has been sent to your registered email address.
                </p>
            </div>
        </div>
    </div>
</body>
</html>