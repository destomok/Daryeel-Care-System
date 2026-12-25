<?php
// pages/doctor/lab-result.php — CREATE: add a lab test (name, result, optional PDF/photo) to a visit
// Without ?visit=... it lists this doctor's visits, so the doctor can choose one.
// The five upload checks (Chapter 7 Part 4): 1 who, 2 size, 3 real type, 4 new random name, 5 safe folder.
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_role('doctor');

const UPLOAD_DIR      = __DIR__ . '/../../uploads/';
const MAX_UPLOAD_SIZE = 5 * 1024 * 1024;   // 5 MB (phone photos are often bigger than 2 MB)
const ALLOWED_TYPES   = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png'];

// The doctor id of the logged-in user
$stmt = $pdo->prepare('SELECT id FROM doctors WHERE user_id = ?');
$stmt->execute([$_SESSION['user_id']]);
$doctorId = (int) $stmt->fetchColumn();
if ($doctorId === 0) {
    flash('error', 'Your doctor record was not found.');
    redirect(dashboard_path('doctor'));
}

// CHECK 1 (who): the visit must belong to THIS doctor
$visitId = (int) ($_GET['visit'] ?? $_POST['visit'] ?? 0);

// No visit chosen (opened from the dashboard): show this doctor's visits
if ($visitId === 0 && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $stmt = $pdo->prepare(
        'SELECT v.id, a.appointment_date, a.appointment_time, v.diagnosis, u.full_name AS patient_name
         FROM visits v
         JOIN appointments a ON a.id = v.appointment_id
         JOIN patients p     ON p.id = a.patient_id
         JOIN users u        ON u.id = p.user_id
         WHERE a.doctor_id = ?
         ORDER BY a.appointment_date DESC, a.appointment_time DESC'
    );
    $stmt->execute([$doctorId]);
    $visits = $stmt->fetchAll();

    $pageTitle = 'Lab results';
    require __DIR__ . '/../../includes/header.php';
    ?>
    <div class="page-head">
        <h1>Lab results &middot; choose a visit</h1>
    </div>
    <table class="table">
        <tr><th>Date</th><th>Patient</th><th>Diagnosis</th><th></th></tr>
        <?php foreach ($visits as $v): ?>
            <tr>
                <td><?= e(date('d M Y', strtotime($v['appointment_date']))) ?>
                    <?= e(substr($v['appointment_time'], 0, 5)) ?></td>
                <td><?= e($v['patient_name']) ?></td>
                <td><?= e($v['diagnosis']) ?></td>
                <td><a class="btn btn-primary btn-sm" href="lab-result.php?visit=<?= (int) $v['id'] ?>">Upload photo / PDF</a></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$visits): ?>
            <tr><td colspan="4">No recorded visits yet. Open <a href="today.php">Today</a> and record a visit first.</td></tr>
        <?php endif; ?>
    </table>
    <?php
    require __DIR__ . '/../../includes/footer.php';
    exit;
}

$stmt = $pdo->prepare(
    'SELECT v.id, u.full_name AS patient_name
     FROM visits v
     JOIN appointments a ON a.id = v.appointment_id
     JOIN patients p     ON p.id = a.patient_id
     JOIN users u        ON u.id = p.user_id
     WHERE v.id = ? AND a.doctor_id = ?'
);
$stmt->execute([$visitId, $doctorId]);
$visit = $stmt->fetch();
if (!$visit) {
    flash('error', 'Visit not found.');
    redirect('/pages/doctor/today.php');
}

$errors = [];
$testName = $result = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $testName = trim($_POST['test_name'] ?? '');
    $result   = trim($_POST['result'] ?? '');

    if ($testName === '' || mb_strlen($testName) > 100) {
        $errors[] = 'Please write the test name (maximum 100 characters).';
    }
    if (mb_strlen($result) > 255) {
        $errors[] = 'The result is too long (maximum 255 characters).';
    }

    // The file is optional
    $newName = null;
    $file    = $_FILES['lab_file'] ?? null;
    if ($file && $file['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['size'] > MAX_UPLOAD_SIZE) {   // CHECK 2: size
            $errors[] = 'The file is too big (maximum 5 MB).';
        } elseif ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'The file could not be uploaded.';
        } else {
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);   // CHECK 3: real type, not the name
            if (!isset(ALLOWED_TYPES[$mime])) {
                $errors[] = 'Only PDF, JPG or PNG files are allowed.';
            } else {
                $newName = bin2hex(random_bytes(16)) . '.' . ALLOWED_TYPES[$mime];   // CHECK 4: new random name
            }
        }
    }

    if (!$errors) {
        if ($newName !== null && !move_uploaded_file($file['tmp_name'], UPLOAD_DIR . $newName)) {   // CHECK 5: safe folder
            $errors[] = 'The file could not be saved.';
        }
        if (!$errors) {
            $pdo->prepare('INSERT INTO lab_results (visit_id, test_name, result, file_path) VALUES (?, ?, ?, ?)')
                ->execute([$visitId, $testName, $result !== '' ? $result : null, $newName]);
            flash('success', 'Lab result added.');
            redirect('/pages/doctor/lab-result.php?visit=' . $visitId);
        }
    }
}

$stmt = $pdo->prepare('SELECT test_name, result, file_path FROM lab_results WHERE visit_id = ? ORDER BY id');
$stmt->execute([$visitId]);
$labs = $stmt->fetchAll();

$pageTitle = 'Lab result';
require __DIR__ . '/../../includes/header.php';
?>
<div class="page-head">
    <h1>Lab result &middot; <?= e($visit['patient_name']) ?></h1>
    <a class="btn btn-light" href="today.php">Back to today</a>
</div>

<?php foreach ($errors as $err): ?>
    <div class="alert alert-error"><?= e($err) ?></div>
<?php endforeach; ?>

<form method="post" enctype="multipart/form-data" class="card">
    <?= csrf_field() ?>
    <input type="hidden" name="visit" value="<?= $visitId ?>">
    <p>
        <label for="test_name">Test name</label><br>
        <input type="text" name="test_name" id="test_name" maxlength="100" value="<?= e($testName) ?>" required>
    </p>
    <p>
        <label for="result">Result</label><br>
        <input type="text" name="result" id="result" maxlength="255" value="<?= e($result) ?>">
    </p>
    <p>
        <label for="lab_file">Photo or PDF (PDF, JPG or PNG, up to 5 MB, optional)</label><br>
        <input type="file" name="lab_file" id="lab_file" accept=".pdf,.jpg,.jpeg,.png">
    </p>
    <button type="submit" class="btn btn-primary">Add lab result</button>
</form>

<h2>Saved lab results</h2>
<table class="table">
    <tr><th>Test</th><th>Result</th><th>File</th></tr>
    <?php foreach ($labs as $lab): ?>
        <tr>
            <td><?= e($lab['test_name']) ?></td>
            <td><?= e($lab['result'] ?? '-') ?></td>
            <td><?php if ($lab['file_path']): ?>
                <a href="<?= e(BASE_URL) ?>/uploads/<?= e($lab['file_path']) ?>" target="_blank" rel="noopener">View file</a>
            <?php else: ?>-<?php endif; ?></td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$labs): ?>
        <tr><td colspan="3">No lab results yet.</td></tr>
    <?php endif; ?>
</table>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
