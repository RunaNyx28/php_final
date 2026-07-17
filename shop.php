    <?php
    session_start();
    include('connection.php');
    error_reporting(E_ALL);
    ini_set('display_errors', 1);   ?>
    <!DOCTYPE html>
    <html lang="en">

    <head>
        <title>SHOP</title>
        <?php include('head.php') ?>
    </head>

    <body>
        <!-- nav bar -->
        <?php include('navbar.php');

        $order = $_GET['order'] ?? '';

        $sql = "SELECT * FROM products";
        $conditions = [];
        $params = [];
        $types_str = '';

        // for search bar
        $search = $_GET['search'] ?? '';
        if ($search !== '') {
            $conditions[] = "(title LIKE ? OR c_user LIKE ?)";
            $searchTerm = '%' . $search . '%';
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $types_str .= 'ss';
        }

        // for type filter
        $type_filter = $_GET['type'] ?? '';
        if ($type_filter !== '') {
            $conditions[] = "type = ?";
            $params[] = $type_filter;
            $types_str .= 's';
        }

        // for price range
        $min_price    = $_GET['min_price'] ?? '';
        if ($min_price !== '') {
            $conditions[] = "(price * (1 + price_plus * 0.1)) >= ?";
            $params[] = $min_price;
            $types_str .= 'd';
        }
        $max_price    = $_GET['max_price'] ?? '';
        if ($max_price !== '') {
            $conditions[] = "(price * (1 + price_plus * 0.1)) <= ?";
            $params[] = $max_price;
            $types_str .= 'd';
        }

        // for status filter
        $status_filter = $_GET['status'] ?? '';
        if ($status_filter !== '') {
            $conditions[] = "status = ?";
            $params[] = $status_filter;
            $types_str .= 's';
        }

        // for tier filter
        $tier_filter = $_GET['tier'] ?? '';
        if ($tier_filter !== '') {
            $conditions[] = "tier = ?";
            $params[] = $tier_filter;
            $types_str .= 's';
        }

        // for all the search filters
        if (!empty($conditions)) {
            $sql .= " WHERE " . implode(' AND ', $conditions);
        }

        $order = $_GET['order'] ?? '';
        switch ($order) {
            case 'name_asc':
                $sql .= " ORDER BY title ASC";
                break;
            case 'name_desc':
                $sql .= " ORDER BY title DESC";
                break;
            case 'price_asc':
                $sql .= " ORDER BY price_plus ASC, price ASC";
                break;
            case 'price_desc':
                $sql .= " ORDER BY price_plus DESC, price DESC";
                break;
            case 'newest':
                $sql .= " ORDER BY created_at DESC";
                break;
        }

        // page pagination
        $per_page = 9; // how many product cards per page
        $current_page = isset($_GET['page']) ? max(1, (int) $_GET['page']) : 1;
        $offset = ($current_page - 1) * $per_page;
        $count_sql = str_replace("SELECT *", "SELECT COUNT(*) as total", $sql);
        $count_stmt = $conn->prepare($count_sql);
        if (!empty($params)) {
            $count_stmt->bind_param($types_str, ...$params);
        }
        $count_stmt->execute();
        $total_products = $count_stmt->get_result()->fetch_assoc()['total'];
        $total_pages = ceil($total_products / $per_page);
        $sql .= " LIMIT $per_page OFFSET $offset";

        // prepared statement
        $stmt = $conn->prepare($sql);
        if (!empty($params)) {
            $stmt->bind_param($types_str, ...$params);
        }
        $stmt->execute();
        $products = $stmt->get_result();

        // for type categories
        $type_counts = [];
        $types_list = ['Paramecia', 'Zoan', 'Ancient Zoan', 'Mythical Zoan', 'Logia', 'Artificial'];

        foreach ($types_list as $t) {
            $stmt = $conn->prepare("SELECT COUNT(*) AS total FROM products WHERE type = ?");
            $stmt->bind_param("s", $t);
            $stmt->execute();
            $result = $stmt->get_result()->fetch_assoc();
            $type_counts[$t] = $result['total'];
        }

        // for status filter
        $current_status = $_GET['status'] ?? '';
        $status_counts = [];
        $status_list_query = ['Claimed', 'Unclaimed'];

        $sum_result = $conn->query("SELECT SUM(price) AS market_cap FROM products");
        $market_cap = $sum_result->fetch_assoc()['market_cap'] ?? 0;

        foreach ($status_list_query as $s) {
            $stmt = $conn->prepare("SELECT COUNT(*) AS total FROM products WHERE status = ?");
            $stmt->bind_param("s", $s);
            $stmt->execute();
            $result = $stmt->get_result()->fetch_assoc();
            $status_counts[$s] = $result['total'];
        }

        // for tier filter
        $tier_list = ['Common', 'Rare', 'Very Rare', 'Extremely Rare'];
        $tier_counts = [];

        foreach ($tier_list as $t) {
            $stmt = $conn->prepare("SELECT COUNT(*) AS total FROM products WHERE tier = ?");
            $stmt->bind_param("s", $t);
            $stmt->execute();
            $result = $stmt->get_result()->fetch_assoc();
            $tier_counts[$t] = $result['total'];
        }
        $current_tier = $_GET['tier'] ?? '';

        // for wishlist
        $wishlisted_ids = [];
        if (isset($_SESSION['user'])) {
            $wl_stmt = $conn->prepare("SELECT product_id FROM wishlist WHERE username = ?");
            $wl_stmt->bind_param("s", $_SESSION['user']);
            $wl_stmt->execute();
            $wl_result = $wl_stmt->get_result();
            while ($row = $wl_result->fetch_assoc()) {
                $wishlisted_ids[] = $row['product_id'];
            }
        }
        ?>

        <!-- header -->
        <header class="shop-header py-4 mt-5">
            <div class="container pt-4 text-center">
                <h1 class="text-danger fw-bold display-5 mb-2">The Fruit Market</h1>
                <p class="text-light mb-3">Browse every fruits currently on the dock</p>
                <nav aria-label="breadcrumb" class="d-flex justify-content-center">
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="index.php" class="text-light">Home</a></li>
                        <li class="breadcrumb-item active text-danger">Shop</li>
                    </ol>
                </nav>
            </div>
        </header>
        <!-- header end -->

        <main class="container py-5">
            <div class="row">
                <!-- Left side -->
                <aside class="col-lg-3 d-none d-lg-block" id="filters">
                    <!-- fruit on docks and market stats-->
                    <div class="filter-section mb-4">
                        <div class="p-3 bg-dark rounded-3 border border-danger text-center">
                            <div class="mb-2">
                                <small class="text-secondary text-uppercase d-block">Fruits on the Docks</small>
                                <h4 class="text-danger fw-bold mb-0"><?php echo array_sum($type_counts); ?></h4>
                            </div>
                            <hr class="border-secondary my-2">
                            <div>
                                <small class="text-secondary text-uppercase d-block">Total Dock Value</small>
                                <h5 class="text-danger fw-bold mb-0"><?php echo number_format($market_cap); ?> ฿</h5>
                            </div>
                        </div>
                    </div>
                    <!-- fruit on docks and market stats end -->

                    <!-- Type catagories -->
                    <div class="filter-section mb-4">
                        <h5 class="fw-bold mb-3 text-danger">Types</h5>
                        <ul class="list-unstyled checkbox-filter-list">
                            <?php foreach (['Paramecia', 'Logia', 'Artificial'] as $t): ?>
                                <?php
                                $is_active = (($_GET['type'] ?? '') == $t);
                                $link = $is_active
                                    ? '?' . http_build_query(array_diff_key($_GET, ['type' => ''])) . '#filters'
                                    : '?' . http_build_query(array_merge($_GET, ['type' => $t])) . '#filters';
                                ?>
                                <li>
                                    <a href="<?php echo $link; ?>" class="checkbox-filter-item <?php echo $is_active ? 'active' : ''; ?>">
                                        <span class="fake-checkbox"><i class="bi bi-check"></i></span>
                                        <span><?php echo $t; ?></span>
                                        <span class="filter-count">(<?php echo $type_counts[$t]; ?>)</span>
                                    </a>
                                </li>
                            <?php endforeach; ?>

                            <?php
                            $zoan_active = (($_GET['type'] ?? '') == 'Zoan');
                            $zoan_link = $zoan_active
                                ? '?' . http_build_query(array_diff_key($_GET, ['type' => ''])) . '#filters'
                                : '?' . http_build_query(array_merge($_GET, ['type' => 'Zoan'])) . '#filters';
                            ?>
                            <li>
                                <a href="<?php echo $zoan_link; ?>" class="checkbox-filter-item <?php echo $zoan_active ? 'active' : ''; ?>">
                                    <span class="fake-checkbox"><i class="bi bi-check"></i></span>
                                    <span>Zoan</span>
                                    <span class="filter-count">(<?php echo $type_counts['Zoan']; ?>)</span>
                                </a>
                                <ul class="list-unstyled type-sub-list">
                                    <?php foreach (['Ancient Zoan', 'Mythical Zoan'] as $t): ?>
                                        <?php
                                        $is_active = (($_GET['type'] ?? '') == $t);
                                        $link = $is_active
                                            ? '?' . http_build_query(array_diff_key($_GET, ['type' => ''])) . '#filters'
                                            : '?' . http_build_query(array_merge($_GET, ['type' => $t])) . '#filters';
                                        ?>
                                        <li>
                                            <a href="<?php echo $link; ?>" class="checkbox-filter-item checkbox-filter-item-sm <?php echo $is_active ? 'active' : ''; ?>">
                                                <span class="fake-checkbox"><i class="bi bi-check"></i></span>
                                                <span><?php echo $t; ?></span>
                                                <span class="filter-count">(<?php echo $type_counts[$t]; ?>)</span>
                                            </a>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </li>
                        </ul>
                    </div>
                    <!-- Type catagories end-->

                    <!-- price range -->
                    <div class="filter-section mb-4">
                        <h5 class="fw-bold mb-3 text-danger">Price Range</h5>

                        <form method="GET" class="price-range-form mb-3">
                            <?php foreach (['search', 'type', 'order'] as $carry): ?>
                                <?php if (!empty($_GET[$carry])): ?>
                                    <input type="hidden" name="<?php echo $carry; ?>" value="<?php echo htmlspecialchars($_GET[$carry]); ?>">
                                <?php endif; ?>
                            <?php endforeach; ?>

                            <div class="d-flex gap-2 mb-2">
                                <input type="number" name="min_price" class="form-control form-control-sm price-input"
                                    placeholder="Min Price" value="<?php echo htmlspecialchars($_GET['min_price'] ?? ''); ?>">
                                <input type="number" name="max_price" class="form-control form-control-sm price-input"
                                    placeholder="Max Price" value="<?php echo htmlspecialchars($_GET['max_price'] ?? ''); ?>">
                            </div>
                            <button type="submit" class="btn btn-sm btn-danger w-100">Apply Range</button>
                        </form>

                        <?php if (!empty($_GET['min_price']) || !empty($_GET['max_price'])): ?>
                            <a href="?<?php echo http_build_query(array_diff_key($_GET, ['min_price' => '', 'max_price' => ''])); ?>"
                                class="text-secondary small text-decoration-none">
                                <i class="bi bi-x-circle"></i> Clear range
                            </a>
                        <?php endif; ?>
                    </div>
                    <!-- price range end -->

                    <!-- status filter -->
                    <div class="filter-section mb-4">
                        <h5 class="fw-bold mb-3 text-danger">Status</h5>
                        <ul class="list-unstyled checkbox-filter-list">
                            <?php foreach ($status_list_query as $s): ?>
                                <?php
                                $is_active = ($current_status == $s);
                                $link = $is_active
                                    ? '?' . http_build_query(array_diff_key($_GET, ['status' => ''])) . '#filters'
                                    : '?' . http_build_query(array_merge($_GET, ['status' => $s])) . '#filters';
                                ?>
                                <li>
                                    <a href="<?php echo $link; ?>" class="checkbox-filter-item <?php echo $is_active ? 'active' : ''; ?>">
                                        <span class="fake-checkbox"><i class="bi bi-check"></i></span>
                                        <span><?php echo $s; ?></span>
                                        <span class="filter-count">(<?php echo $status_counts[$s] ?? 0; ?>)</span>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <!-- status filter end -->

                    <!-- tier filter -->
                    <div class="filter-section mb-4">
                        <h5 class="fw-bold mb-3 text-danger">Tier</h5>
                        <ul class="list-unstyled checkbox-filter-list">
                            <?php foreach ($tier_list as $t): ?>
                                <?php
                                $is_active = ($current_tier == $t);
                                $link = $is_active
                                    ? '?' . http_build_query(array_diff_key($_GET, ['tier' => ''])) . '#filters'
                                    : '?' . http_build_query(array_merge($_GET, ['tier' => $t])) . '#filters';
                                ?>
                                <li>
                                    <a href="<?php echo $link; ?>" class="checkbox-filter-item <?php echo $is_active ? 'active' : ''; ?>">
                                        <span class="fake-checkbox"><i class="bi bi-check"></i></span>
                                        <span><?php echo $t; ?></span>
                                        <span class="filter-count">(<?php echo $tier_counts[$t]; ?>)</span>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <!-- tier filter end -->

                    <!-- clear filer -->
                    <?php if (!empty($_GET)): ?>
                        <a href="shop.php" class="btn btn-outline-danger btn-sm w-100 mb-4">
                            <i class="bi bi-x-circle"></i> Clear All Filters
                        </a>
                    <?php endif; ?>

                    <?php
                    $active_filters = [];
                    if (!empty($_GET['search'])) $active_filters[] = ['label' => 'Search: ' . $_GET['search'], 'key' => 'search'];
                    if (!empty($_GET['type'])) $active_filters[] = ['label' => 'Type: ' . $_GET['type'], 'key' => 'type'];
                    if (!empty($_GET['status'])) $active_filters[] = ['label' => 'Status: ' . $_GET['status'], 'key' => 'status'];
                    if (!empty($_GET['tier'])) $active_filters[] = ['label' => 'Tier: ' . $_GET['tier'], 'key' => 'tier'];
                    ?>
                    <?php if (!empty($active_filters)): ?>
                        <div class="mb-4">
                            <?php foreach ($active_filters as $f): ?>
                                <a href="?<?php echo http_build_query(array_diff_key($_GET, [$f['key'] => ''])); ?>"
                                    class="badge bg-dark border border-danger text-light text-decoration-none me-1 mb-1 p-2">
                                    <?php echo htmlspecialchars($f['label']); ?> <i class="bi bi-x"></i>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    <!-- clear filter end -->

                    <!-- Log Pose Widget -->
                    <div class="filter-section mb-4 text-center">
                        <div class="p-4 rounded-3 log-pose-container position-relative overflow-hidden">
                            <h6 class="text-warning fw-bold mb-1">
                                <i class="bi bi-compass animate-spin-slow text-warning me-1"></i> Log Pose Heading
                            </h6>
                            <p class="text-light small mb-4">Current Region: <strong>The New World</strong></p>
                            <div class="mb-3">
                                <img src="images/logpose.png" alt="" class="giant-compass">
                            </div>
                            <span class="text-uppercase tracking-wider text-secondary font-monospace d-block small" style="font-size: 0.7rem; letter-spacing: 2px;">
                                Log Pose Spinning
                            </span>
                            <small class="text-danger small" style="font-size: 0.75rem;">
                                Locking onto next island...
                            </small>
                        </div>
                    </div>
                    <!-- Log Pose Widget end -->

                    <!-- alert box-->
                    <div class="filter-section mb-4">
                        <div class="card bg-black border border-danger text-center p-3 shadow">
                            <div class="card-body p-1">
                                <h6 class="text-danger fw-bold mb-2 text-uppercase tracking-wider">
                                    <i class="bi bi-exclamation-triangle-fill animate-pulse text-danger me-1"></i>
                                    News Coo Flash Bulletin
                                </h6>
                                <p class="text-light small mb-2">
                                    Location: <strong class="text-warning">Elbaf</strong>
                                </p>
                                <div class="p-2 bg-danger bg-opacity-10 rounded border border-danger border-opacity-50 text-start">
                                    <span class="d-block text-warning fw-bold small mb-1 font-monospace text-center">
                                        ⚠️ WAR ZONE DETECTED
                                    </span>
                                    <p class="text-light small mb-0 lh-sm" style="font-size: 0.85rem;">
                                        Chaos in the <strong> New World!</strong> Waters surrounding Elbaf are under absolute lockdown as an unprecedented clash breaks out between Marine HQ forces, the Red Hair crew, and the Straw Hat Grand Fleet.
                                    </p>
                                    <hr class="border-danger my-2 opacity-25">
                                    <small class="text-secondary d-block text-center" style="font-size: 0.75rem; font-style: italic;">
                                        *Expect severe shipping delays on all Mythical Zoan classes.*
                                    </small>
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- alert box end -->
                </aside>
                <!-- Left side end -->

                <!-- Right side-->
                <div class="col-lg-9" id="results">
                    <div class="d-flex flex-column flex-md-row justify-content-between align-items-stretch align-items-md-center mb-4 bg-white p-3 rounded-3 shadow-sm gap-3 search_options">
                        <!-- search bar -->
                        <form method="GET" action="shop.php#results" class="d-flex flex-grow-1 me-md-3">
                            <input type="text" name="search" class="form-control me-2" placeholder="Search devil fruits..." value="<?php echo htmlspecialchars($_GET['search'] ?? ''); ?>">
                            <button type="submit" class="btn btn-danger"><i class="bi bi-search"></i></button>
                        </form>
                        <!-- search bar end-->

                        <!-- search options-->
                        <form method="GET" action="shop.php#results">
                            <?php if (!empty($_GET['search'])): ?>
                                <input type="hidden" name="search" value="<?php echo htmlspecialchars($_GET['search']); ?>">
                            <?php endif; ?>
                            <select class="form-select border-0 bg-light pe-5" name="order" onchange="this.form.submit()">
                                <option value="" <?php echo empty($_GET['order']) ? 'selected' : ''; ?>>Default sorting</option>
                                <option value="name_asc" <?php echo ($_GET['order'] ?? '') == 'name_asc' ? 'selected' : ''; ?>>Name: A to Z</option>
                                <option value="name_desc" <?php echo ($_GET['order'] ?? '') == 'name_desc' ? 'selected' : ''; ?>>Name: Z to A</option>
                                <option value="price_asc" <?php echo ($_GET['order'] ?? '') == 'price_asc' ? 'selected' : ''; ?>>Price: Low to High</option>
                                <option value="price_desc" <?php echo ($_GET['order'] ?? '') == 'price_desc' ? 'selected' : ''; ?>>Price: High to Low</option>
                            </select>
                        </form>
                        <!-- search options-->
                    </div>

                    <div class="row g-4">
                        <?php while ($item = $products->fetch_assoc()): ?>
                            <?php $is_wishlisted = in_array($item['id'], $wishlisted_ids); ?>
                            <div class="col-md-6 col-xl-4">
                                <div class="card bg-black h-100 border-0 shadow-sm product-card">
                                    <?php
                                    // Check if this specific natural fruit has a successful order entry in the database
                                    $is_sold_out = false;
                                    if ($item['type'] !== 'Artificial') {
                                        $sold_out_stmt = $conn->prepare("SELECT COUNT(*) AS ordered_count FROM order_items WHERE product_id = ?");
                                        $sold_out_stmt->bind_param("i", $item['id']);
                                        $sold_out_stmt->execute();
                                        $sold_out_result = $sold_out_stmt->get_result()->fetch_assoc();
                                        $is_sold_out = ($sold_out_result['ordered_count'] > 0);
                                    }
                                    ?>
                                    <div class="position-relative overflow-hidden">
                                        <span class="badge position-absolute m-0 top-0 start-0 z-1 tier-badge"><?php echo tierBadge($item['tier']); ?></span>
                                        <a href="shop.php">
                                            <img src="uploads/<?php echo $item['image']; ?>" class="card-img-top p-2 rounded-4" alt="Product">
                                        </a>
                                        <div class="wishlist-btn-wrapper">
                                            <?php if (isset($_SESSION['user'])): ?>
                                                <form method="POST" action="wishlist.php" class="wishlist-form" data-product-id="<?php echo $item['id']; ?>">
                                                    <input type="hidden" name="product_id" value="<?php echo $item['id']; ?>">
                                                    <?php if ($is_wishlisted): ?>
                                                        <button type="submit" name="remove_from_wishlist" class="btn btn-white shadow-sm wishlist-btn" title="Remove from Wishlist">
                                                            <i class="bi bi-heart-fill text-danger"></i>
                                                        </button>
                                                    <?php else: ?>
                                                        <button type="submit" name="add_to_wishlist" class="btn btn-white shadow-sm wishlist-btn" title="Add to Wishlist">
                                                            <i class="bi bi-heart"></i>
                                                        </button>
                                                    <?php endif; ?>
                                                </form>
                                            <?php else: ?>
                                                <a href="login.php" class="btn btn-white shadow-sm" title="Login to save to wishlist">
                                                    <i class="bi bi-heart"></i>
                                                </a>
                                            <?php endif; ?>
                                        </div>

                                        <div class="product-actions">
                                            <button class="btn btn-white shadow-sm" type="button" data-bs-toggle="modal" data-bs-target="#tale<?php echo $item['id']; ?>">
                                                <i class="bi bi-eye"></i>
                                            </button>
                                        </div>
                                    </div>
                                    <div class="card-body d-flex flex-column justify-content-between">
                                        <div>
                                            <h4 class="card-title fw-bold text-danger"><?php echo $item['title']; ?></h4>
                                            <p class="text-light small mb-1">Current user : <?php echo $item['c_user']; ?></p>
                                            <p class="text-light small mb-1">Type : <?php echo $item['type']; ?></p>
                                            <p class="text-light small mb-1">Model : <?php echo $item['model']; ?></p>

                                            <p class="text-light small mb-1">
                                                Status :
                                                <?php if ($is_sold_out): ?>
                                                    <span class="text-secondary fw-bold">Out of Stock</span>
                                                <?php elseif ($item['status'] === 'Claimed'): ?>
                                                    <span class="text-warning fw-bold">Preorder</span>
                                                <?php else: ?>
                                                    <span class="text-success fw-bold">In Stock</span>
                                                <?php endif; ?>
                                            </p>

                                            <div class="d-flex justify-content-between align-items-center mt-3 mb-3">
                                                <span class="h5 mb-0 text-danger"><?php echo displayPrice($item['price'], $item['price_plus']); ?></span>
                                            </div>
                                        </div>

                                        <div>
                                            <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                                                <button class="btn btn-secondary w-100" disabled>
                                                    <i class="bi bi-shield-lock"></i> Admin View Only
                                                </button>
                                            <?php elseif ($is_sold_out): ?>
                                                <button class="btn btn-secondary w-100" disabled>
                                                    <i class="bi bi-slash-circle"></i> Out of Stock
                                                </button>
                                            <?php else: ?>
                                                <form method="POST" action="cart.php">
                                                    <?php $final_price = $item['price'] * (1 + $item['price_plus'] * 0.1); ?>
                                                    <input type="hidden" name="product_id" value="<?php echo $item['id']; ?>">

                                                    <?php if ($item['status'] === 'Claimed'): ?>
                                                        <button type="submit" name="add_to_cart" class="btn btn-warning text-dark w-100 fw-bold" onclick="handleCartAddition(<?php echo $item['id']; ?>, <?php echo $final_price; ?>, '<?php echo addslashes($item['title']); ?>')">
                                                            <i class="bi bi-hourglass-split"></i> Preorder
                                                        </button>
                                                    <?php else: ?>
                                                        <button type="submit" name="add_to_cart" class="btn btn-danger w-100 fw-bold" onclick="handleCartAddition(<?php echo $item['id']; ?>, <?php echo $final_price; ?>, '<?php echo addslashes($item['title']); ?>')">
                                                            <i class="bi bi-cart-plus-fill"></i> Add to Cart
                                                        </button>
                                                    <?php endif; ?>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- description modal box -->
                            <div class="modal fade" id="tale<?php echo $item['id']; ?>" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog modal-dialog-centered modal-lg">
                                    <div class="modal-content bg-black text-white border border-danger rounded-4">
                                        <div class="modal-header border-0">
                                            <h4 class="modal-title text-danger fw-bold">The Tale</h4>
                                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body">
                                            <div class="row g-4">
                                                <div class="col-md-5 align-self-center">
                                                    <img src="uploads/<?php echo $item['image']; ?>" class="img-fluid rounded-3" alt="">
                                                </div>
                                                <div class="col-md-7">
                                                    <h4 class="mb-1"><strong class="text-danger"><?php echo $item['title']; ?></strong></h4>
                                                    <p class="mb-1"><strong class="text-danger">Current User:</strong> <?php echo $item['c_user']; ?></p>
                                                    <p class="mb-1"><strong class="text-danger">Type:</strong> <?php echo $item['type']; ?></p>
                                                    <p class="mb-1"><strong class="text-danger">Model:</strong> <?php echo $item['model']; ?></p>
                                                    <p class="mb-3"><strong class="text-danger">Status:</strong> <?php echo $item['status']; ?></p>
                                                    <h5 class="text-danger mt-3"><?php echo displayPrice($item['price'], $item['price_plus']); ?></h5>
                                                </div>
                                                <p class="text-light"><?php echo $item['description']; ?></p>
                                            </div>
                                        </div>
                                        <div class="modal-footer border-0">
                                            <button type="button" class="btn btn-outline-light" data-bs-dismiss="modal">Close</button>
                                            <form method="POST" action="cart.php">
                                                <?php $final_price = $item['price'] * (1 + $item['price_plus'] * 0.1); ?>
                                                <input type="hidden" name="product_id" value="<?php echo $item['id']; ?>">
                                                <button type="submit" name="add_to_cart" class="btn btn-danger w-100" onclick="handleCartAddition(<?php echo $item['id']; ?>, <?php echo $final_price; ?>, '<?php echo addslashes($item['title']); ?>')">
                                                    <i class="bi bi-cart-plus"></i> Add to Cart
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <!-- description modal box end -->
                        <?php endwhile; ?>

                        <!-- page pagination -->
                        <?php if ($total_pages > 1): ?>
                            <nav aria-label="Page navigation" class="mt-5">
                                <ul class="pagination justify-content-center">

                                    <li class="page-item <?php echo ($current_page <= 1) ? 'disabled' : ''; ?>">
                                        <a class="page-link bg-dark text-danger border-danger"
                                            href="?<?php echo http_build_query(array_merge($_GET, ['page' => $current_page - 1])); ?>#filters"
                                            aria-label="Previous">
                                            <span aria-hidden="true">&laquo;</span>
                                        </a>
                                    </li>

                                    <?php for ($p = 1; $p <= $total_pages; $p++): ?>
                                        <li class="page-item <?php echo ($p == $current_page) ? 'active' : ''; ?>">
                                            <a class="page-link <?php echo ($p == $current_page) ? 'bg-danger border-danger text-white' : 'bg-dark text-danger border-danger'; ?>"
                                                href="?<?php echo http_build_query(array_merge($_GET, ['page' => $p])); ?>#filters">
                                                <?php echo $p; ?>
                                            </a>
                                        </li>
                                    <?php endfor; ?>

                                    <li class="page-item <?php echo ($current_page >= $total_pages) ? 'disabled' : ''; ?>">
                                        <a class="page-link bg-dark text-danger border-danger"
                                            href="?<?php echo http_build_query(array_merge($_GET, ['page' => $current_page + 1])); ?>#filters"
                                            aria-label="Next">
                                            <span aria-hidden="true">&raquo;</span>
                                        </a>
                                    </li>

                                </ul>
                            </nav>
                        <?php endif; ?>
                        <!-- page pagination -->
                    </div>
                </div>
                <!-- Right side end-->
            </div>
        </main>

        <!-- danger warning modal box -->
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
                                Devil fruit's power equals 5,000,000,000 Berries and exceeds can't be purchased — even the boldest crews can't afford the shipping risk. The Marines would seize it before it ever left port.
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
        <!-- danger warning modal box end -->

        <!-- footer -->
        <?php include('footer.php') ?>
        <script src="js/bootstrap.bundle.min.js"></script>
        <!-- for danger warning modal -->
        <script> 
            document.addEventListener("DOMContentLoaded", function() {
                new bootstrap.Modal(document.getElementById('dangerWarningModal')).show();
            });
        </script>
        <!-- for page refresh -->
        <script>
            document.addEventListener("DOMContentLoaded", function() {
                document.querySelectorAll('.wishlist-form').forEach(form => {
                    form.addEventListener('submit', function(e) {
                        e.preventDefault(); 

                        const formData = new FormData(this);
                        const button = this.querySelector('.wishlist-btn');
                        const submitButtonName = button.getAttribute('name');

                        formData.append(submitButtonName, '1');

                        fetch('wishlist.php', {
                                method: 'POST',
                                body: formData
                            })
                            .then(response => {
                                const productId = this.getAttribute('data-product-id');
                                const matchingForms = document.querySelectorAll(`.wishlist-form[data-product-id="${productId}"]`);

                                matchingForms.forEach(mForm => {
                                    const mBtn = mForm.querySelector('.wishlist-btn');

                                    if (submitButtonName === 'add_to_wishlist') {
                                        mBtn.setAttribute('name', 'remove_from_wishlist');
                                        mBtn.setAttribute('title', 'Remove from Wishlist');
                                        mBtn.innerHTML = '<i class="bi bi-heart-fill text-danger"></i>';
                                    } else {
                                        mBtn.setAttribute('name', 'add_to_wishlist');
                                        mBtn.setAttribute('title', 'Add to Wishlist');
                                        mBtn.innerHTML = '<i class="bi bi-heart"></i>';
                                    }
                                });
                            })
                            .catch(error => console.error('Wishlist sync failed:', error));
                    });
                });
            });
        </script>
    </body>

    </html>