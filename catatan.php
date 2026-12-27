<?php
require_once 'auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $title   = trim($_POST['title'] ?? '');
        $content = trim($_POST['content'] ?? '');
        if ($title !== '' && $content !== '') {
            $ins = $pdo->prepare('INSERT INTO personal_notes (user_id, title, content) VALUES (?, ?, ?)');
            $ins->execute([$currentUserId, $title, $content]);
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $del = $pdo->prepare('DELETE FROM personal_notes WHERE id = ? AND user_id = ?');
        $del->execute([$id, $currentUserId]);
    }
    header('Location: catatan.php');
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM personal_notes WHERE user_id = ? ORDER BY updated_at DESC');
$stmt->execute([$currentUserId]);
$notes = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Catatan - CampusTask</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4">
  <div class="d-flex justify-content-between align-items-center mb-4">
    <div>
      <h3 class="mb-0">Catatan Kuliah</h3>
      <small class="text-muted">Simpan ringkasan materi atau ide proyek pribadi.</small>
    </div>
    <a href="index.php" class="btn btn-outline-secondary btn-sm">Kembali ke Dashboard</a>
  </div>

  <div class="row g-4">
    <div class="col-md-4">
      <div class="card shadow-sm">
        <div class="card-body">
          <h5 class="card-title mb-3">Tulis Catatan Baru</h5>
          <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
            <input type="hidden" name="action" value="add">
            <div class="mb-3">
              <label class="form-label">Judul</label>
              <input type="text" name="title" class="form-control" required placeholder="Contoh: Rangkuman RPL Bab 3">
            </div>
            <div class="mb-3">
              <label class="form-label">Isi Catatan</label>
              <textarea name="content" class="form-control" rows="6" required placeholder="Tulis catatan di sini..."></textarea>
            </div>
            <button type="submit" class="btn btn-primary w-100">Simpan Catatan</button>
          </form>
        </div>
      </div>
    </div>

    <div class="col-md-8">
      <?php if (!$notes): ?>
        <div class="card shadow-sm"><div class="card-body text-center text-muted py-5">Belum ada catatan.</div></div>
      <?php endif; ?>
      <div class="row g-3">
        <?php foreach ($notes as $n): ?>
          <div class="col-md-6">
            <div class="card shadow-sm h-100">
              <div class="card-body d-flex flex-column">
                <h6 class="fw-bold"><?= htmlspecialchars($n['title']) ?></h6>
                <p class="small text-muted flex-grow-1" style="white-space: pre-line;"><?= htmlspecialchars($n['content']) ?></p>
                <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                  <small class="text-muted"><?= htmlspecialchars(date('d M Y H:i', strtotime($n['updated_at']))) ?></small>
                  <form method="POST" onsubmit="return confirm('Hapus catatan ini?')">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= (int)$n['id'] ?>">
                    <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                  </form>
                </div>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>
</body>
</html>