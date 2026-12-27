<?php
require_once 'auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $id = (int)($_POST['id'] ?? 0);
    $stmt = $pdo->prepare('SELECT status FROM tasks WHERE id = ? AND user_id = ?');
    $stmt->execute([$id, $currentUserId]);
    $task = $stmt->fetch();

    if ($task) {
        $nextStatus = $task['status'] === 'done' ? 'pending' : 'done';
        $upd = $pdo->prepare('UPDATE tasks SET status = ? WHERE id = ? AND user_id = ?');
        $upd->execute([$nextStatus, $id, $currentUserId]);
    }
}
header('Location: index.php');
exit;