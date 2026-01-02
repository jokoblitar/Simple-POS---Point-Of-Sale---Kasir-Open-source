<?php
require_once 'auth_check.php';
require_once '../config/db_connect.php';

header('Content-Type: application/json');
$response = ['status' => 'error', 'message' => 'An unknown error occurred.'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $log_file = '/tmp/simplepos_log.txt';
    file_put_contents($log_file, "--- New Request ---\n", FILE_APPEND);

    $id = $_POST['id'] ?? null;
    $supplier_id = $_POST['supplier_id'] ?? '';
    $no_po = $_POST['no_po'] ?? '';
    $tanggal_po = $_POST['tanggal_po'] ?? '';
    $new_status = $_POST['status'] ?? 'pending';
    $purchaseOrderItemsJson = $_POST['purchase_order_items'] ?? '[]';

    // Basic validation
    if (empty($supplier_id) || empty($no_po) || empty($tanggal_po)) {
        $response['message'] = 'Required fields are missing.';
        echo json_encode($response);
        exit();
    }

    $purchaseOrderItems = json_decode($purchaseOrderItemsJson, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        $response['message'] = 'Invalid purchase order items data format.';
        echo json_encode($response);
        exit();
    }

    if (empty($purchaseOrderItems)) {
        $response['message'] = 'Purchase order must contain at least one item.';
        echo json_encode($response);
        exit();
    }

    $pdo->beginTransaction();
    try {
        // ... (validation code remains the same) ...

        $old_status = null;
        if ($id) {
            // Fetch old status before updating
            $stmt = $pdo->prepare("SELECT status FROM purchase_orders WHERE id = :id");
            $stmt->execute([':id' => $id]);
            $old_status = $stmt->fetchColumn();

            // Update existing purchase order
            $updateSql = "UPDATE purchase_orders SET supplier_id = :supplier_id, no_po = :no_po, tanggal_po = :tanggal_po, total_amount = :total_amount, status = :status WHERE id = :id";
            $params = [
                ':supplier_id' => $supplier_id,
                ':no_po' => $no_po,
                ':tanggal_po' => $tanggal_po,
                ':total_amount' => $calculated_total_amount,
                ':status' => $new_status,
                ':id' => $id
            ];
            file_put_contents($log_file, "Executing query: $updateSql with params: " . json_encode($params) . "\n", FILE_APPEND);
            $stmt = $pdo->prepare($updateSql);
            $stmt->execute($params);
            $purchase_order_id = $id;
            $response['message'] = 'Purchase Order updated successfully.';
        } else {
            // Insert new purchase order
            $insertSql = "INSERT INTO purchase_orders (supplier_id, no_po, tanggal_po, total_amount, status) VALUES (:supplier_id, :no_po, :tanggal_po, :total_amount, :status)";
            $params = [
                ':supplier_id' => $supplier_id,
                ':no_po' => $no_po,
                ':tanggal_po' => $tanggal_po,
                ':total_amount' => $calculated_total_amount,
                ':status' => $new_status
            ];
            file_put_contents($log_file, "Executing query: $insertSql with params: " . json_encode($params) . "\n", FILE_APPEND);
            $stmt = $pdo->prepare($insertSql);
            $stmt->execute($params);
            $purchase_order_id = $pdo->lastInsertId();
            $response['message'] = 'Purchase Order added successfully.';
        }

        // --- Handle Purchase Order Items ---
        // Delete old items if updating
        $deleteSql = "DELETE FROM purchase_order_items WHERE purchase_order_id = :purchase_order_id";
        $params = [':purchase_order_id' => $purchase_order_id];
        file_put_contents($log_file, "Executing query: $deleteSql with params: " . json_encode($params) . "\n", FILE_APPEND);
        $stmt = $pdo->prepare($deleteSql);
        $stmt->execute($params);

        // Insert new items
        $insertItemSql = "INSERT INTO purchase_order_items (purchase_order_id, product_id, quantity, unit_price, subtotal) VALUES (:purchase_order_id, :product_id, :quantity, :unit_price, :subtotal)";
        $stmt = $pdo->prepare($insertItemSql);
        foreach ($purchaseOrderItems as $item) {
            $params = [
                ':purchase_order_id' => $purchase_order_id,
                ':product_id' => $item['product_id'],
                ':quantity' => $item['quantity'],
                ':unit_price' => $item['unit_price'],
                ':subtotal' => (float)$item['quantity'] * (float)$item['unit_price']
            ];
            file_put_contents($log_file, "Executing query: $insertItemSql with params: " . json_encode($params) . "\n", FILE_APPEND);
            $stmt->execute($params);
        }

        // --- Stock Update Logic ---
        if ($new_status === 'completed' && $old_status !== 'completed') {
            foreach ($purchaseOrderItems as $item) {
                $updateStockSql = "UPDATE products SET stok_base = stok_base + :quantity WHERE id = :product_id";
                $params = [
                    ':quantity' => $item['quantity'],
                    ':product_id' => $item['product_id']
                ];
                file_put_contents($log_file, "Executing query: $updateStockSql with params: " . json_encode($params) . "\n", FILE_APPEND);
                $stmt = $pdo->prepare($updateStockSql);
                $stmt->execute($params);
            }
            $response['message'] .= " Stock updated.";
        }

        $pdo->commit();
        $response['status'] = 'success';

    } catch (PDOException $e) {
        $pdo->rollBack();
        http_response_code(500);
        $response['message'] = 'Database error: ' . $e->getMessage();
        file_put_contents($log_file, 'Purchase Order Save Error: ' . $e->getMessage() . "\n", FILE_APPEND);
    } catch (Exception $e) {
        $pdo->rollBack();
        http_response_code(500);
        $response['message'] = 'Server error: ' . $e->getMessage();
        file_put_contents($log_file, 'Purchase Order Save Error: ' . $e->getMessage() . "\n", FILE_APPEND);
    }
} else {
    http_response_code(405); // Method Not Allowed
    $response['message'] = 'Method not allowed.';
}

echo json_encode($response);
?>