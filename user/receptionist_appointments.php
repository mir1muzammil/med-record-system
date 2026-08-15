<?php
require_once 'user_auth_check.php';
checkRoleAccess(['receptionist']);
require_once '../db_connect.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $patient_id = intval($_POST['patient_id']);
    $doctor_id = intval($_POST['doctor_id']);
    $date = $_POST['appointment_date'];
    $time = $_POST['appointment_time'];
    
    // Check availability
    $check = $conn->query("
        SELECT COUNT(*) as count 
        FROM appointments 
        WHERE doctor_id = $doctor_id 
        AND appointment_date = '$date' 
        AND appointment_time = '$time'
        AND status != 'Cancelled'
    ")->fetch_assoc();
    
    if ($check['count'] > 0) {
        header("Location: receptionist_appointments.php?error=slot_taken");
        exit();
    }
    
    $stmt = $conn->prepare("INSERT INTO appointments (patient_id, doctor_id, appointment_date, appointment_time, status) VALUES (?, ?, ?, ?, 'Pending')");
    $stmt->bind_param("iiss", $patient_id, $doctor_id, $date, $time);
    $stmt->execute();
    
    logActivity($conn, 'Booked appointment', 'appointments', $stmt->insert_id, "Patient ID: $patient_id");
    
    header("Location: receptionist_appointments.php?success=1");
    exit();
}

if (isset($_GET['update_status'])) {
    $apt_id = intval($_GET['update_status']);
    $status = $_GET['status'];
    $stmt = $conn->prepare("UPDATE appointments SET status = ? WHERE appointment_id = ?");
    $stmt->bind_param("si", $status, $apt_id);
    $stmt->execute();
    header("Location: receptionist_appointments.php?updated=1");
    exit();
}

$date_filter = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');

