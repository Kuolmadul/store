<?php
session_start();
require_once 'includes/db_connect.php';

$message = '';
$error = '';

$demo_user_id = 1;
$total_price = isset($_GET['total']) ? floatval($_GET['total']) : 0;

if ($total_price <= 0) {
    header('Location: cart/cart.php?error=no_items');
    exit;
}

$delivery_fee = 50; // KES
$grand_total = $total_price + $delivery_fee;

// Order creation moved to AJAX after payment
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Checkout - B2B Store</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <header>
        <h1>Checkout</h1>
        <nav>
            <a href="cart/cart.php">Cart</a>
            <a href="index.php">Home</a>
        </nav>
    </header>
    <div class="container">
        <?php if ($error): ?>
            <div style="color: red;"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        <?php if ($message): ?>
            <div style="color: green;"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>

        <div class="form-group">
            <label>Items Total: KES <?php echo number_format($total_price); ?></label>
        </div>
        <div class="form-group">
            <label>Delivery Fee: KES <?php echo number_format($delivery_fee); ?></label>
        </div>
        <div class="total">
            <strong>Grand Total: KES <?php echo number_format($grand_total); ?></strong>
        </div>

        <h3>Enter your M-Pesa phone number to complete payment</h3>
        <div class="form-group">
            <label for="phone">M-Pesa Phone Number</label>
            <input type="tel" id="phone" name="phone" placeholder="07XXXXXXXX or 2547XXXXXXXX" required>
        </div>

        <button id="mpesa-pay" class="btn btn-success" style="width: 100%; padding: 15px;">Pay with M-Pesa</button>

        <div id="payment-status"></div>

        <script>
        document.getElementById('mpesa-pay').addEventListener('click', async function() {
            const phone = document.getElementById('phone').value.trim();
            const statusDiv = document.getElementById('payment-status');
            const btn = this;

            if (!phone) {
                statusDiv.innerHTML = '<div style="color: orange;">Please enter phone number</div>';
                return;
            }

            btn.disabled = true;
            btn.textContent = 'Processing payment request...';

            try {
                const response = await fetch('mpesa/stkpush.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({
                        phone: phone,
                        amount: <?php echo $grand_total; ?>,
                        order_total: <?php echo $total_price; ?>,
                        delivery_fee: <?php echo $delivery_fee; ?>
                    })
                });

                const data = await response.json();

                if (data.success) {
                    statusDiv.innerHTML = '<div style="color: green;">STK Push sent! Check your phone and enter your M-Pesa PIN to complete payment.</div>';
                } else {
                    statusDiv.innerHTML = '<div style="color: red;">' + (data.error || 'Payment request failed') + '</div>';
                }
            } catch (err) {
                statusDiv.innerHTML = '<div style="color: red;">Network error. Please try again.</div>';
            }

            btn.disabled = false;
            btn.textContent = 'Pay with M-Pesa';
        });
        </script>

        <a href="cart/cart.php" class="btn">Back to Cart</a>
    </div>
</body>
</html>
