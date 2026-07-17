<?php
session_start();
include('connection.php');
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$order_success = false;


// place order process
if (isset($_POST['place_order'])) {
    $shipping_address = $_POST['shipping_address'];
    $frequency = $_POST['frequency'];
    $username = $_SESSION['user'];

    //to check frequency numbers
    if (!preg_match('/^[0-9]{10}$/', $frequency)) {
        die("Invalid Transponder Snail Frequency — must be exactly 10 digits.");
    }

    if (!empty($_SESSION['cart'])) {
        $total_price = 0;
        $items_to_insert = [];

        // to check data from database
        foreach ($_SESSION['cart'] as $product_id => $qty) {
            $stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
            $stmt->bind_param("i", $product_id);
            $stmt->execute();
            $product = $stmt->get_result()->fetch_assoc();

            if ($product) {
                if (isProductSoldOut($conn, $product_id, $product['type'])) {
                    die("One of the rare treasures in your hold has already been plundered by another crew! Order aborted.");
                }

                $line_total = $product['price'] * $qty;
                $total_price += $line_total;
                $items_to_insert[] = [
                    'product_id' => $product_id,
                    'title'      => $product['title'],
                    'price'      => $product['price'],
                    'quantity'   => $qty,
                ];

                if ($product['type'] !== 'Artificial') {
                    $claim_stmt = $conn->prepare("UPDATE products SET status = 'Claimed' WHERE id = ?");
                    $claim_stmt->bind_param("i", $product_id);
                    $claim_stmt->execute();
                }
            }
        }

        // insert into orders(main)
        $order_stmt = $conn->prepare("INSERT INTO orders (username, total_price, shipping_address, frequency) VALUES (?, ?, ?, ?)");
        $order_stmt->bind_param("siss", $username, $total_price, $shipping_address, $frequency);
        $order_stmt->execute();
        $order_id = $conn->insert_id;

        // insert into order_items(sub)
        foreach ($items_to_insert as $item) {
            $item_stmt = $conn->prepare("INSERT INTO order_items (order_id, product_id, title, price, quantity) VALUES (?, ?, ?, ?, ?)");
            $item_stmt->bind_param("iisii", $order_id, $item['product_id'], $item['title'], $item['price'], $item['quantity']);
            $item_stmt->execute();
        }

        $_SESSION['cart'] = [];
        $order_success = true;
    }
}

// cart item display
$cart_items = [];
$cart_total = 0;

if (!empty($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $product_id => $qty) {
        $stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
        $stmt->bind_param("i", $product_id);
        $stmt->execute();
        $product = $stmt->get_result()->fetch_assoc();

        if ($product) {
            $line_total = $product['price'] * $qty;
            $cart_total += $line_total;
            $cart_items[] = array_merge($product, ['qty' => $qty, 'line_total' => $line_total]);
        }
    }
}

// order history
$history_stmt = $conn->prepare("SELECT * FROM orders WHERE username = ? ORDER BY created_at DESC");
$history_stmt->bind_param("s", $_SESSION['user']);
$history_stmt->execute();
$order_history = $history_stmt->get_result();

// cancel order process
if (isset($_POST['cancel_order'])) {
    $order_id_to_cancel = $_POST['order_id'];
    $username = $_SESSION['user'];

    // check order in database
    $cancel_stmt = $conn->prepare("SELECT * FROM orders WHERE id = ? AND username = ? AND status = 'Pending'");
    $cancel_stmt->bind_param("is", $order_id_to_cancel, $username);
    $cancel_stmt->execute();
    $order_to_cancel = $cancel_stmt->get_result()->fetch_assoc();

    if ($order_to_cancel) {
        // select from database
        $items_stmt = $conn->prepare("SELECT product_id FROM order_items WHERE order_id = ?");
        $items_stmt->bind_param("i", $order_id_to_cancel);
        $items_stmt->execute();
        $items_to_release = $items_stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        // reset product status
        foreach ($items_to_release as $item) {
            $revert_stmt = $conn->prepare("UPDATE products SET status = 'Unclaimed' WHERE id = ?");
            $revert_stmt->bind_param("i", $item['product_id']);
            $revert_stmt->execute();
        }

        // delete from order_items(sub)
        $del_items = $conn->prepare("DELETE FROM order_items WHERE order_id = ?");
        $del_items->bind_param("i", $order_id_to_cancel);
        $del_items->execute();

        // delete from orders(main)
        $del_order = $conn->prepare("DELETE FROM orders WHERE id = ?");
        $del_order->bind_param("i", $order_id_to_cancel);
        $del_order->execute();

        $_SESSION['cancel_success'] = true;
    }

    header("Location: order.php");
    exit();
}

