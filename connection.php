<?php
$conn = new mysqli('localhost', 'root', '', 'fruitpiece');

if ($conn->connect_error) {
    die("Connection Error: " . $conn->connect_error);
}

function displayPrice($price, $plus)
{
    $price = $price ?? 0;
    $plus = $plus ?? 0;
    $formatted = number_format($price);
    if ($plus > 0) {
        $formatted .= ' ' . str_repeat('+', $plus);
    }
    return $formatted . ' Berries';
}

function tierBadge($tier)
{
    $colors = [
        'Common' => 'secondary',
        'Rare' => 'primary',
        'Very Rare' => 'warning',
        'Extremely Rare' => 'danger'
    ];
    $color = $colors[$tier] ?? 'secondary';
    return '<span class="badge bg-' . $color . '">' . $tier . '</span>';
}

function isProductSoldOut($conn, $product_id, $product_type)
{
    if ($product_type === 'Artificial') {
        return false; // Artificial fruits never sell out
    }
    $stmt = $conn->prepare("SELECT COUNT(*) AS ordered_count FROM order_items WHERE product_id = ?");
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    return $result['ordered_count'] > 0;
}
