<?php
// pages/patient/history.php — READ: the patient's past visits, with the lab results of each visit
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

// Only the visits of THIS patient (JOIN visits, appointments, doctors, users)
$stmt = $pdo->prepare(
    'SELECT v.id AS visit_id, a.appointment_date, a.appointment_time,
            u.full_name AS doctor_name, v.diagnosis, v.prescription
     FROM visits v
     JOIN appointments a ON a.id = v.appointment_id
     JOIN doctors d      ON d.id = a.doctor_id
     JOIN users u        ON u.id = d.user_id
     WHERE a.patient_id = ?
     ORDER BY a.appointment_date DESC, a.appointment_time DESC'
);
$stmt->execute([$patientId]);
$visits = $stmt->fetchAll();

// Task 5: the lab results of one visit
$labStmt = $pdo->prepare('SELECT test_name, result, file_path FROM lab_results WHERE visit_id = ? ORDER BY id');

$pageTitle = 'My history';
require __DIR__ . '/../../includes/header.php';
?>
<div class="page-head">
    <h1>My history</h1>
</div>

<?php foreach ($visits as $v): ?>
    <div class="card">
        <h3><?= e(date('d M Y', strtotime($v['appointment_date']))) ?> &middot; <?= e($v['doctor_name']) ?></h3>
        <p><strong>Diagnosis:</strong> <?= e($v['diagnosis']) ?></p>
        <p><strong>Prescription:</strong> <?= e($v['prescription'] ?? '-') ?></p>
        <?php
        $labStmt->execute([$v['visit_id']]);
        $labs = $labStmt->fetchAll();
        ?>
        <?php if ($labs): ?>
            <p><strong>Lab results</strong></p>
            <ul>
                <?php foreach ($labs as $lab): ?>
                    <li>
                        <?= e($lab['test_name']) ?>: <?= e($lab['result'] ?? '-') ?>
                        <?php if ($lab['file_path']): ?>
                            &middot; <a href="<?= e(BASE_URL) ?>/uploads/<?= e($lab['file_path']) ?>"
                                        target="_blank" rel="noopener">View file</a>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
<?php endforeach; ?>

<?php if (!$visits): ?>
    <div class="card"><p>You have no recorded visits yet.</p></div>
<?php endif; ?>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
