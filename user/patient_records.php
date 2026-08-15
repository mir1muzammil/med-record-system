<?php
require_once 'user_auth_check.php';
checkRoleAccess(['patient']);
require_once '../db_connect.php';

$patient_id = $_SESSION['entity_id'];

// Get all medical records
$records = $conn->query("
    SELECT mr.*, CONCAT(d.first_name, ' ', d.last_name) as doctor_name, d.specialization
    FROM medical_records mr 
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
    <title>Medical Records - HealthCare Plus</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', sans-serif; background: #f0f2f5; }
        
        .navbar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .navbar-brand { font-size: 1.5rem; font-weight: bold; }
        .navbar a { color: white; text-decoration: none; margin: 0 1rem; }
        
        .container { max-width: 1200px; margin: 2rem auto; padding: 0 2rem; }
        
        .page-header {
            background: white;
            padding: 2rem;
            border-radius: 15px;
            margin-bottom: 2rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .page-header h1 {
            color: #2d3748;
            font-size: 2rem;
            margin-bottom: 0.5rem;
        }
        
        .records-grid {
            display: grid;
            gap: 1.5rem;
        }
        
        .record-card {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            border-left: 5px solid #667eea;
            transition: transform 0.3s;
        }
        
        .record-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        
        .record-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 1rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid #f0f2f5;
        }
        
        .record-date {
            font-size: 1.2rem;
            font-weight: 600;
            color: #667eea;
        }
        
        .record-doctor {
            text-align: right;
        }
        
        .doctor-name {
            font-weight: 600;
            color: #2d3748;
        }
        
        .doctor-specialization {
            font-size: 0.9rem;
            color: #718096;
        }
        
        .record-body h3 {
            color: #2d3748;
            margin-bottom: 0.5rem;
            font-size: 1.1rem;
        }
        
        .diagnosis {
            background: #f7fafc;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
            color: #2d3748;
        }
        
        .notes {
            color: #718096;
            font-size: 0.95rem;
            line-height: 1.6;
        }
        
        .record-actions {
            margin-top: 1rem;
            display: flex;
            gap: 1rem;
        }
        
        .btn {
            padding: 0.6rem 1.2rem;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            transition: transform 0.3s;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .btn-outline {
            background: white;
            color: #667eea;
            border: 2px solid #667eea;
        }
        
        .btn:hover { transform: translateY(-2px); }
        
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            background: white;
            border-radius: 15px;
        }
        
        .empty-state i {
            font-size: 4rem;
            color: #cbd5e0;
            margin-bottom: 1rem;
        }
        
        @media (max-width: 768px) {
            .record-header { flex-direction: column; gap: 1rem; }
            .record-doctor { text-align: left; }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="navbar-brand"><i class="fas fa-hospital"></i> HealthCare Plus</div>
        <div>
            <a href="user_dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
            <a href="patient_records.php"><i class="fas fa-file-medical"></i> Records</a>
            <a href="patient_appointments.php"><i class="fas fa-calendar"></i> Appointments</a>
            <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </nav>

    <div class="container">
        <div class="page-header">
            <h1><i class="fas fa-file-medical"></i> My Medical Records</h1>
            <p style="color: #718096;">View your complete medical history</p>
        </div>

        <div class="records-grid">
            <?php if (count($records) > 0): ?>
                <?php foreach ($records as $record): ?>
                    <div class="record-card">
                        <div class="record-header">
                            <div class="record-date">
                                <i class="fas fa-calendar-alt"></i>
                                <?php echo date('F d, Y', strtotime($record['visit_date'])); ?>
                            </div>
                            <div class="record-doctor">
                                <div class="doctor-name">Dr. <?php echo htmlspecialchars($record['doctor_name']); ?></div>
                                <div class="doctor-specialization"><?php echo htmlspecialchars($record['specialization']); ?></div>
                            </div>
                        </div>
                        
                        <div class="record-body">
                            <h3><i class="fas fa-stethoscope"></i> Diagnosis</h3>
                            <div class="diagnosis">
                                <?php echo nl2br(htmlspecialchars($record['diagnosis'])); ?>
                            </div>
                            
                            <?php if (!empty($record['notes'])): ?>
                                <h3><i class="fas fa-notes-medical"></i> Clinical Notes</h3>
                                <div class="notes">
                                    <?php echo nl2br(htmlspecialchars($record['notes'])); ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="record-actions">
                            <a href="get_record_details.php?id=<?php echo $record['record_id']; ?>" class="btn btn-primary">
                                <i class="fas fa-eye"></i> View Details
                            </a>
                            <a href="download_record.php?id=<?php echo $record['record_id']; ?>" class="btn btn-outline">
                                <i class="fas fa-download"></i> Download
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-folder-open"></i>
                    <h2 style="color: #2d3748; margin-bottom: 0.5rem;">No Medical Records Found</h2>
                    <p style="color: #718096;">Your medical records will appear here after your first visit</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>