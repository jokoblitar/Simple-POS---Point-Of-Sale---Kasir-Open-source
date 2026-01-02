<?php
require_once 'auth_check.php';
require_once '../config/db_connect.php';

header('Content-Type: application/json');
$response = ['status' => 'error', 'message' => 'An unknown error occurred.', 'data' => []];

try {
    if (isset($_POST['id']) && isset($_POST['fetch_items']) && $_POST['fetch_items'] === 'true') {
        // Fetch a single purchase order with its items
        $po_id = $_POST['id'];

        // Fetch purchase order details
        $stmt = $pdo->prepare("SELECT 
                                    po.id, 
                                    po.supplier_id,
                                    s.nama_supplier, 
                                    po.no_po, 
                                    po.tanggal_po, 
                                    po.total_amount, 
                                    po.status
                                FROM purchase_orders po
                                INNER JOIN suppliers s ON po.supplier_id = s.id
                                WHERE po.id = :id");
        $stmt->execute([':id' => $po_id]);
        $purchaseOrder = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($purchaseOrder) {
            // Fetch associated items
            $stmt = $pdo->prepare("SELECT 
                                        poi.id, 
                                        poi.product_id, 
                                        p.nama_barang, 
                                        poi.quantity, 
                                        poi.unit_price,
                                        poi.subtotal
                                    FROM purchase_order_items poi
                                    INNER JOIN products p ON poi.product_id = p.id
                                    WHERE poi.purchase_order_id = :purchase_order_id");
            $stmt->execute([':purchase_order_id' => $po_id]);
            $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $purchaseOrder['items'] = $items;
            $response = [
                "status" => "success",
                "data" => [$purchaseOrder] // Return as array for consistency with DataTables structure
            ];
        } else {
            $response['message'] = 'Purchase Order not found.';
        }
    } else {
        // Original DataTables server-side processing variables
        $draw = $_POST['draw'] ?? 1;
        $start = $_POST['start'] ?? 0;
        $length = $_POST['length'] ?? 10;
        $searchValue = $_POST['search']['value'] ?? '';

        // Columns for searching and ordering
        $columns = [
            'purchase_orders.id',
            'purchase_orders.no_po',
            'suppliers.nama_supplier',
            'purchase_orders.tanggal_po',
            'purchase_orders.total_amount',
            'purchase_orders.status'
        ];

        // Base query
        $query = "SELECT 
                    purchase_orders.id,
                    purchase_orders.no_po,
                    suppliers.nama_supplier,
                    purchase_orders.tanggal_po,
                    purchase_orders.total_amount,
                    purchase_orders.status 
                  FROM purchase_orders 
                  INNER JOIN suppliers ON purchase_orders.supplier_id = suppliers.id";
                  
        $totalRecordsQuery = "SELECT COUNT(*) FROM purchase_orders";
        $totalFilteredQuery = "SELECT COUNT(*) 
                               FROM purchase_orders 
                               INNER JOIN suppliers ON purchase_orders.supplier_id = suppliers.id";

        $whereClauses = [];
        $params = [];

        if (!empty($searchValue)) {
            // Search across relevant columns
            $whereClauses[] = "(purchase_orders.no_po LIKE :search_value 
                                OR suppliers.nama_supplier LIKE :search_value 
                                OR purchase_orders.status LIKE :search_value)";
            $params[':search_value'] = "%$searchValue%";
        }

        if (!empty($whereClauses)) {
            $query .= " WHERE " . implode(" AND ", $whereClauses);
            $totalFilteredQuery .= " WHERE " . implode(" AND ", $whereClauses);
        }

        // Ordering
        if (isset($_POST['order']) && count($_POST['order']) > 0) {
            $orderColumnIndex = $_POST['order'][0]['column'];
            $orderColumnName = $columns[$orderColumnIndex];
            $orderDir = $_POST['order'][0]['dir'];
            // Basic sanitization for order direction
            $orderDir = (strtolower($orderDir) === 'asc') ? 'ASC' : 'DESC';
            $query .= " ORDER BY " . $orderColumnName . " " . $orderDir;
        } else {
            $query .= " ORDER BY purchase_orders.tanggal_po DESC"; // Default order
        }

        // Pagination
        $query .= " LIMIT :start, :length";

        // Prepare and execute the main query
        $stmt = $pdo->prepare($query);
        $stmt->bindValue(':start', (int)$start, PDO::PARAM_INT);
        $stmt->bindValue(':length', (int)$length, PDO::PARAM_INT);
        foreach ($params as $key => $val) {
            $stmt->bindValue($key, $val);
        }
        $stmt->execute();
        $purchaseOrders = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Get total records
        $totalRecords = $pdo->query($totalRecordsQuery)->fetchColumn();

        // Get total filtered records
        $stmt = $pdo->prepare($totalFilteredQuery);
        foreach ($params as $key => $val) {
            $stmt->bindValue($key, $val);
        }
        $stmt->execute();
        $totalFiltered = $stmt->fetchColumn();

        // Prepare the JSON response
        $response = [
            "draw" => intval($draw),
            "recordsTotal" => intval($totalRecords),
            "recordsFiltered" => intval($totalFiltered),
            "data" => $purchaseOrders
        ];
    }

} catch (PDOException $e) {
    http_response_code(500);
    $response['message'] = 'Database error: ' . $e->getMessage();
}

echo json_encode($response);
?>