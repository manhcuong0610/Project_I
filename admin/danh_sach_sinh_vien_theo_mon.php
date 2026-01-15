<?php
session_start();
require_once "../connection.php";

$subject_id = $_GET['subject_id'] ?? $_POST['subject_id'] ?? '';

if (!$subject_id) {
    echo "Không tìm thấy môn học.";
    exit;
}

// XỬ LÝ POST: Thêm điểm
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] == 'add_score') {
    $p_student_id = $_POST['student_id'];
    $p_semester_id = $_POST['semester_id'];
    $p_score = floatval($_POST['score']);

    // Tính Grade và Status
    $grade = '';
    if ($p_score >= 9.0)
        $grade = 'A+';
    elseif ($p_score >= 8.5)
        $grade = 'A';
    elseif ($p_score >= 8.0)
        $grade = 'B+';
    elseif ($p_score >= 7.0)
        $grade = 'B';
    elseif ($p_score >= 6.0)
        $grade = 'C+';
    elseif ($p_score >= 5.5)
        $grade = 'C';
    elseif ($p_score >= 5.0)
        $grade = 'D+';
    elseif ($p_score >= 4.0)
        $grade = 'D';
    else
        $grade = 'F';

    $status = ($p_score >= 4.0) ? 'Đạt' : 'Không đạt';


    // Tìm class_id từ bảng class dựa trên subject_id và semester_id
    $sql_find_class = "SELECT TOP 1 class_id FROM class WHERE subject_id = ? AND semester_id = ?";
    $class_row = db_fetch_one($sql_find_class, [$subject_id, $p_semester_id]);

    // Nếu không tìm thấy class, tự động tạo một class mới
    if (!$class_row) {
        // Tạo class_id tự động (format: AUTO + timestamp cuối)
        $auto_class_id = 'A' . substr(time(), -6);

        // Insert class mới (không có teacher_id)
        $sql_create_class = "INSERT INTO class (subject_id, semester_id, class_id, teacher_id) VALUES (?, ?, ?, NULL)";
        $stmt_create = sqlsrv_query($conn, $sql_create_class, [$subject_id, $p_semester_id, $auto_class_id]);

        if ($stmt_create) {
            $p_class_id = $auto_class_id;
        } else {
            echo "<script>alert('Lỗi tạo lớp học tự động!');</script>";
            $p_class_id = null;
        }
    } else {
        $p_class_id = $class_row['class_id'];
    }

    // Nếu có class_id, tiến hành thêm/cập nhật điểm
    if ($p_class_id) {
        // Kiểm tra xem đã có bản ghi trong transcript chưa
        $check_sql = "SELECT COUNT(*) as c FROM transcript WHERE student_id = ? AND class_id = ?";
        $exists = db_fetch_one($check_sql, [$p_student_id, $p_class_id]);

        if ($exists['c'] > 0) {
            // Update
            $sql_update = "UPDATE transcript SET score = ?, grade = ?, status = ? WHERE student_id = ? AND class_id = ?";
            $stmt_up = sqlsrv_query($conn, $sql_update, [$p_score, $grade, $status, $p_student_id, $p_class_id]);
            if ($stmt_up)
                echo "<script>alert('Cập nhật điểm thành công!');</script>";
            else
                echo "<script>alert('Lỗi cập nhật!');</script>";
        } else {
            // Insert với đầy đủ class_id
            $sql_insert = "INSERT INTO transcript (student_id, class_id, semester_id, subject_id, score, grade, status) VALUES (?, ?, ?, ?, ?, ?, ?)";
            $stmt_in = sqlsrv_query($conn, $sql_insert, [$p_student_id, $p_class_id, $p_semester_id, $subject_id, $p_score, $grade, $status]);
            if ($stmt_in)
                echo "<script>alert('Thêm điểm thành công!');</script>";
            else
                echo "<script>alert('Lỗi thêm điểm: " . print_r(sqlsrv_errors(), true) . "');</script>";
        }
    }
}

// Lấy thông tin môn học
$sql_subject = "SELECT subject_name FROM [subject] WHERE subject_id = ?";
$subject = db_fetch_one($sql_subject, [$subject_id]);
$subject_name = $subject['subject_name'] ?? $subject_id;

// Lấy danh sách sinh viên đã học môn này
$sql_list = "SELECT st.student_id, st.student_name, t.score
             FROM transcript t
             JOIN student st ON t.student_id = st.student_id
             WHERE t.subject_id = ?
             ORDER BY t.score DESC";

