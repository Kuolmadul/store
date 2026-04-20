<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Wishlist - B2B Clothing Store</title>
    <link rel="stylesheet" href="assets/style.css">
    <style>
        body { padding-bottom: 80px; }
        .hero { 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); 
            color: white; text-align: center; padding: 80px 20px; 
        }
        .container { max-width: 1200px; margin: 0 auto; padding: 20px; }
        .empty-wishlist { text-align: center; padding: 60px 20px; color: #666; }
        .bottom-nav {
            position: fixed; bottom: 0; left: 0; right: 0;
            background: #1f2937; padding: 12px 0; z-index: 1000;
            display: flex; justify-content: space-around; align-items: center;
            box-shadow: 0 -4px 20px rgba(0,0,0,0.3);
        }
        .nav-btn {
            color: white; padding: 12px 16px; border-radius: 20px; 
            text-decoration: none; font-weight: 600; font-size: 13px; min-width: 70px;
            text-align: center; transition: all 0.3s ease; background: #3b82f6;
        }
        .nav-btn:hover { background: #2563eb; transform: scale(1.05); }
        .nav-btn.active { background: #1d4ed8; }
    </style>
</head>
<body>
    <div class="hero">
        <h1>🛍️ Wishlist</h1>
        <p>Your saved clothing items</p>
    </div>
    
    <div class="container">
        <div class="empty-wishlist">
            <div style="font-size: 4em; margin-bottom: 20px;">💝</div>
            <h2>Your wishlist is empty</h2>
            <p>Add items from Products page by clicking the heart icon (feature coming soon).</p>
            <a href="products.php" class="btn" style="background: #3b82f6; color: white; padding: 15px 30px; border-radius: 25px; font-size: 1.1em;">Browse Clothing</a>
        </div>
    </div>

    <nav class="bottom-nav">
        <a href="index.php" class="nav-btn">🏠 Home</a>
        <a href="products.php" class="nav-btn">👕 Products</a>
        <a href="cart/cart.php" class="nav-btn">🛒 Cart</a>
        <a href="wishlist.php" class="nav-btn active">❤️ Wishlist</a>
    </nav>
</body>
</html>
