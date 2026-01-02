<?php
// FILE: api/shift_data.php (DENGAN FILTER PERAN PENGGUNA)

require_once 'auth_check.php';
require_once '../config/db_connect.php';

// Ambil data sesi pengguna
$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'] ?? 'kasir'; // Asumsikan default role jika tidak ada (misalnya 'kasir')

// DataTables server-side processing variables
$draw = $_POST['draw'] ?? 1;
$start = $_POST['start'] ?? 0;
$length = $_POST['length'] ?? 10;
$searchValue = $_POST['search']['value'] ?? '';

// Definisikan kolom untuk DataTables.
$columns = [
    'u.username',
    's.waktu_buka',
    's.waktu_tutup',
    's.modal_awal',
    's.total_penjualan_system',
    'total_cash_in_lain',
    'total_cash_out',
    's.uang_fisik_akhir',
    's.selisih',
    's.status',
    's.id'
];

// Kueri Utama
$query = "SELECT 
            s.id, 
            u.username, 
            s.waktu_buka, 
            s.waktu_tutup, 
            s.modal_awal, 
            s.total_penjualan_system, 
            s.uang_fisik_akhir, 
            s.selisih, 
            s.status,
            COALESCE(SUM(CASE WHEN cf.jenis = 'masuk_lain' THEN cf.nominal ELSE 0 END), 0) AS total_cash_in_lain,
            COALESCE(SUM(CASE WHEN cf.jenis IN ('keluar_ops', 'setor_bos') THEN cf.nominal ELSE 0 END), 0) AS total_cash_out
          FROM shifts s
          INNER JOIN users u ON s.user_id = u.id
          LEFT JOIN cash_flows cf ON s.id = cf.shift_id
          "; 
          
$totalRecordsQuery = "SELECT COUNT(*) as total FROM shifts";
$totalFilteredQuery = "SELECT COUNT(DISTINCT s.id) as total FROM shifts s INNER JOIN users u ON s.user_id = u.id";

$whereClauses = [];
$params = [];

// =================================================================
// LOGIKA FILTER BERDASARKAN PERAN (Perubahan Utama)
// =================================================================
if ($user_role !== 'admin') {
    // Jika BUKAN admin, hanya tampilkan shift milik pengguna yang sedang login
    $whereClauses[] = "s.user_id = :current_user_id";
    $params[':current_user_id'] = $user_id;
    
    // Perbarui total query juga
    $totalRecordsQuery = "SELECT COUNT(*) as total FROM shifts WHERE user_id = :current_user_id";
    $totalFilteredQuery = "SELECT COUNT(DISTINCT s.id) as total FROM shifts s INNER JOIN users u ON s.user_id = u.id WHERE s.user_id = :current_user_id";
}


// Apply search filter (tetap sama)
if (!empty($searchValue)) {
    $whereClauses[] = "(u.username LIKE :search_value 
                        OR s.status LIKE :search_value)";
    $params[':search_value'] = "%$searchValue%";
}

if (!empty($whereClauses)) {
    $query .= " WHERE " . implode(" AND ", $whereClauses);
    
    // Cek apakah totalFilteredQuery perlu WHERE tambahan (jika ada search_value)
    if (!empty($searchValue)) {
         $totalFilteredQuery .= " AND " . implode(" AND ", array_filter($whereClauses, function($clause) {
            return strpos($clause, 's.user_id') === false; // Jangan duplikat user_id filter
        }));
    }
}


// Group By (Wajib karena ada SUM)
$query .= " GROUP BY s.id, u.username, s.waktu_buka, s.waktu_tutup, s.modal_awal, s.total_penjualan_system, s.uang_fisik_akhir, s.selisih, s.status";


// Ordering Logic
if (isset($_POST['order'])) {
    $orderColumnIndex = (int)$_POST['order'][0]['column'];
    
    if (isset($columns[$orderColumnIndex])) {
        $orderColumnName = $columns[$orderColumnIndex];
        $orderDir = $_POST['order'][0]['dir'];
        
        if ($orderColumnName !== 's.id') {
            $query .= " ORDER BY $orderColumnName $orderDir";
        }
    }
} else {
    $query .= " ORDER BY s.waktu_buka DESC"; // Default order
}

// Pagination
$query .= " LIMIT :start, :length";

// Prepare and execute the main query
$stmt = $pdo->prepare($query);
$stmt->bindValue(':start', (int)$start, PDO::PARAM_INT);
$stmt->bindValue(':length', (int)$length, PDO::PARAM_INT);

// Bind parameter untuk user_id jika bukan admin
if ($user_role !== 'admin') {
    $stmt->bindValue(':current_user_id', $user_id, PDO::PARAM_INT);
}

foreach ($params as $key => $val) {
    if ($key !== ':current_user_id') { // Hindari binding ulang
        $stmt->bindValue($key, $val);
    }
}

$stmt->execute();
$shifts = $stmt->fetchAll(PDO::FETCH_ASSOC);

// LOGIKA HITUNG ULANG SELISIH DAN FORMAT
$processedShifts = [];
foreach ($shifts as $shift) {
    $modalAwal = (float)$shift['modal_awal'];
    $totalPenjualanSystem = (float)$shift['total_penjualan_system'];
    $totalCashInLain = (float)$shift['total_cash_in_lain'];
    $totalCashOut = (float)$shift['total_cash_out'];
    
    $cashExpected = $modalAwal + $totalPenjualanSystem + $totalCashInLain - $totalCashOut;
    
    if ($shift['status'] === 'closed') {
        $uangFisikAkhir = (float)$shift['uang_fisik_akhir'];
        $actualDifference = $uangFisikAkhir - $cashExpected;
        $shift['selisih'] = number_format($actualDifference, 2, '.', ',');
    } else {
        $shift['selisih'] = 'Exp: ' . number_format($cashExpected, 2, '.', ',');
    }
    
    $shift['modal_awal'] = number_format($shift['modal_awal'], 2, '.', ',');
    $shift['total_penjualan_system'] = number_format($shift['total_penjualan_system'], 2, '.', ',');
    $shift['uang_fisik_akhir'] = $shift['uang_fisik_akhir'] !== null ? number_format($shift['uang_fisik_akhir'], 2, '.', ',') : '0.00';
    $shift['total_cash_in_lain'] = number_format($shift['total_cash_in_lain'], 2, '.', ',');
    $shift['total_cash_out'] = number_format($shift['total_cash_out'], 2, '.', ',');
    
    $processedShifts[] = $shift;
}

// Get total records (menggunakan parameter binding jika ada filter user_id)
$stmtTotal = $pdo->prepare($totalRecordsQuery);
if ($user_role !== 'admin') {
    $stmtTotal->bindValue(':current_user_id', $user_id, PDO::PARAM_INT);
}
$stmtTotal->execute();
$totalRecords = $stmtTotal->fetchColumn();


// Get total filtered records
$stmtFiltered = $pdo->prepare($totalFilteredQuery);
// Bind parameter untuk user_id dan search_value jika ada
if ($user_role !== 'admin') {
    $stmtFiltered->bindValue(':current_user_id', $user_id, PDO::PARAM_INT);
}
if (isset($params[':search_value'])) {
    $stmtFiltered->bindValue(':search_value', $params[':search_value']);
}
$stmtFiltered->execute();
$totalFiltered = $stmtFiltered->fetchColumn();


// Prepare the JSON response
$response = [
    "draw" => intval($draw),
    "recordsTotal" => intval($totalRecords),
    "recordsFiltered" => intval($totalFiltered),
    "data" => $processedShifts 
];

header('Content-Type: application/json');
echo json_encode($response);
?>