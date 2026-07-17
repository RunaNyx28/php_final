<?php session_start();
include('connection.php');
error_reporting(E_ALL);
ini_set('display_errors', 1);
?>
<?php
if (isset($_GET['id'])) {
    $id = $_GET['id'];
    $product = $conn->query("SELECT * FROM products WHERE id=$id");
    $item = $product->fetch_assoc();
}
?>

<?php
$media = __DIR__ . "/uploads/";
if (!is_dir($media)) mkdir($media, 0777, true);

if (isset($_POST['update'])) {
    $id = $_POST['id'];
    $title = $_POST['title'];
    $c_user = $_POST['c_user'];
    $type = $_POST['type'];
    $model = $_POST['model'];
    $status = $_POST['status'];
    $price = $_POST['price'];
    $price_plus = $_POST['price_plus'];
    $description = $_POST['description'];
    $tier = $_POST['tier'];
    $image = $_POST['old_image'];

    if (isset($_FILES['image']) && $_FILES['image']['name'] != "") {
        $image = time() . "_" . basename($_FILES['image']['name']);
        move_uploaded_file($_FILES['image']['tmp_name'], $media . $image);
    }

    $stmt = $conn->prepare("UPDATE products SET title=?, c_user=?, type=?, model=?, status=?, price=?, image=?, price_plus=?, description=?, tier=? WHERE id=?");
$stmt->bind_param("sssssdsissi", $title, $c_user, $type, $model, $status, $price, $image, $price_plus, $description, $tier, $id);
    $stmt->execute();
    header("location:product.php");
}
?>
<!DOCTYPE html>
<html lang="en">

<head>

    <title>Update</title>
    <?php include("head.php") ?>
</head>

<body class="bg-light">
    <?php include("navbar.php") ?>

    <div class="container-fluid">
        <div class="row min-vh-100">

            <div class="col-12 d-flex align-items-center justify-content-center bg-black text-danger">
                <div class="auth-card w-100 p-4 p-md-5" style="max-width: 850px;">
                    <div class="mb-5">
                        <h2 class="fw-bold">Product Update</h2>
                    </div>

                    <form method="post" enctype="multipart/form-data">
                        <input type="hidden" name="id" value="<?php echo $item['id'] ?>">
                        <input type="hidden" name="old_image" value="<?php echo $item['image'] ?>">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label small">Name</label>
                                <input type="text" class="form-control rounded-3" required name="title" value="<?php echo $item['title'] ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small">Current User</label>
                                <input type="text" class="form-control rounded-3" name="c_user" value="<?php echo $item['c_user'] ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small">Type</label>
                                <input type="text" class="form-control rounded-3" value="<?php echo $item['type'] ?>" required name="type">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small">Model</label>
                                <input type="text" class="form-control rounded-3" value="<?php echo $item['model'] ?>" name="model">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small">Status </label>
                                <input type="text" class="form-control rounded-3" value="<?php echo $item['status'] ?>" require name="status">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small">Price (Berries)</label>
                                <input type="number" class="form-control rounded-3" placeholder="0" required name="price" value="<?php echo $item['price'] ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small">Plus Count</label>
                                <input type="number" class="form-control rounded-3" placeholder="e.g. 3 = +++" min="0" max="10" required name="price_plus" value="<?php echo $item['price_plus'] ?>">
                            </div>
                            <div class="col-12">
                                <label class="form-label small">Description</label>
                                <textarea class="form-control rounded-3" name="description" rows="3"><?php echo $item['description']; ?></textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small">Tier</label>
                                <select class="form-control rounded-3" name="tier" required>
                                    <option value="Common"<?php echo $item['tier'] == 'Common' ? 'selected' : ''; ?>>Common</option>
                                    <option value="Rare"<?php echo $item['tier'] == 'Rare' ? 'selected' : ''; ?>>Rare</option>
                                    <option value="Very Rare"<?php echo $item['tier'] == 'Very Rare' ? 'selected' : ''; ?>>Very Rare</option>
                                    <option value="Extremely Rare"<?php echo $item['tier'] == 'Extremely Rare' ? 'selected' : ''; ?>>Extremely Rare</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label small">Product Image</label>
                                <input type="file" name="image" class="form-control rounded-3">
                            </div>
                            <div class="col-12 mt-4">
                                <div class="row g-2">
                                    <div class="col-md-6">
                                        <button type="submit" class="btn btn-danger w-100 py-3" name="update">🔒 Secure the fruit!</button>
                                    </div>
                                    <div class="col-md-6">
                                        <a href="product.php" class="btn btn-outline-secondary w-100 py-3">🧭 Turn Back</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- footer -->
    <?php include("footer.php") ?>

    <script src="js/bootstrap.bundle.min.js"></script>
</body>

</html>