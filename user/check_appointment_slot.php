<?php
require_once 'user_auth_check.php';
require_once '../db_connect.php';

header('Content-Type: application/json');

$doctor_id = isset($_GET['doctor_id']) ? intval($_GET['doctor_id']) : 0;
$date = isset($_GET['date']) ? $_GET['date'] : '';
$time = isset($_GET['time']) ? $_GET['time'] : '';

if (empty($doctor_id) || empty($date) || empty($time)) {
    echo json_encode(['available' => false, 'error' => 'Missing parameters']);
    exit();
}

// Check if slot is already booked
$stmt = $conn->prepare("
    SELECT COUNT(*) as count 
    FROM appointments 
    WHERE doctor_id = ? 
    AND appointment_date = ? 
    AND appointment_time = ?
    AND status != 'Cancelled'
");
$stmt->bind_param("iss", $doctor_id, $date, $time);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();
$stmt->close();

$available = ($row['count'] == 0);

echo json_encode([
    'available' => $available,
    'message' => $available ? 'Time slot is available' : 'Time slot is already booked'
]);
?>

// ==================== FILE 27: get_prescription_details.php ====================
<?php
require_once 'user_auth_check.php';
require_once '../db_connect.php';

header('Content-Type: application/json');

$prescription_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if (empty($prescription_id)) {
    echo json_encode(['error' => 'Invalid prescription ID']);
    exit();
}

// Get prescription details with medicine and patient info
$query = "
    SELECT 
        p.*,
        m.medicine_name,
        m.description as medicine_description,
        mr.visit_date,
        mr.diagnosis,
        CONCAT(pt.first_name, ' ', pt.last_name) as patient_name,
        CONCAT(d.first_name, ' ', d.last_name) as doctor_name,
        d.specialization
    FROM prescriptions p
    LEFT JOIN medicines m ON p.medicine_id = m.medicine_id
    LEFT JOIN medical_records mr ON p.record_id = mr.record_id
    LEFT JOIN patients pt ON mr.patient_id = pt.patient_id
    LEFT JOIN doctors d ON mr.doctor_id = d.doctor_id
    WHERE p.prescription_id = ?
";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $prescription_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $prescription = $result->fetch_assoc();
    
    // Check if user has permission to view this prescription
    if ($_SESSION['role'] == 'patient') {
        // Verify this prescription belongs to the patient
        $patient_id = $_SESSION['entity_id'];
        $check = $conn->query("
            SELECT COUNT(*) as count 
            FROM prescriptions p
            JOIN medical_records mr ON p.record_id = mr.record_id
            WHERE p.prescription_id = $prescription_id AND mr.patient_id = $patient_id
        ")->fetch_assoc();
        
        if ($check['count'] == 0) {
            echo json_encode(['error' => 'Access denied']);
            exit();
        }
    }
    
    echo json_encode([
        'success' => true,
        'prescription' => $prescription
    ]);
} else {
    echo json_encode(['error' => 'Prescription not found']);
}

$stmt->close();
?>