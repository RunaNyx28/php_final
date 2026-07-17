<?php
session_start();
include('connection.php');
error_reporting(0);
ini_set('display_errors', 0);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <title>MAIN</title>
    <?php include('head.php') ?>
</head>

<body>
    <!-- nav bar -->
    <?php include('navbar.php');

    // for gallery section
    $featured = $conn->query("SELECT * FROM products ORDER BY price_plus DESC, price DESC LIMIT 6");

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
    <main>
        <!-- Carousel Section -->
        <section class="hero-section">
            <div class="swiper mainSwiper">
                <div class="swiper-wrapper">
                    <div class="swiper-slide" style="background-image: url('images/c2.jpg')">
                        <div class="hero-overlay">
                            <div class="container text-white" data-aos="fade-up">
                                <h1 class="fw-bold text-danger">Don't Just Watch the Anime. Live the Legend.</h1>
                                <p class="lead">Acquire your own Devil Fruit, master your unique ability, and set sail on your own adventure today.</p>
                                <a href="shop.php" class="btn btn-danger btn-lg">Claim your power</a>
                            </div>
                        </div>
                    </div>

                    <div class="swiper-slide" style="background-image: url('images/c0.jpg')">
                        <div class="hero-overlay">
                            <div class="container text-white" data-aos="fade-up">
                                <h1 class="fw-bold text-danger">Rare Fruits, Limited Inventory</h1>
                                <p class="lead">These powers don't stay in port for long. Secure your favorite fruit before the rest of the world claims it.</p>
                                <a href="shop.php" class="btn btn-danger btn-lg">Start the Hunt</a>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="swiper-button-next"></div>
                <div class="swiper-button-prev"></div>
                <div class="swiper-pagination"></div>
            </div>
        </section>
        <!-- Carousel Section End-->


        <!-- about section -->
        <section class="py-5" id="about">
            <div class="container py-5">
                <div class="row align-items-center">
                    <!-- right -->
                    <div class="col-lg-6" data-aos="fade-right">
                        <div class="glow-aura-wrapper">
                            <img src="images/about2.png" class="img-fluid glow-aura-img" alt="Devil Fruit">
                        </div>
                    </div>
                    <!-- left -->
                    <div class="col-lg-6 ps-lg-5" data-aos="fade-left">
                        <h6 class="text-secondary fw-bold text-uppercase">Rare Power Awaits</h6>
                        <h2 class="text-danger fw-bold mb-4">Authenticity and Rarity Guaranteed</h2>
                        <p class="text-light">Fruitpiece isn't just an e-commerce platform—it's a gateway to the extraordinary. We specialize in high-end, premium-grade devil fruits for collectors who demand only the best.</p>
                        <button type="button" class="btn btn-outline-danger rounded-pill px-4 py-2 mt-3" data-bs-toggle="modal" data-bs-target="#staticBackdrop">
                            Read More
                        </button>
                    </div>
                    <!-- About Modal -->
                    <div class="modal fade" id="staticBackdrop" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="staticBackdropLabel" aria-hidden="true">
                        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
                            <div class="modal-content bg-black">
                                <div class="modal-header">
                                    <h1 class="modal-title fs-5 text-danger" id="staticBackdropLabel">Our Story</h1>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>
                                <div class="modal-body">
                                    <h3 class="text-danger">The Philosophy of the Fruit</h3>
                                    <p class="text-light">"At Fruitpiece, we believe that the true treasure isn't just the fruit itself—it’s the courage it takes to consume it. In a world bound by mundane limitations, we offer a path to the impossible. Inspired by the spirit of the Grand Line, our mission is to provide more than just merchandise; we provide the catalyst for your personal transformation."</p>
                                    <h3 class="text-danger">Our Commitment to the Hunt</h3>
                                    <p class="text-light">"Sourcing the world’s most elusive abilities is no small feat. Our scouts traverse the globe to ensure that every artifact—from the rarest Logia types to the most versatile Paramecia—is authentic and imbued with the essence of its origin. We don’t cut corners, and we don’t compromise on quality. When you shop with us, you are joining a guild of collectors and adventurers who settle for nothing less than legendary status."</p>
                                    <h3 class="text-danger">Your Journey, Our Honor</h3>
                                    <p class="text-light">"Whether you are just beginning your voyage or you are an experienced captain of your own destiny, we are here to support your rise to power. From secure, anonymous delivery to our 24/7 Grand Line Support, we ensure your path to awakening is as seamless as it is epic. The era of the ordinary has ended. Are you ready to make your mark on history?"</p>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-danger" data-bs-dismiss="modal">Close</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
        <!-- about section end-->


        <!-- service section -->
        <section id="services">
            <div class="container py-5">
                <div class="text-center mb-5" data-aos="fade-up">
                    <h2 class="text-danger fw-bold">Why Spend your berries here?</h2>
                    <p class="text-secondary">We secure the absolute finest Devil Powers on the Grand Line, guaranteeing an effortless awakening for every hunter</p>
                </div>
                <div class="row g-4 text-center">
                    <div class="col-md-4" data-aos="zoom-in" data-aos-delay="100">
                        <div class="service-card p-4 rounded-4 shadow-sm h-100">
                            <i class="fa-solid fa-ship text-danger display-4 mb-3"></i>
                            <h4 class="text-danger">Fast Delivery</h4>
                            <p class="text-light">Shipped within 3 tides</p>
                        </div>
                    </div>
                    <div class="col-md-4" data-aos="zoom-in" data-aos-delay="200">
                        <div class="service-card p-4  rounded-4 shadow-sm h-100">
                            <i class="fa-solid fa-layer-group text-danger display-4 mb-3"></i>
                            <h4 class="text-danger">One-Of-A-Kind</h4>
                            <p class="text-light">One fruit, One power, No Duplicate</p>
                        </div>
                    </div>
                    <div class="col-md-4" data-aos="zoom-in" data-aos-delay="300">
                        <div class="service-card p-4  rounded-4 shadow-sm h-100">
                            <i class="fa-solid fa-user-shield text-danger display-4 mb-3"></i>
                            <h4 class="text-danger">Cipher Pol Secured</h4>
                            <p class="text-light">Even Marine Admirals couldn't track</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>
        <!-- service section end -->

        <!-- gallery section -->
        <section class="py-5" id="gallery">
            <div class="container py-5">
                <div class="text-center" data-aos="fade-up">
                    <h2 class="fw-bold text-danger">Most Wanted Powers 🔥</h2>
                </div>

                <?php
                $items_array = [];
                while ($row = $featured->fetch_assoc()) {
                    $items_array[] = $row;
                }
                $total_items = count($items_array);
                ?>

                <div class="swiper gallerySwiper py-5">
                    <div class="swiper-wrapper">
                        <?php foreach ($items_array as $item): ?>
                            <?php $is_wishlisted = in_array($item['id'], $wishlisted_ids); ?>
                            <div class="swiper-slide">
                                <div class="card bg-black h-100 border-0 shadow-sm product-card">
                                    <div class="position-relative overflow-hidden">
                                        <span class="badge bg-danger position-absolute m-3 top-0 start-0 z-1">Most Wanted</span>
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
                                    <div class="card-body">
                                        <h4 class="card-title fw-bold text-danger"><?php echo $item['title']; ?></h4>
                                        <p class="text-light small mb-1">Current user : <?php echo $item['c_user']; ?></p>
                                        <p class="text-light small mb-1">Type : <?php echo $item['type']; ?></p>
                                        <p class="text-light small mb-1">Model : <?php echo $item['model']; ?></p>
                                        <p class="text-light small mb-1"> Status : <?php echo $item['status'] ?></p>
                                        <div class="d-flex justify-content-between align-items-center mt-3 mb-3">
                                            <span class="h5 mb-0 text-danger"><?php echo displayPrice($item['price'], $item['price_plus']); ?></span>
                                        </div>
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
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </section>
        <!-- gallery section end -->

        <!-- description modal box-->
        <?php foreach ($items_array as $item): ?>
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
        <?php endforeach; ?>
        <!-- description modal box end-->

        <!-- add to cart error modal box -->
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
        <!-- add to cart error modal box end -->
    </main>
    
    <!-- footer section -->
    <?php include('footer.php') ?>

    <script src="js/bootstrap.bundle.min.js"></script>
    <script src="js/swiper-bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>

    <script>
        // for scroll animation
        AOS.init({
            duration: 1000,
            once: true
        });

        // for carousel section slider
        const swiper = new Swiper('.mainSwiper', {
            loop: true,
            pagination: {
                el: '.swiper-pagination',
                clickable: true
            },
            navigation: {
                nextEl: '.swiper-button-next',
                prevEl: '.swiper-button-prev'
            },
            autoplay: {
                delay: 5000
            },
        });

        // for gallery section
        const gallerySwiper = new Swiper('.gallerySwiper', {
            loop: <?php echo $total_items > 3 ? 'true' : 'false'; ?>,
            centeredSlides: <?php echo $total_items > 3 ? 'true' : 'false'; ?>,
            spaceBetween: 24,
            slidesPerView: 1,
            watchSlidesProgress: true,
            autoplay: {
                delay: 1800,
                disableOnInteraction: false,
                pauseOnMouseEnter: true,
            },
            breakpoints: {
                576: {
                    slidesPerView: Math.min(2, <?php echo $total_items; ?>),
                    centeredSlides: false
                },
                992: {
                    slidesPerView: Math.min(3, <?php echo $total_items; ?>),
                    centeredSlides: <?php echo $total_items > 3 ? 'true' : 'false'; ?>
                },
            },
        });
    </script>

    <!-- danger warning modal -->
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            new bootstrap.Modal(document.getElementById('dangerWarningModal')).show();
        });
    </script>

    <!-- wishlist icon -->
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