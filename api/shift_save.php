<?php
// FILE: api/shift_save.php (Logika Open dan Close Shift, PERHATIKAN LOGIKA CLOSE)
require_once 'auth_check.php';
require_once '../config/db_connect.php';

header('Content-Type: application/json');
$response = ['status' => 'error', 'message' => 'An unknown error occurred.'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_GET['action'] ?? '';
    $user_id = $_SESSION['user_id'];

    if ($action === 'open') {
        $modal_awal = $_POST['modal_awal'] ?? 0;

        // 1. Check if shift is already open
        $stmt = $pdo->prepare("SELECT id FROM shifts WHERE user_id = :user_id AND status = 'open'");
        $stmt->execute([':user_id' => $user_id]);
        if ($stmt->fetch()) {
            $response['message'] = 'Shift is already open.';
            echo json_encode($response);
            exit();
        }

        try {
            // 2. Open new shift
            $stmt = $pdo->prepare(
                "INSERT INTO shifts (user_id, waktu_buka, modal_awal, total_penjualan_system, status)
                 VALUES (:user_id, NOW(), :modal_awal, 0.00, 'open')"
            );
            $stmt->execute([
                ':user_id' => $user_id,
                ':modal_awal' => $modal_awal
            ]);

            $response = ['status' => 'success', 'message' => 'Shift opened successfully.'];
        } catch (PDOException $e) {
            $response['message'] = 'Database error: ' . $e->getMessage();
        }

    } elseif ($action === 'close') {
        $shift_id = $_POST['id'] ?? null;
        $uang_fisik_akhir = $_POST['uang_fisik_akhir'] ?? 0;

        if (empty($shift_id) || !is_numeric($uang_fisik_akhir)) {
            $response['message'] = 'Shift ID and Physical Closing Cash are required and must be numeric.';
            echo json_encode($response);
            exit();
        }

        try {
            $pdo->beginTransaction();

            // 1. Fetch shift details, modal_awal, total_penjualan_system, dan SEMUA CASH FLOW
            $stmt = $pdo->prepare(
                "SELECT 
                    s.modal_awal, 
                    s.total_penjualan_system,
                    COALESCE(SUM(CASE WHEN cf.jenis = 'masuk_lain' THEN cf.nominal ELSE 0 END), 0) AS total_cash_in_lain,
                    COALESCE(SUM(CASE WHEN cf.jenis IN ('keluar_ops', 'setor_bos') THEN cf.nominal ELSE 0 END), 0) AS total_cash_out
                FROM shifts s
                LEFT JOIN cash_flows cf ON s.id = cf.shift_id
                WHERE s.id = :shift_id AND s.user_id = :user_id AND s.status = 'open'
                GROUP BY s.id"
            );
            $stmt->execute([':shift_id' => $shift_id, ':user_id' => $user_id]);
            $shiftData = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$shiftData) {
                $response['message'] = 'Active shift not found or you are not authorized.';
                $pdo->rollBack();
                echo json_encode($response);
                exit();
            }

            // 2. Hitung Kas Yang Diharapkan dan Selisih (LOGIKA AKURAT)
            $modalAwal = (float)$shiftData['modal_awal'];
            $totalPenjualanSystem = (float)$shiftData['total_penjualan_system'];
            $totalCashInLain = (float)$shiftData['total_cash_in_lain'];
            $totalCashOut = (float)$shiftData['total_cash_out'];
            $uangFisikAkhir = (float)$uang_fisik_akhir;

            $cashExpected = $modalAwal + $totalPenjualanSystem + $totalCashInLain - $totalCashOut;
            $selisih = $uangFisikAkhir - $cashExpected;

            // 3. Update the shifts table
            $stmt = $pdo->prepare(
                "UPDATE shifts SET 
                    waktu_tutup = NOW(), 
                    uang_fisik_akhir = :uang_fisik_akhir, 
                    selisih = :selisih, 
                    status = 'closed'
                WHERE id = :shift_id"
            );
            $stmt->execute([
                ':uang_fisik_akhir' => $uangFisikAkhir,
                ':selisih' => $selisih,
                ':shift_id' => $shift_id
            ]);

            $pdo->commit();
            $response = ['status' => 'success', 'message' => 'Shift closed successfully. Selisih: ' . number_format($selisih, 2, '.', ',')];

        } catch (PDOException $e) {
            $pdo->rollBack();
            $response['message'] = 'Database error: ' . $e->getMessage();
        }

    } else {
        $response['message'] = 'Invalid action specified.';
    }
}

echo json_encode($response);
?>