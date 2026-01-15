<?php
session_start();
require_once "../connection.php";

// Lấy MSSV từ session hoặc URL
$student_id = $_SESSION['student_id'] ?? $_GET['student_id'] ?? null;

if (!$student_id) {
    echo "<div class='content' style='text-align: center; margin-top: 50px;'><p>Không tìm thấy thông tin sinh viên.</p><a href='./quanlysinhvien.php'>Quay lại</a></div>";
    exit;
}

// 1. Lấy thông tin sinh viên
$sql_info = "SELECT student_name, student_dob, email FROM student WHERE student_id = ?";
$student_info = db_fetch_one($sql_info, [$student_id]);
$student_name = $student_info['student_name'] ?? "Không xác định";

// 2. Tính điểm trung bình tích lũy (GPA)
$sql_gpa = "SELECT AVG(score) as gpa FROM transcript WHERE student_id = ?";
$res_gpa = db_fetch_one($sql_gpa, [$student_id]);
$gpa = floatval($res_gpa['gpa'] ?? 0);

// 3. Xếp loại
function get_curr_classification($score)
{
    if ($score >= 9.0)
        return 'Xuất sắc';
    if ($score >= 8.0)
        return 'Giỏi';
    if ($score >= 6.5)
        return 'Khá';
    if ($score >= 5.0)
        return 'Trung bình';
    return 'Yếu';
}

$classification = get_curr_classification($gpa);
$color = match ($classification) {
    'Xuất sắc' => '#48bb78',
    'Giỏi' => '#38b2ac',
    'Khá' => '#4299e1',
    'Trung bình' => '#ecc94b',
    default => '#f56565'
};

// 4. Xử lý bộ lọc kỳ học
$semester_id = $_POST['semester_id'] ?? '';
$results = [];

if ($semester_id) {
    $sql_results = "SELECT t.subject_id, s.subject_name, t.score, t.grade, t.status
            FROM transcript t
            JOIN subject s ON t.subject_id = s.subject_id
            WHERE t.student_id = ? AND t.semester_id = ?";
    $results = db_query($sql_results, [$student_id, $semester_id]);
}

// Lấy danh sách kỳ học sinh viên đã học để đổ vào dropdown
$sql_sems = "SELECT DISTINCT semester_id FROM transcript WHERE student_id = ?";
$semesters = db_query($sql_sems, [$student_id]);

?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kết quả học tập - <?php echo htmlspecialchars($student_name); ?></title>
    <link rel="stylesheet" href="../src/css/app.css">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f4f4f9;
        }

        .container {
            max-width: 1000px;
            margin: 0 auto;
            padding: 20px;
        }

        .stats-card {
            background: white;
            border-radius: 10px;
            padding: 30px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            text-align: center;
            margin-bottom: 30px;
            margin-top: 60px;
            /* Space for navbar */
        }

        .student-title {
            font-size: 1.5rem;
            color: #333;
            margin-bottom: 20px;
        }

        .gpa-display {
            font-size: 3rem;
            font-weight: bold;
            color: #2d3748;
            margin: 10px 0;
        }

        .classification-badge {
            display: inline-block;
            padding: 8px 20px;
            border-radius: 20px;
            color: white;
            font-weight: bold;
            font-size: 1.2rem;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
        }

        .filter-section {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
            margin-bottom: 20px;
            text-align: center;
        }

        select {
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 1rem;
            min-width: 200px;
        }

        button.btn-filter {
            padding: 10px 20px;
            background-color: #333;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 1rem;
            margin-left: 10px;
        }

        button.btn-filter:hover {
            background-color: #555;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
        }

        th,
        td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }

        th {
            background-color: #333;
            color: white;
        }

        .back-btn {
            display: inline-block;
            margin-bottom: 20px;
            color: #333;
            text-decoration: none;
            font-weight: bold;
        }

        .back-btn:hover {
            text-decoration: underline;
        }
    </style>
</head>

<body>

    <div class="container">
        <a href="./quanlysinhvien.php" class="back-btn">← Quay lại danh sách</a>

        <!-- Thẻ Tổng quan -->
        <div class="stats-card">
            <h2 class="student-title">Sinh viên: <?php echo htmlspecialchars($student_name); ?>
                (<?php echo htmlspecialchars($student_id); ?>)</h2>

            <div style="display: flex; justify-content: space-around; align-items: center; flex-wrap: wrap;">
                <div>
                    <div style="color: #666; font-size: 0.9rem; text-transform: uppercase; letter-spacing: 1px;">Điểm
                        Trung Bình Tích Lũy (GPA)</div>
                    <div class="gpa-display"><?php echo number_format($gpa, 2); ?></div>
                </div>

                <div>
                    <div
                        style="color: #666; font-size: 0.9rem; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 15px;">
                        Xếp Loại Học Lực</div>
                    <div class="classification-badge" style="background-color: <?php echo $color; ?>">
                        <?php echo $classification; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Bộ lọc -->
        <div class="filter-section">
            <form method="POST" action="">
                <label for="semester_id" style="font-weight: bold; margin-right: 10px;">Xem chi tiết kỳ học:</label>
                <select name="semester_id" id="semester_id">
                    <option value="">-- Chọn học kỳ --</option>
                    <?php foreach ($semesters as $sem): ?>
                        <option value="<?= $sem['semester_id'] ?>" <?= $sem['semester_id'] == $semester_id ? 'selected' : '' ?>>
                            <?= $sem['semester_id'] ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn-filter">Xem chi tiết</button>
            </form>
        </div>

        <!-- Kết quả chi tiết -->
        <?php if ($semester_id): ?>
            <div style="background: white; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); padding: 20px;">
                <h3 style="margin-top: 0; margin-bottom: 20px; border-bottom: 1px solid #eee; padding-bottom: 10px;">
                    Kết quả kỳ: <?php echo htmlspecialchars($semester_id); ?>
                </h3>

                <?php if (count($results) > 0): ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Mã môn</th>
                                <th>Tên môn học</th>
                                <th>Điểm</th>
                                <th>Điểm Chữ</th>
                                <th>Trạng thái</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($results as $row): ?>
                                <tr>
                                    <td><?= htmlspecialchars($row['subject_id']) ?></td>
                                    <td><?= htmlspecialchars($row['subject_name']) ?></td>
                                    <td style="font-weight: bold;"><?= number_format($row['score'], 1) ?></td>
                                    <td><?= htmlspecialchars($row['grade']) ?></td>
                                    <td>
                                        <?php
                                        $status_color = $row['status'] == 'Đạt' ? 'green' : 'red';
                                        echo "<span style='color: $status_color; font-weight: bold;'>" . htmlspecialchars($row['status']) . "</span>";
                                        ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p style="text-align: center; color: #666;">Không có dữ liệu điểm cho kỳ học này.</p>
                <?php endif; ?>
            </div>
        <?php endif; ?>

    </div>

    <?php include_once "../footer.php"; ?>
</body>

</html>