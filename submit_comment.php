<?php
require_once 'includes/config.php';

// Check if form was submitted
if ($_SERVER['REQUEST_METHOD'] != 'POST' || !isset($_POST['submit_comment'])) {
    header('Location: blog.php');
    exit();
}

$post_id = isset($_POST['post_id']) ? (int)$_POST['post_id'] : 0;
$comment = isset($_POST['comment']) ? sanitize($_POST['comment']) : '';

// Validate post ID
if ($post_id <= 0) {
    $_SESSION['error'] = "Invalid post";
    header("Location: blog.php");
    exit();
}

// Validate comment
if (empty($comment)) {
    $_SESSION['error'] = "Please enter a comment";
    header("Location: blog-single.php?slug=" . getPostSlug($post_id));
    exit();
}

// Get user info if logged in
$user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 'NULL';
$name = '';
$email = '';

if ($user_id != 'NULL') {
    $user_query = "SELECT username, email FROM users WHERE id = $user_id";
    $user_result = mysqli_query($conn, $user_query);
    $user = mysqli_fetch_assoc($user_result);
    $name = $user['username'];
    $email = $user['email'];
} else {
    $name = isset($_POST['name']) ? sanitize($_POST['name']) : '';
    $email = isset($_POST['email']) ? sanitize($_POST['email']) : '';
    
    if (empty($name) || empty($email)) {
        $_SESSION['error'] = "Please provide your name and email";
        header("Location: blog-single.php?slug=" . getPostSlug($post_id));
        exit();
    }
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['error'] = "Please enter a valid email address";
        header("Location: blog-single.php?slug=" . getPostSlug($post_id));
        exit();
    }
}

// Get IP address
$ip_address = $_SERVER['REMOTE_ADDR'];

// Insert comment
$query = "INSERT INTO blog_comments (post_id, user_id, name, email, comment, ip_address, status, created_at) 
          VALUES ($post_id, $user_id, '$name', '$email', '$comment', '$ip_address', 'pending', NOW())";

if (mysqli_query($conn, $query)) {
    $_SESSION['success'] = "Thank you for your comment! It will be visible after moderation.";
} else {
    $_SESSION['error'] = "Error submitting comment: " . mysqli_error($conn);
}

// Redirect back to post
header("Location: blog-single.php?slug=" . getPostSlug($post_id));
exit();

// Helper function to get post slug
function getPostSlug($post_id) {
    global $conn;
    $query = "SELECT slug FROM blog_posts WHERE id = $post_id";
    $result = mysqli_query($conn, $query);
    $post = mysqli_fetch_assoc($result);
    return $post['slug'];
}
?>