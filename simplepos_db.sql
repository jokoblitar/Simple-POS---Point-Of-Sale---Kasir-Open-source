-- phpMyAdmin SQL Dump
-- version 5.2.1deb3
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 09, 2025 at 12:26 PM
-- Server version: 8.0.44-0ubuntu0.24.04.1
-- PHP Version: 8.3.6

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `simplepos_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `cash_flows`
--

CREATE TABLE `cash_flows` (
  `id` int NOT NULL,
  `shift_id` int DEFAULT NULL,
  `jenis` enum('masuk_lain','keluar_ops','setor_bos') NOT NULL,
  `nominal` decimal(15,2) NOT NULL,
  `keterangan` varchar(255) DEFAULT NULL,
  `waktu` datetime DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `cash_flows`
--

INSERT INTO `cash_flows` (`id`, `shift_id`, `jenis`, `nominal`, `keterangan`, `waktu`) VALUES
(1, 1, 'keluar_ops', 10000.00, 'Biaya Makan Siang', '2025-12-07 09:01:38'),
(2, 2, 'keluar_ops', 2000.00, 'parkir bw', '2025-12-07 13:20:03');

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` int NOT NULL,
  `shift_id` int DEFAULT NULL,
  `no_invoice` varchar(30) DEFAULT NULL,
  `tanggal` datetime DEFAULT NULL,
  `subtotal_barang` decimal(15,2) DEFAULT NULL,
  `diskon_total` decimal(15,2) DEFAULT '0.00',
  `pajak_ppn` decimal(15,2) DEFAULT '0.00',
  `grand_total` decimal(15,2) DEFAULT NULL,
  `bayar` decimal(15,2) DEFAULT NULL,
  `kembali` decimal(15,2) DEFAULT NULL,
  `metode_bayar` enum('tunai','qris','transfer') DEFAULT 'tunai'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `shift_id`, `no_invoice`, `tanggal`, `subtotal_barang`, `diskon_total`, `pajak_ppn`, `grand_total`, `bayar`, `kembali`, `metode_bayar`) VALUES
