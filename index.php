<?php
require_once 'includes/db_connect.php';

$conn = get_db_connection();

// Fetch all products with new category field
$stmt = $conn->prepare("SELECT id, name, price, image, description, category FROM products ORDER BY created_at DESC");
$stmt->execute();
$all_products = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
$conn->close();

// Clothing categories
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
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>B2B Clothing Store</title>
    <link rel="stylesheet" href="assets/style.css">
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <style>
        body { padding-bottom: 90px; }
        .hero {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            text-align: center;
            padding: 80px 20px;
            margin-bottom: 40px;
        }
        .hero h1 { font-size: 2.8em; margin-bottom: 15px; }
        .hero p { font-size: 1.4em; opacity: 0.95; }
        .search-hero input { 
            width: 100%; max-width: 500px; padding: 18px 25px; font-size: 18px; 
            border: none; border-radius: 50px; box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }
        .category-filters { display: flex; flex-wrap: wrap; gap: 12px; justify-content: center; margin: 40px 0; }
        .cat-btn {
            padding: 14px 28px; 
            border-radius: 30px; 
            background: linear-gradient(135deg, #6c757d, #5a6268); 
            color: white; 
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            font-weight: 600; white-space: nowrap;
        }
        .cat-btn:hover { transform: translateY(-3px); box-shadow: 0 8px 25px rgba(0,0,0,0.2); }
        .cat-btn.active { background: linear-gradient(135deg, #28a745, #20c997); box-shadow: 0 6px 20px rgba(40,167,69,0.4); }
        .product-category { 
            font-size: 0.85em; color: #28a745; background: rgba(40,167,69,0.1); 
            padding: 4px 10px; border-radius: 12px; margin: 5px 0; font-weight: 500;
        }
        .product-modal { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); }
        .modal-content { background: white; margin: 5% auto; padding: 30px; width: 90%; max-width: 600px; border-radius: 12px; max-height: 80vh; overflow-y: auto; }
        .close { color: #aaa; float: right; font-size: 32px; font-weight: bold; cursor: pointer; }
        .close:hover { color: black; }
        /* NEW STICKY BOTTOM NAV */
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
        @media (max-width: 480px) {
            .nav-btn { font-size: 10px; min-width: 60px; padding: 6px 8px; }
            .nav-btn .icon { font-size: 18px; }
        }
        @media (max-width: 768px) {
            .category-filters { gap: 8px; }
            .cat-btn { padding: 12px 20px; font-size: 14px; }
        }
    </style>
</head>
<body>
    <div class="hero">
        <h1>Premium Clothing Collection</h1>
        <p>Bulk restocking for small-scale clothing retailers</p>
        <div class="search-hero">
            <input type="text" id="heroSearch" placeholder="🔍 Search by name or category (jeans, t-shirt, outerwear...)">
        </div>
    </div>

    <div class="container">
        <div class="category-filters">
            <button class="cat-btn active" data-category="all">All Clothing</button>
            <?php foreach ($clothing_categories as $cat): ?>
                <button class="cat-btn" data-category="<?php echo strtolower(str_replace([' / ', ' & '], ' ', $cat)); ?>"><?php echo htmlspecialchars($cat); ?></button>
            <?php endforeach; ?>
        </div>

        <h2 id="featuredHeading" style="text-align:center; margin:30px 0;">Featured Items <span id="productCount">(<?php echo count($all_products); ?> items)</span></h2>
        <div id="featuredGrid" class="products-grid" data-products='<?php echo json_encode($all_products); ?>'></div>
        <div id="noResults" style="display:none; text-align:center; padding:60px 20px; color:#999; font-size:1.2em;">No matching clothing found</div>
    </div>

    <!-- NEW STICKY BOTTOM NAVIGATION -->
    <nav class="bottom-nav">
        <a href="index.php" class="nav-btn active">
            <span class="icon">🏠</span>
            <span>Home</span>
        </a>
        <a href="products.php" class="nav-btn">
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

    <script>
        $(document).ready(function() {
            const allProducts = $('#featuredGrid').data('products');
            let currentCategory = 'all';
            let currentSearch = '';

            function fuzzyScore(name, query) {
                if (!query) return 1;
                let score = 0;
                const q = query.toLowerCase();
                const n = name.toLowerCase();
                for (let char of q) if (n.includes(char)) score += 0.5;
                return n.includes(q) ? 1 : score / q.length;
            }

            function filterProducts() {
                let filtered = allProducts.filter(p => {
                    const catMatch = currentCategory === 'all' || 
                        p.category.toLowerCase().includes(currentCategory.toLowerCase().replace(/ /g, '')) ||
                        currentCategory.toLowerCase().includes(p.category.toLowerCase().replace(/ /g, ''));
                    const searchMatch = currentSearch === '' || fuzzyScore(p.name, currentSearch) > 0.4;
                    return catMatch && searchMatch;
                });

                filtered.sort((a,b) => fuzzyScore(b.name, currentSearch) - fuzzyScore(a.name, currentSearch));

                $('#productCount').text('(' + filtered.length + (filtered.length === 1 ? ' item' : ' items') + ')');

                if (filtered.length === 0) {
                    $('#featuredGrid').hide();
                    $('#noResults').show();
                } else {
                    $('#featuredGrid').show();
                    $('#noResults').hide();
                    renderProducts(filtered.slice(0, 12));
                }
            }

            function renderProducts(products) {
                let html = '';
                products.forEach(p => {
                    html += `
                        <div class="product-card">
                            <img src="${p.image || 'assets/images/products/placeholder.jpg'}" alt="${p.name}" class="product-image">
                            <div class="product-name">${p.name}</div>
                            <div class="product-price">KES ${Math.round(p.price)}</div>
                            <div class="product-category">${p.category}</div>
                            <div style="display:flex; gap:12px; justify-content:center;">
                                <button onclick="viewProduct(${p.id})" class="btn" style="background:#17a2b8; padding:10px 16px;">👁️ View</button>
                                <a href="cart/add_to_cart.php?product_id=${p.id}" class="btn" style="background:#28a745; padding:10px 16px;">🛒 Add</a>
                            </div>
                        </div>
                    `;
                });
                $('#featuredGrid').html(html);
            }

            $('.cat-btn').click(function(e) {
                e.preventDefault();
                $('.cat-btn').removeClass('active');
                $(this).addClass('active');
                currentCategory = $(this).textContent.trim();
                filterProducts();
            });

            $('#heroSearch').on('input', function() {
                currentSearch = $(this).val();
                filterProducts();
            });

            window.viewProduct = function(id) {
                const p = allProducts.find(prod => prod.id == id);
                if (p) {
                    alert(`Clothing Details:\n\n👕 ${p.name}\n${p.category}\n💰 KES ${Math.round(p.price)}\n\n${p.description || 'High quality clothing for bulk retail.'}`);
                }
            };

            renderProducts(allProducts.slice(0, 12));
        });
    </script>
</body>
</html>
