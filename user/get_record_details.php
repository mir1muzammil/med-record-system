<?php
require_once 'user_auth_check.php';
require_once '../db_connect.php';

$record_id = intval($_GET['id']);
$patient_id = $_SESSION['entity_id'];

$record = $conn->query("
    SELECT mr.*, CONCAT(d.first_name, ' ', d.last_name) as doctor_name, d.specialization
    FROM medical_records mr 
    LEFT JOIN doctors d ON mr.doctor_id = d.doctor_id 
    WHERE mr.record_id = $record_id AND mr.patient_id = $patient_id
")->fetch_assoc();

if (!$record) die("Access denied");

// Get prescriptions for this record
$prescriptions = $conn->query("
    SELECT p.*, m.medicine_name 
    FROM prescriptions p 
    LEFT JOIN medicines m ON p.medicine_id = m.medicine_id 
    WHERE p.record_id = $record_id
")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Record Details</title>
    <style>
        body { font-family: Arial; padding: 2rem; background: #f0f2f5; }
        .detail-card { background: white; padding: 2rem; border-radius: 10px; max-width: 800px; margin: 0 auto; }
        h1 { color: #2d3748; border-bottom: 3px solid #667eea; padding-bottom: 1rem; }
        .info-row { display: grid; grid-template-columns: 200px 1fr; gap: 1rem; margin: 1rem 0; padding: 1rem; background: #f7fafc; border-radius: 8px; }
        .label { font-weight: 600; color: #4a5568; }
        .prescription-list { margin-top: 2rem; }
        .rx-item { background: #f7fafc; padding: 1rem; margin: 0.5rem 0; border-left: 4px solid #43e97b; border-radius: 4px; }
    </style>
</head>
<body>
    <div class="detail-card">
        <h1>Medical Record Details</h1>
        <div class="info-row">
            <div class="label">Visit Date:</div>
            <div><?php echo date('F d, Y', strtotime($record['visit_date'])); ?></div>
        </div>
        <div class="info-row">
            <div class="label">Doctor:</div>
            <div>Dr. <?php echo htmlspecialchars($record['doctor_name']); ?> (<?php echo htmlspecialchars($record['specialization']); ?>)</div>
        </div>
        <div class="info-row">
            <div class="label">Diagnosis:</div>
            <div><?php echo nl2br(htmlspecialchars($record['diagnosis'])); ?></div>
        </div>
        <div class="info-row">
            <div class="label">Notes:</div>
            <div><?php echo nl2br(htmlspecialchars($record['notes'])); ?></div>
        </div>
        
        <?php if (count($prescriptions) > 0): ?>
            <div class="prescription-list">
                <h2>Prescriptions</h2>
                <?php foreach ($prescriptions as $rx): ?>
                    <div class="rx-item">
                        <strong><?php echo htmlspecialchars($rx['medicine_name']); ?></strong><br>
                        Dosage: <?php echo htmlspecialchars($rx['dosage']); ?><br>
                        Duration: <?php echo htmlspecialchars($rx['duration']); ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        
        <div style="margin-top: 2rem; text-align: center;">
            <button onclick="window.print()" style="padding: 1rem 2rem; background: #667eea; color: white; border: none; border-radius: 8px; cursor: pointer;">
                Print Record
            </button>
            <button onclick="window.close()" style="padding: 1rem 2rem; background: #718096; color: white; border: none; border-radius: 8px; cursor: pointer; margin-left: 1rem;">
                Close
            </button>
        </div>
    </div>
</body>
</html>