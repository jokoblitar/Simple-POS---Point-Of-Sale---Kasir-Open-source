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
    echo json_encode(['status' => 'error', 'message' => 'Access Denied. Only administrators can view shift reports.']);
    exit();
}
*/

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $startDate = $_GET['start_date'] ?? null;
    $endDate = $_GET['end_date'] ?? null;

    try {
        $sql = "SELECT 
                    s.id, 
                    u.username,
                    s.waktu_buka, 
                    s.waktu_tutup, 
                    s.modal_awal, 
                    s.total_penjualan_system, 
                    s.uang_fisik_akhir, 
                    s.selisih, 
                    s.status
                FROM shifts s
                JOIN users u ON s.user_id = u.id";

        $whereClauses = [];
        $params = [];

        if (!empty($startDate)) {
            $whereClauses[] = "DATE(s.waktu_buka) >= :start_date";
            $params[':start_date'] = $startDate;
        }
        if (!empty($endDate)) {
            $whereClauses[] = "DATE(s.waktu_buka) <= :end_date";
            $params[':end_date'] = $endDate;
        }

        if (!empty($whereClauses)) {
            $sql .= " WHERE " . implode(" AND ", $whereClauses);
        }

        $sql .= " ORDER BY s.waktu_buka DESC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $shiftData = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $response = ['status' => 'success', 'message' => 'Shift report generated.', 'data' => $shiftData];

    } catch (PDOException $e) {
        $response['message'] = 'Database error: ' . $e->getMessage();
    }
}

echo json_encode($response);
?>