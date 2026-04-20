<?php
session_start();
require_once '../includes/db_connect.php';

if (!isset($_GET['cart_id']) || !is_numeric($_GET['cart_id'])) {
    header('Location: cart.php?error=invalid');
    exit;
}

$cart_id = intval($_GET['cart_id']);
$demo_user_id = 1;
$conn = get_db_connection();

$stmt = $conn->prepare("DELETE FROM cart WHERE id = ? AND user_id = ?");
$stmt->bind_param("ii", $cart_id, $demo_user_id);

if ($stmt->execute()) {
    header('Location: cart.php?success=removed');
} else {
    header('Location: cart.php?error=notfound');
}
$stmt->close();
$conn->close();
exit;
?>
