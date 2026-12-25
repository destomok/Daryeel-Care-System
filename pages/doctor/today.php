<?php
// pages/doctor/today.php — READ: today's appointments of THIS doctor, sorted by time
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_role('doctor');

// The doctor id of the logged-in user
$stmt = $pdo->prepare('SELECT id FROM doctors WHERE user_id = ?');
$stmt->execute([$_SESSION['user_id']]);
$doctorId = (int) $stmt->fetchColumn();
if ($doctorId === 0) {
    flash('error', 'Your doctor record was not found.');
    redirect(dashboard_path('doctor'));
}

// Only this doctor's appointments; v.id is set when the visit was already recorded
$stmt = $pdo->prepare(
    'SELECT a.id, a.patient_id, a.appointment_time, a.reason, a.status,
            u.full_name AS patient_name, v.id AS visit_id
     FROM appointments a
     JOIN patients p       ON p.id = a.patient_id
     JOIN users u          ON u.id = p.user_id
     LEFT JOIN visits v    ON v.appointment_id = a.id
     WHERE a.doctor_id = ? AND a.appointment_date = ?
     ORDER BY a.appointment_time'
);
$stmt->execute([$doctorId, date('Y-m-d')]);
$appointments = $stmt->fetchAll();

$pageTitle = 'Today';
require __DIR__ . '/../../includes/header.php';
?>
<div class="page-head">
    <h1>Today &middot; <?= e(date('l, j F Y')) ?></h1>
</div>

<table class="table">
    <tr><th>Time</th><th>Patient</th><th>Reason</th><th>Status</th><th></th></tr>
    <?php foreach ($appointments as $a): ?>
        <tr>
            <td><?= e(substr($a['appointment_time'], 0, 5)) ?></td>
            <td><?= e($a['patient_name']) ?></td>
            <td><?= e($a['reason'] ?? '') ?></td>
            <td><?= e($a['status']) ?></td>
            <td>
                <a href="history.php?patient=<?= (int) $a['patient_id'] ?>">History</a>
                <?php if ($a['status'] === 'booked'): ?>
                    | <a href="visit.php?appointment=<?= (int) $a['id'] ?>">Record visit</a>
                    <form method="post" action="no-show.php" class="inline"
                          onsubmit="return confirm('Mark this patient as a no-show?');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                        <button type="submit" class="btn btn-light">No-show</button>
                    </form>
                <?php elseif ($a['visit_id']): ?>
                    | <a href="lab-result.php?visit=<?= (int) $a['visit_id'] ?>">Lab results</a>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$appointments): ?>
        <tr><td colspan="5">No appointments today.</td></tr>
    <?php endif; ?>
</table>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
