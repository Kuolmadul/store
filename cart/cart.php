<?php
session_start();
require_once '../includes/db_connect.php';

$demo_user_id = 1;
$conn = get_db_connection();

$total_price = 0;
$stmt = $conn->prepare("
    SELECT c.id, c.quantity, p.id as product_id, p.name, p.price, p.image, cat.name as category 
    FROM cart c 
    JOIN products p ON c.product_id = p.id 
    JOIN categories cat ON p.category_id = cat.id
    WHERE c.user_id = ? 
    ORDER BY c.created_at DESC
");
$stmt->bind_param("i", $demo_user_id);
$stmt->execute();
$cart_items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

foreach ($cart_items as $item) {
    $total_price += $item['quantity'] * $item['price'];
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Cart - B2B Store</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
    <header>
        <h1>Your Cart</h1>
        <nav>
            <a href="../index.php">Home</a>
            <a href="../products.php">Products</a>
            <a href="../admin/add_product.php">Admin</a>
        </nav>
    </header>
    <div class="container">
        <?php if (isset($_GET['success'])): ?>
            <div class="alert-success">Item added to cart!</div>
        <?php endif; ?>
        <?php if (empty($cart_items)): ?>
            <p>Your cart is empty. <a href="../index.php">Shop now</a></p>
        <?php else: ?>
            <?php foreach ($cart_items as $item): ?>
                <div class="cart-item">
                    <img src="../<?php echo htmlspecialchars($item['image'] ?: 'assets/images/products/placeholder.jpg'); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>" style="width:60px; height:60px; object-fit:cover;">
                    <span><?php echo htmlspecialchars($item['name']); ?> (<?php echo htmlspecialchars($item['category'] ?: 'N/A'); ?>) x <?php echo $item['quantity']; ?></span>
                    <span>KES <?php echo number_format($item['quantity'] * $item['price']); ?></span>
                    <a href="remove_from_cart.php?cart_id=<?php echo $item['id']; ?>" class="btn" style="background: #dc3545;">Remove</a>
                </div>
            <?php endforeach; ?>
            <div class="total">Total: KES <?php echo number_format($total_price); ?></div>
            <a href="../checkout.php?total=<?php echo $total_price; ?>" class="btn btn-success">Proceed to Checkout (Pay with M-Pesa)</a>

        <?php endif; ?>
    </div>
    <!-- Sticky Bottom Navigation -->
    <nav class="bottom-nav">
        <a href="../index.php" class="nav-btn">
            <span class="icon">🏠</span>
            <span>Home</span>
        </a>
        <a href="../products.php" class="nav-btn">
            <span class="icon">👕</span>
            <span>Products</span>
        </a>
        <a href="cart.php" class="nav-btn active">
            <span class="icon">🛒</span>
            <span>Cart</span>
        </a>
        <a href="../wishlist.php" class="nav-btn">
            <span class="icon">❤️</span>
            <span>Wishlist</span>
        </a>
    </nav>

    <style>
        body { padding-bottom: 90px; }
        .bottom-nav {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            background: #1f2937;
            padding: 12px 8px;
            z-index: 1001;
            display: flex;
            justify-content: space-around;
            align-items: center;
            box-shadow: 0 -4px 20px rgba(0,0,0,0.4);
        }
        .nav-btn {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 4px;
            color: white;
            padding: 8px 12px;
            border-radius: 16px;
            text-decoration: none;
            font-size: 11px;
            font-weight: 600;
            min-width: 65px;
            transition: all 0.3s ease;
            background: #3b82f6;
        }
        .nav-btn .icon { font-size: 20px; }
        .nav-btn:hover {
            background: #2563eb;
            transform: scale(1.08) translateY(-2px);
            box-shadow: 0 6px 20px rgba(59,130,246,0.4);
        }
        .nav-btn:active { transform: scale(0.98); }
        .nav-btn.active { background: #1d4ed8; }
        @media (max-width: 480px) {
            .nav-btn { font-size: 10px; min-width: 60px; padding: 6px 8px; }
            .nav-btn .icon { font-size: 18px; }
        }
    </style>
</body>
</html>
