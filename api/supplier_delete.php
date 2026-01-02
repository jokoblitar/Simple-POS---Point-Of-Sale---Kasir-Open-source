<?php
require_once 'auth_check.php';
require_once '../config/db_connect.php';

header('Content-Type: application/json');
$response = ['status' => 'error', 'message' => 'An unknown error occurred.'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'] ?? null;

    if (empty($id)) {
        $response['message'] = 'Supplier ID is required.';
        echo json_encode($response);
        exit();
    }

    try {
        $stmt = $pdo->prepare("DELETE FROM suppliers WHERE id = :id");
        $stmt->execute([':id' => $id]);
        
        if ($stmt->rowCount()) {
            $response = ['status' => 'success', 'message' => 'Supplier deleted successfully.'];
        } else {
            $response['message'] = 'Supplier not found or could not be deleted.';
        }
    } catch (PDOException $e) {
        $response['message'] = 'Database error: ' . $e->getMessage();
    }
}

echo json_encode($response);
?>