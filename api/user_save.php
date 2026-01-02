<?php
require_once 'auth_check.php';
require_once '../config/db_connect.php';

header('Content-Type: application/json');
$response = ['status' => 'error', 'message' => 'An unknown error occurred.'];

// Ensure only admins can access this endpoint
if ($_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Access Denied. Only administrators can manage users.']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'] ?? null;
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    $nama_lengkap = $_POST['nama_lengkap'] ?? null;
    $role = $_POST['role'] ?? 'kasir';
    $is_active = isset($_POST['is_active']) ? 1 : 0;

    if (empty($username)) {
        $response['message'] = 'Username is required.';
        echo json_encode($response);
        exit();
    }

    try {
        if (!empty($id)) {
            // Update existing user
            $sql = "UPDATE users SET nama_lengkap = :nama_lengkap, role = :role, is_active = :is_active";
            $params = [
                ':id' => $id,
                ':nama_lengkap' => $nama_lengkap,
                ':role' => $role,
                ':is_active' => $is_active
            ];

            if (!empty($password)) {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $sql .= ", password = :password";
                $params[':password'] = $hashed_password;
            }

            $sql .= " WHERE id = :id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $response = ['status' => 'success', 'message' => 'User updated successfully.'];
        } else {
            // Insert new user
            if (empty($password)) {
                $response['message'] = 'Password is required for new users.';
                echo json_encode($response);
                exit();
            }

            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare(
                "INSERT INTO users (username, password, nama_lengkap, role, is_active) 
                VALUES (:username, :password, :nama_lengkap, :role, :is_active)"
            );
            $stmt->execute([
                ':username' => $username,
                ':password' => $hashed_password,
                ':nama_lengkap' => $nama_lengkap,
                ':role' => $role,
                ':is_active' => $is_active
            ]);
            $response = ['status' => 'success', 'message' => 'User added successfully.'];
        }
    } catch (PDOException $e) {
        if ($e->getCode() == '23000') { // Duplicate entry
            $response['message'] = 'Username already exists.';
        } else {
            $response['message'] = 'Database error: ' . $e->getMessage();
        }
    }
}

echo json_encode($response);
?>