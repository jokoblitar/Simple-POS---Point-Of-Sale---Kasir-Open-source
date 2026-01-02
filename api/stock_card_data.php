<?php
require_once 'auth_check.php';
require_once '../config/db_connect.php';

header('Content-Type: application/json');
$response = ['status' => 'error', 'message' => 'An unknown error occurred.'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $product_id = $_POST['product_id'] ?? null;
    $start_date = $_POST['start_date'] ?? null;
    $end_date = $_POST['end_date'] ?? null;

    if (empty($product_id) || empty($start_date) || empty($end_date)) {
        $response['message'] = 'Product and date range are required.';
        echo json_encode($response);
        exit();
    }

    // Add time to dates to make the range inclusive
    $start_date_time = $start_date . ' 00:00:00';
    $end_date_time = $end_date . ' 23:59:59';

    try {
        $pdo->beginTransaction();

        // Get product name
        $stmt = $pdo->prepare("SELECT nama_barang FROM products WHERE id = :product_id");
        $stmt->execute([':product_id' => $product_id]);
        $product_name = $stmt->fetchColumn();

        if (!$product_name) {
            $response['message'] = 'Product not found.';
            echo json_encode($response);
            exit();
        }

        // --- Calculate Initial Stock ---
        // Get total purchases before start_date
        $stmt = $pdo->prepare("
            SELECT COALESCE(SUM(poi.quantity), 0)
            FROM purchase_order_items poi
            JOIN purchase_orders po ON poi.purchase_order_id = po.id
            WHERE poi.product_id = :product_id AND po.status = 'completed' AND po.tanggal_po < :start_date
        ");
        $stmt->execute([':product_id' => $product_id, ':start_date' => $start_date_time]);
        $total_purchases_before = $stmt->fetchColumn();

        // Get total sales before start_date
        $stmt = $pdo->prepare("
            SELECT COALESCE(SUM(oi.qty), 0)
            FROM order_items oi
            JOIN orders o ON oi.order_id = o.id
            WHERE oi.product_id = :product_id AND o.tanggal < :start_date
        ");
        $stmt->execute([':product_id' => $product_id, ':start_date' => $start_date_time]);
        $total_sales_before = $stmt->fetchColumn();
        
        $initial_stock = $total_purchases_before - $total_sales_before;

        // --- Fetch Transactions within Date Range ---
        // Purchases (Stock In)
        $stmt_purchases = $pdo->prepare("
            SELECT
                po.tanggal_po as date,
                'Purchase' as transaction,
                po.no_po as ref_no,
                poi.quantity as stock_in,
                0 as stock_out
            FROM purchase_order_items poi
            JOIN purchase_orders po ON poi.purchase_order_id = po.id
            WHERE poi.product_id = :product_id
              AND po.status = 'completed'
              AND po.tanggal_po BETWEEN :start_date AND :end_date
        ");
        $stmt_purchases->execute([
            ':product_id' => $product_id,
            ':start_date' => $start_date_time,
            ':end_date' => $end_date_time
        ]);
        $purchases = $stmt_purchases->fetchAll(PDO::FETCH_ASSOC);

        // Sales (Stock Out)
        $stmt_sales = $pdo->prepare("
            SELECT
                o.tanggal as date,
                'Sale' as transaction,
                o.no_invoice as ref_no,
                0 as stock_in,
                oi.qty as stock_out
            FROM order_items oi
            JOIN orders o ON oi.order_id = o.id
            WHERE oi.product_id = :product_id
              AND o.tanggal BETWEEN :start_date AND :end_date
        ");
        $stmt_sales->execute([
            ':product_id' => $product_id,
            ':start_date' => $start_date_time,
            ':end_date' => $end_date_time
        ]);
        $sales = $stmt_sales->fetchAll(PDO::FETCH_ASSOC);

        // Combine and sort transactions
        $transactions = array_merge($purchases, $sales);
        usort($transactions, function($a, $b) {
            return strtotime($a['date']) - strtotime($b['date']);
        });

        $pdo->commit();
        
        $response = [
            'status' => 'success',
            'product_name' => $product_name,
            'initial_stock' => number_format($initial_stock, 2),
            'data' => $transactions
        ];

    } catch (PDOException $e) {
        $pdo->rollBack();
        http_response_code(500);
        $response['message'] = 'Database error: ' . $e->getMessage();
    }
} else {
    http_response_code(405);
    $response['message'] = 'Method not allowed.';
}

echo json_encode($response);
?>
