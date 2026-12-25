<?php
// pages/patient/cancel.php — UPDATE: cancel one upcoming appointment with a reason
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_role('patient');

// Only a POST form with a valid token may change data (Chapter 7)
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/pages/patient/my-appointments.php');
}
check_csrf();

// The patient id of the logged-in user
$stmt = $pdo->prepare('SELECT id FROM patients WHERE user_id = ?');
$stmt->execute([$_SESSION['user_id']]);
$patientId = (int) $stmt->fetchColumn();

$appointmentId = (int) ($_POST['id'] ?? 0);
$cancelReason  = trim($_POST['cancel_reason'] ?? '');

if ($patientId === 0 || $cancelReason === '' || mb_strlen($cancelReason) > 255) {
    flash('error', 'Please write a reason (maximum 255 characters).');
    redirect('/pages/patient/my-appointments.php');
}

// BR-4: it must be THIS patient's appointment, still booked, and in the future
$stmt = $pdo->prepare(
    'SELECT appointment_date, appointment_time FROM appointments
     WHERE id = ? AND patient_id = ? AND status = \'booked\''
);
$stmt->execute([$appointmentId, $patientId]);
$appointment = $stmt->fetch();

if (!$appointment) {
    flash('error', 'Appointment not found.');
    redirect('/pages/patient/my-appointments.php');
}
if (strtotime($appointment['appointment_date'] . ' ' . $appointment['appointment_time']) <= time()) {
    flash('error', 'You can cancel only before the appointment time.');
    redirect('/pages/patient/my-appointments.php');
}

// BR-6: a cancelled appointment frees its time (slot_active = NULL)
$pdo->prepare(
    'UPDATE appointments SET status = \'cancelled\', cancel_reason = ?, slot_active = NULL
     WHERE id = ? AND patient_id = ? AND status = \'booked\''
)->execute([$cancelReason, $appointmentId, $patientId]);

flash('success', 'Your appointment is cancelled.');
redirect('/pages/patient/my-appointments.php');
