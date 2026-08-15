
<?php
require_once 'user_auth_check.php';
checkRoleAccess(['doctor']);
require_once '../db_connect.php';

$doctor_id = $_SESSION['entity_id'];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $patient_id = intval($_POST['patient_id']);
    $visit_date = $_POST['visit_date'];
    $diagnosis = trim($_POST['diagnosis']);
    $notes = trim($_POST['notes']);
    
    $stmt = $conn->prepare("INSERT INTO medical_records (patient_id, doctor_id, visit_date, diagnosis, notes) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("iisss", $patient_id, $doctor_id, $visit_date, $diagnosis, $notes);
    $stmt->execute();
    
    logActivity($conn, 'Created medical record', 'medical_records', $stmt->insert_id, "Patient ID: $patient_id");
    
    header("Location: doctor_diagnosis.php?success=1");
    exit();
}

$patient_filter = isset($_GET['patient_id']) ? intval($_GET['patient_id']) : null;

$records_query = "
    SELECT mr.*, CONCAT(p.first_name, ' ', p.last_name) as patient_name
    FROM medical_records mr 
    LEFT JOIN patients p ON mr.patient_id = p.patient_id 
    WHERE mr.doctor_id = $doctor_id
";

if ($patient_filter) {
    $records_query .= " AND mr.patient_id = $patient_filter";
}

$records_query .= " ORDER BY mr.visit_date DESC";
$records = $conn->query($records_query)->fetch_all(MYSQLI_ASSOC);

$patients = $conn->query("
    SELECT DISTINCT p.patient_id, CONCAT(p.first_name, ' ', p.last_name) as name
    FROM patients p
    INNER JOIN medical_records mr ON p.patient_id = mr.patient_id
    WHERE mr.doctor_id = $doctor_id
    ORDER BY p.first_name
")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Diagnoses - Doctor Portal</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', sans-serif; background: #f0f2f5; }
        .navbar { background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); color: white; padding: 1rem 2rem; display: flex; justify-content: space-between; }
        .navbar a { color: white; text-decoration: none; margin: 0 1rem; }
        .container { max-width: 1400px; margin: 2rem auto; padding: 0 2rem; }
        .page-header { background: white; padding: 2rem; border-radius: 15px; margin-bottom: 2rem; box-shadow: 0 2px 10px rgba(0,0,0,0.05); display: flex; justify-content: space-between; align-items: center; }
        .btn { padding: 0.8rem 1.5rem; border: none; border-radius: 8px; cursor: pointer; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 0.5rem; }
        .btn-primary { background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); color: white; }
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); align-items: center; justify-content: center; z-index: 1000; }
        .modal.active { display: flex; }
        .modal-content { background: white; padding: 2rem; border-radius: 15px; max-width: 600px; width: 90%; max-height: 90vh; overflow-y: auto; }
        .form-group { margin-bottom: 1.5rem; }
        .form-group label { display: block; margin-bottom: 0.5rem; color: #2d3748; font-weight: 600; }
        .form-control { width: 100%; padding: 0.8rem; border: 2px solid #e2e8f0; border-radius: 8px; font-size: 1rem; }
        textarea.form-control { min-height: 120px; resize: vertical; }
        .records-list { display: grid; gap: 1.5rem; }
        .record-card { background: white; border-radius: 15px; padding: 1.5rem; box-shadow: 0 2px 10px rgba(0,0,0,0.05); border-left: 5px solid #4facfe; }
        .record-header { display: flex; justify-content: space-between; margin-bottom: 1rem; padding-bottom: 1rem; border-bottom: 2px solid #f0f2f5; }
        .alert { padding: 1rem; background: #d1fae5; color: #065f46; border-radius: 8px; margin-bottom: 1rem; }
    </style>
</head>
<body>
    <nav class="navbar">
        <div style="font-size: 1.5rem; font-weight: bold;"><i class="fas fa-user-md"></i> Doctor Portal</div>
        <div>
            <a href="doctor_patients.php">My Patients</a>
            <a href="doctor_diagnosis.php">Diagnoses</a>
            <a href="doctor_prescriptions.php">Prescriptions</a>
            <a href="logout.php">Logout</a>
        </div>
    </nav>

    <div class="container">
        <div class="page-header">
            <div>
                <h1><i class="fas fa-stethoscope"></i> Medical Records & Diagnoses</h1>
                <p style="color: #718096; margin-top: 0.5rem;">Create and manage patient diagnoses</p>
            </div>
            <button onclick="openModal()" class="btn btn-primary">
                <i class="fas fa-plus"></i> New Diagnosis
            </button>
        </div>

        <?php if (isset($_GET['success'])): ?>
            <div class="alert"><i class="fas fa-check-circle"></i> Diagnosis saved successfully!</div>
        <?php endif; ?>

        <div class="records-list">
            <?php foreach ($records as $record): ?>
                <div class="record-card">
                    <div class="record-header">
                        <div>
                            <h3 style="color: #2d3748; margin-bottom: 0.5rem;"><?php echo htmlspecialchars($record['patient_name']); ?></h3>
                            <p style="color: #667eea; font-weight: 600;">
                                <i class="fas fa-calendar"></i> <?php echo date('F d, Y', strtotime($record['visit_date'])); ?>
                            </p>
                        </div>
                    </div>
                    <div style="background: #f7fafc; padding: 1rem; border-radius: 8px; margin-bottom: 1rem;">
                        <h4 style="color: #2d3748; margin-bottom: 0.5rem;">Diagnosis:</h4>
                        <p style="color: #4a5568;"><?php echo nl2br(htmlspecialchars($record['diagnosis'])); ?></p>
                    </div>
                    <?php if (!empty($record['notes'])): ?>
                        <div style="color: #718096; font-size: 0.95rem;">
                            <strong>Clinical Notes:</strong><br>
                            <?php echo nl2br(htmlspecialchars($record['notes'])); ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div id="diagnosisModal" class="modal">
        <div class="modal-content">
            <h2 style="margin-bottom: 1.5rem;">Create New Diagnosis</h2>
            <form method="POST">
                <div class="form-group">
                    <label>Patient</label>
                    <select name="patient_id" class="form-control" required>
                        <option value="">Select patient...</option>
                        <?php foreach ($patients as $p): ?>
                            <option value="<?php echo $p['patient_id']; ?>"><?php echo htmlspecialchars($p['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Visit Date</label>
                    <input type="date" name="visit_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                </div>
                <div class="form-group">
                    <label>Diagnosis</label>
                    <textarea name="diagnosis" class="form-control" placeholder="Enter diagnosis..." required></textarea>
                </div>
                <div class="form-group">
                    <label>Clinical Notes</label>
                    <textarea name="notes" class="form-control" placeholder="Additional notes..."></textarea>
                </div>
                <div style="display: flex; gap: 1rem;">
                    <button type="submit" class="btn btn-primary" style="flex: 1;">
                        <i class="fas fa-save"></i> Save Diagnosis
                    </button>
                    <button type="button" onclick="closeModal()" class="btn" style="background: #e2e8f0; color: #2d3748; flex: 1;">
                        Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openModal() {
            document.getElementById('diagnosisModal').classList.add('active');
        }
        function closeModal() {
            document.getElementById('diagnosisModal').classList.remove('active');
        }
        document.getElementById('diagnosisModal').addEventListener('click', function(e) {
            if (e.target === this) closeModal();
        });
    </script>
</body>
</html>