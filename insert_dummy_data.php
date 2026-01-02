<?php
require_once 'config/db_connect.php';

echo "<h2>Inserting Dummy Data...</h2>";

try {
    // Insert Dummy Cashier User
    $username_kasir = 'kasir1';
    $password_kasir = password_hash('password', PASSWORD_DEFAULT);
    $nama_lengkap_kasir = 'Kasir Satu';

    $stmt = $pdo->prepare("INSERT INTO users (username, password, nama_lengkap, role, is_active) VALUES (:username, :password, :nama_lengkap, 'kasir', 1) ON DUPLICATE KEY UPDATE nama_lengkap = VALUES(nama_lengkap), role = VALUES(role), is_active = VALUES(is_active)");
    $stmt->execute([
        ':username' => $username_kasir,
        ':password' => $password_kasir,
        ':nama_lengkap' => $nama_lengkap_kasir
    ]);
    echo "<p>Dummy cashier user 'kasir1' (password: password) inserted/updated.</p>";

    // Insert Dummy Products
    $products_data = [
        [
            'barcode' => 'P001',
            'plu' => '0001',
            'nama_barang' => 'Nasi Goreng Spesial',
            'satuan_kecil' => 'Porsi',
            'stok_base' => 100,
            'harga_modal' => 15000,
            'harga_jual' => 25000,
            'tax_type' => 'exclude',
            'is_active' => 1
        ],
        [
            'barcode' => 'P002',
            'plu' => '0002',
            'nama_barang' => 'Mie Ayam Bakso',
            'satuan_kecil' => 'Porsi',
            'stok_base' => 80,
            'harga_modal' => 12000,
            'harga_jual' => 20000,
            'tax_type' => 'none',
            'is_active' => 1
        ],
        [
            'barcode' => 'P003',
            'plu' => '0003',
            'nama_barang' => 'Es Teh Manis',
            'satuan_kecil' => 'Gelas',
            'stok_base' => 200,
            'harga_modal' => 3000,
            'harga_jual' => 5000,
            'tax_type' => 'none',
            'is_active' => 1
        ],
        [
            'barcode' => 'P004',
            'plu' => '0004',
            'nama_barang' => 'Kopi Susu Panas',
            'satuan_kecil' => 'Cangkir',
            'stok_base' => 150,
            'harga_modal' => 7000,
            'harga_jual' => 12000,
            'tax_type' => 'none',
            'is_active' => 1
        ],
        [
            'barcode' => 'P005',
            'plu' => '0005',
            'nama_barang' => 'Aqua Botol 600ml',
            'satuan_kecil' => 'Botol',
            'stok_base' => 300,
            'harga_modal' => 2500,
            'harga_jual' => 4000,
            'tax_type' => 'none',
            'is_active' => 1
        ],
        [
            'barcode' => 'P006',
            'plu' => '0006',
            'nama_barang' => 'Indomie Goreng',
            'satuan_kecil' => 'Bungkus',
            'stok_base' => 500,
            'harga_modal' => 2000,
            'harga_jual' => 3500,
            'tax_type' => 'none',
            'is_active' => 1
        ]
    ];

    foreach ($products_data as $product) {
        $stmt = $pdo->prepare("INSERT INTO products (barcode, plu, nama_barang, satuan_kecil, stok_base, harga_modal, harga_jual, tax_type, is_active) VALUES (:barcode, :plu, :nama_barang, :satuan_kecil, :stok_base, :harga_modal, :harga_jual, :tax_type, :is_active) ON DUPLICATE KEY UPDATE nama_barang = VALUES(nama_barang), satuan_kecil = VALUES(satuan_kecil), stok_base = VALUES(stok_base), harga_modal = VALUES(harga_modal), harga_jual = VALUES(harga_jual), tax_type = VALUES(tax_type), is_active = VALUES(is_active)");
        $stmt->execute($product);
        echo "<p>Product '{$product['nama_barang']}' inserted/updated.</p>";
    }

    echo "<h3>Dummy data insertion complete.</h3>";

} catch (PDOException $e) {
    echo "<p style='color:red;'>Error inserting dummy data: " . $e->getMessage() . "</p>";
}
?>