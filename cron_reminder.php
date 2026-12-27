<?php
require_once 'config.php';

// Lindungi endpoint jika dipanggil via HTTP (misal: cron_reminder.php?key=GANTI_TOKEN_RAHASIA)
$secretKey = 'GANTI_TOKEN_RAHASIA';
if (PHP_SAPI !== 'cli' && (($_GET['key'] ?? '') !== $secretKey)) {
    http_response_code(403);
    exit('Forbidden');
}

$sql = "
    SELECT t.id, t.title, t.course, t.deadline, u.email, u.full_name
    FROM tasks t
    JOIN users u ON u.id = t.user_id
    WHERE t.status = 'pending'
      AND t.reminder_sent = 0
      AND t.deadline <= DATE_ADD(NOW(), INTERVAL 24 HOUR)
      AND t.deadline >= NOW()
";
$rows = $pdo->query($sql)->fetchAll();

$update = $pdo->prepare('UPDATE tasks SET reminder_sent = 1 WHERE id = ?');
$sentCount = 0;

foreach ($rows as $row) {
    $subject = 'Pengingat Deadline CampusTask: ' . $row['title'];
    $message = "Halo {$row['full_name']},\n\n"
             . "Tugas \"{$row['title']}\" ({$row['course']}) akan jatuh tempo pada {$row['deadline']}.\n"
             . "Silakan cek dashboard CampusTask kamu.";
    $headers = "From: noreply@campustask.local\r\nContent-Type: text/plain; charset=UTF-8";

    // Di hosting yang mendukung mail(), atau ganti bagian ini dengan API Email/WhatsApp Gateway
    $ok = @mail($row['email'], $subject, $message, $headers);
    if ($ok) {
        $update->execute([(int)$row['id']]);
        $sentCount++;
    }
}

echo "Reminder diproses: {$sentCount} tugas.\n";