$appointments = $conn->query("
    SELECT a.*, 
    CONCAT(p.first_name, ' ', p.last_name) as patient_name,
    p.phone as patient_phone,
    CONCAT(d.first_name, ' ', d.last_name) as doctor_name,
    d.specialization
    FROM appointments a 
    LEFT JOIN patients p ON a.patient_id = p.patient_id 
    LEFT JOIN doctors d ON a.doctor_id = d.doctor_id 
    WHERE a.appointment_date >= '$date_filter'
    ORDER BY a.appointment_date, a.appointment_time
")->fetch_all(MYSQLI_ASSOC);

$patients = $conn->query("SELECT patient_id, CONCAT(first_name, ' ', last_name) as name, phone FROM patients ORDER BY first_name")->fetch_all(MYSQLI_ASSOC);
$doctors = $conn->query("SELECT doctor_id, CONCAT(first_name, ' ', last_name) as name, specialization FROM doctors ORDER BY first_name")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Appointments - Reception Portal</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', sans-serif; background: #f0f2f5; }
        .navbar { background: linear-gradient(135deg, #fa709a 0%, #fee140 100%); color: white; padding: 1rem 2rem; display: flex; justify-content: space-between; }
        .navbar a { color: white; text-decoration: none; margin: 0 1rem; }
        .container { max-width: 1400px; margin: 2rem auto; padding: 0 2rem; }
        .page-header { background: white; padding: 2rem; border-radius: 15px; margin-bottom: 2rem; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .booking-form { background: white; padding: 2rem; border-radius: 15px; margin-bottom: 2rem; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .form-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 1.5rem; }
        .form-group { margin-bottom: 1.5rem; }
        .form-group label { display: block; margin-bottom: 0.5rem; color: #2d3748; font-weight: 600; }
        .form-control { width: 100%; padding: 0.8rem; border: 2px solid #e2e8f0; border-radius: 8px; font-size: 1rem; }
        .btn { padding: 0.6rem 1.2rem; border: none; border-radius: 8px; cursor: pointer; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 0.5rem; font-size: 0.9rem; }
        .btn-primary { background: linear-gradient(135deg, #fa709a 0%, #fee140 100%); color: white; width: 100%; justify-content: center; padding: 1rem; }
        .btn-success { background: #10b981; color: white; }
        .btn-danger { background: #ef4444; color: white; }
        .apt-card { background: white; border-radius: 15px; padding: 1.5rem; margin-bottom: 1rem; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .apt-header { display: flex; justify-content: space-between; align-items: start; margin-bottom: 1rem; padding-bottom: 1rem; border-bottom: 2px solid #f0f2f5; }
        .status-badge { padding: 0.4rem 1rem; border-radius: 20px; font-size: 0.9rem; font-weight: 600; margin-bottom: 0.5rem; display: inline-block; }
        .status-pending { background: #fef3c7; color: #92400e; }
        .status-completed { background: #d1fae5; color: #065f46; }
        .status-cancelled { background: #fee2e2; color: #991b1b; }
        .alert { padding: 1rem; border-radius: 8px; margin-bottom: 1rem; }
        .alert-success { background: #d1fae5; color: #065f46; }
        .alert-error { background: #fee2e2; color: #991b1b; }
        #availability-check { margin-top: 0.5rem; padding: 0.5rem; border-radius: 4px; font-size: 0.9rem; }
        .available { background: #d1fae5; color: #065f46; }
        .unavailable { background: #fee2e2; color: #991b1b; }
        .empty-state { background: white; padding: 3rem; border-radius: 15px; text-align: center; color: #718096; }
    </style>
</head>
<body>
    <nav class="navbar">
        <div style="font-size: 1.5rem; font-weight: bold;"><i class="fas fa-desktop"></i> Reception Portal</div>
        <div>
            <a href="receptionist_register.php">Register</a>
            <a href="receptionist_appointments.php">Appointments</a>
            <a href="receptionist_patients.php">Patients</a>
            <a href="logout.php">Logout</a>
        </div>
    </nav>

    <div class="container">
        <div class="page-header">
            <h1><i class="fas fa-calendar-alt"></i> Appointment Management</h1>
            <p style="color: #718096; margin-top: 0.5rem;">Schedule and manage patient appointments</p>
        </div>

        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success"><i class="fas fa-check-circle"></i> Appointment booked successfully!</div>
        <?php endif; ?>
        
        <?php if (isset($_GET['updated'])): ?>
            <div class="alert alert-success"><i class="fas fa-check-circle"></i> Appointment status updated!</div>
        <?php endif; ?>
        
        <?php if (isset($_GET['error']) && $_GET['error'] == 'slot_taken'): ?>
            <div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> This time slot is already booked!</div>
        <?php endif; ?>

        <div class="booking-form">
            <h2 style="margin-bottom: 1.5rem;"><i class="fas fa-plus-circle"></i> Book New Appointment</h2>
            <form method="POST" id="appointmentForm">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Patient *</label>
                        <select name="patient_id" class="form-control" required>
                            <option value="">Select patient...</option>
                            <?php foreach ($patients as $p): ?>
                                <option value="<?php echo $p['patient_id']; ?>">
                                    <?php echo htmlspecialchars($p['name']); ?> - <?php echo htmlspecialchars($p['phone']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Doctor *</label>
                        <select name="doctor_id" id="doctor_id" class="form-control" required>
                            <option value="">Select doctor...</option>
                            <?php foreach ($doctors as $d): ?>
                                <option value="<?php echo $d['doctor_id']; ?>">
                                    Dr. <?php echo htmlspecialchars($d['name']); ?> - <?php echo htmlspecialchars($d['specialization']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Date *</label>
                        <input type="date" name="appointment_date" id="appointment_date" class="form-control" min="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Time *</label>
                        <input type="time" name="appointment_time" id="appointment_time" class="form-control" required>
                        <div id="availability-check" style="display: none;"></div>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary" id="submitBtn">
                    <i class="fas fa-calendar-check"></i> Book Appointment
                </button>
            </form>
        </div>

        <h2 style="margin: 2rem 0 1rem; color: #2d3748;"><i class="fas fa-list"></i> Appointments</h2>
        
        <?php if (count($appointments) > 0): ?>
            <?php foreach ($appointments as $apt): ?>
                <div class="apt-card">
                    <div class="apt-header">
                        <div style="flex: 1;">
                            <div class="status-badge status-<?php echo strtolower($apt['status']); ?>">
                                <?php echo $apt['status']; ?>
                            </div>
                            <h3 style="color: #2d3748; margin-bottom: 0.5rem;">
                                <?php echo htmlspecialchars($apt['patient_name']); ?>
                            </h3>
                            <p style="color: #718096; margin-bottom: 0.3rem;">
                                <i class="fas fa-phone"></i> <?php echo htmlspecialchars($apt['patient_phone']); ?>
                            </p>
                            <p style="color: #667eea; font-weight: 600;">
                                <i class="fas fa-user-md"></i> Dr. <?php echo htmlspecialchars($apt['doctor_name']); ?> 
                                <span style="color: #718096;">- <?php echo htmlspecialchars($apt['specialization']); ?></span>
                            </p>
                            <p style="color: #fa709a; font-weight: 600; margin-top: 0.5rem;">
                                <i class="fas fa-calendar"></i> <?php echo date('F d, Y', strtotime($apt['appointment_date'])); ?> 
                                <i class="fas fa-clock" style="margin-left: 1rem;"></i> <?php echo date('h:i A', strtotime($apt['appointment_time'])); ?>
                            </p>
                        </div>
                        <div style="display: flex; gap: 0.5rem;">
                            <?php if ($apt['status'] == 'Pending'): ?>
                                <a href="?update_status=<?php echo $apt['appointment_id']; ?>&status=Completed" 
                                   class="btn btn-success"
                                   onclick="return confirm('Mark as completed?')">
                                    <i class="fas fa-check"></i> Complete
                                </a>
                                <a href="?update_status=<?php echo $apt['appointment_id']; ?>&status=Cancelled" 
                                   class="btn btn-danger"
                                   onclick="return confirm('Cancel this appointment?')">
                                    <i class="fas fa-times"></i> Cancel
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-calendar-times" style="font-size: 3rem; margin-bottom: 1rem; opacity: 0.5;"></i>
                <h3>No appointments found</h3>
                <p>Book your first appointment using the form above</p>
            </div>
        <?php endif; ?>
    </div>

    <script>
        // Real-time availability check
        const doctorSelect = document.getElementById('doctor_id');
        const dateInput = document.getElementById('appointment_date');
        const timeInput = document.getElementById('appointment_time');
        const availabilityDiv = document.getElementById('availability-check');

        function checkAvailability() {
            const doctor = doctorSelect.value;
            const date = dateInput.value;
            const time = timeInput.value;

            if (doctor && date && time) {
                fetch(`check_availability.php?doctor_id=${doctor}&date=${date}&time=${time}`)
                    .then(r => r.json())
                    .then(data => {
                        availabilityDiv.style.display = 'block';
                        if (data.available) {
                            availabilityDiv.className = 'available';
                            availabilityDiv.innerHTML = '<i class="fas fa-check-circle"></i> Time slot available';
                        } else {
                            availabilityDiv.className = 'unavailable';
                            availabilityDiv.innerHTML = '<i class="fas fa-times-circle"></i> Time slot not available';
                        }
                    });
            }
        }

        doctorSelect.addEventListener('change', checkAvailability);
        dateInput.addEventListener('change', checkAvailability);
        timeInput.addEventListener('change', checkAvailability);
    </script>
</body>
</html>