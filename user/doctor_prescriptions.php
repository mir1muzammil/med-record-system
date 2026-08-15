<?php
require_once 'user_auth_check.php';
checkRoleAccess(['doctor']);
require_once '../db_connect.php';

// In your new schema, entity_id in user_accounts links to doctor_id
$doctor_id = $_SESSION['entity_id'];
$user_id = $_SESSION['user_id']; // Needed for activity logging

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $record_id = intval($_POST['record_id']);
    $medication_id = intval($_POST['medication_id']);
    $dosage = trim($_POST['dosage']);
    $duration = trim($_POST['duration']);
    $frequency = trim($_POST['frequency'] ?? ''); // Added based on new schema
    
    // 1. Get the patient_id from the medical record first
    $res = $conn->query("SELECT patient_id FROM medical_records WHERE record_id = $record_id");
    $record_data = $res->fetch_assoc();
    $patient_id = $record_data['patient_id'];

    // 2. Insert into 'prescriptions' (The main record)
    $stmt = $conn->prepare("INSERT INTO prescriptions (patient_id, doctor_id, record_id, prescribed_date) VALUES (?, ?, ?, CURDATE())");
    $stmt->bind_param("iii", $patient_id, $doctor_id, $record_id);
    $stmt->execute();
    $prescription_id = $stmt->insert_id;

    // 3. Insert into 'prescription_medications' (The actual medicine)
    $stmt_med = $conn->prepare("INSERT INTO prescription_medications (prescription_id, medication_id, dosage, frequency, duration) VALUES (?, ?, ?, ?, ?)");
    $stmt_med->bind_param("iisss", $prescription_id, $medication_id, $dosage, $frequency, $duration);
    $stmt_med->execute();
    
    // Updated logActivity to use user_id and new table name
    logActivity($conn, $user_id, 'Created prescription', 'prescription_medications', $stmt_med->insert_id, "Record ID: $record_id");
    
    header("Location: doctor_prescriptions.php?success=1");
    exit();
}

