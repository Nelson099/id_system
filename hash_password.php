<?php
require_once 'database/db_connect.php';
$admin_account = [
    'email' => 'simon@gmail.com',
    'first_name' => 'SIMON',
    'last_name' => 'KADILI',
];
$password = "1234";
$hashed_password = password_hash($password, PASSWORD_DEFAULT);
$sql = "INSERT INTO admin (email, password, first_name, last_name) VALUES (?, ?, ?, ?)";
$check_sql = "SELECT email FROM admin WHERE email = ?";
$check_stmt = $conn->prepare($check_sql);
$check_stmt->bind_param("s", $admin_account['email']);
$check_stmt->execute();
if ($check_stmt->get_result()->num_rows > 0) {
    echo "Account already exists.<br>";
} else {
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssss", $admin_account['email'], $hashed_password, $admin_account['first_name'], $admin_account['last_name']);
    if ($stmt->execute()) {
        echo "Admin account created successfully.<br>";
    } else {
        echo "Error creating account: " . $conn->error . "<br>";
    }
    $stmt->close();
}
$check_stmt->close();
$conn->close();
?>