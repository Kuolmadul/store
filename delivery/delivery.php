<?php
require_once '../includes/db_connect.php';

$order_id = isset($_GET['order_id']) ? intval($_GET['order_id']) : 0;
$delivery_info = [];

if ($order_id > 0) {
    $conn = get_db_connection();
    $stmt = $conn->prepare("
        SELECT d.delivery_status, d.estimated_time, o.status as order_status 
        FROM delivery d 
        JOIN orders o ON d.order_id = o.id 
        WHERE d.order_id = ?
    ");
    $stmt->bind_param("i", $order_id);
    $stmt->execute();
    $delivery_info = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Delivery Tracking - B2B Store</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
    <header>
        <h1>Delivery Tracking</h1>
        <nav>
            <a href="../index.php">Home</a>
            <a href="../cart/cart.php">Cart</a>
        </nav>
    </header>
    <div class="container">
        <?php if (empty($delivery_info)): ?>
            <p>No delivery info. <a href="../index.php">Shop</a></p>
        <?php else: ?>
            <h2>Order #<?php echo $order_id; ?></h2>
            <div style="background: white; padding: 20px; border-radius: 8px;">
                <p><strong>Delivery Status:</strong> <?php echo htmlspecialchars($delivery_info['delivery_status']); ?></p>
                <p><strong>Estimated Time:</strong> <?php echo htmlspecialchars($delivery_info['estimated_time']); ?></p>
                <p><strong>Order Status:</strong> <?php echo htmlspecialchars($delivery_info['order_status']); ?></p>
                <p>Options: Standard (Free over $100), Express (+$10)</p>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>

