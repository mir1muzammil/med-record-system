<?php
require_once 'user_auth_check.php';
checkRoleAccess(['doctor']);
require_once '../db_connect.php';

$doctor_id = $_SESSION['entity_id'];

$today_appointments = $conn->query("
    SELECT a.*, CONCAT(p.first_name, ' ', p.last_name) as patient_name, p.phone
    FROM appointments a
    LEFT JOIN patients p ON a.patient_id = p.patient_id
    WHERE a.doctor_id = $doctor_id AND a.appointment_date = CURDATE()
    ORDER BY a.appointment_time
")->fetch_all(MYSQLI_ASSOC);

$upcoming_appointments = $conn->query("
    SELECT a.*, CONCAT(p.first_name, ' ', p.last_name) as patient_name, p.phone
    FROM appointments a
    LEFT JOIN patients p ON a.patient_id = p.patient_id
    WHERE a.doctor_id = $doctor_id AND a.appointment_date > CURDATE()
    ORDER BY a.appointment_date, a.appointment_time
    LIMIT 10
")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Schedule - Doctor Portal</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', sans-serif; background: #f0f2f5; }
        .navbar { background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); color: white; padding: 1rem 2rem; display: flex; justify-content: space-between; }
        .navbar a { color: white; text-decoration: none; margin: 0 1rem; }
        .container { max-width: 1200px; margin: 2rem auto; padding: 0 2rem; }
        .page-header { background: white; padding: 2rem; border-radius: 15px; margin-bottom: 2rem; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .section-title { color: #2d3748; font-size: 1.5rem; margin: 2rem 0 1rem; }
        .apt-card { background: white; border-radius: 15px; padding: 1.5rem; margin-bottom: 1rem; box-shadow: 0 2px 10px rgba(0,0,0,0.05); display: flex; justify-content: space-between; align-items: center; border-left: 5px solid #4facfe; }
        .apt-time { font-size: 1.5rem; font-weight: 600; color: #4facfe; min-width: 100px; }
        .apt-details { flex: 1; margin: 0 1.5rem; }
        .apt-details h3 { color: #2d3748; margin-bottom: 0.5rem; }
        .apt-details p { color: #718096; font-size: 0.9rem; }
        .status-badge { padding: 0.4rem 1rem; border-radius: 20px; font-size: 0.9rem; font-weight: 600; }
        .status-pending { background: #fef3c7; color: #92400e; }
        .status-completed { background: #d1fae5; color: #065f46; }
    </style>
</head>
<body>
    <nav class="navbar">
        <div style="font-size: 1.5rem; font-weight: bold;"><i class="fas fa-user-md"></i> Doctor Portal</div>
        <div>
            <a href="doctor_patients.php">Patients</a>
            <a href="doctor_schedule.php">Schedule</a>
            <a href="logout.php">Logout</a>
        </div>
    </nav>

    <div class="container">
        <div class="page-header">
            <h1><i class="fas fa-calendar-alt"></i> My Schedule</h1>
            <p style="color: #718096; margin-top: 0.5rem;">View your appointment schedule</p>
        </div>

        <h2 class="section-title"><i class="fas fa-clock"></i> Today's Appointments</h2>
        <?php if (count($today_appointments) > 0): ?>
            <?php foreach ($today_appointments as $apt): ?>
                <div class="apt-card">
                    <div class="apt-time"><?php echo date('h:i A', strtotime($apt['appointment_time'])); ?></div>
                    <div class="apt-details">
                        <h3><?php echo htmlspecialchars($apt['patient_name']); ?></h3>
                        <p><i class="fas fa-phone"></i> <?php echo htmlspecialchars($apt['phone']); ?></p>
                    </div>
                    <span class="status-badge status-<?php echo strtolower($apt['status']); ?>">
                        <?php echo $apt['status']; ?>
                    </span>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div style="background: white; padding: 2rem; border-radius: 15px; text-align: center; color: #718096;">
                <i class="fas fa-calendar-check" style="font-size: 3rem; margin-bottom: 1rem; color: #cbd5e0;"></i>
                <p>No appointments scheduled for today</p>
            </div>
        <?php endif; ?>

        <h2 class="section-title"><i class="fas fa-calendar-plus"></i> Upcoming Appointments</h2>
        <?php foreach ($upcoming_appointments as $apt): ?>
            <div class="apt-card">
                <div style="min-width: 150px;">
                    <div style="font-size: 1.2rem; font-weight: 600; color: #4facfe;">
                        <?php echo date('M d, Y', strtotime($apt['appointment_date'])); ?>
                    </div>
                    <div style="color: #718096; margin-top: 0.3rem;">
                        <?php echo date('h:i A', strtotime($apt['appointment_time'])); ?>
                    </div>
                </div>
                <div class="apt-details">
                    <h3><?php echo htmlspecialchars($apt['patient_name']); ?></h3>
                    <p><i class="fas fa-phone"></i> <?php echo htmlspecialchars($apt['phone']); ?></p>
                </div>
                <span class="status-badge status-<?php echo strtolower($apt['status']); ?>">
                    <?php echo $apt['status']; ?>
                </span>
            </div>
        <?php endforeach; ?>
    </div>
</body>
</html>
