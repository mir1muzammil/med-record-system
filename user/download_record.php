<?php
require_once 'user_auth_check.php';
require_once '../db_connect.php';

$record_id = intval($_GET['id']);
$patient_id = $_SESSION['entity_id'];

$record = $conn->query("
    SELECT mr.*, CONCAT(p.first_name, ' ', p.last_name) as patient_name, CONCAT(d.first_name, ' ', d.last_name) as doctor_name
    FROM medical_records mr 
    LEFT JOIN patients p ON mr.patient_id = p.patient_id
    LEFT JOIN doctors d ON mr.doctor_id = d.doctor_id 
    WHERE mr.record_id = $record_id AND mr.patient_id = $patient_id
")->fetch_assoc();

if (!$record) die("Access denied");

header('Content-Type: text/plain');
header('Content-Disposition: attachment; filename="medical_record_' . $record_id . '.txt"');

echo "=================================\n";
echo "MEDICAL RECORD\n";
echo "=================================\n\n";
echo "Patient: " . $record['patient_name'] . "\n";
echo "Doctor: Dr. " . $record['doctor_name'] . "\n";
echo "Visit Date: " . date('F d, Y', strtotime($record['visit_date'])) . "\n\n";
echo "DIAGNOSIS:\n" . $record['diagnosis'] . "\n\n";
echo "CLINICAL NOTES:\n" . $record['notes'] . "\n\n";
echo "=================================\n";
echo "HealthCare Plus Medical System\n";
?>

// FILE 25: get_prescription_details.php
<?php
require_once 'user_auth_check.php';
require_once '../db_connect.php';

header('Content-Type: application/json');

$prescription_id = intval($_GET['id']);
$patient_id = $_SESSION['entity_id'];

$prescription = $conn->query("
    SELECT p.*, m.medicine_name, m.description, mr.visit_date, CONCAT(d.first_name, ' ', d.last_name) as doctor_name
    FROM prescriptions p 
    LEFT JOIN medicines m ON p.medicine_id = m.medicine_id 
    LEFT JOIN medical_records mr ON p.record_id = mr.record_id 
    LEFT JOIN doctors d ON mr.doctor_id = d.doctor_id
    WHERE p.prescription_id = $prescription_id AND mr.patient_id = $patient_id
")->fetch_assoc();

echo json_encode($prescription);
?>

// FILE 26: check_appointment_slot.php
<?php
require_once 'user_auth_check.php';
require_once '../db_connect.php';

header('Content-Type: application/json');

$doctor_id = intval($_GET['doctor_id']);
$date = $_GET['date'];
$time = $_GET['time'];

$check = $conn->query("
    SELECT COUNT(*) as count 
    FROM appointments 
    WHERE doctor_id = $doctor_id 
    AND appointment_date = '$date' 
    AND appointment_time = '$time'
")->fetch_assoc();

echo json_encode(['available' => $check['count'] == 0]);
?>