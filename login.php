<?php
session_start();
include('connection.php');
error_reporting(E_ALL);
ini_set('display_errors', 1);
$error_msg = "";
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <title>LOGIN</title>
    <?php include ('head.php') ?>

</head>

<body>
    <?php include("navbar.php") ?>

    <?php
    if (isset($_POST['login'])) {
        $username = $_POST['username'];
        $password = $_POST['password'];

        $stmt = $conn->prepare("SELECT * FROM users WHERE username=?");
        $stmt->bind_param("s", $username);

        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();


        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user'] = $username;
            $_SESSION['role'] = $user['role'];
            $_SESSION['show_welcome_modal'] = true;
        } else {
            $error_msg = "Invalid username or password";
        }
    }
    ?>
    <div class="container-fluid">
        <div class="row min-vh-100">

            <div class="col-12 d-flex align-items-center justify-content-center" id="login">
                <div class="auth-card w-100 p-4 p-md-5" style="max-width: 450px;">
                    <div class="mb-5">
                        <a href="index.php" class="text-decoration-none mb-4 d-inline-block text-danger fw-bold"><i class="bi bi-arrow-left me-2"></i> Back to Main Deck</a>
                        <h2 class="fw-bold text-danger">Sign In</h2>
                    </div>

                    <form method="post">
                        <div class="mb-3">
                            <label class="form-label small fw-bold text-secondary">User Name</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0"><i class="bi bi-envelope text-secondary"></i></span>
                                <input type="text" class="form-control bg-light border-start-0 ps-0" placeholder="Enter Your Bounty name" required name="username">
                            </div>
                        </div>

                        <div class="mb-3">
                            <div class="d-flex justify-content-between">
                                <label class="form-label small fw-bold text-secondary">Password</label>
                            </div>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0"><i class="bi bi-lock text-secondary"></i></span>
                                <input type="password" class="form-control bg-light border-start-0 ps-0" placeholder="••••••••" required name="password">
                            </div>
                        </div>

                        <button type="submit" class="btn btn-danger w-100 py-3 mb-4" name="login">
                            Enter the vault 🔑
                        </button>

                        <div class="text-center">
                            <p class="small text-secondary">Don't have a Black Market Account?</p>
                            <a href="register.php" class="fw-bold text-danger text-decoration-none">Register Alliance</a>
                        </div>
                        <?php if ($error_msg != ""): ?>
                            <div class="alert alert-danger mt-2" role="alert">
                                <?php echo $error_msg; ?>
                            </div>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
        </div>
    </div>
    

    <?php if (isset($_SESSION['show_welcome_modal']) && $_SESSION['show_welcome_modal'] === true): ?>
        <div class="modal fade" id="welcomeModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content bg-black border border-<?php echo ($_SESSION['role'] == 'admin') ? 'warning' : 'danger'; ?>" style="border-radius: 15px;">

                    <div class="modal-header border-0 text-center">
                        <h5 class="modal-title w-100 <?php echo ($_SESSION['role'] == 'admin') ? 'text-warning' : 'text-danger'; ?> fw-bold">
                            <i class="fa-solid <?php echo ($_SESSION['role'] == 'admin') ? 'fa-shield-halved' : 'fa-skull'; ?>"></i>
                            <?php echo ($_SESSION['role'] == 'admin') ? 'ACCESS GRANTED' : 'WELCOME ABOARD'; ?>, <?php echo strtoupper($_SESSION['user']); ?>!
                        </h5>
                    </div>

                    <div class="modal-body text-center text-white">
                        <?php if ($_SESSION['role'] == 'admin'): ?>
                            <p>Fleet systems are online. You have full command over the Devil Fruit inventory and user manifests.</p>
                        <?php else: ?>
                            <p>Your journey into the Grand Line begins now. The shop is open for your next voyage.</p>
                        <?php endif; ?>
                    </div>

                    <div class="modal-footer border-0 justify-content-center">
                        <?php if ($_SESSION['role'] == 'admin'): ?>
                            <a href="product.php" class="btn btn-outline-warning px-4 fw-bold">Enter Control Panel</a>
                        <?php else: ?>
                            <a href="index.php" class="btn btn-outline-danger px-4">Browse Later</a>
                            <a href="shop.php" class="btn btn-danger px-4 fw-bold">Start Shopping</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <script>
            document.addEventListener("DOMContentLoaded", function() {
                var myModal = new bootstrap.Modal(document.getElementById('welcomeModal'));
                myModal.show();
            });
        </script>

        <?php unset($_SESSION['show_welcome_modal']); ?>
    <?php endif; ?>

    <?php include('footer.php') ?>
    <script src="js/bootstrap.bundle.min.js"></script>
</body>

</html>