(1, 1, 'INV/2512/0001', '2025-12-07 06:28:12', 23500.00, 0.00, 0.00, 23500.00, 25000.00, 1500.00, 'tunai'),
(2, 2, 'INV/2512/0002', '2025-12-07 12:32:13', 20000.00, 0.00, 0.00, 20000.00, 20000.00, 0.00, 'tunai'),
(3, 2, 'INV/2512/0003', '2025-12-07 13:44:11', 6000.00, 0.00, 0.00, 6000.00, 10000.00, 4000.00, 'tunai'),
(4, 2, 'INV/2512/0004', '2025-12-07 14:22:56', 120000.00, 0.00, 0.00, 120000.00, 150000.00, 30000.00, 'qris'),
(5, 2, 'INV/2512/0005', '2025-12-07 14:24:10', 5000.00, 0.00, 0.00, 5000.00, 10000.00, 5000.00, 'transfer');

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `id` int NOT NULL,
  `order_id` int DEFAULT NULL,
  `product_id` int DEFAULT NULL,
  `nama_barang_snapshot` varchar(100) DEFAULT NULL,
  `harga_modal_snapshot` decimal(15,2) DEFAULT NULL,
  `qty` decimal(10,2) DEFAULT NULL,
  `satuan` varchar(20) DEFAULT NULL,
  `harga_jual_deal` decimal(15,2) DEFAULT NULL,
  `diskon_item` decimal(15,2) DEFAULT '0.00',
  `subtotal` decimal(15,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `order_items`
--

INSERT INTO `order_items` (`id`, `order_id`, `product_id`, `nama_barang_snapshot`, `harga_modal_snapshot`, `qty`, `satuan`, `harga_jual_deal`, `diskon_item`, `subtotal`) VALUES
(1, 1, 2, 'Mie Ayam Bakso', 12000.00, 1.00, 'Porsi', 20000.00, 0.00, 20000.00),
(2, 1, 6, 'Indomie Goreng', 2000.00, 1.00, 'Bungkus', 3500.00, 0.00, 3500.00),
(3, 2, 2, 'Mie Ayam Bakso', 12000.00, 1.00, 'Porsi', 20000.00, 0.00, 20000.00),
(4, 3, 6, 'Indomie Goreng .', 2000.00, 2.00, 'Bungkus', 3000.00, 0.00, 6000.00),
(5, 4, 4, 'Kopi Susu Panas', 7000.00, 10.00, 'Cangkir', 12000.00, 0.00, 120000.00),
(6, 5, 3, 'Es Teh Manis', 3000.00, 1.00, 'Gelas', 5000.00, 0.00, 5000.00);

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int NOT NULL,
  `barcode` varchar(30) DEFAULT NULL,
  `plu` varchar(10) DEFAULT NULL,
  `nama_barang` varchar(100) NOT NULL,
  `satuan_kecil` varchar(20) DEFAULT 'Pcs',
  `stok_base` decimal(10,2) DEFAULT '0.00',
  `harga_modal` decimal(15,2) DEFAULT '0.00',
  `harga_jual` decimal(15,2) DEFAULT '0.00',
  `tax_type` enum('none','include','exclude') DEFAULT 'none',
  `is_active` tinyint(1) DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `quantity` decimal(10,2) DEFAULT NULL,
  `unit_price` decimal(10,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `barcode`, `plu`, `nama_barang`, `satuan_kecil`, `stok_base`, `harga_modal`, `harga_jual`, `tax_type`, `is_active`, `created_at`, `quantity`, `unit_price`) VALUES
(1, 'P001', '0001', 'Nasi Goreng Spesial', 'Porsi', 100.00, 15000.00, 25000.00, 'exclude', 1, '2025-12-06 23:15:56', NULL, NULL),
(2, 'P002', '0002', 'Mie Ayam Bakso', 'Porsi', 78.00, 12000.00, 20000.00, 'none', 1, '2025-12-06 23:15:56', NULL, NULL),
(3, 'P003', '0003', 'Es Teh Manis', 'Gelas', 204.00, 3000.00, 5000.00, 'none', 1, '2025-12-06 23:15:56', NULL, NULL),
(4, 'P004', '0004', 'Kopi Susu Panas', 'Cangkir', 140.00, 7000.00, 12000.00, 'none', 1, '2025-12-06 23:15:56', NULL, NULL),
(5, 'P005', '0005', 'Aqua Botol 600ml.', 'Botol', 300.00, 2500.00, 4000.00, 'none', 1, '2025-12-06 23:15:56', NULL, NULL),
(6, 'P006', '0006', 'Indomie Goreng .', 'Bungkus', 507.00, 2000.00, 3000.00, 'none', 1, '2025-12-06 23:15:56', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `purchase_orders`
--

CREATE TABLE `purchase_orders` (
  `id` int NOT NULL,
  `supplier_id` int DEFAULT NULL,
  `no_po` varchar(30) DEFAULT NULL,
  `tanggal_po` datetime DEFAULT NULL,
  `total_amount` decimal(15,2) DEFAULT NULL,
  `status` enum('pending','completed','cancelled') DEFAULT 'pending'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `purchase_orders`
--

INSERT INTO `purchase_orders` (`id`, `supplier_id`, `no_po`, `tanggal_po`, `total_amount`, `status`) VALUES
(17, 4, '55', '2025-12-09 00:00:00', NULL, 'completed');

-- --------------------------------------------------------

--
-- Table structure for table `purchase_order_items`
--

CREATE TABLE `purchase_order_items` (
  `id` int NOT NULL,
  `purchase_order_id` int DEFAULT NULL,
  `product_id` int DEFAULT NULL,
  `quantity` decimal(10,2) DEFAULT NULL,
  `qty` decimal(10,2) DEFAULT NULL,
  `unit_price` decimal(12,2) DEFAULT NULL,
  `harga_beli` decimal(15,2) DEFAULT NULL,
  `subtotal` decimal(10,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `purchase_order_items`
--

INSERT INTO `purchase_order_items` (`id`, `purchase_order_id`, `product_id`, `quantity`, `qty`, `unit_price`, `harga_beli`, `subtotal`) VALUES
(4, 17, 6, 10.00, NULL, 2000.00, NULL, 20000.00),
(5, 17, 3, 5.00, NULL, 3000.00, NULL, 15000.00);

-- --------------------------------------------------------

--
-- Table structure for table `shifts`
--

CREATE TABLE `shifts` (
  `id` int NOT NULL,
  `user_id` int DEFAULT NULL,
  `waktu_buka` datetime DEFAULT NULL,
  `waktu_tutup` datetime DEFAULT NULL,
  `modal_awal` decimal(15,2) DEFAULT '0.00',
  `total_penjualan_system` decimal(15,2) DEFAULT '0.00',
  `uang_fisik_akhir` decimal(15,2) DEFAULT '0.00',
  `selisih` decimal(15,2) DEFAULT '0.00',
  `status` enum('open','closed') DEFAULT 'open'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `shifts`
--

INSERT INTO `shifts` (`id`, `user_id`, `waktu_buka`, `waktu_tutup`, `modal_awal`, `total_penjualan_system`, `uang_fisik_akhir`, `selisih`, `status`) VALUES
(1, 1, '2025-12-07 06:24:22', '2025-12-07 09:41:50', 500000.00, 23500.00, 523500.00, 0.00, 'closed'),
(2, 1, '2025-12-07 09:42:56', '2025-12-07 15:03:57', 500000.00, 151000.00, 0.00, -651000.00, 'closed');

-- --------------------------------------------------------

--
-- Table structure for table `suppliers`
--

CREATE TABLE `suppliers` (
  `id` int NOT NULL,
  `nama_supplier` varchar(100) NOT NULL,
  `kontak_person` varchar(100) DEFAULT NULL,
  `telepon` varchar(20) DEFAULT NULL,
  `alamat` text,
  `is_active` tinyint(1) DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `suppliers`
--

INSERT INTO `suppliers` (`id`, `nama_supplier`, `kontak_person`, `telepon`, `alamat`, `is_active`, `created_at`) VALUES
(4, 'Umum', 'joko b', '-', '-', 1, '2025-12-07 03:00:20'),
(5, 'Toko Mulia', '---', '-', '-', 1, '2025-12-07 04:14:09');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `nama_lengkap` varchar(100) DEFAULT NULL,
  `role` enum('admin','kasir') DEFAULT 'kasir',
  `is_active` tinyint(1) DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `nama_lengkap`, `role`, `is_active`, `created_at`) VALUES
(1, 'admin', '$2y$10$o0Vm4xXtIyOaNjYTgbusk.Py7oTPR2zFRRZUglHdlU.h9SNGPIuWO', 'Administrator', 'admin', 1, '2025-12-06 13:51:48'),
(2, 'kasir1', '$2y$10$oQu8Z4RovFAL24ScsbGyGer7Bfvn5o.ugHbdteoHEXT7cgMwnK0Xm', 'Kasir Satu v', 'kasir', 1, '2025-12-06 23:15:56'),
(4, 'kasir', '$2y$10$Ap5nvyG/Wc4hV/EUSgpXl.vSW3X3cg2fQaHalkM1oAQhqT0OrX8X6', 'Kasir Sajag', 'kasir', 1, '2025-12-07 06:21:52');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `cash_flows`
--
ALTER TABLE `cash_flows`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `barcode` (`barcode`),
  ADD UNIQUE KEY `plu` (`plu`);

--
-- Indexes for table `purchase_orders`
--
ALTER TABLE `purchase_orders`
  ADD PRIMARY KEY (`id`),
  ADD KEY `supplier_id` (`supplier_id`);

--
-- Indexes for table `purchase_order_items`
--
ALTER TABLE `purchase_order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `purchase_order_id` (`purchase_order_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `shifts`
--
ALTER TABLE `shifts`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `suppliers`
--
ALTER TABLE `suppliers`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `cash_flows`
--
ALTER TABLE `cash_flows`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `purchase_orders`
--
ALTER TABLE `purchase_orders`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `purchase_order_items`
--
ALTER TABLE `purchase_order_items`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `shifts`
--
ALTER TABLE `shifts`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `suppliers`
--
ALTER TABLE `suppliers`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `purchase_orders`
--
ALTER TABLE `purchase_orders`
  ADD CONSTRAINT `purchase_orders_ibfk_1` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`);

--
-- Constraints for table `purchase_order_items`
--
ALTER TABLE `purchase_order_items`
  ADD CONSTRAINT `purchase_order_items_ibfk_1` FOREIGN KEY (`purchase_order_id`) REFERENCES `purchase_orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `purchase_order_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
