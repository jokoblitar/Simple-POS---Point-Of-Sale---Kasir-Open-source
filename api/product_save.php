<?php
require_once 'auth_check.php';
require_once '../config/db_connect.php';

header('Content-Type: application/json');
$response = ['status' => 'error', 'message' => 'An unknown error occurred.'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'] ?? null;
    $barcode = $_POST['barcode'] ?? null;
    $plu = $_POST['plu'] ?? null;
    $nama_barang = $_POST['nama_barang'] ?? '';
    $category_id = empty($_POST['category_id']) ? NULL : $_POST['category_id']; // TAMBAHAN BARU
    $satuan_kecil = $_POST['satuan_kecil'] ?? 'Pcs';    
    $stok_base = $_POST['stok_base'] ?? 0;
    $harga_modal = $_POST['harga_modal'] ?? 0;
    $harga_jual = $_POST['harga_jual'] ?? 0;
    $tax_type = $_POST['tax_type'] ?? 'none';
    $is_active = isset($_POST['is_active']) ? 1 : 0;

    if (empty($nama_barang)) {
        $response['message'] = 'Product name is required.';
        echo json_encode($response);
        exit();
    }

    try {
        if (!empty($id)) {
            // Update existing product
            $stmt = $pdo->prepare(
                "UPDATE products SET 
                    barcode = :barcode, plu = :plu, nama_barang = :nama_barang, category_id = :category_id, satuan_kecil = :satuan_kecil, 
                    stok_base = :stok_base, harga_modal = :harga_modal, harga_jual = :harga_jual, 
                    tax_type = :tax_type, is_active = :is_active 
                WHERE id = :id"
            );
            

            $stmt->execute([
                ':id' => $id,
                ':barcode' => $barcode,
                ':plu' => $plu,
                ':nama_barang' => $nama_barang,
                ':category_id' => $category_id, // TAMBAHAN
                ':satuan_kecil' => $satuan_kecil,
                ':stok_base' => $stok_base,
                ':harga_modal' => $harga_modal,
                ':harga_jual' => $harga_jual,
                ':tax_type' => $tax_type,
                ':is_active' => $is_active
            ]);
            $response = ['status' => 'success', 'message' => 'Product updated successfully.'];
        } else {
            // Insert new product
            $stmt = $pdo->prepare(
                "INSERT INTO products (barcode, plu, nama_barang, category_id, satuan_kecil, stok_base, harga_modal, harga_jual, tax_type, is_active) 
                VALUES (:barcode, :plu, :nama_barang, :category_id, :satuan_kecil, :stok_base, :harga_modal, :harga_jual, :tax_type, :is_active)"
            );
            $stmt->execute([
                ':barcode' => $barcode,
                ':plu' => $plu,
                ':nama_barang' => $nama_barang,
                ':category_id' => $category_id, // TAMBAHAN
                ':satuan_kecil' => $satuan_kecil,
                ':stok_base' => $stok_base,
                ':harga_modal' => $harga_modal,
                ':harga_jual' => $harga_jual,
                ':tax_type' => $tax_type,
                ':is_active' => $is_active
            ]);
            $response = ['status' => 'success', 'message' => 'Product added successfully.'];
        }
    } catch (PDOException $e) {
        $response['message'] = 'Database error: ' . $e->getMessage();
    }
}

echo json_encode($response);
?>