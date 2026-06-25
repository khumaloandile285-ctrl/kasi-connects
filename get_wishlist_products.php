<?php
require_once 'includes/config.php';

header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);
$ids  = $data['ids'] ?? [];

if (empty($ids)) {
    echo json_encode([]);
    exit;
}

// Sanitize IDs (make sure they're all integers)
$safeIds = array_map('intval', $ids);
$idList  = implode(',', $safeIds);

$result = mysqli_query($conn, "
    SELECT p.productId AS id, p.title, p.price, p.images,
           c.categoryName AS category, u.name AS seller
    FROM products p
    JOIN categories c ON p.categoryId = c.categoryId
    JOIN users u ON p.userId = u.userId
    WHERE p.productId IN ($idList) AND p.status = 'active'
");

$products = [];
while ($row = mysqli_fetch_assoc($result)) {
    $images = json_decode($row['images'], true) ?? [];
    $row['image'] = !empty($images) ? $images[0] : 'assets/images/placeholder.jpg';
    unset($row['images']);
    $products[] = $row;
}

echo json_encode($products);
?>