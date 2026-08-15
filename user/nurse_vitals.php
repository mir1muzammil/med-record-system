<?php
require_once 'user_auth_check.php';
checkRoleAccess(['nurse']);
require_once '../db_connect.php';

$nurse_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $patient_id = intval($_POST['patient_id']);
    $temperature = floatval($_POST['temperature']);
    $blood_pressure = trim($_POST['blood_pressure']);
    $heart_rate = intval($_POST['heart_rate']);
    $respiratory_rate = intval($_POST['respiratory_rate']);
    $oxygen_saturation = intval($_POST['oxygen_saturation']);
    $weight = floatval($_POST['weight']);
    $height = floatval($_POST['height']);
    $notes = trim($_POST['notes']);
    
    $stmt = $conn->prepare("INSERT INTO patient_vitals (patient_id, recorded_by, temperature, blood_pressure, heart_rate, respiratory_rate, oxygen_saturation, weight, height, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("iidsiiiids", $patient_id, $nurse_id, $temperature, $blood_pressure, $heart_rate, $respiratory_rate, $oxygen_saturation, $weight, $height, $notes);
    $stmt->execute();
    
    logActivity($conn, 'Recorded patient vitals', 'patient_vitals', $stmt->insert_id, "Patient ID: $patient_id");
    
    header("Location: nurse_vitals.php?success=1");
    exit();
}

$patient_filter = isset($_GET['patient_id']) ? intval($_GET['patient_id']) : null;

$vitals_query = "
    SELECT pv.*, CONCAT(p.first_name, ' ', p.last_name) as patient_name, u.username as recorded_by_name
    FROM patient_vitals pv
    LEFT JOIN patients p ON pv.patient_id = p.patient_id
    LEFT JOIN user_accounts u ON pv.recorded_by = u.user_id
    WHERE 1=1
";

if ($patient_filter) {
    $vitals_query .= " AND pv.patient_id = $patient_filter";
}

$vitals_query .= " ORDER BY pv.recorded_at DESC LIMIT 20";
$vitals = $conn->query($vitals_query)->fetch_all(MYSQLI_ASSOC);

