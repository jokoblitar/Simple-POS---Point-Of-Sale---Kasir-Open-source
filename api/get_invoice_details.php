<?php
require_once 'auth_check.php';
require_once '../config/db_connect.php';

header('Content-Type: application/json');
$response = ['status' => 'error', 'message' => 'An unknown error occurred.', 'data' => null];


// --- MODIFIKASI: Izinkan peran 'admin' DAN 'kasir' ---
$allowed_roles = ['admin', 'kasir'];

if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], $allowed_roles)) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Akses Ditolak. Anda tidak memiliki izin untuk melihat detail nota.']);
    exit();
}
// --- AKHIR MODIFIKASI ---


if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $invoice_no = $_GET['invoice_no'] ?? null;

    if (empty($invoice_no)) {
        $response['message'] = 'Invoice number is required.';
        echo json_encode($response);
        exit();
    }

    try {
        // Fetch order header
        $stmt = $pdo->prepare(
            "SELECT 
                o.id, 
                o.no_invoice, 
                o.tanggal, 
                o.subtotal_barang, 
                o.diskon_total, 
                o.pajak_ppn, 
                o.grand_total, 
                o.bayar, 
                o.kembali, 
                o.metode_bayar,
                u.username,
                s.modal_awal,
                s.waktu_buka
            FROM orders o
            JOIN shifts s ON o.shift_id = s.id
            JOIN users u ON s.user_id = u.id
            WHERE o.no_invoice = :invoice_no"
        );
        $stmt->execute([':invoice_no' => $invoice_no]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$order) {
            $response['message'] = 'Invoice not found.';
            echo json_encode($response);
            exit();
        }

        // Fetch order items
        $stmt = $pdo->prepare(
            "SELECT 
                nama_barang_snapshot, 
                qty, 
                satuan, 
                harga_jual_deal, 
                diskon_item, 
                subtotal 
            FROM order_items 
            WHERE order_id = :order_id"
        );
        $stmt->execute([':order_id' => $order['id']]);
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $order['items'] = $items;

        $response = ['status' => 'success', 'message' => 'Invoice details fetched successfully.', 'data' => $order];

    } catch (PDOException $e) {
        $response['message'] = 'Database error: ' . $e->getMessage();
    }
}

echo json_encode($response);
?>