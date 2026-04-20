<?php
header('Content-Type: application/json');

// DB not needed for STK push
if (!isset($_SERVER['REQUEST_METHOD']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['error' => 'POST required']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$phone = $input['phone'] ?? '';
$amount = floatval($input['amount'] ?? 0);
    $amount = floatval($input['amount'] ?? 0);

if (!$phone || $amount <= 0) {
    echo json_encode(['error' => 'Missing phone/amount']);
    exit;
}

// Format phone: 07xxxxxxxx → 2547xxxxxxxx
if (strlen($phone) == 10 && substr($phone, 0, 2) == '07') {
    $phone = '254' . substr($phone, 1);
} elseif (strlen($phone) == 12 && substr($phone, 0, 3) == '254') {
    $phone = $phone;
} else {
    echo json_encode(['error' => 'Invalid phone format. Use 07XXXXXXXX or 2547XXXXXXXX']);
    exit;
}

$shortcode = 174379; // Sandbox
$passkey = 'bfb279f9aa9bdbcf158e97dd71a467cd2e0c893059b10f78e6b72ada1ed2c919';
$timestamp = date('YmdHis');
$password = base64_encode($shortcode . $passkey . $timestamp);

$data = [
    'BusinessShortCode' => $shortcode,
    'Password' => $password,
    'Timestamp' => $timestamp,
    'TransactionType' => 'CustomerPayBillOnline',
    'Amount' => $amount,
    'PartyA' => $phone,
    'PartyB' => $shortcode,
    'PhoneNumber' => $phone,
    'CallBackURL' => 'http://localhost:8888/Store/mpesa/callback.php', // Use ngrok for live
    'AccountReference' => 'Glumourstore',
    'TransactionDesc' => 'Pay Glumourstore KES' . $amount
];

require_once '../mpesa/access_token.php';
$token = generateAccessToken();
if (!$token) {
    echo json_encode(['error' => 'Token generation failed']);
    exit;
}
$ch = curl_init('https://sandbox.safaricom.co.ke/mpesa/stkpush/v1/processrequest');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => json_encode($data),
    CURLOPT_HTTPHEADER => [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $token
    ]
]);
$response = curl_exec($ch);
curl_close($ch);

$log_data = date('Y-m-d H:i:s') . ' - Request: ' . json_encode($data) . "\nResponse: " . $response . "\n\n";
file_put_contents('../../mpesa_log.txt', $log_data, FILE_APPEND);
$response_data = json_decode($response, true);
$message = isset($response_data['ResponseDescription']) ? $response_data['ResponseDescription'] : 'STK Push sent! Check phone for PIN prompt.';
if (isset($response_data['ResponseCode']) && $response_data['ResponseCode'] == 0) {
    $message = 'STK Push sent! Check your phone and enter your M-Pesa PIN to complete payment.';
}
echo json_encode(['success' => true, 'message' => $message, 'data' => $response_data]);
?>

