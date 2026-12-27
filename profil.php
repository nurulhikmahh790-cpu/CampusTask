<?php
require_once 'auth.php';

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'update_profile') {
        $fullName = trim($_POST['full_name'] ?? '');
        $nim      = trim($_POST['nim'] ?? '');
        if ($fullName === '') {
            $error = 'Nama lengkap tidak boleh kosong.';
        } else {
            $upd = $pdo->prepare('UPDATE users SET full_name = ?, nim = ? WHERE id = ?');
            $upd->execute([$fullName, $nim !== '' ? $nim : null, $currentUserId]);
            $currentUser['full_name'] = $fullName;
            $currentUser['nim'] = $nim;
            $success = 'Profil berhasil diperbarui.';
        }
    } elseif ($action === 'update_password') {
        $oldPass = $_POST['old_password'] ?? '';
        $newPass = $_POST['new_password'] ?? '';

        $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = ?');
        $stmt->execute([$currentUserId]);
        $row = $stmt->fetch();

        if (!$row || !password_verify($oldPass, $row['password_hash'])) {
            $error = 'Password lama tidak sesuai.';
        } elseif (strlen($newPass) < 6) {
            $error = 'Password baru minimal 6 karakter.';
        } else {
            $newHash = password_hash($newPass, PASSWORD_DEFAULT);
            $upd = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
            $upd->execute([$newHash, $currentUserId]);
            $success = 'Password berhasil diubah.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Profil - CampusTask</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4" style="max-width: 720px;">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="mb-0">Profil Saya</h3>
    <a href="index.php" class="btn btn-outline-secondary btn-sm">Kembali ke Dashboard</a>
  </div>

  <?php if ($success): ?><div class="alert alert-success py-2"><?= htmlspecialchars($success) ?></div><?php endif; ?>
  <?php if ($error): ?><div class="alert alert-danger py-2"><?= htmlspecialchars($error) ?></div><?php endif; ?>

  <div class="card shadow-sm mb-4">
    <div class="card-body">
      <h5 class="card-title mb-3">Informasi Akun</h5>
      <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
        <input type="hidden" name="action" value="update_profile">
        <div class="mb-3">
          <label class="form-label">Email</label>
          <input type="email" class="form-control" value="<?= htmlspecialchars($currentUser['email']) ?>" disabled>
        </div>
        <div class="mb-3">
          <label class="form-label">Nama Lengkap</label>
          <input type="text" name="full_name" class="form-control" required value="<?= htmlspecialchars($currentUser['full_name']) ?>">
        </div>
        <div class="mb-3">
          <label class="form-label">NIM</label>
          <input type="text" name="nim" class="form-control" value="<?= htmlspecialchars($currentUser['nim'] ?? '') ?>">
        </div>
        <button type="submit" class="btn btn-primary">Simpan Profil</button>
      </form>
    </div>
  </div>

  <div class="card shadow-sm">
    <div class="card-body">
      <h5 class="card-title mb-3">Ganti Password</h5>
      <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
        <input type="hidden" name="action" value="update_password">
        <div class="mb-3">
          <label class="form-label">Password Lama</label>
          <input type="password" name="old_password" class="form-control" required>
        </div>
        <div class="mb-3">
          <label class="form-label">Password Baru (min. 6 karakter)</label>
          <input type="password" name="new_password" class="form-control" required minlength="6">
        </div>
        <button type="submit" class="btn btn-warning">Ubah Password</button>
      </form>
    </div>
  </div>
</div>
</body>
</html>