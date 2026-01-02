<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once 'auth_check.php';
require_once '../config/db_connect.php';

header('Content-Type: application/json');
$response = ['status' => 'error', 'message' => 'An unknown error occurred.'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Log POST data
    error_log("Received POST data for supplier_save: " . print_r($_POST, true));

    $id = $_POST['id'] ?? null;
    $nama_supplier = $_POST['nama_supplier'] ?? '';
    $kontak_person = $_POST['kontak_person'] ?? null;
    $telepon = $_POST['telepon'] ?? null;
    $alamat = $_POST['alamat'] ?? null;
    $is_active = isset($_POST['is_active']) ? 1 : 0;

    if (empty($nama_supplier)) {
        $response['message'] = 'Supplier name is required.';
        error_log("Error: Supplier name is empty.");
        echo json_encode($response);
        exit();
    }

    try {
        if (!empty($id)) {
            // Update existing supplier
            $sql = "UPDATE suppliers SET 
                        nama_supplier = :nama_supplier, 
                        kontak_person = :kontak_person, 
                        telepon = :telepon, 
                        alamat = :alamat, 
                        is_active = :is_active 
                    WHERE id = :id";
            $stmt = $pdo->prepare($sql);
            $params = [
                ':id' => $id,
                ':nama_supplier' => $nama_supplier,
                ':kontak_person' => $kontak_person,
                ':telepon' => $telepon,
                ':alamat' => $alamat,
                ':is_active' => $is_active
            ];
            error_log("Executing UPDATE query: $sql with params: " . print_r($params, true));
            $stmt->execute($params);
            $rowCount = $stmt->rowCount();
            error_log("UPDATE rowCount: $rowCount");
            $response = ['status' => 'success', 'message' => 'Supplier updated successfully.'];
        } else {
            // Insert new supplier
            $sql = "INSERT INTO suppliers (nama_supplier, kontak_person, telepon, alamat, is_active) 
                    VALUES (:nama_supplier, :kontak_person, :telepon, :alamat, :is_active)";
            $stmt = $pdo->prepare($sql);
            $params = [
                ':nama_supplier' => $nama_supplier,
                ':kontak_person' => $kontak_person,
                ':telepon' => $telepon,
                ':alamat' => $alamat,
                ':is_active' => $is_active
            ];
            error_log("Executing INSERT query: $sql with params: " . print_r($params, true));
            $stmt->execute($params);
            $rowCount = $stmt->rowCount();
            error_log("INSERT rowCount: $rowCount");
            $response = ['status' => 'success', 'message' => 'Supplier added successfully.'];
        }
    } catch (PDOException $e) {
        $response['message'] = 'Database error: ' . $e->getMessage();
        error_log("Database Error in supplier_save: " . $e->getMessage());
    } catch (Exception $e) {
        $response['message'] = 'Server error: ' . $e->getMessage();
        error_log("Server Error in supplier_save: " . $e->getMessage());
    }
}

error_log("Final response for supplier_save: " . print_r($response, true));
echo json_encode($response);
?>