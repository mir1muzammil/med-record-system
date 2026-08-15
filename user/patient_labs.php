
<?php
require_once 'user_auth_check.php';
checkRoleAccess(['patient']);
require_once '../db_connect.php';

$patient_id = $_SESSION['entity_id'];
$lab_reports = $conn->query("
    SELECT lr.*, lt.test_name, CONCAT(d.first_name, ' ', d.last_name) as doctor_name
    FROM lab_reports lr 
    LEFT JOIN lab_tests lt ON lr.test_id = lt.test_id 
    LEFT JOIN doctors d ON lr.doctor_id = d.doctor_id 
    WHERE lr.patient_id = $patient_id 
    ORDER BY lr.test_date DESC
")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Lab Results - HealthCare Plus</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', sans-serif; background: #f0f2f5; }
        .navbar { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 1rem 2rem; display: flex; justify-content: space-between; }
        .navbar a { color: white; text-decoration: none; margin: 0 1rem; }
        .container { max-width: 1200px; margin: 2rem auto; padding: 0 2rem; }
        .page-header { background: white; padding: 2rem; border-radius: 15px; margin-bottom: 2rem; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .lab-card { background: white; border-radius: 15px; padding: 1.5rem; margin-bottom: 1.5rem; box-shadow: 0 2px 10px rgba(0,0,0,0.05); border-left: 5px solid #43e97b; }
        .test-name { font-size: 1.3rem; font-weight: 600; color: #2d3748; margin-bottom: 1rem; }
        .result-box { background: #f7fafc; padding: 1rem; border-radius: 8px; margin: 1rem 0; }
        .btn { padding: 0.6rem 1.2rem; border: none; border-radius: 8px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; text-decoration: none; display: inline-flex; align-items: center; gap: 0.5rem; }
    </style>
</head>
<body>
    <nav class="navbar">
        <div style="font-size: 1.5rem; font-weight: bold;"><i class="fas fa-hospital"></i> HealthCare Plus</div>
        <div>
            <a href="user_dashboard.php">Dashboard</a>
            <a href="patient_labs.php">Lab Results</a>
            <a href="logout.php">Logout</a>
        </div>
    </nav>
    <div class="container">
        <div class="page-header">
            <h1><i class="fas fa-flask"></i> My Lab Results</h1>
            <p style="color: #718096;">View your laboratory test results</p>
        </div>
        <?php foreach ($lab_reports as $lab): ?>
            <div class="lab-card">
                <div class="test-name"><i class="fas fa-vial"></i> <?php echo htmlspecialchars($lab['test_name']); ?></div>
                <div style="color: #718096; margin-bottom: 1rem;">
                    <i class="fas fa-calendar"></i> <?php echo date('F d, Y', strtotime($lab['test_date'])); ?> 
                    | Dr. <?php echo htmlspecialchars($lab['doctor_name']); ?>
                </div>
                <div class="result-box">
                    <div style="color: #718096; font-size: 0.9rem;">Result:</div>
                    <div style="color: #2d3748; font-weight: 600;"><?php echo nl2br(htmlspecialchars($lab['result'])); ?></div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</body>
</html>
