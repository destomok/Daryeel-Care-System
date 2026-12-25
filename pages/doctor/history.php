<?php
// pages/doctor/history.php — READ: past visits of one patient (history.php?patient=...)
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

// The patient must be one of THIS doctor's patients
$patientId = (int) ($_GET['patient'] ?? 0);
$stmt = $pdo->prepare(
    'SELECT u.full_name FROM patients p JOIN users u ON u.id = p.user_id
     WHERE p.id = ? AND EXISTS (SELECT 1 FROM appointments a WHERE a.patient_id = p.id AND a.doctor_id = ?)'
);
$stmt->execute([$patientId, $doctorId]);
$patientName = $stmt->fetchColumn();
if ($patientName === false) {
    flash('error', 'Patient not found.');
    redirect('/pages/doctor/today.php');
}

// This doctor's visits of the patient, newest first
$stmt = $pdo->prepare(
    'SELECT v.id AS visit_id, a.appointment_date, a.appointment_time, v.diagnosis, v.prescription
     FROM visits v
     JOIN appointments a ON a.id = v.appointment_id
     WHERE a.patient_id = ? AND a.doctor_id = ?
     ORDER BY a.appointment_date DESC, a.appointment_time DESC'
);
$stmt->execute([$patientId, $doctorId]);
$visits = $stmt->fetchAll();

$pageTitle = 'Patient history';
require __DIR__ . '/../../includes/header.php';
?>
<div class="page-head">
    <h1>History &middot; <?= e($patientName) ?></h1>
    <a class="btn btn-light" href="today.php">Back to today</a>
</div>

<table class="table">
    <tr><th>Date</th><th>Diagnosis</th><th>Prescription</th><th>Lab</th></tr>
    <?php foreach ($visits as $v): ?>
        <tr>
            <td><?= e(date('d M Y', strtotime($v['appointment_date']))) ?>
                <?= e(substr($v['appointment_time'], 0, 5)) ?></td>
            <td><?= e($v['diagnosis']) ?></td>
            <td><?= e($v['prescription'] ?? '') ?></td>
            <td><a href="lab-result.php?visit=<?= (int) $v['visit_id'] ?>">Add / view</a></td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$visits): ?>
        <tr><td colspan="4">No recorded visits yet.</td></tr>
    <?php endif; ?>
</table>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
