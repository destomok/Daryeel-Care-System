<?php
// pages/admin/schedules/create.php — CREATE: add a working day for a doctor
require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/auth.php';
require_role('admin');

$days = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday',
         5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'];

// The doctor's name is in users
$doctors = $pdo->query(
    'SELECT d.id, u.full_name FROM doctors d JOIN users u ON u.id = d.user_id ORDER BY u.full_name'
)->fetchAll();

$errors = [];
$old = ['doctor_id' => '', 'day_of_week' => '', 'start_time' => '', 'end_time' => '', 'slot_minutes' => '20'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    foreach ($old as $key => $unused) {
        $old[$key] = trim($_POST[$key] ?? '');
    }
    $doctorId = (int) $old['doctor_id'];
    $day      = (int) $old['day_of_week'];
    $slot     = (int) $old['slot_minutes'];
    $start    = $old['start_time'];
    $end      = $old['end_time'];

    if (!in_array($doctorId, array_map('intval', array_column($doctors, 'id')), true)) {
        $errors[] = 'Please choose a doctor.';
    }
    if (!isset($days[$day])) {
        $errors[] = 'Please choose a day.';
    }
    $timePattern = '/^([01]\d|2[0-3]):[0-5]\d$/';
    if (!preg_match($timePattern, $start) || !preg_match($timePattern, $end)) {
        $errors[] = 'Please enter a valid start time and end time.';
    } elseif ($start >= $end) {
        $errors[] = 'The start time must be before the end time.';
    }
    if ($slot < 5 || $slot > 120) {   // slot_minutes is a TINYINT (max 127)
        $errors[] = 'Slot length must be between 5 and 120 minutes.';
    }

    // This doctor must not already have a schedule on this day
    if (!$errors) {
        $check = $pdo->prepare('SELECT 1 FROM doctor_schedules WHERE doctor_id = ? AND day_of_week = ?');
        $check->execute([$doctorId, $day]);
        if ($check->fetchColumn()) {
            $errors[] = 'This doctor already has a schedule on ' . $days[$day] . '.';
        }
    }

    if (!$errors) {
        try {
            $pdo->prepare(
                'INSERT INTO doctor_schedules (doctor_id, day_of_week, start_time, end_time, slot_minutes)
                 VALUES (?, ?, ?, ?, ?)'
            )->execute([$doctorId, $day, $start . ':00', $end . ':00', $slot]);
            flash('success', 'Working day added.');
            redirect('/pages/admin/schedules/index.php');
        } catch (PDOException $ex) {
            // 23000 = the UNIQUE (doctor_id, day_of_week) rule of the table
            $errors[] = ($ex->getCode() === '23000')
                ? 'This doctor already has a schedule on that day.'
                : 'Could not save. Please try again.';
        }
    }
}

$pageTitle = 'Add schedule';
require __DIR__ . '/../../../includes/header.php';
?>
<div class="page-head">
    <h1>Add schedule</h1>
</div>

<?php foreach ($errors as $err): ?>
    <div class="alert alert-error"><?= e($err) ?></div>
<?php endforeach; ?>

<form method="post" class="card">
    <?= csrf_field() ?>
    <p>
        <label for="doctor_id">Doctor</label><br>
        <select name="doctor_id" id="doctor_id" required>
            <option value="">-- choose a doctor --</option>
            <?php foreach ($doctors as $d): ?>
                <option value="<?= (int) $d['id'] ?>" <?= (string) $d['id'] === $old['doctor_id'] ? 'selected' : '' ?>>
                    <?= e($d['full_name']) ?></option>
            <?php endforeach; ?>
        </select>
    </p>
    <p>
        <label for="day_of_week">Day</label><br>
        <select name="day_of_week" id="day_of_week" required>
            <option value="">-- choose a day --</option>
            <?php foreach ($days as $n => $name): ?>
                <option value="<?= $n ?>" <?= (string) $n === $old['day_of_week'] ? 'selected' : '' ?>><?= e($name) ?></option>
            <?php endforeach; ?>
        </select>
    </p>
    <p>
        <label for="start_time">Start time</label><br>
        <input type="time" name="start_time" id="start_time" value="<?= e($old['start_time']) ?>" required>
    </p>
    <p>
        <label for="end_time">End time</label><br>
        <input type="time" name="end_time" id="end_time" value="<?= e($old['end_time']) ?>" required>
    </p>
    <p>
        <label for="slot_minutes">Slot length (minutes)</label><br>
        <input type="number" name="slot_minutes" id="slot_minutes" min="5" max="120" step="5"
               value="<?= e($old['slot_minutes']) ?>" required>
    </p>
    <button type="submit" class="btn btn-primary">Save</button>
    <a href="index.php">Cancel</a>
</form>
<?php require __DIR__ . '/../../../includes/footer.php'; ?>
