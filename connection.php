<?php
/**
 * Database Connection - SQL Server
 * Sử dụng Windows Authentication
 */

require_once __DIR__ . '/config/db_config.php';

$serverName = SERVER_NAME;
$connectionOptions = [
    "Database" => DB_NAME,
    "CharacterSet" => DB_CHARSET,
    "TrustServerCertificate" => true
];

$conn = sqlsrv_connect($serverName, $connectionOptions);

if ($conn === false) {
    $errors = sqlsrv_errors();
    $errorMsg = "Kết nối database thất bại: ";
    if ($errors) {
        foreach ($errors as $error) {
            $errorMsg .= $error['message'] . " ";
        }
    }
    die($errorMsg);
}

/**
 * Helper function để thực thi query SELECT
 * @param string $sql - SQL query
 * @param array $params - Parameters cho prepared statement
 * @return array - Kết quả query
 */
function db_query($sql, $params = [])
{
    global $conn;

    if (empty($params)) {
        $stmt = sqlsrv_query($conn, $sql);
    } else {
        $stmt = sqlsrv_query($conn, $sql, $params);
    }

    if ($stmt === false) {
        return [];
    }

    $results = [];
    while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
        $results[] = $row;
    }

    sqlsrv_free_stmt($stmt);
    return $results;
}

/**
 * Helper function để thực thi query INSERT/UPDATE/DELETE
 * @param string $sql - SQL query
 * @param array $params - Parameters cho prepared statement
 * @return bool - Thành công hay không
 */
function db_execute($sql, $params = [])
{
    global $conn;

    if (empty($params)) {
        $stmt = sqlsrv_query($conn, $sql);
    } else {
        $stmt = sqlsrv_query($conn, $sql, $params);
    }

    if ($stmt === false) {
        return false;
    }

    sqlsrv_free_stmt($stmt);
    return true;
}

/**
 * Lấy một dòng kết quả
 */
function db_fetch_one($sql, $params = [])
{
    $results = db_query($sql, $params);
    return $results[0] ?? null;
}

/**
 * Đếm số dòng
 */
function db_num_rows($sql, $params = [])
{
    $results = db_query($sql, $params);
    return count($results);
}
