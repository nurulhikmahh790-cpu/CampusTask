<?php
require_once 'auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $id = (int)($_POST['id'] ?? 0);
    $del = $pdo->prepare('DELETE FROM tasks WHERE id = ? AND user_id = ?');
    $del->execute([$id, $currentUserId]);
}
header('Location: index.php');
exit;