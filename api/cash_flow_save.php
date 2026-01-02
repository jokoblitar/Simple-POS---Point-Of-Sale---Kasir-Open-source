<?php
require_once 'auth_check.php';
require_once '../config/db_connect.php';

header('Content-Type: application/json');
$response = ['status' => 'error', 'message' => 'An unknown error occurred.'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'] ?? null;
    $jenis = $_POST['jenis'] ?? '';
    $nominal = $_POST['nominal'] ?? 0;
    $keterangan = $_POST['keterangan'] ?? '';

    if (empty($jenis) || empty($nominal)) {
        $response['message'] = 'Type and Nominal are required.';
        echo json_encode($response);
        exit();
    }

    // Get current active shift_id
    $user_id = $_SESSION['user_id'];
    $stmt = $pdo->prepare("SELECT id FROM shifts WHERE user_id = :user_id AND status = 'open'");
    $stmt->execute([':user_id' => $user_id]);
    $activeShift = $stmt->fetch();

    if (!$activeShift) {
        $response['message'] = 'No active shift found. Please open a shift first to record cash flows.';
        echo json_encode($response);
        exit();
    }
    $shift_id = $activeShift['id'];

    try {
        if (!empty($id)) {
            // Update existing cash flow
            $stmt = $pdo->prepare(
                "UPDATE cash_flows SET 
                    jenis = :jenis, nominal = :nominal, keterangan = :keterangan 
                WHERE id = :id AND shift_id = :shift_id"
            );
            $stmt->execute([
                ':id' => $id,
                ':jenis' => $jenis,
                ':nominal' => $nominal,
                ':keterangan' => $keterangan,
                ':shift_id' => $shift_id // Ensure user can only update their shift's cash flows
            ]);
            $response = ['status' => 'success', 'message' => 'Cash flow updated successfully.'];
        } else {
            // Insert new cash flow
            $stmt = $pdo->prepare(
                "INSERT INTO cash_flows (shift_id, jenis, nominal, keterangan, waktu) 
                VALUES (:shift_id, :jenis, :nominal, :keterangan, NOW())"
            );
            $stmt->execute([
                ':shift_id' => $shift_id,
                ':jenis' => $jenis,
                ':nominal' => $nominal,
                ':keterangan' => $keterangan
            ]);
            $response = ['status' => 'success', 'message' => 'Cash flow added successfully.'];
        }
    } catch (PDOException $e) {
        $response['message'] = 'Database error: ' . $e->getMessage();
    }
}

echo json_encode($response);
?>