<?php

require_once dirname(__DIR__) . '/includes/init.php';

header('Content-Type: application/json; charset=utf-8');

$type = get_str('type');
$q = get_str('q');
$province = get_str('province');
$limit = 60;

try {
    if ($type === 'provinces' || $type === 'province') {
        $like = '%' . $q . '%';
        $items = db_rows('SELECT code, name, full_name FROM provinces
            WHERE name LIKE ? OR full_name LIKE ?
            ORDER BY name LIMIT ' . $limit, [$like, $like]);
    } elseif ($type === 'wards' || $type === 'ward') {
        $like = '%' . $q . '%';
        $where = '(w.name LIKE ? OR w.full_name LIKE ?)';
        $params = [$like, $like];
        if ($province !== '') {
            $where .= ' AND w.province_code = ?';
            $params[] = $province;
        }
        $items = db_rows("SELECT w.code, w.name, w.full_name, w.province_code,
                p.name AS province_name, p.full_name AS province_full_name
            FROM wards w
            JOIN provinces p ON p.code = w.province_code
            WHERE {$where}
            ORDER BY w.name LIMIT " . $limit, $params);
    } else {
        http_response_code(400);
        echo json_encode(['error' => 'Loại dữ liệu không hợp lệ.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    echo json_encode(['items' => $items], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Không thể tải dữ liệu địa chỉ.'], JSON_UNESCAPED_UNICODE);
}