?>


<!DOCTYPE html>
<html lang="en">

<head>
    <title>CART</title>
    <?php include('head.php') ?>
</head>

<body class="bg-light">
    <?php include('navbar.php') ?>

    <div class="container py-5 mt-5">

        <?php if ($order_success): ?>
            <div class="alert alert-success">
                <i class="bi bi-check-circle-fill"></i> Your order has been placed! Track it below.
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['cancel_success'])): ?>
            <div class="alert alert-warning">
                <i class="bi bi-x-circle-fill"></i> Your order has been cancelled.
            </div>
            <?php unset($_SESSION['cancel_success']); ?>
        <?php endif; ?>
        
        <!-- cart -->
        <div class="card border border-secondary-subtle shadow-sm bg-black text-white rounded-4 mb-5">
            <div class="card-body p-4">
                <h4 class="fw-bold mb-4 text-danger"><i class="bi bi-cart4"></i> Your Hold (Cart)</h4>

                <?php if (empty($cart_items)): ?>
                    <p class="text-secondary">Your cart is empty. <a href="shop.php" class="text-danger text-decoration-none fw-bold">Browse the docks →</a></p>
                <?php else: ?>

                    <?php
                    $instock_items  = [];
                    $preorder_items = [];

                    foreach ($cart_items as $item) {
                        if ($item['status'] === 'Claimed') {
                            $preorder_items[] = $item;
                        } else {
                            $instock_items[] = $item;
                        }
                    }
                    ?>

                    <!-- instock -->
                    <?php if (!empty($instock_items)): ?>
                        <h6 class="text-success fw-bold mb-2"><i class="bi bi-box-seam"></i> In Stock — Ships Immediately</h6>
                        <div class="cart-items-list mb-4">
                            <?php foreach ($instock_items as $item): ?>
                                <div class="d-flex align-items-center justify-content-between p-3 mb-2 rounded-3 bg-dark border border-secondary border-opacity-25">
                                    <div class="d-flex align-items-center gap-3">
                                        <img src="uploads/<?php echo $item['image']; ?>" width="55" height="55" style="object-fit:cover;" class="rounded-3 border border-secondary border-opacity-50">
                                        <div>
                                            <h6 class="mb-0 fw-bold text-light"><?php echo htmlspecialchars($item['title']); ?></h6>
                                            <small class="text-success font-monospace" style="font-size: 0.75rem;">in stock</small>
                                        </div>
                                    </div>

                                    <div class="d-flex align-items-center gap-3">
                                        <span class="fw-bold text-danger font-monospace"><?php echo displayPrice($item['price'], $item['price_plus']); ?></span>

                                        <?php if ($item['type'] === 'Artificial'): ?>
                                            <form method="POST" action="cart.php" class="d-flex align-items-center gap-2">
                                                <input type="number" name="qty[<?php echo $item['id']; ?>]" value="<?php echo $item['qty']; ?>" min="1" class="form-control form-control-sm" style="width: 70px;">
                                                <button type="submit" name="update_qty" class="btn btn-sm btn-outline-light">Update</button>
                                            </form>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Qty: 1</span>
                                        <?php endif; ?>

                                        <a href="cart.php?remove=<?php echo $item['id']; ?>" class="btn btn-sm btn-outline-danger border-0 p-2" title="Jettison Item">
                                            <i class="bi bi-trash3 fs-5"></i>
                                        </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <!-- preorder -->
                    <?php if (!empty($preorder_items)): ?>
                        <h6 class="text-warning fw-bold mb-2"><i class="bi bi-hourglass-split"></i> Preorder — Currently Claimed</h6>
                        <div class="cart-items-list mb-4">
                            <?php foreach ($preorder_items as $item): ?>
                                <div class="d-flex align-items-center justify-content-between p-3 mb-2 rounded-3 bg-dark border border-warning border-opacity-25">
                                    <div class="d-flex align-items-center gap-3">
                                        <img src="uploads/<?php echo $item['image']; ?>" width="55" height="55" style="object-fit:cover;" class="rounded-3 border border-warning border-opacity-50">
                                        <div>
                                            <h6 class="mb-0 fw-bold text-light"><?php echo htmlspecialchars($item['title']); ?></h6>
                                            <small class="text-warning font-monospace" style="font-size: 0.75rem;">preorder</small>
                                        </div>
                                    </div>
                                    <div class="d-flex align-items-center">
                                        <span class="fw-bold text-danger font-monospace"><?php echo displayPrice($item['price'], $item['price_plus']); ?></span>
                                        <span class="badge bg-secondary">Qty: 1</span>
                                        <a href="cart.php?remove=<?php echo $item['id']; ?>" class="btn btn-sm btn-outline-danger border-0 p-2" title="Jettison Item">
                                            <i class="bi bi-trash3"></i>
                                        </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <!-- total amount -->
                    <div class="d-flex justify-content-between align-items-center p-3 mb-4 rounded-3 bg-danger bg-opacity-10 border border-danger border-opacity-25">
                        <span class="text-secondary small text-uppercase tracking-wider font-monospace">Total Amount</span>
                        <span class="text-danger fs-5 fw-bold font-monospace"><?php echo number_format($cart_total); ?> Berries</span>
                    </div>

                    <div class="p-3 mb-4 rounded-3 bg-warning bg-opacity-10 border border-warning border-opacity-25 d-flex gap-3">
                        <small class="text-light-50" style="font-size: 0.85rem;">
                            <i class="bi bi-exclamation-octagon text-warning"></i>
                            <strong class="text-warning">Caution:</strong> Devil Fruits are unique treasures manifested across the sea. Your cargo hold is strictly restricted to a single claim per item.
                        </small>
                    </div>
                    
                    <!-- customer information -->
                    <form method="POST" class="cart">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label small text-secondary">Transponder Snail Frequency</label>
                                <input type="text" class="form-control bg-dark text-white border-secondary border-opacity-50 rounded-3 p-2-5"
                                    placeholder="0000000000" name="frequency" required pattern="[0-9]{10}" maxlength="10"
                                    title="Enter exactly 10 digits">
                            </div>

                            <div class="col-12">
                                <label class="form-label small text-secondary">Island Delivery Coordinates (Shipping Address)</label>
                                <textarea class="form-control bg-dark text-white border-secondary border-opacity-50 rounded-3" name="shipping_address" rows="3" required placeholder="GL-NW-8921 (Grand Line, Northwest, 8921)"></textarea>
                            </div>

                            <div class="col-12 mt-4">
                                <button type="submit" name="place_order" class="btn btn-danger w-100 py-3 fw-bold text-uppercase tracking-wider">
                                    🏴‍☠️ Place Order
                                </button>
                            </div>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>
        <!-- cart end -->

        <!-- order history -->
        <h4 class="fw-bold mb-3 text-danger">Order History</h4>
        <?php if ($order_history->num_rows === 0): ?>
            <p class="text-secondary">No orders yet.</p>
        <?php else: ?>
            <?php while ($order = $order_history->fetch_assoc()): ?>
                <?php
                $items_stmt = $conn->prepare("
                    SELECT oi.*, p.status AS current_status, p.type AS product_type, p.id AS original_product_id
                    FROM order_items oi
                    LEFT JOIN products p ON oi.product_id = p.id
                    WHERE oi.order_id = ?
                ");
                $items_stmt->bind_param("i", $order['id']);
                $items_stmt->execute();
                $order_line_items = $items_stmt->get_result()->fetch_all(MYSQLI_ASSOC);

                $has_preorder = false;
                foreach ($order_line_items as $line) {
                    if ($line['current_status'] === 'Claimed') {
                        $has_preorder = true;
                        break;
                    }
                }
                ?>
                <div class="card border border-secondary-subtle shadow-sm rounded-4 mb-3 bg-dark">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <strong class="text-danger">Order #<?php echo $order['id']; ?></strong>
                            <span class="badge bg-<?php echo $order['status'] == 'Pending' ? 'warning' : 'success'; ?>"><?php echo $order['status']; ?></span>
                        </div>
                        <p class="text-secondary small mb-2"><?php echo date('M j, Y g:i A', strtotime($order['created_at'])); ?></p>
                        <p class="mb-1 text-secondary">Shipping to: <?php echo htmlspecialchars($order['shipping_address']); ?></p>
                        <ul class="list-unstyled mb-3 mt-3 text-secondary">
                            <?php foreach ($order_line_items as $line): ?>
                                <?php
                                // Determine line-item status dynamically
                                $line_sold_out = isProductSoldOut($conn, $line['original_product_id'], $line['product_type']);
                                ?>
                                <li class="d-flex justify-content-between align-items-center py-1 border-bottom border-secondary border-opacity-25">
                                    <span class="orderhistory_title">
                                        <?php echo htmlspecialchars($line['title']); ?>
                                        <span class="text-secondary">× <?php echo $line['quantity']; ?></span>
                                    </span>
                                    <span class="d-flex align-items-center gap-2">
                                        <span class="text-danger"><?php echo number_format($line['price'] * $line['quantity']); ?> Berries</span>
                                        
                                    </span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                        <p class="fw-bold text-danger mb-2">Total: <?php echo number_format($order['total_price']); ?> Berries</p>

                        <?php if ($has_preorder): ?>
                            <div class="p-2 rounded-3 bg-warning bg-opacity-10 border border-warning border-opacity-25">
                                <small class="text-warning">
                                    <i class="bi bi-hourglass-split"></i>
                                    This order includes a preordered fruit. Once it's recovered from its current claimant, your entire order will ship together.
                                </small>
                            </div>
                        <?php else: ?>
                            <div class="p-2 rounded-3 bg-success bg-opacity-10 border border-success border-opacity-25">
                                <small class="text-success">
                                    <i class="fa-solid fa-ship"></i>
                                    All items in stock — will be shipped within 3 tides.
                                </small>
                            </div>
                        <?php endif; ?>

                        <?php if ($order['status'] === 'Pending'): ?>
                            <button type="button" class="btn btn-sm btn-outline-danger mt-2" data-bs-toggle="modal" data-bs-target="#cancelModal<?php echo $order['id']; ?>">
                                <i class="bi bi-x-circle"></i> Cancel Order
                            </button>

                            <div class="modal fade" id="cancelModal<?php echo $order['id']; ?>" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog modal-dialog-centered">
                                    <div class="modal-content bg-black border border-danger rounded-4">
                                        <div class="modal-header border-0">
                                            <h5 class="modal-title text-danger fw-bold">
                                                <i class="bi bi-exclamation-triangle-fill"></i> Cancel Order #<?php echo $order['id']; ?>?
                                            </h5>
                                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body">
                                            <p class="text-light mb-0">
                                                This will permanently cancel your order and cannot be undone. Are you sure you want to proceed?
                                            </p>
                                        </div>
                                        <div class="modal-footer border-0">
                                            <button type="button" class="btn btn-outline-light" data-bs-dismiss="modal">Keep Order</button>
                                            <form method="POST" class="d-inline">
                                                <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                                <button type="submit" name="cancel_order" class="btn btn-danger">Yes, Cancel It</button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>

                    </div>
                </div>
            <?php endwhile; ?>
        <?php endif; ?>

        <!-- quantity limit warning modal box -->
        <?php if (isset($_SESSION['qty_limit_warning'])): ?>
            <div class="modal fade" id="qtyLimitModal" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content bg-black border border-warning rounded-4">
                        <div class="modal-header border-0">
                            <h5 class="modal-title text-warning fw-bold">
                                <i class="bi bi-exclamation-triangle-fill"></i> Overconsumption Warning
                            </h5>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <p class="text-light mb-0">
                                We’ve seen what mass SMILE consumption does to a crew—keep it balanced. We don’t deal in Wano-style factory-grade misery here. Your limit is 10; keep your crew in check.
                            </p>
                        </div>
                        <div class="modal-footer border-0">
                            <button type="button" class="btn btn-outline-light" data-bs-dismiss="modal">Understood</button>
                        </div>
                    </div>
                </div>
            </div>
            <script>
                document.addEventListener("DOMContentLoaded", function() {
                    new bootstrap.Modal(document.getElementById('qtyLimitModal')).show();
                });
            </script>
            <?php unset($_SESSION['qty_limit_warning']); ?>
        <?php endif; ?>


    </div>

    <!-- footer -->
    <?php include('footer.php') ?>
    
    <script src="js/bootstrap.bundle.min.js"></script>
</body>

</html>