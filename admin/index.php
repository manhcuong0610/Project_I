<?php session_start(); ?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Trang quản lý</title>
    <link rel="stylesheet" href="../src/css/app.css">
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f4f9;
            margin: 0;
            padding: 0;
        }

        main {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: flex-start;
            /* Corrected: Align to top */
            min-height: 100vh;
            text-align: center;
            padding: 60px 20px 20px 20px;
            /* Added top padding to clear fixed navbar */
        }

        h1 {
            font-size: 2.5em;
            margin-bottom: 20px;
            color: #333;
        }

        .content {
            background-color: #ffffff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            max-width: 800px;
            width: 100%;
            margin-top: 0px;
            /* Reduced margin top */
        }

        .content p {
            font-size: 1.2em;
            line-height: 1.6;
            color: #555;
        }

        .content ul {
            list-style-type: none;
            padding: 0;
            margin: 20px 0;
        }

        .content ul li {
            font-size: 1.2em;
            padding: 5px 0;
            color: #555;
        }

        .content ul li::before {
            content: "✔️";
            margin-right: 10px;
        }
    </style>
</head>

<body>
    <?php
    include_once "./nav_bar.php"; ?>

    <main>

        <?php
        require_once "../connection.php";

        // --- 1. LẤY DỮ LIỆU CHO BỘ LỌC ---
        // Lấy danh sách học kỳ
        $sql_sem_list = "SELECT semester_id, semester_name FROM semester ORDER BY begin_date DESC";
        $semesters = db_query($sql_sem_list);

        // Lấy danh sách môn học
        $sql_subj_list = "SELECT subject_id, subject_name FROM [subject] ORDER BY subject_name";
        $subjects = db_query($sql_subj_list);

        // --- 2. XỬ LÝ BỘ LỌC ĐÃ CHỌN ---
        // Mặc định chọn học kỳ đang diễn ra hoặc học kỳ mới nhất
        $filter_semester = isset($_GET['semester_id']) ? $_GET['semester_id'] : '';
        if (empty($filter_semester)) {
            // Tìm học kỳ đang diễn ra
            $sql_current_sem = "SELECT TOP 1 semester_id FROM semester WHERE status = N'Đang diễn ra'";
            $current_sem = db_fetch_one($sql_current_sem);
            if ($current_sem) {
                $filter_semester = $current_sem['semester_id'];
            } else if (!empty($semesters)) {
                // Nếu không có đang diễn ra, lấy cái mới nhất
                $filter_semester = $semesters[0]['semester_id'];
            }
        }

        $filter_subject = isset($_GET['subject_id']) ? $_GET['subject_id'] : '';

        // Lấy tên để hiển thị tiêu đề
        $display_sem_name = "Chưa chọn";
        foreach ($semesters as $sem) {
            if ($sem['semester_id'] == $filter_semester) {
                $display_sem_name = $sem['semester_name'];
                break;
            }
        }

        $display_subj_name = "Tất cả môn học";
        if (!empty($filter_subject)) {
            foreach ($subjects as $subj) {
                if ($subj['subject_id'] == $filter_subject) {
                    $display_subj_name = $subj['subject_name'];
                    break;
                }
            }
        }

        ?>

        <!-- FORM BỘ LỌC -->
        <div class="content" style="max-width: 1000px; margin-bottom: 20px;">
            <form method="GET" action=""
                style="display: flex; gap: 20px; align-items: center; justify-content: center;">
                <div>
                    <label for="semester_id" style="font-weight: bold;">Học kỳ:</label>
                    <select name="semester_id" id="semester_id"
                        style="padding: 8px; border-radius: 4px; border: 1px solid #ddd;">
                        <?php foreach ($semesters as $sem): ?>
                            <option value="<?= $sem['semester_id'] ?>" <?= $sem['semester_id'] == $filter_semester ? 'selected' : '' ?>>
                                <?= $sem['semester_name'] ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="subject_id" style="font-weight: bold;">Môn học:</label>
                    <select name="subject_id" id="subject_id"
                        style="padding: 8px; border-radius: 4px; border: 1px solid #ddd;">
                        <option value="">-- Tất cả môn học --</option>
                        <?php foreach ($subjects as $subj): ?>
                            <option value="<?= $subj['subject_id'] ?>" <?= $subj['subject_id'] == $filter_subject ? 'selected' : '' ?>>
                                <?= $subj['subject_name'] ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit"
                    style="padding: 8px 15px; background-color: #333; color: white; border: none; border-radius: 4px; cursor: pointer;">Lọc
                    Thống Kê</button>
            </form>
        </div>

        <?php
        if ($filter_semester) {
            // --- 3. TÍNH TOÁN THỐNG KÊ ---
        
            // Query params cơ bản
            $params = [$filter_semester];

            // Xây dựng điều kiện SQL phụ thuộc vào subject
            $subject_condition_enroll = "";
            $subject_condition_score = "";

            if (!empty($filter_subject)) {
                $subject_condition_enroll = "AND c.subject_id = ?";
                $subject_condition_score = "AND c.subject_id = ?";
                $params[] = $filter_subject; // Thêm subject_id vào params
            }

            // 3.1 Tổng sinh viên
            $sql_total = "SELECT COUNT(DISTINCT e.student_id) as total 
                      FROM enroll e 
                      JOIN class c ON e.class_id = c.class_id 
                      WHERE c.semester_id = ? " . $subject_condition_enroll;

            $res_total = db_fetch_one($sql_total, $params);
            $total_students = $res_total['total'] ?? 0;

            // 3.2 Thống kê xếp loại & Danh sách sinh viên
            // Join thêm bảng student để lấy tên
            $sql_scores = "SELECT t.student_id, st.student_name, AVG(t.score) as avg_score
                       FROM transcript t
                       JOIN class c ON t.class_id = c.class_id
                       JOIN student st ON t.student_id = st.student_id
                       WHERE c.semester_id = ? " . $subject_condition_score . "
                       GROUP BY t.student_id, st.student_name
                       ORDER BY avg_score DESC"; // Sắp xếp điểm cao xuống thấp
        
            $scores = db_query($sql_scores, $params);

            $stats = [
                'Xuất sắc' => 0, // >= 9.0
                'Giỏi' => 0,     // 8.0 - 8.9
                'Khá' => 0,      // 6.5 - 7.9
                'Trung bình' => 0, // 5.0 - 6.4
                'Yếu' => 0       // < 5.0
            ];

            // Hàm helper để xác định xếp loại (dùng cho cả loop chart và loop table)
            function get_classification($score)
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

            foreach ($scores as $s) {
                $avg = floatval($s['avg_score']);
                $stats[get_classification($avg)]++;
            }
            ?>

            <div class="content" style="max-width: 1000px;">
                <h2>📊 Thống kê: <?php echo htmlspecialchars($display_sem_name); ?></h2>
                <?php if (!empty($filter_subject)): ?>
                    <h4 style="margin-top: -10px; color: #666;"><?php echo htmlspecialchars($display_subj_name); ?></h4>
                <?php endif; ?>

                <div style="display: flex; justify-content: space-around; margin-top: 30px; flex-wrap: wrap;">
                    <!-- Thẻ Tổng số sinh viên -->
                    <div
                        style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; border-radius: 10px; width: 200px; text-align: center; margin-bottom: 20px;">
                        <h3 style="margin: 0; font-size: 1.2rem;">Tổng sinh viên</h3>
                        <p style="font-size: 3rem; margin: 10px 0; font-weight: bold;"><?php echo $total_students; ?></p>
                        <span style="font-size: 0.9rem;">sinh viên</span>
                    </div>

                    <!-- Bảng thống kê xếp loại (Biểu đồ) -->
                    <div
                        style="flex-grow: 1; margin-left: 20px; background: white; padding: 20px; border-radius: 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
                        <h3 style="text-align: center; color: #333; margin-top: 0;">Phân loại học lực</h3>
                        <div
                            style="display: flex; justify-content: space-between; align-items: flex-end; height: 150px; padding-top: 20px;">
                            <?php
                            $colors = [
                                'Xuất sắc' => '#48bb78', // Green
                                'Giỏi' => '#38b2ac',     // Teal
                                'Khá' => '#4299e1',      // Blue
                                'Trung bình' => '#ecc94b', // Yellow
                                'Yếu' => '#f56565'       // Red
                            ];
                            $max_val = max($stats) > 0 ? max($stats) : 1;

                            foreach ($stats as $label => $count):
                                $height = ($count / $max_val) * 100;
                                $height = $height < 10 ? 10 : $height; // Chiều cao tối thiểu
                                ?>
                                <div style="text-align: center; width: 18%;">
                                    <div style="font-weight: bold; margin-bottom: 5px; color: #555;"><?php echo $count; ?></div>
                                    <div
                                        style="height: <?php echo $height; ?>px; background-color: <?php echo $colors[$label]; ?>; border-radius: 5px 5px 0 0; transition: height 0.5s;">
                                    </div>
                                    <div style="margin-top: 10px; font-size: 0.9rem; font-weight: 500;"><?php echo $label; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Danh sách chi tiết sinh viên -->
            <div class="content" style="max-width: 1000px; margin-top: 30px;">
                <h3 style="text-align: center; color: #333; margin-bottom: 20px;">Danh sách chi tiết</h3>
                <div style="max-height: 400px; overflow-y: auto; border: 1px solid #ddd;">
                    <table style="width: 100%; border-collapse: collapse;">
                        <thead style="position: sticky; top: 0; background-color: #333; color: white; z-index: 1;">
                            <tr>
                                <th style="padding: 12px; text-align: left; border: 1px solid #ddd;">MSSV</th>
                                <th style="padding: 12px; text-align: left; border: 1px solid #ddd;">Họ tên</th>
                                <th style="padding: 12px; text-align: center; border: 1px solid #ddd;">
                                    <?php echo empty($filter_subject) ? "Điểm trung bình" : "Điểm tổng kết"; ?>
                                </th>
                                <th style="padding: 12px; text-align: center; border: 1px solid #ddd;">Xếp loại</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($scores) > 0): ?>
                                <?php foreach ($scores as $s):
                                    $avg = floatval($s['avg_score']);
                                    $classification = get_classification($avg);
                                    $color = $colors[$classification];
                                    ?>
                                    <tr style="border-bottom: 1px solid #ddd; background-color: white;">
                                        <td style="padding: 10px; border: 1px solid #ddd;">
                                            <?php echo htmlspecialchars($s['student_id']); ?>
                                        </td>
                                        <td style="padding: 10px; border: 1px solid #ddd;">
                                            <?php echo htmlspecialchars($s['student_name']); ?>
                                        </td>
                                        <td style="padding: 10px; text-align: center; border: 1px solid #ddd; font-weight: bold;">
                                            <?php echo number_format($avg, 2); ?>
                                        </td>
                                        <td
                                            style="padding: 10px; text-align: center; border: 1px solid #ddd; color: <?php echo $color; ?>; font-weight: bold;">
                                            <?php echo $classification; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4"
                                        style="padding: 20px; text-align: center; border: 1px solid #ddd; background-color: white;">
                                        Chưa có dữ
                                        liệu điểm.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        <?php } ?>
    </main>

    <?php include_once "../footer.php"; ?>
</body>

</html>