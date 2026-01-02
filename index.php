<?php
session_start();
require_once 'config/db_connect.php';

// Simple routing based on session
if (!isset($_SESSION['user_id'])) {
    // Show login page
    $page_title = "Login";
    include 'views/login.html';
} else {
    $view = $_GET['view'] ?? 'dashboard';

    // ============================================================
    // 1. KHUSUS HALAMAN CETAK (PENTING!)
    // Cek ini DULUAN sebelum memuat layout dashboard.
    // Kita pakai exit() agar sidebar/header tidak ikut ter-print.
    // ============================================================
    if ($view === 'invoice_print') {
        // Pastikan file invoice_print.php ada di folder yang sama dengan index.php
        if (file_exists('views/invoice_print.html')) {
            include 'views/invoice_print.html';
        } else {
            echo "File invoice_print.html tidak ditemukan.";
        }
        exit(); // STOP DI SINI. Jangan lanjut ke layout dashboard.
    }
    // ============================================================


    // 2. LOGIKA DASHBOARD STANDARD
    $page_title = ucfirst($view);
    $content_view = '';

    switch ($view) {
        case 'products':
            $content_view = 'views/products.html';
            break;
        case 'shifts':
            $content_view = 'views/shifts.html';
            break;
        case 'pos':
            $content_view = 'views/pos.html';
            break;
        case 'cash_flows':
            $content_view = 'views/cash_flows.html';
            break;
        case 'users':
            $content_view = 'views/users.html';
            break;
        case 'reports':
            $content_view = 'views/reports.html';
            break;
        case 'suppliers':
            $content_view = 'views/suppliers.html';
            break;
        case 'purchase_orders':
            $content_view = 'views/purchase_orders.html';
            break;
        case 'stock_card':
            $content_view = 'views/stock_card.html';
            break;
        default:
            $content_view = 'views/dashboard.html';
            break;
    }

    // Load kerangka utama (Sidebar, Header, Footer)
    include 'views/layout.php';
}
?>