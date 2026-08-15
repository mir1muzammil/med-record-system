<?php
require_once 'user_auth_check.php';
require_once '../db_connect.php';

// Redirect based on role
switch ($_SESSION['role']) {
    case 'doctor':
        header("Location: doctor_patients.php");
        break;
    case 'nurse':
        header("Location: nurse_patients.php");
        break;
    case 'receptionist':
        header("Location: receptionist_register.php");
        break;
    case 'patient':
        // Continue to patient dashboard
        break;
    default:
        header("Location: user_login.php");
        exit();
}

// Get patient information
$patient_id = $_SESSION['entity_id'];
$patient_info = $conn->query("SELECT * FROM patients WHERE patient_id = $patient_id")->fetch_assoc();

// Get recent records
$recent_records = $conn->query("
    SELECT mr.*, CONCAT(d.first_name, ' ', d.last_name) as doctor_name 
    FROM medical_records mr 
    LEFT JOIN doctors d ON mr.doctor_id = d.doctor_id 
    WHERE mr.patient_id = $patient_id 
    ORDER BY mr.visit_date DESC 
    LIMIT 5
")->fetch_all(MYSQLI_ASSOC);

// Get upcoming appointments
$upcoming_appointments = $conn->query("
    SELECT a.*, CONCAT(d.first_name, ' ', d.last_name) as doctor_name 
    FROM appointments a 
    LEFT JOIN doctors d ON a.doctor_id = d.doctor_id 
    WHERE a.patient_id = $patient_id 
    AND a.appointment_date >= CURDATE() 
    ORDER BY a.appointment_date, a.appointment_time 
    LIMIT 3
")->fetch_all(MYSQLI_ASSOC);

// Get recent prescriptions
// Get recent prescriptions
$recent_prescriptions = $conn->query("
    SELECT p.*, m.name as medicine_name, mr.visit_date 
    FROM prescriptions p 
    LEFT JOIN prescription_medications pm ON p.prescription_id = pm.prescription_id
    LEFT JOIN medications m ON pm.medication_id = m.medication_id 
    LEFT JOIN medical_records mr ON p.record_id = mr.record_id 
    WHERE mr.patient_id = $patient_id 
    ORDER BY mr.visit_date DESC 
    LIMIT 5
")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patient Dashboard - HealthCare Plus</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f0f2f5;
        }

        .navbar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .navbar-brand {
            font-size: 1.5rem;
            font-weight: bold;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .navbar-menu {
            display: flex;
            gap: 2rem;
            list-style: none;
        }

        .navbar-menu a {
            color: white;
            text-decoration: none;
            transition: opacity 0.3s;
        }

        .navbar-menu a:hover { opacity: 0.8; }

        .navbar-user {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            background: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #667eea;
            font-weight: bold;
        }

        .container {
            max-width: 1400px;
            margin: 2rem auto;
            padding: 0 2rem;
        }

        .welcome-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 2rem;
            border-radius: 15px;
            margin-bottom: 2rem;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }

        .welcome-card h1 {
            font-size: 2rem;
            margin-bottom: 0.5rem;
        }

        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: white;
            padding: 1.5rem;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: white;
        }

        .stat-icon.blue { background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); }
        .stat-icon.green { background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%); }
        .stat-icon.orange { background: linear-gradient(135deg, #fa709a 0%, #fee140 100%); }
        .stat-icon.purple { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }

        .stat-info h3 {
            font-size: 1.8rem;
            color: #2d3748;
        }

        .stat-info p {
            color: #718096;
        }

        .content-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 2rem;
        }

        .card {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 1.5rem;
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid #f0f2f5;
        }

        .card-header h2 {
            color: #2d3748;
            font-size: 1.3rem;
        }

        .card-header a {
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
        }

        .record-item, .appointment-item {
            padding: 1rem;
            border-left: 4px solid #667eea;
            background: #f7fafc;
            margin-bottom: 1rem;
            border-radius: 8px;
        }

        .record-date {
            color: #667eea;
            font-weight: 600;
            margin-bottom: 0.5rem;
        }

        .record-doctor {
            color: #718096;
            font-size: 0.9rem;
        }

        .btn {
            padding: 0.6rem 1.5rem;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
            transition: transform 0.3s;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
        }

        .quick-actions {
            display: grid;
            gap: 1rem;
        }

        .action-btn {
            padding: 1rem;
            background: white;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.3s;
            text-align: left;
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .action-btn:hover {
            border-color: #667eea;
            background: #f7fafc;
        }

        .action-icon {
            width: 50px;
            height: 50px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.3rem;
            color: white;
        }

        @media (max-width: 768px) {
            .content-grid {
                grid-template-columns: 1fr;
            }
            
            .navbar-menu {
                display: none;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="navbar-brand">
            <i class="fas fa-hospital"></i>
            <span>HealthCare Plus</span>
        </div>
        <ul class="navbar-menu">
            <li><a href="user_dashboard.php"><i class="fas fa-home"></i> Dashboard</a></li>
            <li><a href="patient_records.php"><i class="fas fa-file-medical"></i> Records</a></li>
            <li><a href="patient_appointments.php"><i class="fas fa-calendar"></i> Appointments</a></li>
            <li><a href="patient_prescriptions.php"><i class="fas fa-prescription"></i> Prescriptions</a></li>
            <li><a href="patient_labs.php"><i class="fas fa-flask"></i> Lab Results</a></li>
        </ul>
        <div class="navbar-user">
            <div class="user-avatar"><?php echo strtoupper(substr($_SESSION['username'], 0, 2)); ?></div>
            <div>
                <div style="font-weight: 600;"><?php echo htmlspecialchars($_SESSION['username']); ?></div>
                <a href="logout.php" style="font-size: 0.9rem; color: rgba(255,255,255,0.8);">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="welcome-card">
            <h1>Welcome back, <?php echo htmlspecialchars($patient_info['first_name']); ?>! 👋</h1>
            <p>Here's your health overview for today</p>
        </div>

        <div class="dashboard-grid">
            <div class="stat-card">
                <div class="stat-icon blue">
                    <i class="fas fa-file-medical"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo count($recent_records); ?></h3>
                    <p>Medical Records</p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon green">
                    <i class="fas fa-calendar-check"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo count($upcoming_appointments); ?></h3>
                    <p>Upcoming Appointments</p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon orange">
                    <i class="fas fa-pills"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo count($recent_prescriptions); ?></h3>
                    <p>Active Prescriptions</p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon purple">
                    <i class="fas fa-heartbeat"></i>
                </div>
                <div class="stat-info">
                    <h3>Good</h3>
                    <p>Health Status</p>
                </div>
            </div>
        </div>

        <div class="content-grid">
            <div>
                <div class="card">
                    <div class="card-header">
                        <h2><i class="fas fa-file-medical"></i> Recent Medical Records</h2>
                        <a href="patient_records.php">View All →</a>
                    </div>
                    <?php if (count($recent_records) > 0): ?>
                        <?php foreach ($recent_records as $record): ?>
                            <div class="record-item">
                                <div class="record-date">
                                    <?php echo date('M d, Y', strtotime($record['visit_date'])); ?>
                                </div>
                                <div><strong><?php echo htmlspecialchars($record['diagnosis']); ?></strong></div>
                                <div class="record-doctor">
                                    Dr. <?php echo htmlspecialchars($record['doctor_name']); ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p style="color: #718096; text-align: center; padding: 2rem;">No medical records found</p>
                    <?php endif; ?>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h2><i class="fas fa-calendar"></i> Upcoming Appointments</h2>
                        <a href="patient_appointments.php">Book New →</a>
                    </div>
                    <?php if (count($upcoming_appointments) > 0): ?>
                        <?php foreach ($upcoming_appointments as $apt): ?>
                            <div class="appointment-item">
                                <div class="record-date">
                                    <?php echo date('M d, Y - h:i A', strtotime($apt['appointment_date'] . ' ' . $apt['appointment_time'])); ?>
                                </div>
                                <div><strong>Dr. <?php echo htmlspecialchars($apt['doctor_name']); ?></strong></div>
                                <div class="record-doctor">Status: <?php echo $apt['status']; ?></div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p style="color: #718096; text-align: center; padding: 2rem;">No upcoming appointments</p>
                    <?php endif; ?>
                </div>
            </div>

            <div>
                <div class="card">
                    <div class="card-header">
                        <h2><i class="fas fa-bolt"></i> Quick Actions</h2>
                    </div>
                    <div class="quick-actions">
                        <a href="patient_appointments.php" class="action-btn">
                            <div class="action-icon" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
                                <i class="fas fa-calendar-plus"></i>
                            </div>
                            <div>
                                <strong>Book Appointment</strong>
                                <div style="font-size: 0.9rem; color: #718096;">Schedule a visit</div>
                            </div>
                        </a>

                        <a href="patient_prescriptions.php" class="action-btn">
                            <div class="action-icon" style="background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);">
                                <i class="fas fa-prescription-bottle"></i>
                            </div>
                            <div>
                                <strong>View Prescriptions</strong>
                                <div style="font-size: 0.9rem; color: #718096;">Check medications</div>
                            </div>
                        </a>

                        <a href="patient_labs.php" class="action-btn">
                            <div class="action-icon" style="background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);">
                                <i class="fas fa-flask"></i>
                            </div>
                            <div>
                                <strong>Lab Results</strong>
                                <div style="font-size: 0.9rem; color: #718096;">View test results</div>
                            </div>
                        </a>

                        <a href="patient_profile.php" class="action-btn">
                            <div class="action-icon" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                                <i class="fas fa-user-edit"></i>
                            </div>
                            <div>
                                <strong>Update Profile</strong>
                                <div style="font-size: 0.9rem; color: #718096;">Edit personal info</div>
                            </div>
                        </a>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h2><i class="fas fa-pills"></i> Recent Prescriptions</h2>
                    </div>
                    <?php if (count($recent_prescriptions) > 0): ?>
                        <?php foreach (array_slice($recent_prescriptions, 0, 3) as $rx): ?>
                            <div style="padding: 0.8rem; background: #f7fafc; margin-bottom: 0.5rem; border-radius: 8px;">
                                <div><strong><?php echo htmlspecialchars($rx['medicine_name']); ?></strong></div>
                                <div style="font-size: 0.9rem; color: #718096;"><?php echo htmlspecialchars($rx['dosage']); ?></div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p style="color: #718096; text-align: center; padding: 1rem;">No prescriptions</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>