<?php
// ONE-TIME MIGRATION SCRIPT
// PURPOSE: To alter the 'metode_bayar' column in the 'orders' table.
// USAGE: Upload to your server and access it once via your web browser.
// IMPORTANT: Delete this file after you see the "Migration successful!" message.

require_once 'config/db_connect.php';

echo "<h2>Database Migration: Alter 'orders' table</h2>";

try {
    // Check if the column is already VARCHAR
    $stmt = $pdo->query("SHOW COLUMNS FROM `orders` LIKE 'metode_bayar'");
    $column_info = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($column_info && strpos(strtolower($column_info['Type']), 'varchar') !== false) {
        echo "<p style='color:orange;'>Migration already completed. The 'metode_bayar' column is already VARCHAR.</p>";
        exit;
    }

    // --- MIGRATION ---
    // 1. Alter the column type to VARCHAR
    $alter_sql = "ALTER TABLE `orders` MODIFY `metode_bayar` VARCHAR(50) DEFAULT 'CASH'";
    $pdo->exec($alter_sql);

    // 2. Update existing data to match new conventions (e.g., 'tunai' to 'CASH')
    $update_sql = "UPDATE `orders` SET 
                    `metode_bayar` = CASE 
                        WHEN `metode_bayar` = 'tunai' THEN 'CASH'
                        WHEN `metode_bayar` = 'qris' THEN 'QRIS'
                        WHEN `metode_bayar` = 'transfer' THEN 'TRANSFER'
                        ELSE UPPER(metode_bayar)
                    END
                  WHERE `metode_bayar` IN ('tunai', 'qris', 'transfer')";
    $pdo->exec($update_sql);


    echo "<p style='color:green;'><strong>Migration successful!</strong> The 'metode_bayar' column has been updated.</p>";
    echo "<p style='color:red;'><strong>IMPORTANT:</strong> Please delete this file (`migration_alter_orders_table.php`) from your server now.</p>";

} catch (PDOException $e) {
    echo "<p style='color:red;'><strong>Error during migration:</strong> " . $e->getMessage() . "</p>";
    echo "<p>If the error indicates the column type is already correct, you may ignore this message. Otherwise, please check your database configuration.</p>";
}
?>