// Fetch prescriptions with the new junction table joins
$prescriptions = $conn->query("
    SELECT 
        p.*, 
        pm.dosage, 
        pm.duration, 
        m.name as medicine_name, 
        mr.visit_date, 
        CONCAT(pt.first_name, ' ', pt.last_name) as patient_name
    FROM prescriptions p 
    JOIN prescription_medications pm ON p.prescription_id = pm.prescription_id
    LEFT JOIN medications m ON pm.medication_id = m.medication_id 
    LEFT JOIN medical_records mr ON p.record_id = mr.record_id 
    LEFT JOIN patients pt ON p.patient_id = pt.patient_id
    WHERE p.doctor_id = $doctor_id 
    ORDER BY p.created_at DESC
")->fetch_all(MYSQLI_ASSOC);

// Fetch records for the dropdown
$records = $conn->query("
    SELECT mr.record_id, CONCAT(p.first_name, ' ', p.last_name, ' - ', mr.visit_date) as display
    FROM medical_records mr
    LEFT JOIN patients p ON mr.patient_id = p.patient_id
    WHERE mr.doctor_id = $doctor_id
    ORDER BY mr.visit_date DESC
")->fetch_all(MYSQLI_ASSOC);

// Fetch medications for the dropdown (Table name changed to medications)
$medicines = $conn->query("SELECT medication_id, name as medicine_name FROM medications ORDER BY name")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Prescriptions - Doctor Portal</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', sans-serif; background: #f0f2f5; }
        .navbar { background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); color: white; padding: 1rem 2rem; display: flex; justify-content: space-between; }
        .navbar a { color: white; text-decoration: none; margin: 0 1rem; }
        .container { max-width: 1400px; margin: 2rem auto; padding: 0 2rem; }
        .page-header { background: white; padding: 2rem; border-radius: 15px; margin-bottom: 2rem; box-shadow: 0 2px 10px rgba(0,0,0,0.05); display: flex; justify-content: space-between; align-items: center; }
        .btn { padding: 0.8rem 1.5rem; border: none; border-radius: 8px; cursor: pointer; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 0.5rem; }
        .btn-primary { background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%); color: white; }
        .prescriptions-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(350px, 1fr)); gap: 1.5rem; }
        .rx-card { background: white; border-radius: 15px; padding: 1.5rem; box-shadow: 0 2px 10px rgba(0,0,0,0.05); border-top: 4px solid #43e97b; }
        .medicine-name { font-size: 1.3rem; font-weight: 600; color: #2d3748; margin-bottom: 1rem; }
        .rx-info { margin: 0.8rem 0; padding: 0.8rem; background: #f7fafc; border-radius: 8px; }
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); align-items: center; justify-content: center; z-index: 1000; }
        .modal.active { display: flex; }
        .modal-content { background: white; padding: 2rem; border-radius: 15px; max-width: 600px; width: 90%; }
        .form-group { margin-bottom: 1.5rem; }
        .form-group label { display: block; margin-bottom: 0.5rem; color: #2d3748; font-weight: 600; }
        .form-control { width: 100%; padding: 0.8rem; border: 2px solid #e2e8f0; border-radius: 8px; font-size: 1rem; }
        .alert { padding: 1rem; background: #d1fae5; color: #065f46; border-radius: 8px; margin-bottom: 1rem; }
    </style>
</head>
<body>
    <nav class="navbar">
        <div style="font-size: 1.5rem; font-weight: bold;"><i class="fas fa-user-md"></i> Doctor Portal</div>
        <div>
            <a href="doctor_patients.php">My Patients</a>
            <a href="doctor_prescriptions.php">Prescriptions</a>
            <a href="logout.php">Logout</a>
        </div>
    </nav>

    <div class="container">
        <div class="page-header">
            <div>
                <h1><i class="fas fa-prescription"></i> Prescriptions</h1>
                <p style="color: #718096; margin-top: 0.5rem;">Manage patient prescriptions</p>
            </div>
            <button onclick="openModal()" class="btn btn-primary">
                <i class="fas fa-plus"></i> New Prescription
            </button>
        </div>

        <?php if (isset($_GET['success'])): ?>
            <div class="alert"><i class="fas fa-check-circle"></i> Prescription created successfully!</div>
        <?php endif; ?>

        <div class="prescriptions-grid">
            <?php foreach ($prescriptions as $rx): ?>
                <div class="rx-card">
                    <div class="medicine-name">
                        <i class="fas fa-pills"></i> <?php echo htmlspecialchars($rx['medicine_name']); ?>
                    </div>
                    <div class="rx-info">
                        <strong>Patient:</strong> <?php echo htmlspecialchars($rx['patient_name']); ?>
                    </div>
                    <div class="rx-info">
                        <strong>Dosage:</strong> <?php echo htmlspecialchars($rx['dosage']); ?>
                    </div>
                    <div class="rx-info">
                        <strong>Duration:</strong> <?php echo htmlspecialchars($rx['duration']); ?>
                    </div>
                    <div style="color: #667eea; font-weight: 600; margin-top: 1rem;">
                        <i class="fas fa-calendar"></i> <?php echo date('M d, Y', strtotime($rx['visit_date'])); ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div id="rxModal" class="modal">
        <div class="modal-content">
            <h2 style="margin-bottom: 1.5rem;">Create New Prescription</h2>
            <form method="POST">
                <div class="form-group">
                    <label>Medical Record</label>
                    <select name="record_id" class="form-control" required>
                        <option value="">Select record...</option>
                        <?php foreach ($records as $r): ?>
                            <option value="<?php echo $r['record_id']; ?>"><?php echo htmlspecialchars($r['display']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Medicine</label>
                    <select name="medicine_id" class="form-control" required>
                        <option value="">Select medicine...</option>
                        <?php foreach ($medicines as $m): ?>
                            <option value="<?php echo $m['medicine_id']; ?>"><?php echo htmlspecialchars($m['medicine_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Dosage</label>
                    <input type="text" name="dosage" class="form-control" placeholder="e.g., 500mg twice daily" required>
                </div>
                <div class="form-group">
                    <label>Duration</label>
                    <input type="text" name="duration" class="form-control" placeholder="e.g., 7 days" required>
                </div>
                <div style="display: flex; gap: 1rem;">
                    <button type="submit" class="btn btn-primary" style="flex: 1;">
                        <i class="fas fa-save"></i> Save Prescription
                    </button>
                    <button type="button" onclick="closeModal()" class="btn" style="background: #e2e8f0; color: #2d3748; flex: 1;">
                        Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openModal() { document.getElementById('rxModal').classList.add('active'); }
        function closeModal() { document.getElementById('rxModal').classList.remove('active'); }
        document.getElementById('rxModal').addEventListener('click', function(e) {
            if (e.target === this) closeModal();
        });
    </script>
</body>
</html>
