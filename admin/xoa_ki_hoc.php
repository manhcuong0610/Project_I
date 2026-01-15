<?php
session_start();
include_once "nav_bar.php";
require_once "../connection.php";

$message = "";

if (isset($_GET['semester_id'])) {
    $semester_id = $_GET['semester_id'];

    // 1. Kiểm tra xem có lớp học nào đang mở trong kỳ này không
    $sql_check = "SELECT COUNT(*) as count FROM class WHERE semester_id = ?";
    $check_res = db_fetch_one($sql_check, [$semester_id]);

    if ($check_res['count'] > 0) {
        $message = "Không thể xóa học kỳ này vì đã có " . $check_res['count'] . " lớp học đang mở.";
    } else {
        // 2. Nếu không có, tiến hành xóa
        $sql_delete = "DELETE FROM semester WHERE semester_id = ?";
        // db_execute trả về kết quả query, với sqlsrv cần check logic khác nếu helper k trả về true/false
        // Helper db_execute hiện tại dùng sqlsrv_query trực tiếp
        $stmt = sqlsrv_query($conn, $sql_delete, [$semester_id]);

        if ($stmt) {
            $message = "Xóa học kỳ thành công!";
        } else {
            $message = "Lỗi khi xóa: " . print_r(sqlsrv_errors(), true);
        }
    }
} else {
    $message = "Không tìm thấy mã học kỳ để xóa.";
}
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Xóa học kỳ</title>
    <link rel="stylesheet" href="../src/css/app.css">
    <style>
        .container {
            max-width: 600px;
            margin: 50px auto;
            padding: 20px;
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            text-align: center;
        }

        .message {
            font-size: 1.2em;
            margin-bottom: 20px;
            color: #333;
        }

        .back-btn {
            display: inline-block;
            padding: 10px 20px;
            background-color: #333;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            font-weight: bold;
        }

        .back-btn:hover {
            background-color: #555;
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="message">
            <?php echo htmlspecialchars($message); ?>
        </div>
        <a href="quanlyhocki.php" class="back-btn">Quay lại danh sách học kỳ</a>
    </div>
    <?php include_once "../footer.php"; ?>
</body>

</html>