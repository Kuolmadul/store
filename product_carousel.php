<?php
require_once 'includes/db_connect.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: products.php');
    exit;
}

$product_id = intval($_GET['id']);
$conn = get_db_connection();

$stmt = $conn->prepare("SELECT id, name, price, image, description, category FROM products WHERE id = ?");
$stmt->bind_param("i", $product_id);
$stmt->execute();
$main_product = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Fetch related products
$similar_stmt = $conn->prepare("SELECT id, name, price, image, description, category FROM products WHERE name LIKE ? ORDER BY RAND() LIMIT 8");
$like_pattern = '%' . ($main_product['name'] ?? '') . '%';
$similar_stmt->bind_param("s", $like_pattern);
$similar_stmt->execute();
$related_images = $similar_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$conn->close();

if (!$main_product) {
    header('Location: products.php');
    exit;
}

// Preload images list
$preload_images = [$main_product['image']];
foreach (array_slice($related_images, 0, 6) as $img) {
    $preload_images[] = $img['image'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($main_product['name']); ?> - Clothing Store</title>
    <link rel="stylesheet" href="assets/style.css">
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    
    <!-- Preload critical images -->
    <?php foreach (array_slice($preload_images, 0, 4) as $img): ?>
        <link rel="preload" as="image" href="<?php echo htmlspecialchars($img ?: 'assets/images/products/placeholder.jpg'); ?>">
    <?php endforeach; ?>

    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { 
            font-family: system-ui, sans-serif; 
            background: linear-gradient(135deg, #f0f4f8 0%, #d9e2ec 100%);
            min-height: 100vh; padding-bottom: 100px;
        }
        .carousel-section { padding: 20px 0; max-width: 1200px; margin: 0 auto; }
        .carousel-container { 
            perspective: 1400px; 
            height: clamp(55vh, 65vh, 500px);
            position: relative; display: flex; justify-content: center; align-items: center; padding: 20px 0;
        }
        .carousel-loading { 
            position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%);
            font-size: 1.5em; color: #666; display: flex; align-items: center; gap: 15px;
        }
        .spinner { width: 40px; height: 40px; border: 4px solid #e3f2fd; border-top: 4px solid #1976d2; border-radius: 50%; animation: spin 1s linear infinite; }
        @keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
        .carousel {
            position: relative; width: 100%; height: 100%; 
            transition: transform 1s cubic-bezier(0.25, 0.46, 0.45, 0.94);
            transform-style: preserve-3d;
        }
        .carousel-item {
            position: absolute; top: 50%; left: 50%; cursor: pointer; border-radius: 24px;
            overflow: hidden; transition: all 0.8s cubic-bezier(0.25, 0.46, 0.45, 0.94);
            box-shadow: 0 15px 50px rgba(0,0,0,0.25); transform-origin: center center;
            opacity: 0; transform: scale(0.3); /* Hidden until loaded */
        }
        .carousel-item.loaded { opacity: 1; transform: scale(1); transition: all 0.3s ease; }
        .carousel-item img { width: 100%; height: 100%; object-fit: cover; }
        .carousel-item:hover { filter: brightness(1.08) !important; box-shadow: 0 25px 70px rgba(0,0,0,0.35) !important; }
        .carousel-item .name-overlay {
            position: absolute; bottom: 15px; left: 15px; right: 15px;
            background: rgba(0,0,0,0.85); color: white; padding: 10px; border-radius: 16px; 
            font-size: clamp(0.8em, 2.5vw, 0.95em); font-weight: 600; text-align: center;
        }
        /* Fixed product info */
        .product-info {
            position: relative;
            margin: 30px auto 0;
            width: clamp(90%, 800px, 95%); 
            background: rgba(255,255,255,0.98);
            backdrop-filter: blur(25px); 
            padding: 30px clamp(20px, 5vw, 40px);
            border-radius: 28px; 
            box-shadow: 0 25px 80px rgba(0,0,0,0.3); 
            z-index: 1;
            text-align: center; 
            border: 1px solid rgba(255,255,255,0.2);
        }
        .carousel-section { 
            z-index: 10; 
            position: relative;
        }
        .product-name { font-size: clamp(1.9em, 5vw, 2.8em); margin: 0 0 12px; color: #1f2937; font-weight: 700; }
        .product-price { font-size: clamp(1.9em, 6vw, 2.5em); color: #28a745; font-weight: 800; margin-bottom: 15px; }
        .product-category { display: inline-block; background: linear-gradient(135deg, #e8f5e8, #c8e6c9); color: #2e7d32; padding: 12px 24px; border-radius: 30px; font-weight: 600; font-size: clamp(1em, 3.5vw, 1.2em); margin-bottom: 20px; }
        .action-buttons { display: flex; gap: 20px; justify-content: center; flex-wrap: wrap; }
        .btn-action { flex: 1; min-width: 160px; padding: 18px 24px; font-size: clamp(1em, 3vw, 1.2em); border-radius: 25px; text-decoration: none; font-weight: 700; transition: all 0.4s ease; display: flex; align-items: center; justify-content: center; gap: 8px; }
        .btn-cart { background: linear-gradient(135deg, #28a745 0%, #20c997 100%); color: white; }
        .btn-cart:hover { transform: translateY(-5px) scale(1.05); box-shadow: 0 15px 40px rgba(40,167,69,0.5); }
        .btn-back { background: linear-gradient(135deg, #6c757d 0%, #495057 100%); color: white; }
        .btn-back:hover { transform: translateY(-5px) scale(1.05); box-shadow: 0 15px 40px rgba(108,117,125,0.4); }
        /* Responsive */
        @media (max-width: 768px) { .carousel-container { height: clamp(50vh, 58vh, 450px); } .product-info { bottom: 125px; width: 96%; padding: 25px 20px; } .action-buttons { flex-direction: column; } }
        @media (max-width: 480px) { .carousel-container { height: 52vh; } .product-info { bottom: 130px; padding: 20px 15px; } }
        /* Bottom nav */
        .bottom-nav { position: fixed; bottom: 0; left: 0; right: 0; z-index: 1000; background: linear-gradient(180deg, #1f2937 0%, #111827 100%); padding: 14px 8px; box-shadow: 0 -6px 25px rgba(0,0,0,0.5); display: flex; justify-content: space-around; align-items: center; }
        .nav-btn { display: flex; flex-direction: column; align-items: center; gap: 5px; color: white; padding: 10px 14px; border-radius: 20px; text-decoration: none; font-size: 12px; font-weight: 600; min-width: 70px; background: #3b82f6; transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1); }
        .nav-btn .icon { font-size: 22px; }
        .nav-btn:hover { background: #2563eb; transform: translateY(-3px) scale(1.08); box-shadow: 0 8px 25px rgba(59,130,246,0.4); }
        .nav-btn.active { background: linear-gradient(135deg, #1d4ed8, #1e40af); }
    </style>
</head>
<body>
    <div class="carousel-section">
        <div class="carousel-container">
            <div class="carousel-loading">
                <div class="spinner"></div>
                <span>Loading product images...</span>
            </div>
            <div class="carousel" id="productCarousel" style="opacity: 0;">
                <!-- Carousel loads after images ready -->
            </div>
        </div>
    </div>

    <div class="product-info">
        <h1 class="product-name"><?php echo htmlspecialchars($main_product['name']); ?></h1>
        <div class="product-price">KES <?php echo number_format($main_product['price']); ?></div>
        <div class="product-category"><?php echo htmlspecialchars($main_product['category']); ?></div>
        <div class="action-buttons">
            <a href="cart/add_to_cart.php?product_id=<?php echo $main_product['id']; ?>" class="btn-action btn-cart">🛒 Add to Cart</a>
            <a href="products.php" class="btn-action btn-back">← Back to Shop</a>
        </div>
    </div>

    <nav class="bottom-nav">
        <a href="index.php" class="nav-btn"><span class="icon">🏠</span><span>Home</span></a>
        <a href="products.php" class="nav-btn active"><span class="icon">👕</span><span>Products</span></a>
        <a href="cart/cart.php" class="nav-btn"><span class="icon">🛒</span><span>Cart</span></a>
        <a href="wishlist.php" class="nav-btn"><span class="icon">❤️</span><span>Wishlist</span></a>
    </nav>

    <script>
        $(document).ready(function() {
            const mainProduct = <?php echo json_encode($main_product); ?>;
            const relatedImages = <?php echo json_encode($related_images); ?>;
            
            const carouselItems = [mainProduct, ...relatedImages.slice(0, 7)].map(p => ({
                id: p.id,
                name: p.name.length > 22 ? p.name.substring(0, 22) + '...' : p.name,
                price: Math.round(p.price),
                image: p.image || 'assets/images/products/placeholder.jpg',
                category: p.category
            }));

            let currentIndex = 0;
            let rotationInterval;
            let isAnimating = false;

            // Preload ALL carousel images
            function preloadImages() {
                const loadPromises = carouselItems.map(item => {
                    return new Promise((resolve) => {
                        const img = new Image();
                        img.onload = resolve;
                        img.onerror = resolve; // Continue even if fails
                        img.src = item.image;
                    });
                });

                return Promise.all(loadPromises);
            }

            // Initialize after preloading
            preloadImages().then(() => {
                $('.carousel-loading').fadeOut(300);
                $('#productCarousel').css('opacity', '1');
                
                renderCarousel();
                startAutoRotation();
            });

            function renderCarousel() {
                isAnimating = true;
                let html = '';
                const leftIndex = (currentIndex - 1 + carouselItems.length) % carouselItems.length;
                const rightIndex = (currentIndex + 1) % carouselItems.length;
                
                const leftItem = carouselItems[leftIndex];
                html += `
                    <div class="carousel-item left loaded" data-index="${leftIndex}" onclick="jumpTo(${leftIndex})">
                        <img src="${leftItem.image}" alt="${leftItem.name}">
                        <div class="name-overlay">${leftItem.name}</div>
                    </div>
                `;
                
                const centerItem = carouselItems[currentIndex];
                html += `
                    <div class="carousel-item center loaded" data-index="${currentIndex}">
                        <img src="${centerItem.image}" alt="${centerItem.name}">
                        <div class="name-overlay">${centerItem.name}</div>
                    </div>
                `;
                
                const rightItem = carouselItems[rightIndex];
                html += `
                    <div class="carousel-item right loaded" data-index="${rightIndex}" onclick="jumpTo(${rightIndex})">
                        <img src="${rightItem.image}" alt="${rightItem.name}">
                        <div class="name-overlay">${rightItem.name}</div>
                    </div>
                `;

                $('#productCarousel').html(html).css('transition', 'none');
                setTimeout(() => {
                    $('#productCarousel').css('transition', 'all 0.8s cubic-bezier(0.25, 0.46, 0.45, 0.94)');
                    $('.carousel-item').addClass('loaded');
                    isAnimating = false;
                }, 150);
            }

            window.jumpTo = function(targetIndex) {
                if (isAnimating) return;
                clearInterval(rotationInterval);
                currentIndex = targetIndex;
                renderCarousel();
                setTimeout(startAutoRotation, 2200);
            };

            function startAutoRotation() {
                rotationInterval = setInterval(() => {
                    if (!isAnimating) {
                        currentIndex = (currentIndex + 1) % carouselItems.length;
                        renderCarousel();
                    }
                }, 3800);
            }

            $('.carousel-container').hover(
                () => clearInterval(rotationInterval),
                () => { if (!isAnimating) startAutoRotation(); }
            );
        });
    </script>
</body>
</html>
