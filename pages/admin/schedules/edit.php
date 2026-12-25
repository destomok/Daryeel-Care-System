<?php
// pages/admin/schedules/edit.php — UPDATE: change the hours of one working day (edit.php?id=...)
require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/auth.php';
require_role('admin');

$days = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday',
         5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'];

// 1. Find the schedule by the id in the link
$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$find = $pdo->prepare(
    'SELECT s.*, u.full_name AS doctor_name
     FROM doctor_schedules s
     JOIN doctors d ON d.id = s.doctor_id
     JOIN users u   ON u.id = d.user_id
     WHERE s.id = ?'
);
$find->execute([$id]);
$schedule = $find->fetch();
if (!$schedule) {
    flash('error', 'Schedule not found.');
    redirect('/pages/admin/schedules/index.php');
}

// 2. Fill the form with the saved values
$errors = [];
$start  = substr($schedule['start_time'], 0, 5);
$end    = substr($schedule['end_time'], 0, 5);
$slot   = (string) $schedule['slot_minutes'];

// 3. Validate again, then UPDATE
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $start = trim($_POST['start_time'] ?? '');
    $end   = trim($_POST['end_time'] ?? '');
    $slot  = trim($_POST['slot_minutes'] ?? '');

    $timePattern = '/^([01]\d|2[0-3]):[0-5]\d$/';
    if (!preg_match($timePattern, $start) || !preg_match($timePattern, $end)) {
        $errors[] = 'Please enter a valid start time and end time.';
    } elseif ($start >= $end) {
        $errors[] = 'The start time must be before the end time.';
    }
    if ((int) $slot < 5 || (int) $slot > 120) {
        $errors[] = 'Slot length must be between 5 and 120 minutes.';
    }
    // Doctor and day are not editable here, so "one schedule per doctor per day" stays true.

    if (!$errors) {
        $pdo->prepare('UPDATE doctor_schedules SET start_time = ?, end_time = ?, slot_minutes = ? WHERE id = ?')
            ->execute([$start . ':00', $end . ':00', (int) $slot, $id]);
        flash('success', 'Schedule updated.');
        redirect('/pages/admin/schedules/index.php');
    }
}

$pageTitle = 'Edit schedule';
require __DIR__ . '/../../../includes/header.php';
?>
<div class="page-head">
    <h1>Edit schedule</h1>
</div>

<?php foreach ($errors as $err): ?>
    <div class="alert alert-error"><?= e($err) ?></div>
<?php endforeach; ?>

<form method="post" class="card">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= $id ?>">
    <p><strong>Doctor:</strong> <?= e($schedule['doctor_name']) ?></p>
    <p><strong>Day:</strong> <?= e($days[$schedule['day_of_week']] ?? '?') ?></p>
    <p>
        <label for="start_time">Start time</label><br>
        <input type="time" name="start_time" id="start_time" value="<?= e($start) ?>" required>
    </p>
    <p>
        <label for="end_time">End time</label><br>
        <input type="time" name="end_time" id="end_time" value="<?= e($end) ?>" required>
    </p>
    <p>
        <label for="slot_minutes">Slot length (minutes)</label><br>
        <input type="number" name="slot_minutes" id="slot_minutes" min="5" max="120" step="5"
               value="<?= e($slot) ?>" required>
    </p>
    <button type="submit" class="btn btn-primary">Update</button>
    <a href="index.php">Cancel</a>
</form>
<?php require __DIR__ . '/../../../includes/footer.php'; ?>