$students = db_query($sql_list, [$subject_id]);

// Hàm xếp loại (giống admin/index.php)
function get_classification($avg)
{
    if ($avg >= 9.0)
        return 'Xuất sắc';
    if ($avg >= 8.0)
        return 'Giỏi';
    if ($avg >= 7.0)
        return 'Khá';
    if ($avg >= 5.0)
        return 'Trung bình';
    return 'Yếu';
}

$colors = [
    'Xuất sắc' => '#2f855a', // Green-700
    'Giỏi' => '#38a169',     // Green-500
    'Khá' => '#3182ce',      // Blue-500
    'Trung bình' => '#d69e2e', // Yellow-500
    'Yếu' => '#e53e3e',      // Red-500
];
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Danh sách sinh viên -
        <?php echo htmlspecialchars($subject_name); ?>
    </title>
    <link rel="stylesheet" href="../src/css/app.css">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f4f4f9;
            padding-top: 70px;
            /* Khoảng cách cho navbar cố định */
        }

        .container {
            max-width: 1000px;
            margin: 20px auto;
            padding: 20px;
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        h2 {
            text-align: center;
            color: #333;
        }

        .back-link {
            display: inline-block;
            margin-bottom: 20px;
            color: #333;
            text-decoration: none;
            font-weight: bold;
        }

        .back-link:hover {
            text-decoration: underline;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        th,
        td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }

        th {
            background-color: #333;
            color: white;
            text-align: center;
        }

        td {
            text-align: center;
        }
    </style>
</head>

<body>

    <?php include_once "nav_bar.php"; ?>

    <div class="container">
        <a href="./quanlymonhoc.php" class="back-link">← Quay lại danh sách môn học</a>

        <h2>Danh sách sinh viên - <?php echo htmlspecialchars($subject_name); ?></h2>
        <p style="text-align: center; color: #666;">Mã môn: <?php echo htmlspecialchars($subject_id); ?></p>

        <!-- Bộ lọc học kỳ -->
        <div style="text-align: center; margin-bottom: 20px;">
            <form method="GET" action="">
                <input type="hidden" name="subject_id" value="<?php echo htmlspecialchars($subject_id); ?>">
                <label for="semester_id" style="font-weight: bold;">Chọn lọc theo kỳ:</label>
                <select name="semester_id" id="semester_id" onchange="this.form.submit()"
                    style="padding: 5px; margin-left: 10px;">
                    <option value="">-- Tất cả các kỳ --</option>
                    <?php
                    // Lấy danh sách kỳ học
                    $sql_sems = "SELECT semester_id, semester_name FROM semester ORDER BY begin_date DESC";
                    $semesters = db_query($sql_sems);
                    $selected_sem = $_GET['semester_id'] ?? '';

                    foreach ($semesters as $sem) {
                        $selected = ($sem['semester_id'] == $selected_sem) ? 'selected' : '';
                        echo "<option value='" . htmlspecialchars($sem['semester_id']) . "' $selected>" . htmlspecialchars($sem['semester_name']) . "</option>";
                    }
                    ?>
                </select>
            </form>
        </div>

        <table>
            <thead>
                <tr>
                    <th>MSSV</th>
                    <th>Họ tên</th>
                    <th>Học kỳ</th>
                    <th>Điểm số</th>
                    <th>Xếp loại</th>
                </tr>
            </thead>
            <tbody>
                <?php
                // Logic truy vấn với bộ lọc
                $params = [$subject_id];
                $sql_list = "SELECT st.student_id, st.student_name, t.score, t.semester_id
                             FROM transcript t
                             JOIN student st ON t.student_id = st.student_id
                             WHERE t.subject_id = ?";

                if ($selected_sem) {
                    $sql_list .= " AND t.semester_id = ?";
                    $params[] = $selected_sem;
                }

                $sql_list .= " ORDER BY t.score DESC";
                $students = db_query($sql_list, $params);

                if (count($students) > 0):
                    foreach ($students as $row):
                        $score = floatval($row['score']);
                        $classification = get_classification($score);
                        $color = $colors[$classification] ?? 'black';
                        ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['student_id']); ?></td>
                            <td style="text-align: left; padding-left: 20px;">
                                <?php echo htmlspecialchars($row['student_name']); ?>
                            </td>
                            <td><?php echo htmlspecialchars($row['semester_id']); ?></td>
                            <td style="font-weight: bold;"><?php echo number_format($score, 1); ?></td>
                            <td style="font-weight: bold; color: <?php echo $color; ?>;"><?php echo $classification; ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5" style="padding: 20px;">Chưa có dữ liệu sinh viên cho môn
                            này<?php echo $selected_sem ? " trong kỳ $selected_sem" : ""; ?>.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Phần Thêm sinh viên / Nhập điểm -->
    <div class="container" style="margin-top: 30px;">
        <h3 style="text-align: center; color: #333;">Nhập điểm sinh viên mới vào môn này</h3>

        <!-- Form tìm kiếm sinh viên -->
        <div style="text-align: center; margin-bottom: 20px;">
            <form method="GET" action="">
                <input type="hidden" name="subject_id" value="<?php echo htmlspecialchars($subject_id); ?>">
                <!-- Giữ lại semester_id nếu có -->
                <?php if ($selected_sem): ?>
                    <input type="hidden" name="semester_id" value="<?php echo htmlspecialchars($selected_sem); ?>">
                <?php endif; ?>

                <input type="text" name="add_search" placeholder="Nhập Tên hoặc MSSV..."
                    value="<?php echo htmlspecialchars($_GET['add_search'] ?? ''); ?>"
                    style="padding: 10px; width: 300px; border: 1px solid #ddd; border-radius: 5px;">
                <button type="submit" class="button"
                    style="background-color: #333; color: white; padding: 10px 20px; text-decoration: none; border: none; border-radius: 5px; font-weight: bold; cursor: pointer;">Tìm
                    sinh viên</button>
            </form>
        </div>

        <?php
        $add_search = $_GET['add_search'] ?? '';
        if ($add_search):
            // Tìm sinh viên
            $sql_find = "SELECT TOP 10 student_id, student_name, student_dob FROM student 
                         WHERE student_name LIKE ? OR student_id LIKE ?
                         ORDER BY student_name";
            $search_results = db_query($sql_find, ["%$add_search%", "%$add_search%"]);
            ?>
            <?php if (count($search_results) > 0): ?>
                <table style="margin-top: 10px;">
                    <thead>
                        <tr>
                            <th>MSSV</th>
                            <th>Họ tên</th>
                            <th>Ngày sinh</th>
                            <th>Nhập điểm</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($search_results as $s): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($s['student_id']); ?></td>
                                <td><?php echo htmlspecialchars($s['student_name']); ?></td>
                                <td>
                                    <?php
                                    $dob = $s['student_dob'];
                                    echo ($dob instanceof DateTime) ? $dob->format('d-m-Y') : $s['student_dob'];
                                    ?>
                                </td>
                                <td>
                                    <form method="POST" action=""
                                        style="display: flex; justify-content: center; align-items: center; gap: 10px;">
                                        <input type="hidden" name="action" value="add_score">
                                        <input type="hidden" name="student_id"
                                            value="<?php echo htmlspecialchars($s['student_id']); ?>">
                                        <input type="hidden" name="subject_id" value="<?php echo htmlspecialchars($subject_id); ?>">

                                        <!-- Chọn kỳ học -->
                                        <select name="semester_id" required
                                            style="padding: 5px; border-radius: 4px; border: 1px solid #ddd;">
                                            <option value="">-- Chọn kỳ --</option>
                                            <?php foreach ($semesters as $sem):
                                                $is_sel = ($sem['semester_id'] == $selected_sem) ? 'selected' : '';
                                                ?>
                                                <option value="<?php echo $sem['semester_id']; ?>" <?php echo $is_sel; ?>>
                                                    <?php echo $sem['semester_id']; ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>

                                        <!-- Nhập điểm -->
                                        <input type="number" name="score" step="0.1" min="0" max="10" placeholder="Điểm (0-10)"
                                            required style="width: 80px; padding: 5px; border-radius: 4px; border: 1px solid #ddd;">

                                        <button type="submit"
                                            style="background-color: #28a745; color: white; border: none; padding: 5px 15px; border-radius: 4px; cursor: pointer; font-weight: bold;">Lưu</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p style="text-align: center;">Không tìm thấy sinh viên nào khớp với từ khoá
                    "<?php echo htmlspecialchars($add_search); ?>".</p>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <?php include_once "../footer.php"; ?>

</body>

</html>