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
/*
if ($_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Access Denied. Only administrators can view this report.']);
    exit();
}
*/

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $startDate = $_GET['start_date'] ?? null;
    $endDate = $_GET['end_date'] ?? null;

    try {
        $sql = "SELECT 
                    o.no_invoice, 
                    o.tanggal,
                    oi.nama_barang_snapshot,
                    oi.qty,
                    oi.harga_jual_deal,
                    oi.diskon_item,
                    oi.subtotal
                FROM order_items oi
                JOIN orders o ON oi.order_id = o.id";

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

        $sql .= " ORDER BY o.tanggal DESC, o.no_invoice DESC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $detailedSalesData = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $response = ['status' => 'success', 'message' => 'Detailed sales report generated.', 'data' => $detailedSalesData];

    } catch (PDOException $e) {
        $response['message'] = 'Database error: ' . $e->getMessage();
    }
}

echo json_encode($response);
?>