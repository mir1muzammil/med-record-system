<?php
require_once 'user_auth_check.php';
checkRoleAccess(['patient']);
require_once '../db_connect.php';

$patient_id = $_SESSION['entity_id'];

$prescriptions = $conn->query("
    SELECT p.*, m.medicine_name, m.description, mr.visit_date, CONCAT(d.first_name, ' ', d.last_name) as doctor_name
    FROM prescriptions p 
    LEFT JOIN medicines m ON p.medicine_id = m.medicine_id 
    LEFT JOIN medical_records mr ON p.record_id = mr.record_id 
    LEFT JOIN doctors d ON mr.doctor_id = d.doctor_id
    WHERE mr.patient_id = $patient_id 
    ORDER BY mr.visit_date DESC
")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Prescriptions - HealthCare Plus</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', sans-serif; background: #f0f2f5; }
        .navbar { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 1rem 2rem; display: flex; justify-content: space-between; }
        .navbar a { color: white; text-decoration: none; margin: 0 1rem; }
        .container { max-width: 1200px; margin: 2rem auto; padding: 0 2rem; }
        .page-header { background: white; padding: 2rem; border-radius: 15px; margin-bottom: 2rem; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .prescriptions-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(350px, 1fr)); gap: 1.5rem; }
        .rx-card { background: white; border-radius: 15px; padding: 1.5rem; box-shadow: 0 2px 10px rgba(0,0,0,0.05); border-top: 4px solid #43e97b; }
        .rx-header { display: flex; justify-content: space-between; margin-bottom: 1rem; padding-bottom: 1rem; border-bottom: 2px solid #f0f2f5; }
        .medicine-name { font-size: 1.3rem; font-weight: 600; color: #2d3748; }
        .rx-date { color: #667eea; font-weight: 600; }
        .rx-info { margin: 0.8rem 0; padding: 0.8rem; background: #f7fafc; border-radius: 8px; }
        .rx-label { color: #718096; font-size: 0.9rem; margin-bottom: 0.3rem; }
        .rx-value { color: #2d3748; font-weight: 600; }
        .btn { padding: 0.6rem 1.2rem; border: none; border-radius: 8px; cursor: pointer; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 0.5rem; }
        .btn-primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; }
    </style>
</head>
<body>
    <nav class="navbar">
        <div style="font-size: 1.5rem; font-weight: bold;"><i class="fas fa-hospital"></i> HealthCare Plus</div>
        <div>
            <a href="user_dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
            <a href="patient_prescriptions.php"><i class="fas fa-prescription"></i> Prescriptions</a>
            <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </nav>

    <div class="container">
        <div class="page-header">
            <h1><i class="fas fa-prescription-bottle"></i> My Prescriptions</h1>
            <p style="color: #718096;">View all your prescribed medications</p>
        </div>

        <div class="prescriptions-grid">
            <?php if (count($prescriptions) > 0): ?>
                <?php foreach ($prescriptions as $rx): ?>
                    <div class="rx-card">
                        <div class="rx-header">
                            <div class="medicine-name">
                                <i class="fas fa-pills"></i> <?php echo htmlspecialchars($rx['medicine_name']); ?>
                            </div>
                        </div>
                        
                        <div class="rx-info">
                            <div class="rx-label">Dosage</div>
                            <div class="rx-value"><?php echo htmlspecialchars($rx['dosage']); ?></div>
                        </div>
                        
                        <div class="rx-info">
                            <div class="rx-label">Duration</div>
                            <div class="rx-value"><?php echo htmlspecialchars($rx['duration']); ?></div>
                        </div>
                        
                        <div class="rx-info">
                            <div class="rx-label">Prescribed By</div>
                            <div class="rx-value">Dr. <?php echo htmlspecialchars($rx['doctor_name']); ?></div>
                        </div>
                        
                        <div class="rx-date">
                            <i class="fas fa-calendar"></i> <?php echo date('M d, Y', strtotime($rx['visit_date'])); ?>
                        </div>
                        
                        <div style="margin-top: 1rem;">
                            <a href="get_prescription_details.php?id=<?php echo $rx['prescription_id']; ?>" class="btn btn-primary">
                                <i class="fas fa-info-circle"></i> View Details
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div style="grid-column: 1/-1; text-align: center; padding: 4rem; background: white; border-radius: 15px;">
                    <i class="fas fa-prescription-bottle" style="font-size: 4rem; color: #cbd5e0; margin-bottom: 1rem;"></i>
                    <h2 style="color: #2d3748;">No Prescriptions Found</h2>
                    <p style="color: #718096;">Your prescriptions will appear here</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>