<?php
require_once 'auth_check.php';
require_once '../config/db_connect.php';

header('Content-Type: application/json');

try {
    $user_id = $_SESSION['user_id'];

    // 1. Ambil Shift Aktif
    $stmt = $pdo->prepare("SELECT id, modal_awal FROM shifts WHERE user_id = :user_id AND status = 'open'");
    $stmt->execute([':user_id' => $user_id]);
    $shift = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$shift) {
        echo json_encode(['status' => 'error', 'message' => 'No active shift found']);
        exit();
    }

    $shift_id = $shift['id'];
    $modal_awal = floatval($shift['modal_awal']);

    // 2. Hitung Penjualan TUNAI saja
    // Perhatikan: pastikan value di database sesuai dengan value di <select> ('tunai' atau 'Cash')
    $stmt = $pdo->prepare("
        SELECT COALESCE(SUM(grand_total), 0) 
        FROM orders 
        WHERE shift_id = :shift_id AND (metode_bayar = 'tunai' OR metode_bayar = 'CASH')
    ");
    $stmt->execute([':shift_id' => $shift_id]);
    $penjualan_tunai = floatval($stmt->fetchColumn());

    // 3. Hitung Penjualan Non-Tunai
    $stmt = $pdo->prepare("
        SELECT metode_bayar, COALESCE(SUM(grand_total), 0) as total
        FROM orders
        WHERE shift_id = :shift_id AND metode_bayar != 'CASH' AND metode_bayar != 'tunai'
        GROUP BY metode_bayar
    ");
    $stmt->execute([':shift_id' => $shift_id]);
    $penjualan_non_tunai = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 4. Hitung Arus Kas Lain (Cash Flows)
    $stmt = $pdo->prepare("
        SELECT jenis, COALESCE(SUM(nominal), 0) as total
        FROM cash_flows 
        WHERE shift_id = :shift_id
        GROUP BY jenis
    ");
    $stmt->execute([':shift_id' => $shift_id]);
    $flows = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

    $masuk_lain = floatval($flows['masuk_lain'] ?? 0);
    $keluar_ops = floatval($flows['keluar_ops'] ?? 0);
    $setor_bos  = floatval($flows['setor_bos'] ?? 0);

    // 5. Hitung Total Akhir
    $total_cash = $modal_awal + $penjualan_tunai + $masuk_lain - $keluar_ops - $setor_bos;

    echo json_encode([
        'status' => 'success',
        'data' => [
            'modal_awal' => $modal_awal,
            'penjualan_tunai' => $penjualan_tunai,
            'penjualan_non_tunai' => $penjualan_non_tunai, // Data baru
            'masuk_lain' => $masuk_lain,
            'keluar_ops' => $keluar_ops,
            'setor_bos' => $setor_bos,
            'total_cash' => $total_cash,
            'total_formatted' => 'Rp ' . number_format($total_cash, 0, ',', '.')
        ]
    ]);

} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>