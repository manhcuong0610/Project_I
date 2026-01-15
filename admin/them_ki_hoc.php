<?php
session_start();
include_once "nav_bar.php";
include_once "../connection.php";
global $conn;

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $semester_id = $_POST['semester_id'];
    $semester_name = $_POST['semester_name'];
    $begin_date = $_POST['begin_date'];
    $end_date = $_POST['end_date'];
    $status = $_POST['status'];

    // Kiểm tra nếu trạng thái là "Đang diễn ra"
    if ($status === "Đang diễn ra") {
        $checkSql = "SELECT COUNT(*) as count FROM semester WHERE status = N'Đang diễn ra'";
        $checkStmt = sqlsrv_query($conn, $checkSql);
        if ($checkStmt === false) {
            die(print_r(sqlsrv_errors(), true));
        }
        $row = sqlsrv_fetch_array($checkStmt, SQLSRV_FETCH_ASSOC);
        if ($row['count'] > 0) {
            echo "<script>alert('Lỗi: Chỉ được phép có tối đa 1 kỳ học đang diễn ra. Vui lòng kiểm tra lại!');</script>";
        } else {
            // Truy vấn thêm kỳ học
            $sql = "INSERT INTO semester (semester_id, semester_name, begin_date, end_date, status) VALUES (?, ?, ?, ?, ?)";
            $params = array($semester_id, $semester_name, $begin_date, $end_date, $status);
            $stmt = sqlsrv_prepare($conn, $sql, $params);

            if (sqlsrv_execute($stmt)) {
                echo "<script>alert('Thêm kỳ học thành công!'); window.location.href='quanlyhocki.php';</script>";
            } else {
                echo "<p>Lỗi: " . print_r(sqlsrv_errors(), true) . "</p>";
            }
            sqlsrv_free_stmt($stmt);
        }
        sqlsrv_free_stmt($checkStmt);
    } else {
        // Truy vấn thêm kỳ học
        $sql = "INSERT INTO semester (semester_id, semester_name, begin_date, end_date, status) VALUES (?, ?, ?, ?, ?)";
        $params = array($semester_id, $semester_name, $begin_date, $end_date, $status);
        $stmt = sqlsrv_prepare($conn, $sql, $params);

        if (sqlsrv_execute($stmt)) {
            echo "<script>alert('Thêm kỳ học thành công!'); window.location.href='quanlyhocki.php';</script>";
        } else {
            echo "<p>Lỗi: " . print_r(sqlsrv_errors(), true) . "</p>";
        }
        sqlsrv_free_stmt($stmt);
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Thêm kỳ học</title>
    <link rel="stylesheet" href="../src/css/form.css"> <!-- Liên kết file CSS -->

</head>

<body>
    <div class="form-container">

        <form method="POST" action="">
            <label for="semester_id">Mã kỳ học:</label>
            <input type="text" id="semester_id" name="semester_id" placeholder="Nhập mã kỳ học" required>
            <br><br>
            <label for="semester_name">Tên kỳ học:</label>
            <input type="text" id="semester_name" name="semester_name" placeholder="Nhập tên kỳ học" required>
            <br><br>
            <label for="begin_date">Ngày bắt đầu:</label>
            <input type="date" id="begin_date" name="begin_date" required>
            <br><br>
            <label for="end_date">Ngày kết thúc:</label>
            <input type="date" id="end_date" name="end_date" required>
            <br><br>
            <label for="status">Trạng thái:</label>
            <select id="status" name="status" required>
                <option value="Mở đăng ký">Mở đăng ký</option>
                <option value="Đang diễn ra">Đang diễn ra</option>
                <option value="Đã diễn ra">Đã diễn ra</option>
            </select>
            <br><br>
            <button type="submit">Thêm kỳ học</button>
        </form>
    </div>
    <?php include_once "../footer.php"; ?>
</body>

</html>