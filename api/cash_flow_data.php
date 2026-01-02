<?php
require_once 'auth_check.php';
require_once '../config/db_connect.php';

// DataTables server-side processing variables
$draw = $_POST['draw'] ?? 1;
$start = $_POST['start'] ?? 0;
$length = $_POST['length'] ?? 10;
$searchValue = $_POST['search']['value'] ?? '';

// Columns for searching and ordering
$columns = [
    'id', 'shift_id', 'jenis', 'nominal', 'keterangan', 'waktu'
];

// Build the query
$query = "SELECT id, shift_id, jenis, nominal, keterangan, waktu FROM cash_flows";
$totalRecordsQuery = "SELECT COUNT(*) as total FROM cash_flows";
$totalFilteredQuery = "SELECT COUNT(*) as total FROM cash_flows";

$whereClauses = [];
$params = [];

// Apply search filter
if (!empty($searchValue)) {
    $whereClauses[] = "(jenis LIKE :search_value OR keterangan LIKE :search_value)";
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
    $query .= " ORDER BY waktu DESC"; // Default order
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
$cashFlows = $stmt->fetchAll(PDO::FETCH_ASSOC);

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
    "data" => $cashFlows
];

header('Content-Type: application/json');
echo json_encode($response);
?>