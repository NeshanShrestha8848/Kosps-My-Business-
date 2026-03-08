<?php
require_once 'includes/config.php';

$email = isset($_GET['email']) ? sanitize($_GET['email']) : '';

if (empty($email)) {
    echo json_encode(['available' => false]);
    exit();
}

$query = "SELECT id FROM users WHERE email = '$email'";
$result = mysqli_query($conn, $query);

echo json_encode(['available' => mysqli_num_rows($result) == 0]);
?>