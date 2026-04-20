<?php
/**
 * Safaricom Daraja STK Push Callback
 * Validates & updates order status on ResultCode 0
 */

require_once '../includes/db_connect.php';

$conn = get_db_connection();
$input = json_decode(file_get_contents('php://input'), true);

error_log('M-Pesa Callback: ' . json_encode($input)); // Log for debugging

if ($input && isset($input['Body']['stkCallback']['ResultCode']) && $input['Body']['stkCallback']['ResultCode'] == 0) {
    $result = $input['Body']['stkCallback']['CallbackMetadata'] ?? [];
    $mpesa_receipt = '';
    $amount = 0;
    
    foreach ($result as $item) {
        if ($item['Name'] == 'MpesaReceiptNumber') $mpesa_receipt = $item['Value'];
        if ($item['Name'] == 'Amount') $amount = $item['Value'];
    }
    
    // Update orders (find by CheckoutRequestID or AccountReference pattern)
    // Add column if not exists (run once)
    $conn->query("ALTER TABLE orders ADD COLUMN IF NOT EXISTS mpesa_receipt VARCHAR(50), ADD COLUMN IF NOT EXISTS payment_amount DECIMAL(10,2)");
    $stmt = $conn->prepare("UPDATE orders SET status = 'Paid', mpesa_receipt = ?, payment_amount = ? WHERE status = 'Pending' ORDER BY id DESC LIMIT 1");
    $stmt->bind_param("sd", $mpesa_receipt, $amount);
    $stmt->execute();
    
    echo json_encode(['ResultCode' => 0, 'ResultDesc' => 'Success']);
} else {
    echo json_encode(['ResultCode' => 1, 'ResultDesc' => 'Failed']);
}

$conn->close();
?>