$patients = $conn->query("SELECT patient_id, CONCAT(first_name, ' ', last_name) as name FROM patients ORDER BY first_name")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Patient Vitals - Nurse Portal</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', sans-serif; background: #f0f2f5; }
        .navbar { background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%); color: white; padding: 1rem 2rem; display: flex; justify-content: space-between; }
        .navbar a { color: white; text-decoration: none; margin: 0 1rem; }
        .container { max-width: 1400px; margin: 2rem auto; padding: 0 2rem; }
        .page-header { background: white; padding: 2rem; border-radius: 15px; margin-bottom: 2rem; box-shadow: 0 2px 10px rgba(0,0,0,0.05); display: flex; justify-content: space-between; align-items: center; }
        .btn { padding: 0.8rem 1.5rem; border: none; border-radius: 8px; cursor: pointer; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 0.5rem; }
        .btn-primary { background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%); color: white; }
        .vitals-form { background: white; padding: 2rem; border-radius: 15px; margin-bottom: 2rem; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .form-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 1.5rem; }
        .form-group { margin-bottom: 1.5rem; }
        .form-group.full { grid-column: 1/-1; }
        .form-group label { display: block; margin-bottom: 0.5rem; color: #2d3748; font-weight: 600; }
        .form-control { width: 100%; padding: 0.8rem; border: 2px solid #e2e8f0; border-radius: 8px; font-size: 1rem; }
        .vitals-card { background: white; border-radius: 15px; padding: 1.5rem; margin-bottom: 1rem; box-shadow: 0 2px 10px rgba(0,0,0,0.05); border-left: 5px solid #43e97b; }
        .vitals-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 1rem; margin: 1rem 0; }
        .vital-box { background: #f7fafc; padding: 0.8rem; border-radius: 8px; text-align: center; }
        .vital-value { font-size: 1.5rem; font-weight: 600; color: #2d3748; }
        .vital-label { font-size: 0.8rem; color: #718096; margin-top: 0.3rem; }
        .alert { padding: 1rem; background: #d1fae5; color: #065f46; border-radius: 8px; margin-bottom: 1rem; }
    </style>
</head>
<body>
    <nav class="navbar">
        <div style="font-size: 1.5rem; font-weight: bold;"><i class="fas fa-heartbeat"></i> Nurse Portal</div>
        <div>
            <a href="nurse_patients.php">Patients</a>
            <a href="nurse_vitals.php">Vitals</a>
            <a href="logout.php">Logout</a>
        </div>
    </nav>

    <div class="container">
        <div class="page-header">
            <div>
                <h1><i class="fas fa-heartbeat"></i> Record Patient Vitals</h1>
                <p style="color: #718096; margin-top: 0.5rem;">Track patient vital signs</p>
            </div>
        </div>

        <?php if (isset($_GET['success'])): ?>
            <div class="alert"><i class="fas fa-check-circle"></i> Vitals recorded successfully!</div>
        <?php endif; ?>

        <div class="vitals-form">
            <h2 style="margin-bottom: 1.5rem;">New Vital Signs Entry</h2>
            <form method="POST">
                <div class="form-group">
                    <label>Patient</label>
                    <select name="patient_id" class="form-control" required>
                        <option value="">Select patient...</option>
                        <?php foreach ($patients as $p): ?>
                            <option value="<?php echo $p['patient_id']; ?>" <?php echo ($patient_filter == $p['patient_id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($p['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-grid">
                    <div class="form-group">
                        <label>Temperature (°F)</label>
                        <input type="number" step="0.1" name="temperature" class="form-control" placeholder="98.6">
                    </div>
                    <div class="form-group">
                        <label>Blood Pressure</label>
                        <input type="text" name="blood_pressure" class="form-control" placeholder="120/80">
                    </div>
                    <div class="form-group">
                        <label>Heart Rate (bpm)</label>
                        <input type="number" name="heart_rate" class="form-control" placeholder="72">
                    </div>
                    <div class="form-group">
                        <label>Respiratory Rate</label>
                        <input type="number" name="respiratory_rate" class="form-control" placeholder="16">
                    </div>
                    <div class="form-group">
                        <label>O2 Saturation (%)</label>
                        <input type="number" name="oxygen_saturation" class="form-control" placeholder="98">
                    </div>
                    <div class="form-group">
                        <label>Weight (kg)</label>
                        <input type="number" step="0.1" name="weight" class="form-control" placeholder="70.5">
                    </div>
                    <div class="form-group">
                        <label>Height (cm)</label>
                        <input type="number" step="0.1" name="height" class="form-control" placeholder="175">
                    </div>
                </div>
                
                <div class="form-group full">
                    <label>Notes</label>
                    <textarea name="notes" class="form-control" rows="3" placeholder="Additional observations..."></textarea>
                </div>
                
                <button type="submit" class="btn btn-primary" style="width: 100%; justify-content: center;">
                    <i class="fas fa-save"></i> Save Vital Signs
                </button>
            </form>
        </div>

        <h2 style="margin: 2rem 0 1rem; color: #2d3748;">Recent Vital Signs</h2>
        
        <?php foreach ($vitals as $v): ?>
            <div class="vitals-card">
                <div style="display: flex; justify-content: space-between; margin-bottom: 1rem; padding-bottom: 1rem; border-bottom: 2px solid #f0f2f5;">
                    <div>
                        <h3 style="color: #2d3748; margin-bottom: 0.3rem;"><?php echo htmlspecialchars($v['patient_name']); ?></h3>
                        <p style="color: #718096; font-size: 0.9rem;">Recorded by: <?php echo htmlspecialchars($v['recorded_by_name']); ?></p>
                    </div>
                    <div style="color: #43e97b; font-weight: 600;">
                        <i class="fas fa-calendar"></i> <?php echo date('M d, Y H:i', strtotime($v['recorded_at'])); ?>
                    </div>
                </div>
                
                <div class="vitals-grid">
                    <?php if ($v['temperature']): ?>
                        <div class="vital-box">
                            <div class="vital-value"><?php echo $v['temperature']; ?>°F</div>
                            <div class="vital-label">Temperature</div>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($v['blood_pressure']): ?>
                        <div class="vital-box">
                            <div class="vital-value"><?php echo $v['blood_pressure']; ?></div>
                            <div class="vital-label">Blood Pressure</div>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($v['heart_rate']): ?>
                        <div class="vital-box">
                            <div class="vital-value"><?php echo $v['heart_rate']; ?> bpm</div>
                            <div class="vital-label">Heart Rate</div>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($v['oxygen_saturation']): ?>
                        <div class="vital-box">
                            <div class="vital-value"><?php echo $v['oxygen_saturation']; ?>%</div>
                            <div class="vital-label">O2 Saturation</div>
                        </div>
                    <?php endif; ?>
                </div>
                
                <?php if (!empty($v['notes'])): ?>
                    <div style="margin-top: 1rem; padding: 1rem; background: #f7fafc; border-radius: 8px; color: #4a5568;">
                        <strong>Notes:</strong> <?php echo nl2br(htmlspecialchars($v['notes'])); ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
</body>
</html>