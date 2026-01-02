<?php
header('Content-Type: application/json');

$config = parse_ini_file('../config/config.ini', true);

$payment_methods = $config['payment_methods']['options'];

echo json_encode($payment_methods);
?>