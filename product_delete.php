<?php session_start();
include('connection.php');
error_reporting(E_ALL);
ini_set('display_errors', 1);

if(isset($_GET['id'])){
    $id = $_GET['id'];

    $conn->query("DELETE FROM products WHERE id=$id");
    $_SESSION['msg'] = '<div class="alert alert-success mt-3">Product deleted successfully!</div>';
    header("location: product.php");
}
?>