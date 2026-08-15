<?php
require_once 'user_auth_check.php';
checkRoleAccess(['patient']);
require_once '../db_connect.php';

$patient_id = $_SESSION['entity_id'];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $doctor_id = intval($_POST['doctor_id']);
    $date = $_POST['appointment_date'];
    $time = $_POST['appointment_time'];
    
    // Check if slot is available
    $check = $conn->query("
        SELECT COUNT(*) as count 
        FROM appointments 
        WHERE doctor_id = $doctor_id 
        AND appointment_date = '$date' 
        AND appointment_time = '$time'
        AND status != 'Cancelled'
    ")->fetch_assoc();
    
    if ($check['count'] > 0) {
        header("Location: patient_appointments.php?error=slot_taken");
        exit();
    }
    
    $stmt = $conn->prepare("INSERT INTO appointments (patient_id, doctor_id, appointment_date, appointment_time, status) VALUES (?, ?, ?, ?, 'Pending')");
    $stmt->bind_param("iiss", $patient_id, $doctor_id, $date, $time);
    $stmt->execute();
    
    header("Location: patient_appointments.php?success=1");
    exit();
}

// Cancel appointment
if (isset($_GET['cancel'])) {
    $apt_id = intval($_GET['cancel']);
    $stmt = $conn->prepare("UPDATE appointments SET status = 'Cancelled' WHERE appointment_id = ? AND patient_id = ?");
    $stmt->bind_param("ii", $apt_id, $patient_id);
    $stmt->execute();
    header("Location: patient_appointments.php?cancelled=1");
    exit();
}

