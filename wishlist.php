<?php

session_start();
include('connection.php');
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

// set rules
if (!defined('PRICE_DANGER_LIMIT')) define('PRICE_DANGER_LIMIT', 5000000000);
if (!defined('ARTIFICIAL_QTY_LIMIT')) define('ARTIFICIAL_QTY_LIMIT', 10);

$username = $_SESSION['user'];

// add to database
if (isset($_POST['add_to_wishlist'])) {
    $product_id = $_POST['product_id'];

    $stmt = $conn->prepare("INSERT IGNORE INTO wishlist (username, product_id) VALUES (?, ?)");
    $stmt->bind_param("si", $username, $product_id);
    $stmt->execute();

    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest' || isset($_POST['add_to_wishlist'])) {
        echo "Success"; 
        exit();
    }

    header("Location: " . ($_SERVER['HTTP_REFERER'] ?? 'wishlist.php'));
    exit();
}

// remove from database
if (isset($_POST['remove_from_wishlist'])) {
    $product_id = $_POST['product_id'];

    $stmt = $conn->prepare("DELETE FROM wishlist WHERE username = ? AND product_id = ?");
    $stmt->bind_param("si", $username, $product_id);
    $stmt->execute();

    header("Location: " . ($_SERVER['HTTP_REFERER'] ?? 'wishlist.php'));
    exit();
}

// remove from wishlist 
if (isset($_GET['remove'])) {
    $product_id = $_GET['remove'];

    $stmt = $conn->prepare("DELETE FROM wishlist WHERE username = ? AND product_id = ?");
    $stmt->bind_param("si", $username, $product_id);
    $stmt->execute();

    header("Location: wishlist.php");
    exit();
}

// add to cart process
if (isset($_POST['add_to_cart'])) {
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }

    $product_id = $_POST['product_id'];

    $stmt = $conn->prepare("SELECT price, type FROM products WHERE id = ?");
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $product = $stmt->get_result()->fetch_assoc();

    if ($product) {
        // over price warning
        if ($product['price'] >= PRICE_DANGER_LIMIT) {
            $_SESSION['cart_warning'] = true;
            header("Location: wishlist.php");
            exit();
        }

        if ($product['type'] === 'Artificial') {
            // artificial fruit quantity
            $current_qty = $_SESSION['cart'][$product_id] ?? 0;

            if ($current_qty >= ARTIFICIAL_QTY_LIMIT) {
                $_SESSION['qty_limit_warning'] = true;
                header("Location: wishlist.php");
                exit();
            }

            $_SESSION['cart'][$product_id] = $current_qty + 1;
        } else {
            $_SESSION['cart'][$product_id] = 1;
        }

        header("Location: order.php");
        exit();
    }
}

