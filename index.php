<?php
require_once 'auth.php';

$filter = $_GET['filter'] ?? 'all';
if (!in_array($filter, ['all', 'pending', 'done'], true)) {
    $filter = 'all';
}

$countStmt = $pdo->prepare("
    SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) AS pending_count,
        SUM(CASE WHEN status = 'done' THEN 1 ELSE 0 END) AS done_count
    FROM tasks
    WHERE user_id = ?
");
$countStmt->execute([$currentUserId]);
$counts = $countStmt->fetch() ?: ['total' => 0, 'pending_count' => 0, 'done_count' => 0];

if ($filter === 'pending') {
    $stmt = $pdo->prepare("SELECT * FROM tasks WHERE user_id = ? AND status = 'pending' ORDER BY deadline ASC");
    $stmt->execute([$currentUserId]);
} elseif ($filter === 'done') {
    $stmt = $pdo->prepare("SELECT * FROM tasks WHERE user_id = ? AND status = 'done' ORDER BY deadline ASC");
    $stmt->execute([$currentUserId]);
} else {
    $stmt = $pdo->prepare("SELECT * FROM tasks WHERE user_id = ? ORDER BY status ASC, deadline ASC");
    $stmt->execute([$currentUserId]);
}
$tasks = $stmt->fetchAll();

// Tugas belum selesai yang deadlinenya dalam 24 jam ke depan
$defaultLeadMinutes = (int)($currentUser['notify_lead_minutes'] ?? 180);
$nowTs = time();
$upcomingTasks = [];

foreach ($tasks as $t) {
    if ($t['status'] !== 'pending') {
        continue;
    }

    $dlTs = strtotime($t['deadline']);
    if ($dlTs === false) {
        continue;
    }

    $leadMinutes = !empty($t['remind_before_minutes'])
        ? (int)$t['remind_before_minutes']
        : $defaultLeadMinutes;

    $minutesLeft = ($dlTs - $nowTs) / 60;

    if ($minutesLeft <= $leadMinutes && $minutesLeft >= -60) {
        $upcomingTasks[] = [
            'id'       => (int)$t['id'],
            'title'    => $t['title'],
            'course'   => $t['course'],
            'deadline' => $t['deadline'],
            'minutes'  => (int)round($minutesLeft),
            'urgency'  => $minutesLeft < 0 ? 'overdue' : ($minutesLeft <= 60 ? 'asap' : 'soon'),
        ];
    }
}

