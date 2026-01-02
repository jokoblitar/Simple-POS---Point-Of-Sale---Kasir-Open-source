<?php
require_once 'auth_check.php';
require_once '../config/db_connect.php';

header('Content-Type: application/json');

$response = ['status' => 'error', 'message' => 'An unknown error occurred.', 'data' => []];

try {
    $searchTerm = $_GET['search'] ?? ''; // Changed from 'term' to 'search'
    if (empty($searchTerm)) {
        echo json_encode(['data' => []]);
        exit();
    }

    // Updated query to include all necessary fields and search plu
    $query = "SELECT id, barcode, plu, nama_barang, stok_base, satuan_kecil, harga_modal, harga_jual, tax_type 
              FROM products 
              WHERE (nama_barang LIKE :searchTerm OR barcode LIKE :searchTerm OR plu LIKE :searchTerm)
              AND is_active = 1
              LIMIT 10"; // Limit results for performance

    $stmt = $pdo->prepare($query);
    $stmt->bindValue(':searchTerm', '%' . $searchTerm . '%', PDO::PARAM_STR);
    $stmt->execute();
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $response['status'] = 'success';
    $response['data'] = $products; // Changed from 'products' to 'data'
    unset($response['message']); // Remove default error message

} catch (PDOException $e) {
    $response['message'] = 'Database error: ' . $e->getMessage();
    error_log('Product search database error: ' . $e->getMessage());
} catch (Exception $e) {
    $response['message'] = 'Server error: ' . $e->getMessage();
    error_log('Product search server error: ' . $e->getMessage());
}

echo json_encode($response);
?>