$stmt = $conn->prepare("
    SELECT p.*, w.created_at AS wishlisted_at
    FROM wishlist w
    JOIN products p ON w.product_id = p.id
    WHERE w.username = ?
    ORDER BY w.created_at DESC
");
$stmt->bind_param("s", $username);
$stmt->execute();
$wishlist_items = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <title>WISHLIST</title>
    <?php include('head.php') ?>

</head>

<body class="bg-black text-white">
    <!-- nav bar -->
    <?php include('navbar.php') ?>

    <div class="container py-5 mt-5">

        <div class="d-flex align-items-center justify-content-between border-bottom border-secondary border-opacity-25 pb-3 mb-5">
            <div>
                <h2 class="fw-bold text-danger mb-1"><i class="fa-solid fa-book-skull"></i>WISHLIST</h2>
                <p class="text-secondary small mb-0 text-uppercase">Items in this won't stay anchored forever. Secure them before stock runs dry</p>
            </div>
            <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 px-3 py-2 font-monospace">
                Total : <?php echo $wishlist_items->num_rows; ?>
            </span>
        </div>

        <!-- empty wishlish -->
        <?php if ($wishlist_items->num_rows === 0): ?>
            <div class="text-center py-5 border border-dashed border-secondary border-opacity-25 rounded-4 bg-dark bg-opacity-25 my-5">
                <i class="bi bi-heartbreak text-secondary fs-1 mb-3 d-block opacity-50"></i>
                <h5 class="fw-bold text-light">No wishlist currently monitored</h5>
                <p class="text-secondary small mb-4">Your wishlist is empty at this current tide.</p>
                <a href="shop.php" class="btn btn-outline-danger btn-sm px-4 font-monospace text-uppercase fw-bold">Browse the docks →</a>
            </div>
        <?php else: ?>
            <!-- wishlist -->
            <div class="d-flex flex-column gap-3 mb-5">
                <?php while ($item = $wishlist_items->fetch_assoc()): ?>
                    <div class="wishlist-item d-flex align-items-center justify-content-between p-3 bg-dark bg-opacity-50 border border-secondary border-opacity-25 rounded-4 shadow-sm">

                        <div class="d-flex align-items-center gap-4 flex-grow-1">
                            <div class="img-wrapper position-relative bg-black rounded-3 overflow-hidden p-1 border border-secondary border-opacity-25">
                                <span class="badge position-absolute top-0 start-0 m-1" style="font-size: 0.6rem; z-index: 2;">
                                    <?php echo tierBadge($item['tier']); ?>
                                </span>
                                
                                <img src="uploads/<?php echo $item['image']; ?>" class="w-100 h-100 rounded-2" style="object-fit: cover;" alt="<?php echo htmlspecialchars($item['title']); ?>">
                            </div>

                            <div>
                                <h4 class="fw-bold text-danger mb-1"><?php echo htmlspecialchars($item['title']); ?></h4>
                                <div class="d-flex flex-wrap align-items-center gap-2 gap-sm-3 text-secondary" style="font-size: 0.85rem;">
                                    <span>Type: <strong class="text-light-50"><?php echo htmlspecialchars($item['type']); ?></strong></span>
                                    <span class="d-none d-sm-inline opacity-25">|</span>
                                    <span>Status:
                                        <span class="badge bg-opacity-10 <?php echo $item['status'] === 'Unclaimed' ? 'bg-success text-success border border-success border-opacity-25' : 'bg-warning text-warning border border-warning border-opacity-25'; ?> font-monospace" style="font-size: 0.7rem; padding: 0.2rem 0.5rem;">
                                            <?php echo htmlspecialchars($item['status']); ?>
                                        </span>
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="action-block d-flex align-items-center gap-4 justify-content-between justify-content-sm-end flex-shrink-0">
                            <div class="text-sm-end">
                                <small class="text-secondary d-block font-monospace uppercase" style="font-size: 0.65rem;">Current Value</small>
                                <span class="h5 mb-0 text-danger font-monospace fw-bold"><?php echo displayPrice($item['price'], $item['price_plus']); ?></span>
                            </div>

                            <div class="d-flex align-items-center gap-2">
                                <form method="POST" action="">
                                    <input type="hidden" name="product_id" value="<?php echo $item['id']; ?>">
                                    <button type="submit" name="add_to_cart" class="btn btn-danger text-uppercase fw-bold btn-sm px-3" style="font-size: 0.8rem; letter-spacing: 0.5px;">
                                        <i class="bi bi-cart-plus-fill"></i> Claim
                                    </button>
                                </form>
                                <a href="wishlist.php?remove=<?php echo $item['id']; ?>" class="btn btn-outline-secondary border-0 p-2 text-secondary hover-text-danger" title="Purge from Monitor Log">
                                    <i class="bi bi-trash3 fs-5"></i>
                                </a>
                            </div>
                        </div>

                    </div>
                <?php endwhile; ?>
            </div>
        <?php endif; ?>

        <!-- danger warning modal -->
        <?php if (isset($_SESSION['cart_warning'])): ?>
            <div class="modal fade" id="dangerWarningModal" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content bg-black border border-danger rounded-4">
                        <div class="modal-header border-0">
                            <h5 class="modal-title text-danger fw-bold">
                                <i class="bi bi-exclamation-triangle-fill"></i> Too Dangerous to Ship
                            </h5>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <p class="text-light mb-0">
                                This devil fruit's power equals or exceeds 5,000,000,000 Berries and cannot be securely routed through commercial lanes. The Marines would seize it before it ever cleared the port reef.
                            </p>
                        </div>
                        <div class="modal-footer border-0">
                            <button type="button" class="btn btn-outline-light" data-bs-dismiss="modal">Understood</button>
                        </div>
                    </div>
                </div>
            </div>
            <?php unset($_SESSION['cart_warning']); ?>
        <?php endif; ?>

    </div>



    <div class="my-5 pt-4">
        <div class="text-center mb-4">
            <h3 class="fw-bold text-danger text-uppercase tracking-wider mb-1">
                ⚡ Aspirations of Greatness
            </h3>
            <p class="text-secondary small text-uppercase">
                Forge a legacy like the legends before you...
            </p>
        </div>

        <div class="loop-slider-container">
            <div class="loop-track">

                <div class="loop-group">
                    <div class="loop-card bg-black border border-secondary border-opacity-25 rounded-3 p-2 text-center">
                        <img src="images/w2.jpg" class="w-100 object-fit-cover rounded-2 mb-2" alt="Legend 1">
                    </div>
                    <div class="loop-card bg-black border border-secondary border-opacity-25 rounded-3 p-2 text-center">
                        <img src="images/w1.jpg" class="w-100 object-fit-cover rounded-2 mb-2" alt="Legend 1">
                    </div>
                    <div class="loop-card bg-black border border-secondary border-opacity-25 rounded-3 p-2 text-center">
                        <img src="images/w3.jpg" class="w-100 object-fit-cover rounded-2 mb-2" alt="Legend 1">
                    </div>
                    <div class="loop-card bg-black border border-secondary border-opacity-25 rounded-3 p-2 text-center">
                        <img src="images/w4.jpg" class="w-100 object-fit-cover rounded-2 mb-2" alt="Legend 1">
                    </div>
                    <div class="loop-card bg-black border border-secondary border-opacity-25 rounded-3 p-2 text-center">
                        <img src="images/w5.jpg" class="w-100 object-fit-cover rounded-2 mb-2" alt="Legend 1">
                    </div>
                    <div class="loop-card bg-black border border-secondary border-opacity-25 rounded-3 p-2 text-center">
                        <img src="images/w6.jpg" class="w-100 object-fit-cover rounded-2 mb-2" alt="Legend 1">
                    </div>
                </div>

                <div class="loop-group">
                    <div class="loop-card bg-black border border-secondary border-opacity-25 rounded-3 p-2 text-center">
                        <img src="images/w2.jpg" class="w-100 object-fit-cover rounded-2 mb-2" alt="Legend 1">
                    </div>
                    <div class="loop-card bg-black border border-secondary border-opacity-25 rounded-3 p-2 text-center">
                        <img src="images/w1.jpg" class="w-100 object-fit-cover rounded-2 mb-2" alt="Legend 1">
                    </div>
                    <div class="loop-card bg-black border border-secondary border-opacity-25 rounded-3 p-2 text-center">
                        <img src="images/w3.jpg" class="w-100 object-fit-cover rounded-2 mb-2" alt="Legend 1">
                    </div>
                    <div class="loop-card bg-black border border-secondary border-opacity-25 rounded-3 p-2 text-center">
                        <img src="images/w4.jpg" class="w-100 object-fit-cover rounded-2 mb-2" alt="Legend 1">
                    </div>
                    <div class="loop-card bg-black border border-secondary border-opacity-25 rounded-3 p-2 text-center">
                        <img src="images/w5.jpg" class="w-100 object-fit-cover rounded-2 mb-2" alt="Legend 1">
                    </div>
                    <div class="loop-card bg-black border border-secondary border-opacity-25 rounded-3 p-2 text-center">
                        <img src="images/w6.jpg" class="w-100 object-fit-cover rounded-2 mb-2" alt="Legend 1">
                    </div>
                </div>

            </div>
        </div>
    </div>

    <?php include('footer.php') ?>
    <script src="js/bootstrap.bundle.min.js"></script>

    <!-- for danger warning modal -->
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            new bootstrap.Modal(document.getElementById('dangerWarningModal')).show();
        });
    </script>
</body>

</html>