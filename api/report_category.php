<?php
// FILE: api/report_category.php

// 1. SESSION & AUTH (Sesuaikan dengan file asli Bapak)
// Gunakan path 'auth_check.php' tanpa '../' karena file ada di folder yang sama
require_once 'auth_check.php'; 
require_once '../config/db_connect.php';

header('Content-Type: application/json');

// Matikan display error agar tidak merusak format JSON
error_reporting(0);
ini_set('display_errors', 0);

$action = $_GET['action'] ?? 'summary';
$start_date = $_GET['start_date'] ?? date('Y-m-d');
$end_date = $_GET['end_date'] ?? date('Y-m-d');

try {
    // Format tanggal untuk mencakup jam 00:00 - 23:59
    $start = $start_date . ' 00:00:00';
    $end = $end_date . ' 23:59:59';

    if ($action === 'summary') {
        // === QUERY REKAP (SUMMARY) ===
        // Menggunakan nama tabel & kolom sesuai file asli report_order_items.php
        $sql = "SELECT 
                    COALESCE(c.nama_kategori, 'Tanpa Kategori') as kategori,
                    SUM(oi.qty) as total_qty,
                    SUM(oi.subtotal) as total_omzet
                FROM order_items oi
                JOIN orders o ON oi.order_id = o.id
                JOIN products p ON oi.product_id = p.id
                LEFT JOIN categories c ON p.category_id = c.id
                WHERE o.tanggal BETWEEN ? AND ?
                GROUP BY c.id, c.nama_kategori
                ORDER BY total_omzet DESC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([$start, $end]);
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode(['status' => 'success', 'data' => $data]);

    } elseif ($action === 'detail') {
        // === QUERY DETAIL ===
        $sql = "SELECT 
                    COALESCE(c.nama_kategori, 'Tanpa Kategori') as kategori,
                    o.tanggal, 
                    o.no_invoice,
                    oi.nama_barang_snapshot as nama_barang, 
                    oi.qty,
                    oi.harga_jual_deal as harga_satuan,
                    oi.subtotal
                FROM order_items oi
                JOIN orders o ON oi.order_id = o.id
                JOIN products p ON oi.product_id = p.id
                LEFT JOIN categories c ON p.category_id = c.id
                WHERE o.tanggal BETWEEN ? AND ?
                ORDER BY c.nama_kategori ASC, o.tanggal DESC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([$start, $end]);
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode(['status' => 'success', 'data' => $data]);
    }

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error', 
        'message' => 'Database Error: ' . $e->getMessage()
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error', 
        'message' => 'System Error: ' . $e->getMessage()
    ]);
}
?>