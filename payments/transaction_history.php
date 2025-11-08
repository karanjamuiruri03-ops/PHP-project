<?php
/**
 * =====================================================
 * transaction_history.php - View Transaction History
 * =====================================================
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transaction History - CutePets Kenya</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {margin:0;padding:0;box-sizing:border-box;font-family:'Segoe UI',Tahoma,Geneva,Verdana,sans-serif}
        body {background:#f5f7fa;padding:40px 20px}
        .container {max-width:1000px;margin:0 auto}
        .header {background:#fff;padding:30px;border-radius:10px;box-shadow:0 2px 10px rgba(0,0,0,.05);margin-bottom:30px}
        .header h1 {color:#333;margin-bottom:10px}
        .header p {color:#666}
        .table-container {background:#fff;border-radius:10px;box-shadow:0 2px 10px rgba(0,0,0,.05);overflow:hidden}
        table {width:100%;border-collapse:collapse}
        thead {background:#f9f9f9;border-bottom:2px solid #e4edf5}
        th {padding:15px;text-align:left;font-weight:600;color:#666;font-size:14px}
        td {padding:15px;border-bottom:1px solid #f0f0f0;color:#333;font-size:14px}
        tbody tr:hover {background:#f9f9f9}
        .badge {display:inline-block;padding:5px 12px;border-radius:20px;font-size:12px;font-weight:600}
        .badge-completed {background:#d4edda;color:#155724}
        .badge-pending {background:#fff3cd;color:#856404}
        .badge-processing {background:#d1ecf1;color:#0c5460}
        .badge-failed {background:#f8d7da;color:#721c24}
        .empty-state {text-align:center;padding:60px 20px;color:#999}
        .empty-state i {font-size:64px;margin-bottom:20px;opacity:.5}
        .btn {display:inline-block;padding:10px 20px;background:#17a2b8;color:#fff;text-decoration:none;border-radius:8px;font-weight:600;transition:.2s}
        .btn:hover {background:#138496}
        @media (max-width:768px){
            table {font-size:12px}
            th,td {padding:10px}
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><i class="fas fa-receipt"></i> Transaction History</h1>
            <p>View all your payment transactions</p>
        </div>
        
        <div class="table-container">
            <?php
            session_start();
            
            if (!isset($_SESSION['user_id'])) {
                echo '<div class="empty-state"><p>Please log in to view transactions</p></div>';
                exit;
            }
            
            require_once(__DIR__ . '/../includes/mpesa/MpesaAPI.php');
            
            $mpesa = new MpesaAPI();
            $transactions = $mpesa->getUserTransactions($_SESSION['user_id'], 50);
            
            if (empty($transactions)):
            ?>
                <div class="empty-state">
                    <i class="fas fa-receipt"></i>
                    <p>No transactions found</p>
                    <a href="../index.php" class="btn" style="margin-top:20px">Start Shopping</a>
                </div>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Type</th>
                            <th>Amount</th>
                            <th>Phone</th>
                            <th>M-Pesa Receipt</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($transactions as $txn): ?>
                        <tr>
                            <td><?php echo date('M d, Y H:i', strtotime($txn['created_at'])); ?></td>
                            <td><?php echo ucfirst(str_replace('_', ' ', $txn['transaction_type'])); ?></td>
                            <td><strong>KES <?php echo number_format($txn['amount'], 2); ?></strong></td>
                            <td><?php echo htmlspecialchars($txn['phone_number']); ?></td>
                            <td><?php echo $txn['mpesa_receipt_number'] ? htmlspecialchars($txn['mpesa_receipt_number']) : '—'; ?></td>
                            <td><span class="badge badge-<?php echo strtolower($txn['status']); ?>"><?php echo ucfirst($txn['status']); ?></span></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
        
        <div style="text-align:center;margin-top:30px">
            <a href="../dashboard/" class="btn"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
        </div>
    </div>
</body>
</html>