<?php
require_once 'auth_check.php';
require_once '../config/db_connect.php';

header('Content-Type: application/json');

// Ensure only admins can access this data
if ($_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Access Denied. Only administrators can view user data.']);
    exit();
}

// DataTables server-side processing variables
$draw = $_POST['draw'] ?? 1;
$start = $_POST['start'] ?? 0;
$length = $_POST['length'] ?? 10;
$searchValue = $_POST['search']['value'] ?? '';

// Columns for searching and ordering
$columns = [
    'id', 'username', 'nama_lengkap', 'role', 'is_active', 'created_at'
];

// Build the query
$query = "SELECT id, username, nama_lengkap, role, is_active, created_at FROM users";
$totalRecordsQuery = "SELECT COUNT(*) as total FROM users";
$totalFilteredQuery = "SELECT COUNT(*) as total FROM users";

$whereClauses = [];
$params = [];

// Apply search filter
if (!empty($searchValue)) {
    $whereClauses[] = "(username LIKE :search_value OR nama_lengkap LIKE :search_value OR role LIKE :search_value)";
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
    $query .= " ORDER BY created_at DESC"; // Default order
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
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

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
    "data" => $users
];

echo json_encode($response);
?>