<?php
include('connection.php');
error_reporting(1);
session_start();
$error_msg = "";
?>
<!DOCTYPE html>
<html lang="en">

<head>

    <title>REGISTER</title>
    <?php include ('head.php') ?>
</head>

<body class="bg-light">
    <!-- nav bar -->
    <?php include("navbar.php") ?>

    <?php
    if (isset($_POST['register'])) {
        $username = $_POST['username'];
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

        $stmt = $conn->query("SELECT * FROM users WHERE username='$username'");
        if ($stmt->num_rows > 0) {
            $error_msg = "User already exists!"; 
        } else {
            $user = $conn->prepare("INSERT INTO users(username,password) VALUES (?,?)");
            $user->bind_param("ss", $username, $password);

            if ($user->execute()) {
                $registration_success = true;
            } else {
                $error_msg = "Registration failed. Try again.";
            }
        }
    }
    ?>


    <div class="container-fluid">
        <!-- register form -->
        <div class="row min-vh-100">
            <div class="col-12 d-flex align-items-center justify-content-center" id="register">
                <div class="auth-card w-100 p-4 p-md-5" style="max-width: 450px;">
                    <div class="mb-5">
                        <a href="index.php" class="text-decoration-none mb-4 d-inline-block text-danger fw-bold">
                            <i class="bi bi-arrow-left me-2"></i> Back to Home
                        </a>
                        <h2 class="fw-bold text-danger">Register</h2>
                    </div>

                    <form method="post">
                        <div class="mb-3">
                            <label class="form-label small fw-bold text-secondary">User Name</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0"><i class="bi bi-envelope text-secondary"></i></span>
                                <input type="text" class="form-control bg-light border-start-0 ps-0" placeholder="Enter Your Name" required name="username">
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

                        <button type="submit" class="btn btn-danger w-100 py-3 mb-4" name="register">
                            Join the crew 🤜🤛
                        </button>

                        <div class="text-center">
                            <p class="small text-secondary">Already have an account?
                                <a href="login.php" class="fw-bold text-danger text-decoration-none">Enter the vault</a>
                            </p>
                        </div>
                        <?php if ($error_msg != ""): ?>
                            <div class="alert alert-danger" role="alert">
                                <?php echo $error_msg; ?>
                            </div>
                        <?php endif; ?>
                    </form>
                </div>
            </div>


        </div>
    </div>

    <!-- registration success modal box -->
    <?php if (!empty($registration_success)): ?>
        <div class="modal fade" id="successModal" tabindex="-1" data-bs-backdrop="static">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content bg-black text-white border-danger">
                    <div class="modal-header border-0">
                        <h5 class="modal-title text-danger">Registration Success!</h5>
                    </div>
                    <div class="modal-body">
                        <p>Welcome to the crew! Your account has been created. Would you like to log in now?</p>
                    </div>
                    <div class="modal-footer border-0">
                        <a href="index.php" class="btn btn-outline-danger">Later</a>
                        <a href="login.php" class="btn btn-danger">Login Now</a>
                    </div>
                </div>
            </div>
        </div>

        <script>
            document.addEventListener("DOMContentLoaded", function() {
                var myModal = new bootstrap.Modal(document.getElementById('successModal'));
                myModal.show();
            });
        </script>
    <?php endif; ?>
    <?php include('footer.php') ?>
    <script src="js/bootstrap.bundle.min.js"></script>
</body>

</html>