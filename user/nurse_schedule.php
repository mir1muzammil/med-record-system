
<?php
require_once 'user_auth_check.php';
checkRoleAccess(['nurse']);
require_once '../db_connect.php';

$today_patients = $conn->query("
    SELECT DISTINCT p.*, a.appointment_time
    FROM patients p
    INNER JOIN appointments a ON p.patient_id = a.patient_id
    WHERE a.appointment_date = CURDATE()
    ORDER BY a.appointment_time
")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Today's Schedule - Nurse Portal</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', sans-serif; background: #f0f2f5; }
        .navbar { background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%); color: white; padding: 1rem 2rem; display: flex; justify-content: space-between; }
        .navbar a { color: white; text-decoration: none; margin: 0 1rem; }
        .container { max-width: 1200px; margin: 2rem auto; padding: 0 2rem; }
        .page-header { background: white; padding: 2rem; border-radius: 15px; margin-bottom: 2rem; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .patient-card { background: white; border-radius: 15px; padding: 1.5rem; margin-bottom: 1rem; box-shadow: 0 2px 10px rgba(0,0,0,0.05); display: flex; justify-content: space-between; align-items: center; border-left: 5px solid #43e97b; }
        .btn { padding: 0.6rem 1.2rem; border: none; border-radius: 8px; cursor: pointer; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 0.5rem; font-size: 0.9rem; }
        .btn-success { background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%); color: white; }
    </style>
</head>
<body>
    <nav class="navbar">
        <div style="font-size: 1.5rem; font-weight: bold;"><i class="fas fa-heartbeat"></i> Nurse Portal</div>
        <div>
            <a href="nurse_patients.php">Patients</a>
            <a href="nurse_schedule.php">Schedule</a>
            <a href="logout.php">Logout</a>
        </div>
    </nav>

    <div class="container">
        <div class="page-header">
            <h1><i class="fas fa-calendar-day"></i> Today's Schedule</h1>
            <p style="color: #718096; margin-top: 0.5rem;"><?php echo date('l, F d, Y'); ?></p>
        </div>

        <?php if (count($today_patients) > 0): ?>
            <?php foreach ($today_patients as $p): ?>
                <div class="patient-card">
                    <div>
                        <h3 style="color: #2d3748; margin-bottom: 0.5rem;">
                            <?php echo htmlspecialchars($p['first_name'] . ' ' . $p['last_name']); ?>
                        </h3>
                        <p style="color: #718096;">
                            <i class="fas fa-clock"></i> <?php echo date('h:i A', strtotime($p['appointment_time'])); ?>
                        </p>
                    </div>
                    <div style="display: flex; gap: 0.5rem;">
                        <a href="nurse_vitals.php?patient_id=<?php echo $p['patient_id']; ?>" class="btn btn-success">
                            <i class="fas fa-heartbeat"></i> Record Vitals
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div style="background: white; padding: 3rem; border-radius: 15px; text-align: center;">
                <i class="fas fa-calendar-times" style="font-size: 4rem; color: #cbd5e0; margin-bottom: 1rem;"></i>
                <h3 style="color: #2d3748;">No Scheduled Patients Today</h3>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