$appointments = $conn->query("
    SELECT a.*, CONCAT(d.first_name, ' ', d.last_name) as doctor_name, d.specialization
    FROM appointments a 
    LEFT JOIN doctors d ON a.doctor_id = d.doctor_id 
    WHERE a.patient_id = $patient_id 
    ORDER BY a.appointment_date DESC, a.appointment_time DESC
")->fetch_all(MYSQLI_ASSOC);

$doctors = $conn->query("SELECT doctor_id, CONCAT(first_name, ' ', last_name) as name, specialization FROM doctors ORDER BY first_name")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Appointments - HealthCare Plus</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', sans-serif; background: #f0f2f5; }
        .navbar { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 1rem 2rem; display: flex; justify-content: space-between; }
        .navbar a { color: white; text-decoration: none; margin: 0 1rem; }
        .container { max-width: 1200px; margin: 2rem auto; padding: 0 2rem; }
        .page-header { background: white; padding: 2rem; border-radius: 15px; margin-bottom: 2rem; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .booking-form { background: white; padding: 2rem; border-radius: 15px; margin-bottom: 2rem; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .form-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 1.5rem; }
        .form-group { margin-bottom: 1.5rem; }
        .form-group label { display: block; margin-bottom: 0.5rem; color: #2d3748; font-weight: 600; }
        .form-control { width: 100%; padding: 0.8rem; border: 2px solid #e2e8f0; border-radius: 8px; font-size: 1rem; }
        .btn-submit { width: 100%; padding: 1rem; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none; border-radius: 8px; font-weight: 600; cursor: pointer; }
        .appointment-card { background: white; padding: 1.5rem; border-radius: 15px; margin-bottom: 1rem; box-shadow: 0 2px 10px rgba(0,0,0,0.05); display: flex; justify-content: space-between; align-items: center; }
        .status-badge { padding: 0.4rem 1rem; border-radius: 20px; font-size: 0.9rem; font-weight: 600; }
        .status-pending { background: #fef3c7; color: #92400e; }
        .status-completed { background: #d1fae5; color: #065f46; }
        .status-cancelled { background: #fee2e2; color: #991b1b; }
        .btn { padding: 0.6rem 1.2rem; border: none; border-radius: 8px; cursor: pointer; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 0.5rem; }
        .btn-danger { background: #ef4444; color: white; }
        .alert { padding: 1rem; border-radius: 8px; margin-bottom: 1rem; }
        .alert-success { background: #d1fae5; color: #065f46; }
        .alert-error { background: #fee2e2; color: #991b1b; }
        #availability-check { margin-top: 0.5rem; padding: 0.5rem; border-radius: 4px; font-size: 0.9rem; }
        .available { background: #d1fae5; color: #065f46; }
        .unavailable { background: #fee2e2; color: #991b1b; }
    </style>
</head>
<body>
    <nav class="navbar">
        <div style="font-size: 1.5rem; font-weight: bold;"><i class="fas fa-hospital"></i> HealthCare Plus</div>
        <div>
            <a href="user_dashboard.php">Dashboard</a>
            <a href="patient_appointments.php">Appointments</a>
            <a href="logout.php">Logout</a>
        </div>
    </nav>

    <div class="container">
        <div class="page-header">
            <h1><i class="fas fa-calendar-plus"></i> Book Appointment</h1>
        </div>
        
        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success"><i class="fas fa-check-circle"></i> Appointment booked successfully!</div>
        <?php endif; ?>
        
        <?php if (isset($_GET['cancelled'])): ?>
            <div class="alert alert-success"><i class="fas fa-check-circle"></i> Appointment cancelled successfully!</div>
        <?php endif; ?>
        
        <?php if (isset($_GET['error']) && $_GET['error'] == 'slot_taken'): ?>
            <div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> This time slot is already booked. Please choose another time.</div>
        <?php endif; ?>

        <div class="booking-form">
            <h2 style="margin-bottom: 1.5rem;">Schedule New Appointment</h2>
            <form method="POST" id="appointmentForm">
                <div class="form-grid">
                    <div class="form-group" style="grid-column: 1/-1;">
                        <label>Select Doctor</label>
                        <select name="doctor_id" id="doctor_id" class="form-control" required>
                            <option value="">Choose a doctor...</option>
                            <?php foreach ($doctors as $doc): ?>
                                <option value="<?php echo $doc['doctor_id']; ?>">
                                    Dr. <?php echo htmlspecialchars($doc['name']); ?> - <?php echo htmlspecialchars($doc['specialization']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Appointment Date</label>
                        <input type="date" name="appointment_date" id="appointment_date" class="form-control" min="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Appointment Time</label>
                        <input type="time" name="appointment_time" id="appointment_time" class="form-control" required>
                        <div id="availability-check" style="display: none;"></div>
                    </div>
                </div>
                <button type="submit" class="btn-submit" id="submitBtn">
                    <i class="fas fa-check"></i> Book Appointment
                </button>
            </form>
        </div>
        
        <div class="page-header">
            <h2><i class="fas fa-list"></i> My Appointments</h2>
        </div>
        
        <?php foreach ($appointments as $apt): ?>
            <div class="appointment-card">
                <div>
                    <h3 style="color: #2d3748; margin-bottom: 0.5rem;">Dr. <?php echo htmlspecialchars($apt['doctor_name']); ?></h3>
                    <p style="color: #718096;"><?php echo htmlspecialchars($apt['specialization']); ?></p>
                    <p style="color: #667eea; font-weight: 600; margin-top: 0.5rem;">
                        <i class="fas fa-calendar"></i> <?php echo date('F d, Y - h:i A', strtotime($apt['appointment_date'] . ' ' . $apt['appointment_time'])); ?>
                    </p>
                </div>
                <div style="display: flex; align-items: center; gap: 1rem;">
                    <div class="status-badge status-<?php echo strtolower($apt['status']); ?>">
                        <?php echo $apt['status']; ?>
                    </div>
                    <?php if ($apt['status'] == 'Pending' && strtotime($apt['appointment_date']) >= strtotime(date('Y-m-d'))): ?>
                        <a href="?cancel=<?php echo $apt['appointment_id']; ?>" 
                           class="btn btn-danger"
                           onclick="return confirm('Are you sure you want to cancel this appointment?')">
                            <i class="fas fa-times"></i> Cancel
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <script>
        // Check availability when doctor, date, and time are selected
        const doctorSelect = document.getElementById('doctor_id');
        const dateInput = document.getElementById('appointment_date');
        const timeInput = document.getElementById('appointment_time');
        const availabilityDiv = document.getElementById('availability-check');
        const submitBtn = document.getElementById('submitBtn');

        function checkAvailability() {
            const doctor = doctorSelect.value;
            const date = dateInput.value;
            const time = timeInput.value;

            if (doctor && date && time) {
                availabilityDiv.style.display = 'block';
                availabilityDiv.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Checking availability...';
                
                fetch(`check_appointment_slot.php?doctor_id=${doctor}&date=${date}&time=${time}`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.available) {
                            availabilityDiv.className = 'available';
                            availabilityDiv.innerHTML = '<i class="fas fa-check-circle"></i> Time slot is available!';
                            submitBtn.disabled = false;
                        } else {
                            availabilityDiv.className = 'unavailable';
                            availabilityDiv.innerHTML = '<i class="fas fa-times-circle"></i> This time slot is already booked. Please choose another time.';
                            submitBtn.disabled = true;
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        availabilityDiv.style.display = 'none';
                    });
            } else {
                availabilityDiv.style.display = 'none';
                submitBtn.disabled = false;
            }
        }

        doctorSelect.addEventListener('change', checkAvailability);
        dateInput.addEventListener('change', checkAvailability);
        timeInput.addEventListener('change', checkAvailability);
    </script>
</body>
</html>
