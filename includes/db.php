<?php

/**
 * Kết nối cơ sở dữ liệu bằng mysqli và các hàm truy vấn dùng chung.
 */

function db(): mysqli
{
    static $conn = null;

    if ($conn === null) {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        try {
            $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, (int) DB_PORT);
            $conn->set_charset('utf8mb4');
            $conn->query("SET SESSION sql_mode = 'STRICT_TRANS_TABLES,NO_ENGINE_SUBSTITUTION'");
        } catch (mysqli_sql_exception $e) {
            http_response_code(500);
            exit('Không thể kết nối cơ sở dữ liệu. Hãy chắc chắn MySQL đang chạy và đã import file SQL. Chi tiết: '
                . htmlspecialchars($e->getMessage()));
        }
    }

    return $conn;
}

/**
 * Chuẩn bị và chạy một câu lệnh, trả về statement để xử lý tiếp.
 */
function db_prepare(string $sql, array $params = []): mysqli_stmt
{
    $stmt = db()->prepare($sql);

    if ($params) {
        $types = '';
        foreach ($params as $param) {
            $types .= is_int($param) || is_bool($param) ? 'i' : (is_float($param) ? 'd' : 's');
        }
        $stmt->bind_param($types, ...$params);
    }

    $stmt->execute();
    return $stmt;
}

/**
 * Lấy nhiều dòng dữ liệu.
 */
function db_rows(string $sql, array $params = []): array
{
    $stmt = db_prepare($sql, $params);
    $result = $stmt->get_result();
    if (!$result instanceof mysqli_result) {
        $stmt->close();
        return [];
    }
    $rows = $result->fetch_all(MYSQLI_ASSOC);
    $result->free();
    $stmt->close();
    return $rows;
}

/**
 * Lấy một dòng dữ liệu.
 */
function db_row(string $sql, array $params = []): ?array
{
    $stmt = db_prepare($sql, $params);
    $result = $stmt->get_result();
    if (!$result instanceof mysqli_result) {
        $stmt->close();
        return null;
    }
    $row = $result->fetch_assoc();
    $result->free();
    $stmt->close();
    return $row ?: null;
}

/**
 * Lấy một giá trị (cột đầu tiên của dòng đầu tiên).
 */
function db_value(string $sql, array $params = [], mixed $default = null): mixed
{
    $row = db_row($sql, $params);
    return $row ? array_values($row)[0] : $default;
}

/**
 * Chạy INSERT/UPDATE/DELETE, trả về số dòng bị ảnh hưởng.
 */
function db_exec(string $sql, array $params = []): int
{
    $stmt = db_prepare($sql, $params);
    $affected = $stmt->affected_rows;
    $stmt->close();
    return $affected;
}

/**
 * ID vừa được chèn.
 */
function db_insert_id(): int
{
    return (int) db()->insert_id;
}
