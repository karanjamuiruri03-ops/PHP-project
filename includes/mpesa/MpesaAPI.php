<?php
/**
 * MpesaAPI.php - M-Pesa Daraja API Integration
 */

class MpesaAPI {
    private $environment;
    private $consumer_key;
    private $consumer_secret;
    private $business_shortcode;
    private $passkey;
    private $callback_url;
    private $pdo;
    
    public function __construct() {
        $config = include(__DIR__ . '/../../config/mpesa_credentials.php');
        
        $this->environment = $config['environment'] ?? 'sandbox';
        $this->consumer_key = $config['consumer_key'];
        $this->consumer_secret = $config['consumer_secret'];
        $this->business_shortcode = $config['business_shortcode'];
        $this->passkey = $config['passkey'];
        $this->callback_url = $config['callback_url'];
        
        $this->pdo = $this->getDB();
    }
    
    private function getDB() {
        try {
            return new PDO(
                "mysql:host=localhost;dbname=cutepets_kenya;charset=utf8mb4",
                "root",
                "",
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ]
            );
        } catch (PDOException $e) {
            throw new Exception("Database connection failed: " . $e->getMessage());
        }
    }
    
    private function generateAccessToken() {
        $url = $this->environment === 'production' 
            ? 'https://api.safaricom.co.ke/oauth/v1/generate?grant_type=client_credentials'
            : 'https://sandbox.safaricom.co.ke/oauth/v1/generate?grant_type=client_credentials';
        
        $curl = curl_init($url);
        curl_setopt($curl, CURLOPT_HTTPHEADER, ['Content-Type:application/json; charset=utf8']);
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_HEADER, false);
        curl_setopt($curl, CURLOPT_USERPWD, $this->consumer_key . ':' . $this->consumer_secret);
        curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);
        
        $result = curl_exec($curl);
        $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);
        
        if ($status !== 200) {
            throw new Exception("Failed to generate access token. Status: $status");
        }
        
        $response = json_decode($result, true);
        return $response['access_token'];
    }
    
    private function generatePassword($timestamp) {
        return base64_encode($this->business_shortcode . $this->passkey . $timestamp);
    }
    
    private function formatPhoneNumber($phone) {
        $phone = preg_replace('/[\s\-\+]/', '', $phone);
        
        if (substr($phone, 0, 1) === '0') {
            $phone = '254' . substr($phone, 1);
        }
        
        if (substr($phone, 0, 1) === '7' || substr($phone, 0, 1) === '1') {
            $phone = '254' . $phone;
        }
        
        if (!preg_match('/^254[17]\d{8}$/', $phone)) {
            throw new Exception("Invalid phone number format");
        }
        
        return $phone;
    }
    
    public function stkPush($phone, $amount, $description, $transaction_type = 'other', $reference_id = null, $user_id = null) {
        try {
            if (empty($phone)) throw new Exception("Phone number is required");
            if ($amount <= 0) throw new Exception("Amount must be greater than 0");
            
            $phone = $this->formatPhoneNumber($phone);
            $access_token = $this->generateAccessToken();
            $timestamp = date('YmdHis');
            $password = $this->generatePassword($timestamp);
            
            $url = $this->environment === 'production'
                ? 'https://api.safaricom.co.ke/mpesa/stkpush/v1/processrequest'
                : 'https://sandbox.safaricom.co.ke/mpesa/stkpush/v1/processrequest';
            
            $data = [
                'BusinessShortCode' => $this->business_shortcode,
                'Password' => $password,
                'Timestamp' => $timestamp,
                'TransactionType' => 'CustomerPayBillOnline',
                'Amount' => round($amount),
                'PartyA' => $phone,
                'PartyB' => $this->business_shortcode,
                'PhoneNumber' => $phone,
                'CallBackURL' => $this->callback_url,
                'AccountReference' => 'CutePets-' . time(),
                'TransactionDesc' => $description
            ];
            
            $curl = curl_init($url);
            curl_setopt($curl, CURLOPT_HTTPHEADER, [
                'Content-Type:application/json',
                'Authorization:Bearer ' . $access_token
            ]);
            curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($curl, CURLOPT_POST, true);
            curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($data));
            curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);
            
            $response = curl_exec($curl);
            $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
            curl_close($curl);
            
            $result = json_decode($response, true);
            
            // Log transaction using your table structure
            $transaction_id = $this->logTransaction(
                $user_id,
                $transaction_type,
                $reference_id,
                $amount,
                $phone,
                $result['MerchantRequestID'] ?? null,
                $result['CheckoutRequestID'] ?? null,
                $status === 200 ? 'processing' : 'failed',
                $result['ResponseDescription'] ?? $result['errorMessage'] ?? 'Unknown error'
            );
            
            if ($status !== 200 || !isset($result['ResponseCode']) || $result['ResponseCode'] !== '0') {
                return [
                    'success' => false,
                    'message' => $result['ResponseDescription'] ?? $result['errorMessage'] ?? 'Payment initiation failed',
                    'transaction_id' => $transaction_id
                ];
            }
            
            return [
                'success' => true,
                'message' => 'Payment prompt sent to your phone. Please enter your M-Pesa PIN.',
                'transaction_id' => $transaction_id,
                'checkout_request_id' => $result['CheckoutRequestID'],
                'merchant_request_id' => $result['MerchantRequestID']
            ];
            
        } catch (Exception $e) {
            error_log("M-Pesa STK Push Error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => $e->getMessage(),
                'transaction_id' => null
            ];
        }
    }
    
