<?php
/**
 * One-time seed: Assign hoodie images + set price KES 500 to first 8 products
 * Run: cd /Applications/MAMP/htdocs/Store && php seed_data.php
 */

require_once 'includes/db_connect.php';

$conn = get_db_connection();

$images = [
    'hoodei7.jpeg',
    'hoodei8.jpeg',
    'hoodie2.jpeg',
    'hoodie3.jpeg',
    'hoodie4.jpeg',
    'hoodie5.jpeg',
    'hoodie6.jpeg',
    'hoodie9.jpeg'
];

$i = 0;
foreach ($images as $img) {
    if ($i >= count($images)) break;
    $image_path = 'assets/images/products/' . $img;
    $offset_stmt = $conn->prepare("SELECT id FROM products ORDER BY id ASC LIMIT 1 OFFSET ?");
    $offset_stmt->bind_param("i", $i);
    $offset_stmt->execute();
    $result = $offset_stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $product_id = $row['id'];
        $update_stmt = $conn->prepare("UPDATE products SET image = ?, price = 500 WHERE id = ?");
        $update_stmt->bind_param("si", $image_path, $product_id);
        $update_stmt->execute();
        echo "Updated product ID $product_id with $image_path (KES 500)\n";
    } else {
        echo "No product for offset $i\n";
    }
    $i++;
}

$conn->close();
echo "\nSeeding complete. Refresh index.php to see hoodie images + KES 500 prices in cards.\n";
?>
