<?php
require_once 'auth_check.php';
require_once '../config/db_connect.php';

header('Content-Type: application/json');
$response = ['status' => 'error', 'message' => 'An unknown error occurred.'];

// Ensure only admins can access this endpoint
if ($_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Access Denied. Only administrators can delete users.']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_to_delete = $_POST['id'] ?? null;
    $current_user_id = $_SESSION['user_id'];

    if (empty($id_to_delete)) {
        $response['message'] = 'User ID is required.';
        echo json_encode($response);
        exit();
    }

    if ($id_to_delete == $current_user_id) {
        $response['message'] = 'You cannot delete your own account.';
        echo json_encode($response);
        exit();
    }

    try {
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = :id");
        $stmt->execute([':id' => $id_to_delete]);
        
        if ($stmt->rowCount()) {
            $response = ['status' => 'success', 'message' => 'User deleted successfully.'];
        } else {
            $response['message'] = 'User not found or could not be deleted.';
        }
    } catch (PDOException $e) {
        $response['message'] = 'Database error: ' . $e->getMessage();
    }
}

echo json_encode($response);
?>