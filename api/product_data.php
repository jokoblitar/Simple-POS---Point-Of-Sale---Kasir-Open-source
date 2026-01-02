<?php
require_once 'auth_check.php';
require_once '../config/db_connect.php';

header('Content-Type: application/json');

// Handle simple GET request for modal view
/****
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    try {
        $query = "SELECT id, barcode, plu, nama_barang, satuan_kecil, stok_base, harga_jual FROM products WHERE is_active = 1 ORDER BY nama_barang ASC";
        $stmt = $pdo->query($query);
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['status' => 'success', 'data' => $products]);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
    }
    exit;
}
****/

// GANTI SELURUH BLOK INI DI product_data.php
// Handle GET request for searching (for Enter/Quick Scan) OR full list (for Modal)
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    try {
        // Cek apakah ada parameter 'query' dari JavaScript (handleScanInput)
        $searchQuery = $_GET['query'] ?? '';
        
        $sql = "SELECT id, barcode, plu, nama_barang, satuan_kecil, stok_base, harga_jual 
                FROM products 
                WHERE is_active = 1";
        $params = [];
        
        if (!empty($searchQuery)) {
            // Jika ada query (dijalankan saat Enter)
            // Logika Pencarian: PLU, Barcode harus exact match (agar cepat), Nama Barang boleh LIKE
            $sql .= " AND (plu = :query_exact OR barcode = :query_exact OR nama_barang LIKE :query_like)";
            
            $params[':query_exact'] = $searchQuery;
            $params[':query_like'] = "%$searchQuery%";
            
            // Tambahkan LIMIT 1 jika ini Quick Scan, karena kita hanya butuh 1 produk
            // Namun, karena ada kemungkinan live search yang memanggil ini, kita batasi 50
            $sql .= " ORDER BY nama_barang ASC LIMIT 50";

        } else {
            // Jika TIDAK ada query (dijalankan saat klik View Products/Modal) - LOGIKA ASLI
            $sql .= " ORDER BY nama_barang ASC";
        }

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Format response agar sesuai dengan ekspektasi JS (array dalam 'data')
        echo json_encode(['status' => 'success', 'data' => $products]);

    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
    }
    exit;
}
// END BLOCK



// --- Existing DataTables server-side processing logic for POST requests ---

// DataTables server-side processing variables
$draw = $_POST['draw'] ?? 1;
$start = $_POST['start'] ?? 0;
$length = $_POST['length'] ?? 10;
$searchValue = $_POST['search']['value'] ?? '';

// Build the query
// $query = "SELECT id, barcode, plu, nama_barang, satuan_kecil, stok_base, harga_modal, harga_jual, tax_type, is_active FROM products";
// Tambahkan p.* dan c.nama_kategori serta JOIN
$query = "SELECT p.id, p.barcode, p.plu, p.nama_barang, p.satuan_kecil, p.stok_base, p.harga_modal, p.harga_jual, p.tax_type, p.is_active, p.category_id, c.nama_kategori 
          FROM products p 
          LEFT JOIN categories c ON p.category_id = c.id";
          
$totalRecordsQuery = "SELECT COUNT(*) as total FROM products";
$totalFilteredQuery = "SELECT COUNT(*) as total FROM products";

/**
if (!empty($searchValue)) {
    $searchCondition = " WHERE (barcode LIKE :search OR plu LIKE :search OR nama_barang LIKE :search)";
    $query .= $searchCondition;
    $totalFilteredQuery .= $searchCondition;
}
**////////////

if (!empty($searchValue)) {
    // Tambahkan alias p. di depan kolom dan tambahkan pencarian kategori
    $searchCondition = " WHERE (p.barcode LIKE :search OR p.plu LIKE :search OR p.nama_barang LIKE :search OR c.nama_kategori LIKE :search)"; 
    $query .= $searchCondition;
    
    // Khusus untuk count filter, kita perlu join juga
    $totalFilteredQuery = "SELECT COUNT(*) as total FROM products p LEFT JOIN categories c ON p.category_id = c.id " . $searchCondition;
}

// Ordering
if (isset($_POST['order'])) {
    
    //$columns = ['id', 'barcode', 'plu', 'nama_barang', 'satuan_kecil', 'stok_base', 'harga_modal', 'harga_jual', 'tax_type', 'is_active'];
    // Tambahkan p. di depan
    $columns = ['p.id', 'p.barcode', 'p.plu', 'p.nama_barang', 'c.nama_kategori', 'p.satuan_kecil', 'p.stok_base', 'p.harga_modal', 'p.harga_jual', 'p.tax_type', 'p.is_active'];
    $column = $columns[$_POST['order'][0]['column']];
    $dir = $_POST['order'][0]['dir'];
    $query .= " ORDER BY $column $dir";
} else {
    $query .= " ORDER BY nama_barang ASC";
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
if (!empty($searchValue)) {
    $stmt->bindValue(':search', "%$searchValue%");
}
$stmt->execute();
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get total records
$totalRecords = $pdo->query($totalRecordsQuery)->fetchColumn();

// Get total filtered records
if (!empty($searchValue)) {
    $stmt = $pdo->prepare($totalFilteredQuery);
    $stmt->bindValue(':search', "%$searchValue%");
    $stmt->execute();
    $totalFiltered = $stmt->fetchColumn();
} else {
    $totalFiltered = $totalRecords;
}

// Prepare the JSON response
$response = [
    "draw" => intval($draw),
    "recordsTotal" => intval($totalRecords),
    "recordsFiltered" => intval($totalFiltered),
    "data" => $products
];

echo json_encode($response);
?>