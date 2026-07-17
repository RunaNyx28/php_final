<?php
session_start();
include('connection.php');
error_reporting(E_ALL);
ini_set('display_errors', 1);

// insert image into database
$media = __DIR__ . "/uploads";
if (!is_dir($media)) {
    if (!mkdir($media, 0777, true)) {
        die("Could not create uploads folder at: $media");
    }
}

// insert data into database
if (isset($_POST['save'])) {
    $title = $_POST['title'];
    $c_user = $_POST['c_user'];
    $type = $_POST['type'];
    $model = $_POST['model'];
    $status = $_POST['status'];
    $price = $_POST['price'];
    $price_plus = $_POST['price_plus'];
    $description = $_POST['description'];
    $tier = $_POST['tier'];
    $image = null;

    if (!empty($_FILES['image']['name'])) {
        $image = time() . "_" . basename($_FILES['image']['name']);
        $target_file = $media . "/" . $image;
        if (!move_uploaded_file($_FILES['image']['tmp_name'], $target_file)) {
            die("Error: Could not move file to $target_file. Check your 'uploads' folder permissions.");
        }
    }

    $stmt = $conn->prepare("INSERT INTO products (title, c_user, type, model, status, price, image, price_plus, description, tier) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssssdsiss", $title, $c_user, $type, $model, $status, $price, $image, $price_plus, $description, $tier);

    if ($stmt->execute()) {
        $_SESSION['msg'] = '<div class="alert alert-success mt-3">Product added successfully!</div>';
        header("Location: product.php");
        exit();
    } else {
        die("Database error: " . $stmt->error);
    }
}

$products = $conn->query("SELECT * FROM products");
$counter = 1;
$total_amt = $conn->query("SELECT COUNT(*) AS total FROM products");
$total_row = $total_amt->fetch_assoc();
$total_products = $total_row['total'];

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <title>MANAGE</title>
    <?php include('head.php') ?>
</head>

<body class="bg-light">
    
    <!-- nav bar -->
    <?php include('navbar.php') ?>

    <div class="container py-5 mt-5">
        <?php if (isset($_SESSION['msg'])) {
            echo $_SESSION['msg'];
            unset($_SESSION['msg']);
        } ?>
        <div class="d-flex justify-content-between align-items-center mb-4 pt-4">
            <div>
                <h2 class="fw-bold mb-1 text-danger">Product Inventory</h2>
                <p class="text-secondary">Manage your store's products, stock, and pricing.</p>
            </div>
            <button class="btn btn-danger px-4 py-2" data-bs-toggle="modal" data-bs-target="#addProductModal">
                <i class="bi bi-plus-lg me-2"></i> Load New Stock 🪎
            </button>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-12">
                <div class="p-3 bg-light rounded-4 shadow-sm border-0">
                    <h3 class="text-danger text-uppercase fw-bold">Total Products</h3>
                    <p class="fw-bold mb-0 text-black">
                        <?php echo $total_products; ?>
                    </p>
                </div>
            </div>
        </div>

        <!-- product table -->
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-white">
                        <tr>
                            <th class="py-3 text-secondary">No</th>
                            <th class="ps-4 py-3 text-secondary">Name</th>
                            <th class="py-3 text-secondary">Current user</th>
                            <th class="py-3 text-secondary">Type</th>
                            <th class="py-3 text-secondary">Model</th>
                            <th class="py-3 text-secondary">Status</th>
                            <th class="py-3 text-secondary">Price </th>
                            <th class="py-3 text-secondary text-end pe-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($item = $products->fetch_assoc()): ?>
                            <tr>
                                <td class="fw-bold text-black" scope="row"><?php echo $counter ?></td>
                                <td class="ps-4">
                                    <div class="d-flex align-items-center">
                                        <img src="uploads/<?php echo $item['image'] ?>" class="rounded-3 me-3" width="50" height="50" style="object-fit: cover;">
                                        <div>
                                            <h5 class="mb-0 fw-bold" style="font-family: 'Pirata One', serif"><?php echo $item['title'] ?></h5>
                                        </div>
                                    </div>
                                </td>
                                <td class="fw-bold text-black"><?php echo $item['c_user'] ?></td>
                                <td class="fw-bold text-black"><?php echo $item['type'] ?></td>
                                <td class="fw-bold text-black"><?php echo $item['model'] ?></td>
                                <td class="fw-bold text-black"><?php echo $item['status'] ?></td>
                                <td class="fw-bold text-black"><?php echo displayPrice($item['price'], $item['price_plus']); ?></td>
                                <td class="text-end pe-4">
                                    <a href="product_update.php?id=<?php echo $item['id']; ?>" class="btn btn-light btn-sm rounded-3 me-1"><i class="bi bi-pencil text-danger"></i></a>
                                    <a href="product_delete.php?id=<?php echo $item['id']; ?>" class="btn btn-light btn-sm rounded-3"><i class="bi bi-trash text-danger"></i></a>
                                </td>
                            </tr>
                            <?php $counter++ ?>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="modal fade" id="addProductModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content border border-danger rounded-4 shadow bg-black text-danger    ">
                <div class="modal-header border-0 px-4 pt-4">
                    <h5 class="fw-bold">Load New Stock 🪎</h5>
                    <button type="button" class="btn-close btn btn-light" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body px-4 pb-4">
                    <!-- add new product form-->
                    <form method="post" enctype="multipart/form-data">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label small">Name</label>
                                <input type="text" class="form-control rounded-3" placeholder="devil fruit's name" required name="title">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small">Current User</label>
                                <input type="text" class="form-control rounded-3" placeholder="name of current user" name="c_user">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small">Type</label>
                                <select class="form-control rounded-3" name="type" required>
                                    <option value="Paramecia">Paramecia</option>
                                    <option value="Logia">Logia</option>
                                    <option value="Zoan">Zoan</option>
                                    <option value="Ancient Zoan">Ancient Zoan</option>
                                    <option value="Mythical Zoan">Mythical Zoan</option>
                                    <option value="Artificial">Artificial</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small">Model</label>
                                <input type="text" class="form-control rounded-3" placeholder="devil fruit's model" name="model">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small">Status </label>
                                <select class="form-control rounded-3" name="status" required>
                                    <option value="Claimed">Claimed</option>
                                    <option value="Unclaimed">Unclaimed</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small">Price (Berries)</label>
                                <input type="number" class="form-control rounded-3" placeholder="0" required name="price">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small">Plus Count</label>
                                <input type="number" class="form-control rounded-3" placeholder="e.g. 3 = +++" min="0" max="10" value="0" required name="price_plus">
                            </div>
                            <div class="col-12">
                                <label class="form-label small">Description</label>
                                <textarea class="form-control rounded-3" name="description" rows="3" placeholder="Describe the fruit's power, history, or abilities..."></textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small">Tier</label>
                                <select class="form-control rounded-3" name="tier" required>
                                    <option value="Common">Common</option>
                                    <option value="Rare">Rare</option>
                                    <option value="Very Rare">Very Rare</option>
                                    <option value="Extremely Rare">Extremely Rare</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label small">Product Image</label>
                                <input type="file" name="image" class="form-control rounded-3">
                            </div>
                            <div class="col-12 mt-4">
                                <button type="submit" class="btn btn-danger w-100 py-3" name="save">🔒 Secure the stock!</button>
                            </div>
                        </div>
                    </form>
                    <!-- add new product form end -->
                </div>
            </div>
        </div>
    </div>

    <!-- footer -->
    <?php include('footer.php') ?>
    
    <script src="js/bootstrap.bundle.min.js"></script>
</body>

</html>