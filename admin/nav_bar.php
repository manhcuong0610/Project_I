<style>
    /* Đặt navbar cố định ở đầu trang */
    #navbar {
        position: fixed;
        /* Đảm bảo navbar luôn cố định */
        top: 0;
        left: 0;
        width: 100%;
        background-color: #333;
        /* Màu nền cho navbar */
        z-index: 1000;
        /* Đảm bảo navbar luôn nằm trên các phần tử khác */
        padding: 10px 0;
        /* Thêm padding cho navbar */
    }

    #menu_admin {
        list-style-type: none;
        margin: 0;
        padding: 0;
        display: flex;
        justify-content: center;
        /* Canh giữa các mục trong navbar */
    }

    #menu_admin li {
        margin-left: 20px;
    }

    #menu_admin a {
        color: #fff;
        text-decoration: none;
        font-size: 16px;
        padding: 10px;
        transition: background-color 0.3s;
    }

    #menu_admin a:hover {
        background-color: #555;
        border-radius: 5px;
    }

    /* Active link style */
    #menu_admin a.active {
        background-color: #4CAF50;
        /* Green highlight */
        border-radius: 5px;
        font-weight: bold;
    }

    /* Responsive */
    @media screen and (max-width: 768px) {
        #menu_admin {
            flex-direction: column;
            text-align: center;
        }

        #menu_admin li {
            margin-left: 0;
            margin-bottom: 10px;
        }
    }

    /* Thêm padding cho body để tránh navbar che mất nội dung */
    body {
        padding-top: 70px;
        /* Thêm khoảng cách phía trên body để không bị che bởi navbar */
    }
</style>

<?php
// Get current file name
$current_page = basename($_SERVER['PHP_SELF']);
?>

<nav id="navbar"
    style="position: fixed; top: 0; left: 0; width: 100%; background-color: #333; z-index: 1000; padding: 15px 0;">
    <div class="nav-container"
        style="display: flex; justify-content: center; overflow: visible; background: transparent !important;">
        <ul id="menu_admin" style="list-style: none; display: flex; margin: 0; padding: 0; gap: 20px;">
            <li><a href="./index.php"
                    style="color: #fff; text-decoration: none; padding: 10px 15px; display: block; font-size: 16px;"
                    class="<?= $current_page == 'index.php' ? 'active' : '' ?>">Thống kê</a></li>
            <li><a href="./quanlysinhvien.php"
                    style="color: #fff; text-decoration: none; padding: 10px 15px; display: block; font-size: 16px;"
                    class="<?= ($current_page == 'quanlysinhvien.php' || $current_page == 'kqht_sinh_vien.php') ? 'active' : '' ?>">Quản
                    lý sinh viên</a></li>
            <li><a href="./quanlygiangvien.php"
                    style="color: #fff; text-decoration: none; padding: 10px 15px; display: block; font-size: 16px;"
                    class="<?= $current_page == 'quanlygiangvien.php' ? 'active' : '' ?>">Quản lý giảng viên</a>
            </li>
            <li><a href="./quanlyhocki.php"
                    style="color: #fff; text-decoration: none; padding: 10px 15px; display: block; font-size: 16px;"
                    class="<?= $current_page == 'quanlyhocki.php' ? 'active' : '' ?>">Quản lý học kỳ</a></li>
            <li><a href="./quanlymonhoc.php"
                    style="color: #fff; text-decoration: none; padding: 10px 15px; display: block; font-size: 16px;"
                    class="<?= $current_page == 'quanlymonhoc.php' ? 'active' : '' ?>">Quản lý môn học</a></li>
            <li><a href="../logout.php"
                    style="color: #fff; text-decoration: none; padding: 10px 15px; display: block; font-size: 16px;">Đăng
                    xuất</a></li>
        </ul>
    </div>
</nav>