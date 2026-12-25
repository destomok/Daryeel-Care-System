<?php
// pages/admin/schedules/delete.php — DELETE: remove one working day (POST only)
require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/auth.php';
require_role('admin');

// Only a POST form with a valid token may change data (Chapter 7)
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/pages/admin/schedules/index.php');
}
check_csrf();

$id = (int) ($_POST['id'] ?? 0);
$delete = $pdo->prepare('DELETE FROM doctor_schedules WHERE id = ?');
$delete->execute([$id]);

if ($delete->rowCount() > 0) {
    flash('success', 'Working day deleted.');
} else {
    flash('error', 'Schedule not found.');
}
redirect('/pages/admin/schedules/index.php');
