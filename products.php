<?php
require_once 'includes/db_connect.php';

$conn = get_db_connection();

// Fetch all products with new category field
$stmt = $conn->prepare("SELECT id, name, price, image, description, category FROM products ORDER BY created_at DESC");
$stmt->execute();
$all_products = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
$conn->close();

// Define clothing categories
$clothing_categories = [
    'T-Shirts',
    'Shirts / Blouses', 
    'Jeans / Pants',
    'Shorts / Skirts',
    'Undergarments & Basics',
    'Outerwear',
    'Kids / Baby Clothing',
    'Accessories',
    'Seasonal / Special'
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Products - Clothing Store</title>
    <link rel="stylesheet" href="assets/style.css">
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <style>
        .search-area { margin-bottom: 20px; text-align: center; }
        #searchInput { width: 400px; max-width: 90vw; padding: 15px; font-size: 16px; border-radius: 25px; border: 2px solid #ddd; }
        .category-buttons { display: flex; flex-wrap: wrap; gap: 10px; justify-content: center; margin: 30px 0; }
        .cat-btn {
            padding: 12px 24px; 
            border-radius: 25px; 
            background: #6c757d; 
            color: white; 
            text-decoration: none;
            transition: all 0.3s ease;
            font-weight: 500;
            border: none;
            cursor: pointer;
            white-space: nowrap;
        }
        .cat-btn:hover { background: #5a6268; transform: translateY(-1px); }
        .cat-btn.active { background: #28a745; box-shadow: 0 4px 12px rgba(40,167,69,0.3); }
        .product-category { font-size: 0.85em; color: #666; margin-top: 4px; font-weight: 500; }
        #productHeading { text-align: center; margin: 20px 0; }
        #productCount { color: #28a745; }
        .no-results { text-align: center; padding: 60px 20px; color: #999; font-size: 1.2em; }
        @media (max-width: 768px) { .category-buttons { flex-direction: column; align-items: center; } }
    </style>
</head>
<body>
    <div class="container">
        <h1 style="text-align:center; margin-bottom:30px;">Clothing Collection</h1>
        
        <div class="search-area">
            <input type="text" id="searchInput" placeholder="🔍 Search clothing (t-shirt, jeans, hoodie...)">
        </div>

        <div class="category-buttons">
            <button class="cat-btn active" data-category="all">All Clothing</button>
            <?php foreach ($clothing_categories as $cat): ?>
                <button class="cat-btn" data-category="<?php echo htmlspecialchars($cat); ?>"><?php echo htmlspecialchars($cat); ?></button>
            <?php endforeach; ?>
        </div>

        <h2 id="productHeading">All Products <span id="productCount">(<?php echo count($all_products); ?> items)</span></h2>
        <div id="productsGrid" class="products-grid" data-products='<?php echo json_encode($all_products); ?>'>
            <!-- Dynamic products -->
        </div>
        <div id="noResults" class="no-results" style="display:none;">No clothing items found matching your search</div>
    </div>

    <script>
        $(document).ready(function() {
            const allProducts = $('#productsGrid').data('products');
            let currentCategory = 'all';
            let currentSearch = '';

            function fuzzyScore(name, query) {
                if (!query) return 1;
                let score = 0;
                const q = query.toLowerCase();
                const n = name.toLowerCase();
                for (let char of q) {
                    if (n.includes(char)) score += 0.4;
                }
                return n.includes(q) ? 1 : score / q.length;
            }

            function filterProducts() {
                let filtered = allProducts.filter(product => {
                    const categoryMatch = currentCategory === 'all' || product.category.toLowerCase().includes(currentCategory.toLowerCase());
                    const searchMatch = currentSearch === '' || fuzzyScore(product.name, currentSearch) > 0.35;
                    return categoryMatch && searchMatch;
                });

                // Sort by relevance
                filtered.sort((a,b) => fuzzyScore(b.name, currentSearch) - fuzzyScore(a.name, currentSearch));

                $('#productCount').text('(' + filtered.length + ' item' + (filtered.length !== 1 ? 's' : '') + ')');

                const count = filtered.length;
                if (count === 0) {
                    $('#productsGrid').hide();
                    $('#noResults').show();
                } else {
                    $('#productsGrid').show();
                    $('#noResults').hide();
                    renderProducts(filtered);
                }
            }

            function renderProducts(products) {
                let html = '';
                products.forEach(product => {
                    html += `
                        <div class="product-card">
                            <img src="${product.image || 'assets/images/products/placeholder.jpg'}" alt="${product.name}" class="product-image">
                            <div class="product-name">${product.name}</div>
                            <div class="product-price">KES ${Math.round(product.price)}</div>
                            <div class="product-category">${product.category}</div>
                            <div style="display:flex; gap:10px; justify-content:center;">
                                <a href="product_carousel.php?id=${product.id}" class="btn" style="background:#ffc107; color:#212529;">View Product</a>

                                <a href="cart/add_to_cart.php?product_id=${product.id}" class="btn" style="background:#28a745;">Add to Cart</a>
                            </div>
                        </div>
                    `;
                });
                $('#productsGrid').html(html);
            }

            // Category filter
            $('.cat-btn').click(function(e) {
                e.preventDefault();
                $('.cat-btn').removeClass('active');
                $(this).addClass('active');
                currentCategory = $(this).textContent.trim();
                filterProducts();
            });

            // Search
            $('#searchInput').on('input', function() {
                currentSearch = $(this).val();
                filterProducts();
            });

            // Modal (simple alert for demo)
            window.viewProduct = function(id) {
                const product = allProducts.find(p => p.id == id);
                if (product) {
                    alert(`Product Details:\n\nName: ${product.name}\nCategory: ${product.category}\nPrice: KES ${Math.round(product.price)}\n${product.description || 'No description available'}`);
                }
            };

            // Initial load
            renderProducts(allProducts);
        });
    </script>
    <!-- Sticky Bottom Navigation -->
    <nav class="bottom-nav">
        <a href="index.php" class="nav-btn">
            <span class="icon">🏠</span>
            <span>Home</span>
        </a>
        <a href="products.php" class="nav-btn active">
            <span class="icon">👕</span>
            <span>Products</span>
        </a>
        <a href="cart/cart.php" class="nav-btn">
            <span class="icon">🛒</span>
            <span>Cart</span>
        </a>
        <a href="wishlist.php" class="nav-btn">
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
