<?php
$currentPage = basename($_SERVER['PHP_SELF']);
?>

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel X | Premium Shop</title>
    <link rel="stylesheet" href="css/bootstrap.min.css">
    <link rel="stylesheet" href="css/swiper-bundle.min.css" />
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    <link rel="stylesheet" href="css/bootstrap-icons.min.css">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/css/all.min.css">
</head>
<nav class="navbar navbar-expand-lg fixed-top custom-navbar">
    <div class="container">
        <a class="navbar-brand fw-bold fs-4 text-light" href="#">
            <span class="brand-accent text-danger"><i class="fa-solid fa-skull"></i>FRUIT</span>PIECE
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav mx-auto">
                <li class="nav-item">
                    <a class="nav-link <?= ($currentPage == 'index.php') ? 'active' : '' ?>" href="index.php">⚓️ Main Deck</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= ($currentPage == 'shop.php') ? 'active' : '' ?>" href="shop.php">💰 Bazzar</a>
                </li>
                <?php if (isset($_SESSION['user'])): ?>
                    <?php if ($_SESSION['role'] == 'admin'): ?>
                        <li class="nav-item"><a class="nav-link <?= ($currentPage == 'product.php') ? 'active' : '' ?>" href="product.php">🧭 Log Pose</a></li>
                    <?php else: ?>
                        <li class="nav-item"><a class="nav-link <?= ($currentPage == 'order.php') ? 'active' : '' ?>" href="order.php">🛒 Cart</a></li>
                            <li class="nav-item"><a class="nav-link <?= ($currentPage == 'wishlist.php') ? 'active' : '' ?>" href="wishlist.php">☠️ Wishlist</a></li>
                        <?php endif; ?>
                    <?php endif; ?>
            </ul>
            <div class="dropdown">
                <a href="#" class="user-icon-link d-flex align-items-center justify-content-center"
                    id="userDropdown"
                    data-bs-toggle="dropdown"
                    aria-expanded="false" style="text-decoration: none;">
                    <?php if (isset($_SESSION['user'])): ?>
                        <div>Welcome, <?php echo htmlspecialchars($_SESSION['user']); ?>!</div>
                    <?php else: ?>
                        <i class="bi bi-person-circle" style="font-size: 1.5rem;"></i>
                    <?php endif; ?>
                </a>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 mt-3 custom-dropdown bg-black" aria-labelledby="userDropdown">
                    <?php if (isset($_SESSION['user'])): ?>
                        <?php if ($_SESSION['role'] == 'admin'): ?>
                            <li>
                                <h6 class="dropdown-header text-white">Captain's Log</h6>
                            </li>
                            <li>
                                <a class="dropdown-item text-white" href="logout.php?logout">
                                    <i class="bi bi-box-arrow-right me-2"></i>Exit the vault
                                </a>
                            </li>
                        <?php else: ?>
                            <li>
                                <h6 class="dropdown-header text-white">Pirate Profile</h6>
                            </li>
                            <li>
                                <a class="dropdown-item text-white" href="logout.php?logout">
                                    <i class="bi bi-box-arrow-right me-2"></i>Exit the vault
                                </a>
                            </li>
                        <?php endif; ?>
                    <?php else: ?>
                        <!-- guest -->
                        <li>
                            <h6 class="dropdown-header text-white">Hello, Hungry Rookie 🍖!</h6>
                        </li>
                        <li>
                            <a class="dropdown-item text-white" href="login.php">
                                <i class="bi bi-box-arrow-in-right me-2"></i>Enter the vault
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item text-white" href="register.php">
                                <i class="bi bi-pencil-square me-2"></i>Join the crew
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </div>
</nav>
