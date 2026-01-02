<?php
require_once 'auth_check.php';
require_once '../config/db_connect.php';

header('Content-Type: application/json');
$response = ['status' => 'error', 'message' => 'An unknown error occurred.'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'] ?? null;
    $user_id = $_SESSION['user_id'];

    if (empty($id)) {
        $response['message'] = 'Cash flow ID is required.';
        echo json_encode($response);
        exit();
    }

    // Get current active shift_id to ensure user can only delete their own active shift's cash flows
    $stmt = $pdo->prepare("SELECT id FROM shifts WHERE user_id = :user_id AND status = 'open'");
    $stmt->execute([':user_id' => $user_id]);
    $activeShift = $stmt->fetch();

    if (!$activeShift) {
        $response['message'] = 'No active shift found. Cannot delete cash flow entry outside of an active shift.';
        echo json_encode($response);
        exit();
    }
    $shift_id = $activeShift['id'];

    try {
        $stmt = $pdo->prepare("DELETE FROM cash_flows WHERE id = :id AND shift_id = :shift_id");
        $stmt->execute([':id' => $id, ':shift_id' => $shift_id]);
        
        if ($stmt->rowCount()) {
            $response = ['status' => 'success', 'message' => 'Cash flow deleted successfully.'];
        } else {
            $response['message'] = 'Cash flow entry not found or you are not authorized to delete it.';
        }
    } catch (PDOException $e) {
        $response['message'] = 'Database error: ' . $e->getMessage();
    }
}

echo json_encode($response);
?>