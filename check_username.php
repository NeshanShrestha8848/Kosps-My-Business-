<?php
require_once 'includes/config.php';

$username = isset($_GET['username']) ? sanitize($_GET['username']) : '';

if (empty($username)) {
    echo json_encode(['available' => false]);
    exit();
}

$query = "SELECT id FROM users WHERE username = '$username'";
$result = mysqli_query($conn, $query);

echo json_encode(['available' => mysqli_num_rows($result) == 0]);
?>