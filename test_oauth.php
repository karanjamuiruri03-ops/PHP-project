<?php
// test_oauth.php - Test OAuth token generation

$config = include(__DIR__ . '/config/mpesa_credentials.php');

echo "<h2>Testing M-Pesa OAuth</h2>";
echo "<p><strong>Environment:</strong> " . $config['environment'] . "</p>";
echo "<p><strong>Consumer Key:</strong> " . substr($config['consumer_key'], 0, 10) . "...</p>";
echo "<p><strong>Consumer Secret:</strong> " . substr($config['consumer_secret'], 0, 10) . "...</p>";

$url = 'https://sandbox.safaricom.co.ke/oauth/v1/generate?grant_type=client_credentials';

$curl = curl_init($url);
curl_setopt($curl, CURLOPT_HTTPHEADER, ['Content-Type:application/json']);
curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
curl_setopt($curl, CURLOPT_HEADER, false);
curl_setopt($curl, CURLOPT_USERPWD, $config['consumer_key'] . ':' . $config['consumer_secret']);
curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);

$result = curl_exec($curl);
$status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
curl_close($curl);

echo "<h3>Response:</h3>";
echo "<p><strong>Status Code:</strong> " . $status . "</p>";
echo "<pre>" . htmlspecialchars($result) . "</pre>";

if ($status === 200) {
    echo "<p style='color:green'><strong>✅ SUCCESS! Your credentials are correct.</strong></p>";
} else {
    echo "<p style='color:red'><strong>❌ ERROR! Your credentials are incorrect.</strong></p>";
}
?>