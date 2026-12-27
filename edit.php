<?php
require_once 'auth.php';

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM tasks WHERE id = ? AND user_id = ?');
$stmt->execute([$id, $currentUserId]);
$task = $stmt->fetch();

if (!$task) {
    header('Location: index.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $title    = trim($_POST['title'] ?? '');
    $course   = trim($_POST['course'] ?? '');
    $deadline = str_replace('T', ' ', trim($_POST['deadline'] ?? ''));
    $status   = ($_POST['status'] ?? 'pending') === 'done' ? 'done' : 'pending';
    $notes    = trim($_POST['notes'] ?? '');

    if (strlen($deadline) === 16) {
        $deadline .= ':00';
    }

    if ($title === '' || $course === '' || $deadline === '') {
        $error = 'Judul, mata kuliah, dan deadline wajib diisi.';
    } else {
        $upd = $pdo->prepare(
            'UPDATE tasks SET title = ?, course = ?, deadline = ?, status = ?, notes = ? WHERE id = ? AND user_id = ?'
        );
        $upd->execute([$title, $course, $deadline, $status, $notes, $id, $currentUserId]);
        header('Location: index.php');
        exit;
    }
}

$deadlineValue = date('Y-m-d\TH:i', strtotime($task['deadline']));
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Edit Tugas - CampusTask</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4" style="max-width: 640px;">
  <div class="card shadow-sm">
    <div class="card-body">
      <h4 class="mb-3">Edit Tugas</h4>
      <?php if ($error): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
      <?php endif; ?>
      <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
        <div class="mb-3">
          <label class="form-label">Judul Tugas</label>
          <input type="text" name="title" class="form-control" required value="<?= htmlspecialchars($task['title']) ?>">
        </div>
        <div class="mb-3">
          <label class="form-label">Mata Kuliah</label>
          <input type="text" name="course" class="form-control" required value="<?= htmlspecialchars($task['course']) ?>">
        </div>
        <div class="mb-3">
          <label class="form-label">Deadline</label>
          <input type="datetime-local" name="deadline" class="form-control" required value="<?= $deadlineValue ?>">
        </div>
        <div class="mb-3">
          <label class="form-label">Status</label>
          <select name="status" class="form-select">
            <option value="pending" <?= $task['status'] === 'pending' ? 'selected' : '' ?>>Belum / Sedang Dikerjakan</option>
            <option value="done" <?= $task['status'] === 'done' ? 'selected' : '' ?>>Selesai</option>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label">Catatan</label>
          <textarea name="notes" class="form-control" rows="3"><?= htmlspecialchars($task['notes'] ?? '') ?></textarea>
        </div>
        <div class="d-flex gap-2">
          <button type="submit" class="btn btn-primary">Perbarui</button>
          <a href="index.php" class="btn btn-outline-secondary">Kembali</a>
        </div>
      </form>
    </div>
  </div>
</div>
</body>
</html>