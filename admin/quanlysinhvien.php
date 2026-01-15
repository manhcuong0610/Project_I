<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý sinh viên</title>
    <link rel="stylesheet" href="../src/css/app.css"> <!-- Liên kết CSS file -->
    <style>
        .button,
        .table-button {
            display: inline-block;
            padding: 10px 20px;
            background-color: #333;
            /* Màu nền đen */
            color: white;
            /* Màu chữ trắng */
            text-decoration: none;
            /* Xóa gạch chân */
            border-radius: 5px;
            /* Bo tròn góc */
            font-weight: bold;
            /* Chữ đậm */
            transition: background-color 0.3s, transform 0.2s;
            /* Hiệu ứng */
            margin: 5px;
        }

        .button:hover,
        .table-button:hover {
            background-color: #444;
            /* Màu nền khi hover */
            transform: scale(1.05);
            /* Tăng kích thước nhẹ khi hover */
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        table th,
        table td {
            padding: 10px;
            text-align: center;
            border: 1px solid #ddd;
        }

        table th {
            background-color: #f4f4f4;
        }

        /* Căn chỉnh nút Thêm sinh viên ở giữa */
        .add-button-container {
            text-align: center;
            margin-top: 20px;
        }
    </style>
</head>

<body>
    <?php
    include_once "nav_bar.php";
    include_once "../connection.php";
    global $conn;
    ?>

    <div id="student-list" style="width: 90%; margin: 20px auto;">
        <h2 style="text-align: center; margin-bottom: 20px;">Danh sách sinh viên</h2>

        <!-- Form tìm kiếm -->
        <div style="text-align: center; margin-bottom: 20px;">
            <form method="GET" action="" style="display: inline-block;">
                <input type="text" name="search" placeholder="Tìm theo Tên hoặc MSSV..."
                    value="<?php echo htmlspecialchars($_GET['search'] ?? ''); ?>"
                    style="padding: 10px; width: 300px; border: 1px solid #ddd; border-radius: 5px;">
                <button type="submit" class="button">Tìm kiếm</button>
                <?php if (isset($_GET['search']) && $_GET['search'] !== ''): ?>
                    <a href="./quanlysinhvien.php" class="button" style="background-color: #666;">Hủy tìm</a>
                <?php endif; ?>
            </form>
        </div>

        <table>
            <thead>
                <tr>
                    <th>MSSV</th>
                    <th>Tên sinh viên</th>
                    <th>Ngày sinh</th>
                    <th>Email</th>
                    <th>Chức năng</th>
                </tr>
            </thead>
            <tbody>
                <?php
                require_once "../connection.php";

                $search = $_GET['search'] ?? '';
                $sql = "SELECT student_id, student_name, student_dob, email FROM student";
                $params = [];

                if ($search) {
                    $sql .= " WHERE student_name LIKE ? OR student_id LIKE ?";
                    $params = ["%$search%", "%$search%"];
                }

                $sql .= " ORDER BY student_id ASC";

                $students = db_query($sql, $params);

                if (count($students) > 0) {
                    foreach ($students as $row) {
                        echo "<tr>";
                        echo "<td>" . $row['student_id'] . "</td>";
                        echo "<td>" . $row['student_name'] . "</td>";
                        // Check if student_dob is a DateTime object
                        $dob = $row['student_dob'];
                        if ($dob instanceof DateTime) {
                            $dob_str = $dob->format('d-m-Y');
                        } else {
                            $dob_str = $dob; // Or handle formatting if it's a string
                        }
                        echo "<td>" . $dob_str . "</td>";
                        echo "<td>" . $row['email'] . "</td>";
                        echo "<td>";
                        echo "<a href='./cap_nhat_sinh_vien.php?student_id=" . $row['student_id'] . "' class='table-button'>Sửa</a> | ";
                        echo "<a href='./kqht_sinh_vien.php?student_id=" . $row['student_id'] . "' class='table-button'>Xem kết quả</a>";
                        echo "</td>";
                        echo "</tr>";
                    }
                } else {
                    echo "<tr><td colspan='5' style='text-align: center; padding: 20px;'>Không tìm thấy sinh viên nào.</td></tr>";
                }
                ?>
            </tbody>
        </table>
    </div>
    <div class="add-button-container">
        <a href="./them_sinh_vien.php" class="button">Thêm sinh viên</a>
    </div>
    <?php include_once "../footer.php"; ?>
</body>

</html>