usort($upcomingTasks, fn($a, $b) => $a['minutes'] <=> $b['minutes']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>CampusTask - Manajemen Tugas Kuliah</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-expand-lg bg-white border-bottom mb-4">
  <div class="container">
    <a class="navbar-brand fw-bold" href="index.php">CampusTask</a>
    <div class="d-flex flex-wrap align-items-center gap-2">
      <span class="small text-muted me-1">
        <?= htmlspecialchars($currentUser['full_name']) ?>
        <?php if (!empty($currentUser['nim'])): ?>
          (<?= htmlspecialchars($currentUser['nim']) ?>)
        <?php endif; ?>
      </span>
      <a href="catatan.php" class="btn btn-outline-secondary btn-sm">Catatan</a>
      <a href="profil.php" class="btn btn-outline-secondary btn-sm">Profil</a>
      <a href="logout.php" class="btn btn-outline-danger btn-sm">Keluar</a>
    </div>
  </div>
</nav>

<div class="container pb-5">
  <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
      <h2 class="mb-0">Dashboard Tugas</h2>
      <small class="text-muted">Pencatatan & Pengingat Tugas Kuliah Berbasis Web</small>
    </div>
    <div class="d-flex gap-2">
      <button id="btnEnableNotif" type="button" class="btn btn-outline-primary btn-sm">Aktifkan Notifikasi</button>
      <a href="tambah.php" class="btn btn-primary btn-sm">+ Tambah Tugas</a>
    </div>
  </div>

  <div class="row g-3 mb-4">
    <div class="col-md-4">
      <div class="card shadow-sm"><div class="card-body">
        <div class="text-muted small">Total Tugas</div>
        <h3 class="mb-0"><?= (int)($counts['total'] ?? 0) ?></h3>
      </div></div>
    </div>
    <div class="col-md-4">
      <div class="card shadow-sm"><div class="card-body">
        <div class="text-muted small">Belum / Sedang Dikerjakan</div>
        <h3 class="mb-0 text-warning"><?= (int)($counts['pending_count'] ?? 0) ?></h3>
      </div></div>
    </div>
    <div class="col-md-4">
      <div class="card shadow-sm"><div class="card-body">
        <div class="text-muted small">Selesai</div>
        <h3 class="mb-0 text-success"><?= (int)($counts['done_count'] ?? 0) ?></h3>
      </div></div>
    </div>
  </div>

  <div class="btn-group mb-3">
    <a href="index.php?filter=all" class="btn btn-sm <?= $filter === 'all' ? 'btn-dark' : 'btn-outline-dark' ?>">Semua</a>
    <a href="index.php?filter=pending" class="btn btn-sm <?= $filter === 'pending' ? 'btn-dark' : 'btn-outline-dark' ?>">Belum / Dikerjakan</a>
    <a href="index.php?filter=done" class="btn btn-sm <?= $filter === 'done' ? 'btn-dark' : 'btn-outline-dark' ?>">Selesai</a>
  </div>

  <div class="card shadow-sm">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
          <tr>
            <th>Tugas</th>
            <th>Mata Kuliah</th>
            <th>Deadline</th>
            <th>Status</th>
            <th class="text-end">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!$tasks): ?>
            <tr><td colspan="5" class="text-center py-4 text-muted">Belum ada tugas tercatat.</td></tr>
          <?php endif; ?>
          <?php foreach ($tasks as $t): ?>
            <tr>
              <td>
                <strong><?= htmlspecialchars($t['title']) ?></strong>
                <?php if (!empty($t['notes'])): ?>
                  <div class="small text-muted"><?= htmlspecialchars($t['notes']) ?></div>
                <?php endif; ?>
              </td>
              <td><?= htmlspecialchars($t['course']) ?></td>
              <td><?= htmlspecialchars(date('d M Y H:i', strtotime($t['deadline']))) ?></td>
              <td>
                <form action="toggle_status.php" method="POST" class="d-inline">
                  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                  <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
                  <button type="submit" class="btn btn-sm <?= $t['status'] === 'done' ? 'btn-success' : 'btn-warning text-dark' ?>">
                    <?= $t['status'] === 'done' ? 'Selesai' : 'Belum / Dikerjakan' ?>
                  </button>
                </form>
              </td>
              <td class="text-end">
                <a href="edit.php?id=<?= (int)$t['id'] ?>" class="btn btn-sm btn-outline-secondary">Edit</a>
                <form action="hapus.php" method="POST" class="d-inline" onsubmit="return confirm('Hapus tugas ini?')">
                  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                  <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
                  <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<script>
const upcomingTasks = <?= json_encode($upcomingTasks, JSON_UNESCAPED_UNICODE) ?>;
const COOLDOWN_MS = 30 * 60 * 1000;

async function registerSW() {
  if ('serviceWorker' in navigator) {
    try {
      await navigator.serviceWorker.register('./sw.js');
    } catch (err) {
      console.error('SW gagal didaftarkan:', err);
    }
  }
}

function shouldNotifyTask(taskId) {
  const key = `campustask_notif_${taskId}`;
  const last = Number(localStorage.getItem(key) || 0);
  if (Date.now() - last < COOLDOWN_MS) return false;
  localStorage.setItem(key, String(Date.now()));
  return true;
}
function triggerDeadlineNotifications() {
  if (!('Notification' in window) || Notification.permission !== 'granted') return;

  upcomingTasks.slice(0, 3).forEach((item) => {
    if (!shouldNotifyTask(item.id)) return;
    const label = item.minutes < 0
      ? `Terlewat ${Math.abs(item.minutes)} menit`
      : `Sisa ${item.minutes} menit`;

    new Notification(`ASAP: ${item.title}`, {
      body: `${item.course} • ${label} (${item.deadline})`,
    });
  });
}

document.getElementById('btnEnableNotif').addEventListener('click', async () => {
  if (!('Notification' in window)) {
    alert('Browser ini tidak mendukung notifikasi.');
    return;
  }
  const perm = await Notification.requestPermission();
  if (perm === 'granted') {
    await registerSW();
    triggerDeadlineNotifications();
    alert('Notifikasi CampusTask aktif!');
  } else {
    alert('Izin notifikasi ditolak.');
  }
});

setInterval(() => {
  if (document.visibilityState === 'visible' && Notification.permission === 'granted') {
    triggerDeadlineNotifications();
  }
}, 120000);

registerSW().then(() => {
  if (Notification.permission === 'granted') {
    triggerDeadlineNotifications();
  }
});
</script>
</body>
</html>