<?php
require_once 'config/db_connect.php';

echo "<h2>Database Setup Script</h2>";

// SQL statements for table creation from simplepos.md
$sql_statements = [
    "CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL, -- password_hash()
        nama_lengkap VARCHAR(100),
        role ENUM('admin', 'kasir') DEFAULT 'kasir',
        is_active TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    );",
    "CREATE TABLE IF NOT EXISTS shifts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT,
        waktu_buka DATETIME,
        waktu_tutup DATETIME,
        modal_awal DECIMAL(15, 2) DEFAULT 0,
        total_penjualan_system DECIMAL(15, 2) DEFAULT 0,
        uang_fisik_akhir DECIMAL(15, 2) DEFAULT 0, -- Diisi saat closing
        selisih DECIMAL(15, 2) DEFAULT 0, -- (Fisik - System)
        status ENUM('open', 'closed') DEFAULT 'open'
    );",
    "CREATE TABLE IF NOT EXISTS cash_flows (
        id INT AUTO_INCREMENT PRIMARY KEY,
        shift_id INT,
        jenis ENUM('masuk_lain', 'keluar_ops', 'setor_bos') NOT NULL,
        nominal DECIMAL(15, 2) NOT NULL,
        keterangan VARCHAR(255),
        waktu DATETIME DEFAULT CURRENT_TIMESTAMP
    );",
    "CREATE TABLE IF NOT EXISTS products (
        id INT AUTO_INCREMENT PRIMARY KEY,
        -- Identitas Hybrid (Scan & Manual)
        barcode VARCHAR(30) UNIQUE,
        plu VARCHAR(10) UNIQUE,
        nama_barang VARCHAR(100) NOT NULL,
        -- Stok & Harga (MVP use Base Unit)
        satuan_kecil VARCHAR(20) DEFAULT 'Pcs',
        stok_base DECIMAL(10, 2) DEFAULT 0,
        harga_modal DECIMAL(15, 2) DEFAULT 0,
        harga_jual DECIMAL(15, 2) DEFAULT 0,
        -- Logic Pajak (Hybrid)
        tax_type ENUM('none', 'include', 'exclude') DEFAULT 'none',
        is_active TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    );",
    "CREATE TABLE IF NOT EXISTS orders (
        id INT AUTO_INCREMENT PRIMARY KEY,
        shift_id INT, -- Link ke user shift aktif
        no_invoice VARCHAR(30), -- Format: INV/YYMM/SEQ
        tanggal DATETIME,
        -- Keuangan
        subtotal_barang DECIMAL(15, 2),
        diskon_total DECIMAL(15, 2) DEFAULT 0,
        pajak_ppn DECIMAL(15, 2) DEFAULT 0,
        grand_total DECIMAL(15, 2),
        bayar DECIMAL(15, 2),
        kembali DECIMAL(15, 2),
        metode_bayar ENUM('tunai', 'qris', 'transfer') DEFAULT 'tunai'
    );",
    "CREATE TABLE IF NOT EXISTS order_items (
        id INT AUTO_INCREMENT PRIMARY KEY,
        order_id INT,
        product_id INT,
        -- Snapshot Data (PENTING: Jangan ambil dari master saat report)
        nama_barang_snapshot VARCHAR(100),
        harga_modal_snapshot DECIMAL(15, 2),
        qty DECIMAL(10, 2),
        satuan VARCHAR(20),
        harga_jual_deal DECIMAL(15, 2), -- Harga final setelah nego/diskon
        diskon_item DECIMAL(15, 2) DEFAULT 0,
        subtotal DECIMAL(15, 2),
        FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
    );",
    "CREATE TABLE IF NOT EXISTS suppliers (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nama_supplier VARCHAR(100) NOT NULL,
        kontak_person VARCHAR(100),
        telepon VARCHAR(20),
        alamat TEXT,
        is_active TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    );",
    "CREATE TABLE IF NOT EXISTS purchase_orders (
        id INT AUTO_INCREMENT PRIMARY KEY,
        supplier_id INT,
        no_po VARCHAR(30), -- Format: PO/YYMM/SEQ
        tanggal_po DATETIME,
        total_amount DECIMAL(15, 2),
        status ENUM('pending', 'completed', 'cancelled') DEFAULT 'pending',
        FOREIGN KEY (supplier_id) REFERENCES suppliers(id)
    );",
    "CREATE TABLE IF NOT EXISTS purchase_order_items (
        id INT AUTO_INCREMENT PRIMARY KEY,
        purchase_order_id INT,
        product_id INT,
        qty DECIMAL(10, 2),
        harga_beli DECIMAL(15, 2),
        subtotal DECIMAL(15, 2),
        FOREIGN KEY (purchase_order_id) REFERENCES purchase_orders(id) ON DELETE CASCADE,
        FOREIGN KEY (product_id) REFERENCES products(id)
    );"
];

foreach ($sql_statements as $sql) {
    try {
        $pdo->exec($sql);
        echo "<p>Table created/checked: " . substr($sql, 0, strpos($sql, '(')) . "</p>";
    } catch (PDOException $e) {
        echo "<p style='color:red;'>Error creating table: " . $e->getMessage() . "</p>";
    }
}

// Check if any users exist
try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM users");
    $userCount = $stmt->fetchColumn();

    if ($userCount == 0) {
        // Insert default admin user
        $default_username = 'admin';
        $default_password = 'password'; // Use a strong password in production!
        $hashed_password = password_hash($default_password, PASSWORD_DEFAULT);

        $stmt = $pdo->prepare("INSERT INTO users (username, password, nama_lengkap, role) VALUES (:username, :password, :nama_lengkap, :role)");
        $stmt->execute([
            ':username' => $default_username,
            ':password' => $hashed_password,
            ':nama_lengkap' => 'Administrator',
            ':role' => 'admin'
        ]);
        echo "<p style='color:green;'>Default admin user ('admin'/'password') created successfully.</p>";
    } else {
        echo "<p>Users table already contains data. No default admin user added.</p>";
    }
} catch (PDOException $e) {
    echo "<p style='color:red;'>Error checking/inserting default user: " . $e->getMessage() . "</p>";
}

echo "<p>Database setup complete.</p>";
?>