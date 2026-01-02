<?php
require_once 'auth_check.php';
require_once '../config/db_connect.php';

header('Content-Type: application/json');
$response = ['status' => 'error', 'message' => 'An unknown error occurred.', 'data' => []];


// --- MODIFIKASI: Izinkan peran 'admin' DAN 'kasir' ---
$allowed_roles = ['admin', 'kasir'];

if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], $allowed_roles)) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Akses Ditolak. Anda tidak memiliki izin untuk melihat detail nota.']);
    exit();
}
// --- AKHIR MODIFIKASI ---


// Ensure only admins can access this report
//if ($_SESSION['role'] !== 'admin') {
//    http_response_code(403);
//    echo json_encode(['status' => 'error', 'message' => 'Access Denied. Only administrators can view sales reports.']);
//    exit();
//}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $startDate = $_GET['start_date'] ?? null;
    $endDate = $_GET['end_date'] ?? null;

    try {
        $sql = "SELECT 
                    o.no_invoice, 
                    o.tanggal, 
                    o.grand_total, 
                    o.metode_bayar, 
                    COUNT(oi.id) AS item_count,
                    u.username
                FROM orders o
                JOIN order_items oi ON o.id = oi.order_id
                JOIN shifts s ON o.shift_id = s.id
                JOIN users u ON s.user_id = u.id";

        $whereClauses = [];
        $params = [];

        if (!empty($startDate)) {
            $whereClauses[] = "DATE(o.tanggal) >= :start_date";
            $params[':start_date'] = $startDate;
        }
        if (!empty($endDate)) {
            $whereClauses[] = "DATE(o.tanggal) <= :end_date";
            $params[':end_date'] = $endDate;
        }

        if (!empty($whereClauses)) {
            $sql .= " WHERE " . implode(" AND ", $whereClauses);
        }

        $sql .= " GROUP BY o.id ORDER BY o.tanggal DESC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $salesData = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $response = ['status' => 'success', 'message' => 'Sales report generated.', 'data' => $salesData];

    } catch (PDOException $e) {
        $response['message'] = 'Database error: ' . $e->getMessage();
    }
}

echo json_encode($response);
?>