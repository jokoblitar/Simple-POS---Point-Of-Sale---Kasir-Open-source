<?php
require_once 'auth_check.php';
require_once '../config/db_connect.php';

header('Content-Type: application/json');

try {
    // DataTables server-side processing variables
    $draw = $_POST['draw'] ?? 1;
    $start = $_POST['start'] ?? 0;
    $length = $_POST['length'] ?? 10;
    $searchValue = $_POST['search']['value'] ?? '';

    // Columns for searching and ordering
    $columns = [
        'id', 'nama_supplier', 'kontak_person', 'telepon', 'alamat', 'is_active'
    ];

    // Build the query
    $query = "SELECT id, nama_supplier, kontak_person, telepon, alamat, is_active FROM suppliers";
    $totalRecordsQuery = "SELECT COUNT(*) as total FROM suppliers";
    $totalFilteredQuery = "SELECT COUNT(*) as total FROM suppliers";

    $whereClauses = [];
    $params = [];

    // Apply search filter
    if (!empty($searchValue)) {
        $whereClauses[] = "(nama_supplier LIKE :search_value OR kontak_person LIKE :search_value OR telepon LIKE :search_value)";
        $params[':search_value'] = "%$searchValue%";
    }

    if (!empty($whereClauses)) {
        $query .= " WHERE " . implode(" AND ", $whereClauses);
        $totalFilteredQuery .= " WHERE " . implode(" AND ", $whereClauses);
    }

    // Ordering
    if (isset($_POST['order'])) {
        $orderColumnIndex = $_POST['order'][0]['column'];
        $orderColumnName = $columns[$orderColumnIndex];
        $orderDir = $_POST['order'][0]['dir'];
        $query .= " ORDER BY $orderColumnName $orderDir";
    } else {
        $query .= " ORDER BY nama_supplier ASC"; // Default order
    }

    // Pagination
    if ($length != -1) {
        $query .= " LIMIT :start, :length";
    }

    // Prepare and execute the main query
    $stmt = $pdo->prepare($query);
    if ($length != -1) {
        $stmt->bindValue(':start', (int)$start, PDO::PARAM_INT);
        $stmt->bindValue(':length', (int)$length, PDO::PARAM_INT);
    }
    foreach ($params as $key => $val) {
        $stmt->bindValue($key, $val);
    }
    $stmt->execute();
    $suppliers = $stmt->fetchAll(PDO::FETCH_ASSOC);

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
        "data" => $suppliers
    ];

    echo json_encode($response);

} catch (PDOException $e) {
    // Catch database exceptions
    echo json_encode([
        "draw" => $_POST['draw'] ?? 1,
        "recordsTotal" => 0,
        "recordsFiltered" => 0,
        "data" => [],
        "error" => "Database error: " . $e->getMessage()
    ]);
} catch (Exception $e) {
    // Catch other exceptions
    echo json_encode([
        "draw" => $_POST['draw'] ?? 1,
        "recordsTotal" => 0,
        "recordsFiltered" => 0,
        "data" => [],
        "error" => "Server error: " . $e->getMessage()
    ]);
}
?>