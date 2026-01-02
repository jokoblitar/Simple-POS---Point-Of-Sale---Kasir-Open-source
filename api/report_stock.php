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
    echo json_encode(['status' => 'error', 'message' => 'Access Denied. Only administrators can view stock reports.']);
    exit();
}
*/

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    try {
        $sql = "SELECT barcode, plu, nama_barang, stok_base, harga_jual FROM products WHERE is_active = 1 ORDER BY nama_barang ASC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute();
        $stockData = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $response = ['status' => 'success', 'message' => 'Stock report generated.', 'data' => $stockData];

    } catch (PDOException $e) {
        $response['message'] = 'Database error: ' . $e->getMessage();
    }
}

echo json_encode($response);
?>