<?php
// pages/patient/my-appointments.php — READ: the patient's own appointments, upcoming and past
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_role('patient');

// The patient id of the logged-in user
$stmt = $pdo->prepare('SELECT id FROM patients WHERE user_id = ?');
$stmt->execute([$_SESSION['user_id']]);
$patientId = (int) $stmt->fetchColumn();
if ($patientId === 0) {
    flash('error', 'Your patient record was not found.');
    redirect(dashboard_path('patient'));
}

// Only THIS patient's appointments
$stmt = $pdo->prepare(
    'SELECT a.id, a.appointment_date, a.appointment_time, a.reason, a.status, a.cancel_reason,
            u.full_name AS doctor_name
     FROM appointments a
     JOIN doctors d ON d.id = a.doctor_id
     JOIN users u   ON u.id = d.user_id
     WHERE a.patient_id = ?
     ORDER BY a.appointment_date, a.appointment_time'
);
$stmt->execute([$patientId]);

// Upcoming = still booked and in the future. Everything else is past.
$upcoming = [];
$past     = [];
foreach ($stmt->fetchAll() as $a) {
    $when = strtotime($a['appointment_date'] . ' ' . $a['appointment_time']);
    if ($a['status'] === 'booked' && $when > time()) {
        $upcoming[] = $a;
    } else {
        $past[] = $a;
    }
}
$past = array_reverse($past);   // newest first

$pageTitle = 'My appointments';
require __DIR__ . '/../../includes/header.php';
?>
<div class="page-head">
    <h1>My appointments</h1>
    <a class="btn btn-primary" href="book.php">+ Book an appointment</a>
</div>

<h2>Upcoming</h2>
<table class="table">
    <tr><th>Date</th><th>Time</th><th>Doctor</th><th>Reason</th><th>Status</th><th>Cancel</th></tr>
    <?php foreach ($upcoming as $a): ?>
        <tr>
            <td><?= e(date('d M Y', strtotime($a['appointment_date']))) ?></td>
            <td><?= e(substr($a['appointment_time'], 0, 5)) ?></td>
            <td><?= e($a['doctor_name']) ?></td>
            <td><?= e($a['reason'] ?? '') ?></td>
            <td><?= e($a['status']) ?></td>
            <td>
                <form method="post" action="cancel.php" class="inline"
                      onsubmit="return confirm('Cancel this appointment?');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                    <input type="text" name="cancel_reason" maxlength="255" placeholder="Reason" required>
                    <button type="submit" class="btn btn-light">Cancel</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$upcoming): ?>
        <tr><td colspan="6">No upcoming appointments.</td></tr>
    <?php endif; ?>
</table>

<h2>Past and cancelled</h2>
<table class="table">
    <tr><th>Date</th><th>Time</th><th>Doctor</th><th>Reason</th><th>Status</th></tr>
    <?php foreach ($past as $a): ?>
        <tr>
            <td><?= e(date('d M Y', strtotime($a['appointment_date']))) ?></td>
            <td><?= e(substr($a['appointment_time'], 0, 5)) ?></td>
            <td><?= e($a['doctor_name']) ?></td>
            <td><?= e($a['reason'] ?? '') ?></td>
            <td><?= e($a['status']) ?><?php if ($a['status'] === 'cancelled' && $a['cancel_reason']): ?>
                (<?= e($a['cancel_reason']) ?>)<?php endif; ?></td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$past): ?>
        <tr><td colspan="5">No past appointments.</td></tr>
    <?php endif; ?>
</table>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
