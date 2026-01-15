<?php
session_start();

if (isset($_POST["submit"])) {
    require_once("../connection.php"); // Load kết nối SQL Server

    $username = $_POST['username'];
    $password = $_POST['password'];

    // Trong SQL Server, 'user' là từ khóa, nên phải dùng [user]
    $sql = "SELECT * FROM [user] WHERE username = ?";

    // Sử dụng helper function db_fetch_one đã định nghĩa trong connection.php
    $user = db_fetch_one($sql, [$username]);

    if ($user) {
        if ($password === $user['password']) {
            // Chỉ cho phép admin đăng nhập
            if ($user['role'] !== 'admin') {
                echo "<script>alert('Chỉ có Admin mới được phép đăng nhập!'); window.location.href='../login.php';</script>";
                exit();
            }

            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['username'] = $user['username'];

            // Chuyển hướng đến trang admin
            header("Location: ../admin/index.php");
            exit();
        } else {
            echo "<script>alert('Sai mật khẩu'); window.location.href='../login.php';</script>";
        }
    } else {
        echo "<script>alert('Sai tên đăng nhập'); window.location.href='../login.php';</script>";
    }
}
?>