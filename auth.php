<?php
require_once 'config.php';

if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$currentUserId = (int)$_SESSION['user_id'];
$currentUserStmt = $pdo->prepare('SELECT id, full_name, email, nim FROM users WHERE id = ?');
$currentUserStmt->execute([$currentUserId]);
$currentUser = $currentUserStmt->fetch();

if (!$currentUser) {
    session_destroy();
    header('Location: login.php');
    exit;
}