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
    'shifts.id', 'users.username', 'shifts.waktu_buka', 'shifts.waktu_tutup', 
    'shifts.modal_awal', 'shifts.total_penjualan_system', 'shifts.uang_fisik_akhir', 
    'shifts.selisih', 'shifts.status'
];

// Build the query
$query = "SELECT 
            shifts.id, 
            users.username, 
            shifts.waktu_buka, 
            shifts.waktu_tutup, 
            shifts.modal_awal, 
            shifts.total_penjualan_system, 
            shifts.uang_fisik_akhir, 
            shifts.selisih, 
            shifts.status 
          FROM shifts 
          INNER JOIN users ON shifts.user_id = users.id";
          
$totalRecordsQuery = "SELECT COUNT(*) as total FROM shifts";
$totalFilteredQuery = "SELECT COUNT(*) as total FROM shifts INNER JOIN users ON shifts.user_id = users.id";

$whereClauses = [];
$params = [];

if (!empty($searchValue)) {
    $whereClauses[] = "(users.username LIKE :search_value 
                        OR shifts.status LIKE :search_value)";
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
    $query .= " ORDER BY shifts.waktu_buka DESC"; // Default order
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
$shifts = $stmt->fetchAll(PDO::FETCH_ASSOC);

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
    "data" => $shifts
];

header('Content-Type: application/json');
echo json_encode($response);
?>