<?php
require_once 'auth_check.php';
require_once '../config/db_connect.php';

header('Content-Type: application/json');
$response = ['status' => 'error', 'message' => 'An unknown error occurred.'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);

    $user_id = $_SESSION['user_id'];

    if (empty($input)) {
        $response['message'] = 'No order data provided.';
        echo json_encode($response);
        exit();
    }

    // 1. Check for active shift
    $stmt = $pdo->prepare("SELECT id FROM shifts WHERE user_id = :user_id AND status = 'open'");
    $stmt->execute([':user_id' => $user_id]);
    $activeShift = $stmt->fetch();

    if (!$activeShift) {
        $response['message'] = 'No active shift found. Please open a shift first.';
        echo json_encode($response);
        exit();
    }
    $shift_id = $activeShift['id'];

    // 2. Generate unique no_invoice
    // Format: INV/YYMM/SEQ (e.g., INV/2311/0001)
    $yearMonth = date('ym');
    $stmt = $pdo->query("SELECT COUNT(*) FROM orders WHERE no_invoice LIKE 'INV/{$yearMonth}/%'");
    $count = $stmt->fetchColumn();
    $sequence = str_pad($count + 1, 4, '0', STR_PAD_LEFT);
    $no_invoice = "INV/{$yearMonth}/{$sequence}";

    try {
        $pdo->beginTransaction();

        // 3. Insert into orders table
        $stmt = $pdo->prepare(
            "INSERT INTO orders (shift_id, no_invoice, tanggal, subtotal_barang, diskon_total, pajak_ppn, grand_total, bayar, kembali, metode_bayar)
             VALUES (:shift_id, :no_invoice, NOW(), :subtotal_barang, :diskon_total, :pajak_ppn, :grand_total, :bayar, :kembali, :metode_bayar)"
        );
        $stmt->execute([
            ':shift_id' => $shift_id,
            ':no_invoice' => $no_invoice,
            ':subtotal_barang' => $input['subtotal_barang'],
            ':diskon_total' => $input['diskon_total'],
            ':pajak_ppn' => $input['pajak_ppn'],
            ':grand_total' => $input['grand_total'],
            ':bayar' => $input['bayar'],
            ':kembali' => $input['kembali'],
            ':metode_bayar' => $input['metode_bayar']
        ]);
        $order_id = $pdo->lastInsertId();

        // 4. Loop through items and insert into order_items, update product stock
        foreach ($input['items'] as $item) {
            $stmt = $pdo->prepare(
                "INSERT INTO order_items (order_id, product_id, nama_barang_snapshot, harga_modal_snapshot, qty, satuan, harga_jual_deal, diskon_item, subtotal)
                 VALUES (:order_id, :product_id, :nama_barang_snapshot, :harga_modal_snapshot, :qty, :satuan, :harga_jual_deal, :diskon_item, :subtotal)"
            );
            $stmt->execute([
                ':order_id' => $order_id,
                ':product_id' => $item['product_id'],
                ':nama_barang_snapshot' => $item['nama_barang_snapshot'],
                ':harga_modal_snapshot' => $item['harga_modal_snapshot'],
                ':qty' => $item['qty'],
                ':satuan' => $item['satuan'],
                ':harga_jual_deal' => $item['harga_jual_deal'],
                ':diskon_item' => $item['diskon_item'],
                ':subtotal' => $item['subtotal']
            ]);

            // Update product stock
            $stmt = $pdo->prepare(
                "UPDATE products SET stok_base = stok_base - :qty WHERE id = :product_id"
            );
            $stmt->execute([
                ':qty' => $item['qty'],
                ':product_id' => $item['product_id']
            ]);
        }

        // 5. Update shifts.total_penjualan_system
        $stmt = $pdo->prepare(
            "UPDATE shifts SET total_penjualan_system = total_penjualan_system + :grand_total WHERE id = :shift_id"
        );
        $stmt->execute([
            ':grand_total' => $input['grand_total'],
            ':shift_id' => $shift_id
        ]);

        $pdo->commit();
        $response = ['status' => 'success', 'message' => 'Order saved successfully.', 'no_invoice' => $no_invoice, 'order_id' => $order_id];

    } catch (PDOException $e) {
        $pdo->rollBack();
        $response['message'] = 'Database error: ' . $e->getMessage();
    }
}

echo json_encode($response);
?>