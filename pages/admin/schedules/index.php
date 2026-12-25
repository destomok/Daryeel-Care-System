<?php
// pages/admin/schedules/index.php — READ: all working days and hours (JOIN doctor_schedules, doctors, users)
require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/auth.php';
require_role('admin');

$days = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday',
         5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'];

$schedules = $pdo->query(
    'SELECT s.id, u.full_name AS doctor_name, s.day_of_week, s.start_time, s.end_time, s.slot_minutes
     FROM doctor_schedules s
     JOIN doctors d ON d.id = s.doctor_id
     JOIN users u   ON u.id = d.user_id
     ORDER BY u.full_name, s.day_of_week, s.start_time'
)->fetchAll();

$pageTitle = 'Doctor schedules';
require __DIR__ . '/../../../includes/header.php';
?>
<div class="page-head">
    <h1>Doctor schedules</h1>
    <a class="btn btn-primary" href="create.php">+ Add schedule</a>
</div>

<table class="table">
    <tr><th>Doctor</th><th>Day</th><th>Start</th><th>End</th><th>Slot length</th><th></th></tr>
    <?php foreach ($schedules as $s): ?>
        <tr>
            <td><?= e($s['doctor_name']) ?></td>
            <td><?= e($days[$s['day_of_week']] ?? '?') ?></td>
            <td><?= e(substr($s['start_time'], 0, 5)) ?></td>
            <td><?= e(substr($s['end_time'], 0, 5)) ?></td>
            <td><?= (int) $s['slot_minutes'] ?> min</td>
            <td>
                <a href="edit.php?id=<?= (int) $s['id'] ?>">Edit</a>
                <form method="post" action="delete.php" class="inline"
                      onsubmit="return confirm('Delete this working day?');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
                    <button type="submit" class="btn btn-light">Delete</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$schedules): ?>
        <tr><td colspan="6">No schedules yet.</td></tr>
    <?php endif; ?>
</table>
<?php require __DIR__ . '/../../../includes/footer.php'; ?>
