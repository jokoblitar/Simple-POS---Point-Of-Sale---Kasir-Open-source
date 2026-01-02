<?php
require_once 'auth_check.php';
require_once '../config/db_connect.php';

header('Content-Type: application/json');
$response = ['status' => 'error', 'message' => 'An unknown error occurred.'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'] ?? null;

    if (empty($id)) {
        $response['message'] = 'Purchase Order ID is required.';
        echo json_encode($response);
        exit();
    }

    try {
        $stmt = $pdo->prepare("DELETE FROM purchase_orders WHERE id = :id");
        $stmt->execute([':id' => $id]);

        if ($stmt->rowCount()) {
            $response = ['status' => 'success', 'message' => 'Purchase Order deleted successfully.'];
        } else {
            $response['message'] = 'Purchase Order not found or could not be deleted.';
        }
    } catch (PDOException $e) {
        http_response_code(500);
        $response['message'] = 'Database error: ' . $e->getMessage();
    }
} else {
    http_response_code(405); // Method Not Allowed
    $response['message'] = 'Method not allowed.';
}

echo json_encode($response);
?>