<?php
// pages/doctor/no-show.php — UPDATE: mark one booked appointment of THIS doctor as no_show (POST only)
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_role('doctor');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/pages/doctor/today.php');
}
check_csrf();

// The doctor id of the logged-in user
$stmt = $pdo->prepare('SELECT id FROM doctors WHERE user_id = ?');
$stmt->execute([$_SESSION['user_id']]);
$doctorId = (int) $stmt->fetchColumn();

$appointmentId = (int) ($_POST['id'] ?? 0);

// Only this doctor's appointment, and only while it is still booked
$update = $pdo->prepare(
    'UPDATE appointments SET status = \'no_show\' WHERE id = ? AND doctor_id = ? AND status = \'booked\''
);
$update->execute([$appointmentId, $doctorId]);

if ($doctorId > 0 && $update->rowCount() > 0) {
    flash('success', 'Marked as no-show.');
} else {
    flash('error', 'This appointment cannot be marked as no-show.');
}
redirect('/pages/doctor/today.php');
