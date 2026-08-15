<?php
require_once 'user_auth_check.php';
checkRoleAccess(['doctor']);
require_once '../db_connect.php';

$doctor_id = $_SESSION['entity_id'];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $patient_id = intval($_POST['patient_id']);
    $test_id = intval($_POST['test_id']);
    $test_date = $_POST['test_date'];
    $result = trim($_POST['result']);
    
    $stmt = $conn->prepare("INSERT INTO lab_reports (patient_id, doctor_id, test_id, test_date, result) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("iiiss", $patient_id, $doctor_id, $test_id, $test_date, $result);
    $stmt->execute();
    
    logActivity($conn, 'Added lab report', 'lab_reports', $stmt->insert_id, "Patient ID: $patient_id");
    
    header("Location: doctor_labs.php?success=1");
    exit();
}

$lab_reports = $conn->query("
    SELECT lr.*, lt.test_name, CONCAT(p.first_name, ' ', p.last_name) as patient_name
    FROM lab_reports lr
    LEFT JOIN lab_tests lt ON lr.test_id = lt.test_id
    LEFT JOIN patients p ON lr.patient_id = p.patient_id
    WHERE lr.doctor_id = $doctor_id
    ORDER BY lr.test_date DESC
")->fetch_all(MYSQLI_ASSOC);

$patients = $conn->query("
    SELECT DISTINCT p.patient_id, CONCAT(p.first_name, ' ', p.last_name) as name
    FROM patients p
    INNER JOIN medical_records mr ON p.patient_id = mr.patient_id
    WHERE mr.doctor_id = $doctor_id
")->fetch_all(MYSQLI_ASSOC);

$lab_tests = $conn->query("SELECT test_id, test_name FROM lab_tests ORDER BY test_name")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Lab Tests - Doctor Portal</title>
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
        .modal-content { background: white; padding: 2rem; border-radius: 15px; max-width: 600px; width: 90%; }
        .form-group { margin-bottom: 1.5rem; }
        .form-group label { display: block; margin-bottom: 0.5rem; color: #2d3748; font-weight: 600; }
        .form-control { width: 100%; padding: 0.8rem; border: 2px solid #e2e8f0; border-radius: 8px; font-size: 1rem; }
        textarea.form-control { min-height: 100px; }
        .lab-card { background: white; border-radius: 15px; padding: 1.5rem; margin-bottom: 1rem; box-shadow: 0 2px 10px rgba(0,0,0,0.05); border-left: 5px solid #4facfe; }
        .alert { padding: 1rem; background: #d1fae5; color: #065f46; border-radius: 8px; margin-bottom: 1rem; }
    </style>
</head>
<body>
    <nav class="navbar">
        <div style="font-size: 1.5rem; font-weight: bold;"><i class="fas fa-user-md"></i> Doctor Portal</div>
        <div>
            <a href="doctor_patients.php">Patients</a>
            <a href="doctor_labs.php">Lab Tests</a>
            <a href="logout.php">Logout</a>
        </div>
    </nav>

    <div class="container">
        <div class="page-header">
            <div>
                <h1><i class="fas fa-flask"></i> Laboratory Tests</h1>
                <p style="color: #718096; margin-top: 0.5rem;">Order and manage lab tests</p>
            </div>
            <button onclick="openModal()" class="btn btn-primary">
                <i class="fas fa-plus"></i> Add Lab Report
            </button>
        </div>

        <?php if (isset($_GET['success'])): ?>
            <div class="alert"><i class="fas fa-check-circle"></i> Lab report added successfully!</div>
        <?php endif; ?>

        <?php foreach ($lab_reports as $lab): ?>
            <div class="lab-card">
                <div style="display: flex; justify-content: space-between; margin-bottom: 1rem; padding-bottom: 1rem; border-bottom: 2px solid #f0f2f5;">
                    <div>
                        <h3 style="color: #2d3748; margin-bottom: 0.5rem;">
                            <i class="fas fa-vial"></i> <?php echo htmlspecialchars($lab['test_name']); ?>
                        </h3>
                        <p style="color: #718096;">Patient: <?php echo htmlspecialchars($lab['patient_name']); ?></p>
                    </div>
                    <div style="text-align: right; color: #4facfe; font-weight: 600;">
                        <i class="fas fa-calendar"></i> <?php echo date('M d, Y', strtotime($lab['test_date'])); ?>
                    </div>
                </div>
                <div style="background: #f7fafc; padding: 1rem; border-radius: 8px;">
                    <strong style="color: #2d3748;">Result:</strong>
                    <p style="color: #4a5568; margin-top: 0.5rem;"><?php echo nl2br(htmlspecialchars($lab['result'])); ?></p>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <div id="labModal" class="modal">
        <div class="modal-content">
            <h2 style="margin-bottom: 1.5rem;">Add Lab Report</h2>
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
                    <label>Lab Test</label>
                    <select name="test_id" class="form-control" required>
                        <option value="">Select test...</option>
                        <?php foreach ($lab_tests as $t): ?>
                            <option value="<?php echo $t['test_id']; ?>"><?php echo htmlspecialchars($t['test_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Test Date</label>
                    <input type="date" name="test_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                </div>
                <div class="form-group">
                    <label>Result</label>
                    <textarea name="result" class="form-control" placeholder="Enter test results..." required></textarea>
                </div>
                <div style="display: flex; gap: 1rem;">
                    <button type="submit" class="btn btn-primary" style="flex: 1;">Save Report</button>
                    <button type="button" onclick="closeModal()" class="btn" style="background: #e2e8f0; color: #2d3748; flex: 1;">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openModal() { document.getElementById('labModal').classList.add('active'); }
        function closeModal() { document.getElementById('labModal').classList.remove('active'); }
    </script>
</body>
</html>