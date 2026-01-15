<?php
/**
 * Test Database Connection
 * Chạy file này để kiểm tra kết nối SQL Server
 */

echo "<h2>🔍 Kiểm tra kết nối SQL Server</h2>";

// Bước 1: Kiểm tra driver
echo "<h3>1. Kiểm tra Driver SQLSRV</h3>";
if (extension_loaded('sqlsrv')) {
    echo "✅ Driver SQLSRV đã được cài đặt!<br>";
} else {
    echo "❌ Driver SQLSRV chưa được cài đặt!<br>";
    echo "<p><strong>Hướng dẫn cài đặt:</strong></p>";
    echo "<ol>";
    echo "<li>Tải driver từ: <a href='https://github.com/microsoft/msphpsql/releases'>Microsoft PHP SQL Server Drivers</a></li>";
    echo "<li>Copy file <code>php_sqlsrv_82_ts_x64.dll</code> và <code>php_pdo_sqlsrv_82_ts_x64.dll</code> vào <code>D:\\xampp\\php\\ext\\</code></li>";
    echo "<li>Mở file <code>D:\\xampp\\php\\php.ini</code> và thêm:<br>";
    echo "<pre>extension=php_sqlsrv_82_ts_x64\nextension=php_pdo_sqlsrv_82_ts_x64</pre></li>";
    echo "<li>Restart Apache trong XAMPP</li>";
    echo "</ol>";
    exit;
}

// Bước 2: Thử kết nối
echo "<h3>2. Thử kết nối Database</h3>";

require_once __DIR__ . '/config/db_config.php';

$serverName = SERVER_NAME;
// Thử Windows Authentication trước (không cần username/password)
$connectionOptions = [
    "Database" => DB_NAME,
    "CharacterSet" => DB_CHARSET,
    "TrustServerCertificate" => true
];

// Nếu muốn dùng SQL Server Authentication, uncomment dòng dưới:
// $connectionOptions["Uid"] = DB_USER;
// $connectionOptions["PWD"] = DB_PASS;

echo "Server: " . $serverName . "<br>";
echo "Database: " . DB_NAME . "<br>";
echo "User: " . DB_USER . "<br>";
echo "<br>";

$conn = sqlsrv_connect($serverName, $connectionOptions);

if ($conn === false) {
    echo "❌ Kết nối thất bại!<br>";
    echo "<pre>";
    print_r(sqlsrv_errors());
    echo "</pre>";
} else {
    echo "✅ Kết nối thành công!<br><br>";

    // Bước 3: Test query
    echo "<h3>3. Test Query</h3>";

    $sql = "SELECT TOP 5 * FROM [user]";
    $stmt = sqlsrv_query($conn, $sql);

    if ($stmt === false) {
        echo "❌ Query thất bại!<br>";
        print_r(sqlsrv_errors());
    } else {
        echo "✅ Query thành công!<br>";
        echo "<table border='1' cellpadding='10'>";
        echo "<tr><th>Username</th><th>Role</th><th>ID</th></tr>";

        while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($row['username']) . "</td>";
            echo "<td>" . htmlspecialchars($row['role']) . "</td>";
            echo "<td>" . htmlspecialchars($row['id'] ?? 'N/A') . "</td>";
            echo "</tr>";
        }
        echo "</table>";

        sqlsrv_free_stmt($stmt);
    }

    sqlsrv_close($conn);
}

echo "<br><hr>";
echo "<p><strong>PHP Version:</strong> " . phpversion() . "</p>";
