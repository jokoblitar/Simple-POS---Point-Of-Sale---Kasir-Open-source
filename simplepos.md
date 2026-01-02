 
# PROJECT SPECIFICATION: SIMPLE POS (POINT OF SALE)

## 1. Project Overview
Aplikasi POS (Kasir) berbasis web yang ringan, scalable, dan secure untuk penggunaan retail/toko.
- **Goal:** MVP (Minimum Viable Product) untuk fase awal, tapi database siap untuk fitur kompleks (Multi-satuan, Grosir, PPN) di masa depan.
- **Target User:** Kasir (Frontliner) dan Admin (Owner/Backoffice).

## 2. Tech Stack
- **Backend:** PHP Native (Wajib menggunakan PDO & JSON Output).
- **Frontend:** HTML5, Bootstrap 5, jQuery.
- **Datagrid:** DataTables (Server-side Processing).
- **Database:** MySQL / MariaDB.
- **Architecture:** API-based (Frontend memanggil Backend via AJAX/Fetch).

## 3. Directory Structure
/project-pos
|-- /assets (css, js, images)
|-- /api
|   |-- auth_check.php (Session Gatekeeper)
|   |-- .htaccess (Options -Indexes)
|   |-- [feature]_data.php
|   |-- [feature]_save.php
|-- /views
|   |-- [feature].html
|-- /config
|   |-- db_connect.php
|-- index.php (Login/Dashboard)

## 4. Database Schema (Single Source of Truth)

```sql
-- USER MANAGEMENT
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL, -- password_hash()
    nama_lengkap VARCHAR(100),
    role ENUM('admin', 'kasir') DEFAULT 'kasir',
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- SHIFT & CASH CONTROL
CREATE TABLE shifts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    waktu_buka DATETIME,
    waktu_tutup DATETIME,
    modal_awal DECIMAL(15, 2) DEFAULT 0,
    total_penjualan_system DECIMAL(15, 2) DEFAULT 0,
    uang_fisik_akhir DECIMAL(15, 2) DEFAULT 0, -- Diisi saat closing
    selisih DECIMAL(15, 2) DEFAULT 0, -- (Fisik - System)
    status ENUM('open', 'closed') DEFAULT 'open'
);

CREATE TABLE cash_flows (
    id INT AUTO_INCREMENT PRIMARY KEY,
    shift_id INT,
    jenis ENUM('masuk_lain', 'keluar_ops', 'setor_bos') NOT NULL,
    nominal DECIMAL(15, 2) NOT NULL,
    keterangan VARCHAR(255),
    waktu DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- MASTER DATA PRODUK
CREATE TABLE products (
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
);

-- TRANSAKSI HEADER
CREATE TABLE orders (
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
);

-- TRANSAKSI DETAIL
CREATE TABLE order_items (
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
);

-- SUPPLIERS
CREATE TABLE suppliers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_supplier VARCHAR(100) NOT NULL,
    kontak_person VARCHAR(100),
    telepon VARCHAR(20),
    alamat TEXT,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- PURCHASE ORDERS (HEADER)
CREATE TABLE purchase_orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    supplier_id INT,
    no_po VARCHAR(30), -- Format: PO/YYMM/SEQ
    tanggal_po DATETIME,
    total_amount DECIMAL(15, 2),
    status ENUM('pending', 'completed', 'cancelled') DEFAULT 'pending',
    FOREIGN KEY (supplier_id) REFERENCES suppliers(id)
);

-- PURCHASE ORDER ITEMS (DETAIL)
CREATE TABLE purchase_order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    purchase_order_id INT,
    product_id INT,
    qty DECIMAL(10, 2),
    harga_beli DECIMAL(15, 2),
    subtotal DECIMAL(15, 2),
    FOREIGN KEY (purchase_order_id) REFERENCES purchase_orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id)
);

## 5. Business Logic Rules

### A. Identitas Barang
- Input box kasir hanya SATU.
- Backend mencari urutan: Cek Barcode -> Jika null, Cek PLU -> Jika null, Cari Nama (LIKE).

### B. Pajak (PPN)
- `tax_type` = 'none': Barang sembako/jasa. PPN = 0.
- `tax_type` = 'include': Harga DB Rp 11.100. Display Rp 11.100. PPN dihitung mundur untuk laporan (11.100 / 1.11).
- `tax_type` = 'exclude': Harga DB Rp 10.000. Display Struk Rp 10.000 + PPN Rp 1.100.

### C. Keamanan API
- Semua file di folder `/api` (kecuali login) WAJIB include `auth_check.php` di baris pertama.
- Cek `$_SESSION['user_id']`. Jika kosong -> Return JSON `{status: error, message: Unauthorized}` dengan HTTP 401.

### D. Stok
- Untuk fase MVP, stok hanya menggunakan `stok_base` (satuan terkecil).
- Pengurangan stok terjadi realtime saat transaksi selesai (`INSERT orders`).

## 6. Coding Standards
- **Variable:** snake_case (misal: `$total_bayar`).
- **Response API:** Selalu format JSON.
  ```json
  {
      "status": "success",
      "data": { ... },
      "message": "Operasi berhasil"
  }