private function logTransaction($user_id, $type, $ref_id, $amount, $phone, $merchant_req_id, $checkout_req_id, $status, $desc) {
    try {
        $stmt = $this->pdo->prepare("
            INSERT INTO transactions (
                user_id, transaction_type, recipient_id, amount, currency,
                payment_method, payment_reference, transaction_status, description,
                merchant_request_id, checkout_request_id
            ) VALUES (?, ?, ?, ?, 'KES', 'mpesa', ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $user_id,
            $type,
            $ref_id,
            $amount,
            $phone,  // Store phone in payment_reference
            $status,
            $desc,
            $merchant_req_id,
            $checkout_req_id
        ]);
        
        return $this->pdo->lastInsertId();
    } catch (PDOException $e) {
        error_log("Failed to log transaction: " . $e->getMessage());
        return null;
    }
}
    
    public function updateTransactionStatus($checkout_request_id, $status, $mpesa_receipt = null, $description = null) {
        try {
            $stmt = $this->pdo->prepare("
                UPDATE transactions 
                SET transaction_status = ?, 
                    mpesa_receipt_number = ?, 
                    description = ?,
                    transaction_date = NOW(),
                    updated_at = NOW()
                WHERE checkout_request_id = ?
            ");
            
            $stmt->execute([
                $status,
                $mpesa_receipt,
                $description,
                $checkout_request_id
            ]);
            
            return true;
        } catch (PDOException $e) {
            error_log("Failed to update transaction: " . $e->getMessage());
            return false;
        }
    }
    
    public function getTransaction($checkout_request_id) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT * FROM transactions 
                WHERE checkout_request_id = ?
                LIMIT 1
            ");
            
            $stmt->execute([$checkout_request_id]);
            return $stmt->fetch();
        } catch (PDOException $e) {
            error_log("Failed to get transaction: " . $e->getMessage());
            return null;
        }
    }
    
    public function getTransactionById($transaction_id) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT * FROM transactions 
                WHERE transaction_id = ?
                LIMIT 1
            ");
            
            $stmt->execute([$transaction_id]);
            return $stmt->fetch();
        } catch (PDOException $e) {
            error_log("Failed to get transaction: " . $e->getMessage());
            return null;
        }
    }
    
    public function getUserTransactions($user_id, $limit = 10) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT * FROM transactions 
                WHERE user_id = ?
                ORDER BY created_at DESC
                LIMIT ?
            ");
            
            $stmt->execute([$user_id, $limit]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Failed to get user transactions: " . $e->getMessage());
            return [];
        }
    }
}