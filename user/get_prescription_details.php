<?php
require_once 'user_auth_check.php';
checkRoleAccess(['doctor', 'patient', 'pharmacist', 'receptionist']);
require_once '../db_connect.php';

header('Content-Type: application/json');

if (!isset($_GET['id'])) {
    echo json_encode(['success' => false, 'message' => 'Prescription ID required']);
    exit();
}

$prescription_id = intval($_GET['id']);

// Get prescription with patient and doctor info
$stmt = $conn->prepare("
    SELECT p.*, 
           CONCAT(pat.first_name, ' ', pat.last_name) as patient_name,
           pat.date_of_birth,
           pat.gender,
           pat.blood_group,
           CONCAT(d.first_name, ' ', d.last_name) as doctor_name,
           d.specialization,
           d.license_number
    FROM prescriptions p
    LEFT JOIN patients pat ON p.patient_id = pat.patient_id
    LEFT JOIN doctors d ON p.doctor_id = d.doctor_id
    WHERE p.prescription_id = ?
");
$stmt->bind_param("i", $prescription_id);
$stmt->execute();
$prescription = $stmt->get_result()->fetch_assoc();

if (!$prescription) {
    echo json_encode(['success' => false, 'message' => 'Prescription not found']);
    exit();
}

// Get medications for this prescription
$stmt = $conn->prepare("
    SELECT pm.*, m.name, m.generic_name, m.strength
    FROM prescription_medications pm
    LEFT JOIN medications m ON pm.medication_id = m.medication_id
    WHERE pm.prescription_id = ?
    ORDER BY pm.medication_id
");
$stmt->bind_param("i", $prescription_id);
$stmt->execute();
$medications = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Add medications to prescription data
$prescription['medications'] = $medications;

// Calculate patient age
if ($prescription['date_of_birth']) {
    $dob = new DateTime($prescription['date_of_birth']);
    $now = new DateTime();
    $prescription['patient_age'] = $dob->diff($now)->y;
}

echo json_encode([
    'success' => true,
    'prescription' => $prescription
]);
?>