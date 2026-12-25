<?php
// pages/doctor/visit.php — CREATE: record a visit (visit.php?appointment=...)
// BR-5: only for a booked appointment, and only once. INSERT + UPDATE in ONE transaction.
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

// The appointment must belong to THIS doctor
$appointmentId = (int) ($_GET['appointment'] ?? $_POST['appointment'] ?? 0);
$stmt = $pdo->prepare(
    'SELECT a.id, a.appointment_date, a.appointment_time, a.reason, a.status, u.full_name AS patient_name
     FROM appointments a
     JOIN patients p ON p.id = a.patient_id
     JOIN users u    ON u.id = p.user_id
     WHERE a.id = ? AND a.doctor_id = ?'
);
$stmt->execute([$appointmentId, $doctorId]);
$appointment = $stmt->fetch();
if (!$appointment) {
    flash('error', 'Appointment not found.');
    redirect('/pages/doctor/today.php');
}

// BR-5: only a booked appointment, and only once
$stmt = $pdo->prepare('SELECT 1 FROM visits WHERE appointment_id = ?');
$stmt->execute([$appointmentId]);
if ($appointment['status'] !== 'booked' || $stmt->fetchColumn()) {
    flash('error', 'A visit can be recorded only once, for a booked appointment.');
    redirect('/pages/doctor/today.php');
}

$errors = [];
$diagnosis = $prescription = $notes = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $diagnosis    = trim($_POST['diagnosis'] ?? '');
    $prescription = trim($_POST['prescription'] ?? '');
    $notes        = trim($_POST['notes'] ?? '');

    if ($diagnosis === '' || mb_strlen($diagnosis) > 255) {
        $errors[] = 'Please write the diagnosis (maximum 255 characters).';
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();
            $pdo->prepare('INSERT INTO visits (appointment_id, diagnosis, prescription, notes) VALUES (?, ?, ?, ?)')
                ->execute([$appointmentId, $diagnosis, $prescription !== '' ? $prescription : null, $notes !== '' ? $notes : null]);
            $newVisitId = (int) $pdo->lastInsertId();

            $update = $pdo->prepare(
                'UPDATE appointments SET status = \'completed\' WHERE id = ? AND doctor_id = ? AND status = \'booked\''
            );
            $update->execute([$appointmentId, $doctorId]);
            if ($update->rowCount() !== 1) {
                throw new RuntimeException('The appointment is no longer booked.');
            }
            $pdo->commit();
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();   // nothing is saved if one of the two steps fails
            }
            $errors[] = ($ex instanceof PDOException && $ex->getCode() === '23000')
                ? 'A visit was already recorded for this appointment.'
                : 'Could not save the visit. Please try again.';
        }
        if (!$errors) {
            flash('success', 'Visit saved. You can now add a lab test with a photo or PDF.');
            redirect('/pages/doctor/lab-result.php?visit=' . $newVisitId);
        }
    }
}

$pageTitle = 'Record visit';
require __DIR__ . '/../../includes/header.php';
?>
<div class="page-head">
    <h1>Record visit</h1>
</div>

<?php foreach ($errors as $err): ?>
    <div class="alert alert-error"><?= e($err) ?></div>
<?php endforeach; ?>

<div class="card">
    <p><strong>Patient:</strong> <?= e($appointment['patient_name']) ?></p>
    <p><strong>When:</strong> <?= e(date('d M Y', strtotime($appointment['appointment_date']))) ?>
        at <?= e(substr($appointment['appointment_time'], 0, 5)) ?></p>
    <p><strong>Reason:</strong> <?= e($appointment['reason'] ?? '') ?></p>
</div>

<form method="post" class="card">
    <?= csrf_field() ?>
    <input type="hidden" name="appointment" value="<?= $appointmentId ?>">
    <p>
        <label for="diagnosis">Diagnosis</label><br>
        <input type="text" name="diagnosis" id="diagnosis" maxlength="255" value="<?= e($diagnosis) ?>" required>
    </p>
    <p>
        <label for="prescription">Prescription</label><br>
        <textarea name="prescription" id="prescription" rows="4"><?= e($prescription) ?></textarea>
    </p>
    <p>
        <label for="notes">Notes</label><br>
        <textarea name="notes" id="notes" rows="4"><?= e($notes) ?></textarea>
    </p>
    <button type="submit" class="btn btn-primary">Save visit</button>
    <a href="today.php">Cancel</a>
</form>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
