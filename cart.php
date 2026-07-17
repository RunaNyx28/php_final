<?php
session_start();
include('connection.php');
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// set rules
define('PRICE_DANGER_LIMIT', 5000000000); 
define('ARTIFICIAL_QTY_LIMIT', 10);   

// add to cart process
if (isset($_POST['add_to_cart'])) {
    $product_id = $_POST['product_id'];

    $stmt = $conn->prepare("SELECT price, type FROM products WHERE id = ?");
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $product = $stmt->get_result()->fetch_assoc();

    // over price warning
    if ($product && $product['price'] >= PRICE_DANGER_LIMIT) {
        $_SESSION['cart_warning'] = true;
        header("Location: " . ($_SERVER['HTTP_REFERER'] ?? 'shop.php'));
        exit();
    }

    // artificial fruit quantity
    if ($product['type'] === 'Artificial') {
        $current_qty = $_SESSION['cart'][$product_id] ?? 0;

        if ($current_qty >= ARTIFICIAL_QTY_LIMIT) {
            $_SESSION['qty_limit_warning'] = true;
            header("Location: " . ($_SERVER['HTTP_REFERER'] ?? 'shop.php'));
            exit();
        }

        $_SESSION['cart'][$product_id] = $current_qty + 1;
    } else {
        $_SESSION['cart'][$product_id] = 1;
    }

    header("Location: order.php");
    exit();
}
// remove from cart
if (isset($_GET['remove'])) {
    $product_id = $_GET['remove'];
    unset($_SESSION['cart'][$product_id]);
    header("Location: order.php");
    exit();
}

// fruit quantity
if (isset($_POST['update_qty'])) {
    $hit_limit = false;

    foreach ($_POST['qty'] as $product_id => $qty) {
        $qty = (int) $qty;

        $stmt = $conn->prepare("SELECT type FROM products WHERE id = ?");
        $stmt->bind_param("i", $product_id);
        $stmt->execute();
        $product = $stmt->get_result()->fetch_assoc();

        if ($product && $product['type'] !== 'Artificial') {
            $qty = 1;
        } elseif ($qty > ARTIFICIAL_QTY_LIMIT) {
            $qty = ARTIFICIAL_QTY_LIMIT;
            $hit_limit = true;
        }

        if ($qty <= 0) {
            unset($_SESSION['cart'][$product_id]);
        } else {
            $_SESSION['cart'][$product_id] = $qty;
        }
    }

    if ($hit_limit) {
        $_SESSION['qty_limit_warning'] = true;
    }

    header("Location: order.php");
    exit();
}