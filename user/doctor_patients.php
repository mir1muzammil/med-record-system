<?php
require_once 'user_auth_check.php';
checkRoleAccess(['doctor']);
require_once '../db_connect.php';

// Get doctor_id from entity_id or find by email
$doctor_id = $_SESSION['entity_id'];

// If entity_id is not set, try to find doctor by email
if (!$doctor_id) {
    $email = $_SESSION['username']; // Could be email
    $stmt = $conn->prepare("SELECT doctor_id FROM doctors WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $doctor_id = $row['doctor_id'];
        // Update the session
        $_SESSION['entity_id'] = $doctor_id;
    } else {
        die("Error: Doctor profile not found. Please contact administrator.");
    }
}

$patients = $conn->query("
    SELECT DISTINCT p.*, 
    (SELECT COUNT(*) FROM medical_records WHERE patient_id = p.patient_id AND doctor_id = {$doctor_id}) as visit_count,
    (SELECT MAX(visit_date) FROM medical_records WHERE patient_id = p.patient_id AND doctor_id = {$doctor_id}) as last_visit
    FROM patients p
    INNER JOIN medical_records mr ON p.patient_id = mr.patient_id
    WHERE mr.doctor_id = {$doctor_id}
    ORDER BY last_visit DESC
")->fetch_all(MYSQLI_ASSOC);

// Get doctor info
$doctor_info = $conn->query("SELECT * FROM doctors WHERE doctor_id = {$doctor_id}")->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Patients - Doctor Portal</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', sans-serif; background: #f0f2f5; }
        .navbar { background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); color: white; padding: 1rem 2rem; display: flex; justify-content: space-between; align-items: center; }
        .navbar-brand { font-size: 1.5rem; font-weight: bold; }
        .navbar a { color: white; text-decoration: none; margin: 0 1rem; transition: opacity 0.3s; }
        .navbar a:hover { opacity: 0.8; }
        .container { max-width: 1400px; margin: 2rem auto; padding: 0 2rem; }
        .page-header { background: white; padding: 2rem; border-radius: 15px; margin-bottom: 2rem; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .doctor-info { display: flex; align-items: center; gap: 1rem; margin-top: 1rem; padding-top: 1rem; border-top: 2px solid #f0f2f5; }
        .doctor-avatar { width: 60px; height: 60px; background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-size: 1.5rem; font-weight: bold; }
        .patients-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(350px, 1fr)); gap: 1.5rem; }
        .patient-card { background: white; border-radius: 15px; padding: 1.5rem; box-shadow: 0 2px 10px rgba(0,0,0,0.05); transition: transform 0.3s; border-top: 4px solid #4facfe; }
        .patient-card:hover { transform: translateY(-5px); box-shadow: 0 5px 20px rgba(0,0,0,0.1); }
        .patient-header { display: flex; align-items: center; gap: 1rem; margin-bottom: 1rem; }
        .patient-avatar { width: 60px; height: 60px; background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-size: 1.5rem; font-weight: bold; }
        .patient-info h3 { color: #2d3748; margin-bottom: 0.3rem; }
        .patient-details { color: #718096; font-size: 0.9rem; margin-bottom: 0.2rem; }
        .patient-stats { display: grid; grid-template-columns: repeat(2, 1fr); gap: 1rem; margin: 1rem 0; }
        .stat-box { background: #f7fafc; padding: 0.8rem; border-radius: 8px; text-align: center; }
        .stat-value { font-size: 1.5rem; font-weight: 600; color: #2d3748; }
        .stat-label { font-size: 0.8rem; color: #718096; }
        .btn { padding: 0.6rem 1.2rem; border: none; border-radius: 8px; cursor: pointer; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 0.5rem; transition: transform 0.3s; }
        .btn-primary { background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); color: white; }
        .btn:hover { transform: translateY(-2px); }
        .empty-state { background: white; padding: 3rem; border-radius: 15px; text-align: center; color: #718096; }
        .empty-state i { font-size: 4rem; margin-bottom: 1rem; opacity: 0.3; }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="navbar-brand"><i class="fas fa-user-md"></i> Doctor Portal</div>
        <div>
            <a href="doctor_patients.php"><i class="fas fa-users"></i> My Patients</a>
            <a href="doctor_diagnosis.php"><i class="fas fa-stethoscope"></i> Diagnoses</a>
            <a href="doctor_prescriptions.php"><i class="fas fa-prescription"></i> Prescriptions</a>
            <a href="doctor_schedule.php"><i class="fas fa-calendar"></i> Schedule</a>
            <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </nav>

    <div class="container">
        <div class="page-header">
            <h1><i class="fas fa-users"></i> My Patients</h1>
            <p style="color: #718096;">Manage your patient records and appointments</p>
            
            <?php if ($doctor_info): ?>
            <div class="doctor-info">
                <div class="doctor-avatar">
                    <?php echo strtoupper(substr($doctor_info['first_name'], 0, 1) . substr($doctor_info['last_name'], 0, 1)); ?>
                </div>
                <div>
                    <h3 style="color: #2d3748;">Dr. <?php echo htmlspecialchars($doctor_info['first_name'] . ' ' . $doctor_info['last_name']); ?></h3>
                    <p style="color: #4facfe; font-weight: 600;"><?php echo htmlspecialchars($doctor_info['specialization']); ?></p>
                    <?php if ($doctor_info['license_number']): ?>
                    <p style="color: #718096; font-size: 0.9rem;">License: <?php echo htmlspecialchars($doctor_info['license_number']); ?></p>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <?php if (count($patients) > 0): ?>
        <div class="patients-grid">
            <?php foreach ($patients as $patient): ?>
                <div class="patient-card">
                    <div class="patient-header">
                        <div class="patient-avatar">
                            <?php echo strtoupper(substr($patient['first_name'], 0, 1) . substr($patient['last_name'], 0, 1)); ?>
                        </div>
                        <div class="patient-info">
                            <h3><?php echo htmlspecialchars($patient['first_name'] . ' ' . $patient['last_name']); ?></h3>
                            <div class="patient-details">
                                <i class="fas fa-id-badge"></i> ID: #<?php echo $patient['patient_id']; ?>
                            </div>
                            <?php if ($patient['email']): ?>
                            <div class="patient-details">
                                <i class="fas fa-envelope"></i> <?php echo htmlspecialchars($patient['email']); ?>
                            </div>
                            <?php endif; ?>
                            <?php if ($patient['phone']): ?>
                            <div class="patient-details">
                                <i class="fas fa-phone"></i> <?php echo htmlspecialchars($patient['phone']); ?>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="patient-stats">
                        <div class="stat-box">
                            <div class="stat-value"><?php echo $patient['visit_count']; ?></div>
                            <div class="stat-label">Total Visits</div>
                        </div>
                        <div class="stat-box">
                            <div class="stat-value"><?php echo $patient['last_visit'] ? date('M d', strtotime($patient['last_visit'])) : 'N/A'; ?></div>
                            <div class="stat-label">Last Visit</div>
                        </div>
                    </div>
                    
                    <div style="margin-top: 1rem;">
                        <a href="doctor_diagnosis.php?patient_id=<?php echo $patient['patient_id']; ?>" class="btn btn-primary" style="width: 100%; justify-content: center;">
                            <i class="fas fa-file-medical"></i> View Records
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="empty-state">
            <i class="fas fa-users"></i>
            <h3>No Patients Yet</h3>
            <p>You haven't created any medical records yet. Patient records will appear here once you create diagnoses.</p>
        </div>
        <?php endif; ?>
    </div>
</body>
</html>