<?php
// pages/patient/book.php — Part 1: department, doctor, date (GET)  Part 2: free time + reason (POST)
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

// BR-3: today or later, at most 30 days ahead. Returns an error text or null.
function book_date_error(string $date): ?string
{
    $d = DateTime::createFromFormat('Y-m-d', $date);
    if (!$d || $d->format('Y-m-d') !== $date) {
        return 'Please choose a valid date.';
    }
    if ($date < date('Y-m-d')) {
        return 'You can book only today or a future date.';
    }
    if ($date > date('Y-m-d', strtotime('+30 days'))) {
        return 'You can book at most 30 days ahead.';
    }
    return null;
}

// Free times of one doctor on one date (BR-1 works that day and inside his hours, BR-2 not taken, BR-3 future)
function book_free_times(PDO $pdo, int $doctorId, string $date): array
{
    $day = (int) date('N', strtotime($date));            // 1 = Monday ... 7 = Sunday
    $st = $pdo->prepare('SELECT start_time, end_time, slot_minutes FROM doctor_schedules
                         WHERE doctor_id = ? AND day_of_week = ?');
    $st->execute([$doctorId, $day]);
    $schedule = $st->fetch();
    if (!$schedule) {
        return [];
    }

    $st = $pdo->prepare('SELECT appointment_time FROM appointments
                         WHERE doctor_id = ? AND appointment_date = ? AND slot_active = 1');
    $st->execute([$doctorId, $date]);
    $taken = array_map(fn($t) => substr($t, 0, 5), $st->fetchAll(PDO::FETCH_COLUMN));

    $free = [];
    $slot = max(1, (int) $schedule['slot_minutes']) * 60;
    $time = strtotime($date . ' ' . $schedule['start_time']);
    $end  = strtotime($date . ' ' . $schedule['end_time']);
    while ($time + $slot <= $end) {                       // the last slot must finish inside his hours
        $t = date('H:i', $time);
        if ($time > time() && !in_array($t, $taken, true)) {
            $free[] = $t;
        }
        $time += $slot;
    }
    return $free;
}

// Only active departments and active doctors can be chosen
$departments = $pdo->query('SELECT id, name FROM departments WHERE is_active = 1 ORDER BY name')->fetchAll();
$doctors = $pdo->query(
    'SELECT d.id, d.department_id, u.full_name
     FROM doctors d
     JOIN users u         ON u.id = d.user_id
     JOIN departments dep ON dep.id = d.department_id
     WHERE u.is_active = 1 AND dep.is_active = 1
     ORDER BY u.full_name'
)->fetchAll();

$isPost = ($_SERVER['REQUEST_METHOD'] === 'POST');
$input  = $isPost ? $_POST : $_GET;

$departmentId = (int) ($input['department_id'] ?? 0);
$doctorId     = (int) ($input['doctor_id'] ?? 0);
$date         = trim($input['date'] ?? '');
$chosenTime   = trim($_POST['appointment_time'] ?? '');
$reason       = trim($_POST['reason'] ?? '');
$searched     = $isPost || isset($_GET['show']);

$errors    = [];
$freeTimes = [];
$searchOk  = false;
$doctor    = null;

if ($searched) {
    foreach ($doctors as $d) {
        if ((int) $d['id'] === $doctorId) {
            $doctor = $d;
        }
    }
    if (!$doctor) {
        $errors[] = 'Please choose a doctor.';
    } elseif ($departmentId > 0 && (int) $doctor['department_id'] !== $departmentId) {
        $errors[] = 'This doctor does not belong to the chosen department.';
    }
    if ($dateError = book_date_error($date)) {
        $errors[] = $dateError;
    }
    if (!$errors) {
        $searchOk  = true;
        $freeTimes = book_free_times($pdo, $doctorId, $date);
    }
}

// Part 2 sent: check everything again on the server, then save
if ($isPost) {
    check_csrf();
    if ($searchOk) {
        if (!in_array($chosenTime, $freeTimes, true)) {
            $errors[] = 'That time is not available. Please choose another time.';
        }
        if ($reason === '' || mb_strlen($reason) > 255) {
            $errors[] = 'Please write the reason (maximum 255 characters).';
        }
        if (!$errors) {
            try {
                $pdo->prepare(
                    'INSERT INTO appointments (patient_id, doctor_id, appointment_date, appointment_time, reason, status, slot_active)
                     VALUES (?, ?, ?, ?, ?, \'booked\', 1)'
                )->execute([$patientId, $doctorId, $date, $chosenTime . ':00', $reason]);
                flash('success', 'Your appointment is booked.');
                redirect('/pages/patient/my-appointments.php');
            } catch (PDOException $ex) {
                // 23000 = someone booked the same time a moment ago (BR-2)
                $errors[] = ($ex->getCode() === '23000')
                    ? 'Sorry, this time was just taken. Please choose another time.'
                    : 'Could not save the appointment. Please try again.';
                $freeTimes = book_free_times($pdo, $doctorId, $date);
            }
        }
    }
}

$pageTitle = 'Book an appointment';
require __DIR__ . '/../../includes/header.php';
?>
<div class="page-head">
    <h1>Book an appointment</h1>
</div>

<?php foreach ($errors as $err): ?>
    <div class="alert alert-error"><?= e($err) ?></div>
<?php endforeach; ?>

<form method="get" class="card">
    <p>
        <label for="department_id">Department</label><br>
        <select name="department_id" id="department_id" required>
            <option value="">-- choose a department --</option>
            <?php foreach ($departments as $dep): ?>
                <option value="<?= (int) $dep['id'] ?>" <?= (int) $dep['id'] === $departmentId ? 'selected' : '' ?>>
                    <?= e($dep['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </p>
    <p>
        <label for="doctor_id">Doctor</label><br>
        <select name="doctor_id" id="doctor_id" required></select>
    </p>
    <p>
        <label for="date">Date</label><br>
        <input type="date" name="date" id="date" value="<?= e($date) ?>"
               min="<?= e(date('Y-m-d')) ?>" max="<?= e(date('Y-m-d', strtotime('+30 days'))) ?>" required>
    </p>
    <button type="submit" name="show" value="1" class="btn btn-primary">Show free times</button>
</form>

<?php if ($searchOk): ?>
    <div class="card">
        <h2><?= e($doctor['full_name']) ?> &middot; <?= e(date('l, d M Y', strtotime($date))) ?></h2>
        <?php if (!$freeTimes): ?>
            <p>No free times for this doctor on this date.</p>
        <?php else: ?>
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="department_id" value="<?= $departmentId ?>">
                <input type="hidden" name="doctor_id" value="<?= $doctorId ?>">
                <input type="hidden" name="date" value="<?= e($date) ?>">
                <p><strong>Free times</strong></p>
                <p>
                    <?php foreach ($freeTimes as $t): ?>
                        <label style="margin-right:14px; display:inline-block;">
                            <input type="radio" name="appointment_time" value="<?= e($t) ?>"
                                   <?= $t === $chosenTime ? 'checked' : '' ?> required> <?= e($t) ?>
                        </label>
                    <?php endforeach; ?>
                </p>
                <p>
                    <label for="reason">Reason for the visit</label><br>
                    <input type="text" name="reason" id="reason" maxlength="255" value="<?= e($reason) ?>" required>
                </p>
                <button type="submit" class="btn btn-primary">Book appointment</button>
            </form>
        <?php endif; ?>
    </div>
<?php endif; ?>

<script>
// Show only the doctors of the chosen department.
var doctors = <?= json_encode(array_map(fn($d) => [
    'id' => (int) $d['id'],
    'department_id' => (int) $d['department_id'],
    'name' => $d['full_name'],
], $doctors), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
var selectedDoctor = <?= (int) $doctorId ?>;
var depSelect = document.getElementById('department_id');
var docSelect = document.getElementById('doctor_id');

function fillDoctors() {
    var dep = parseInt(depSelect.value || '0', 10);
    docSelect.innerHTML = '';
    var first = document.createElement('option');
    first.value = '';
    first.textContent = dep ? '-- choose a doctor --' : '-- choose a department first --';
    docSelect.appendChild(first);
    doctors.forEach(function (d) {
        if (d.department_id === dep) {
            var o = document.createElement('option');
            o.value = d.id;
            o.textContent = d.name;
            if (d.id === selectedDoctor) { o.selected = true; }
            docSelect.appendChild(o);
        }
    });
}
depSelect.addEventListener('change', function () { selectedDoctor = 0; fillDoctors(); });
fillDoctors();
</script>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
