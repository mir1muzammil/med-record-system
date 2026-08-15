

<?php
require_once 'user_auth_check.php';
checkRoleAccess(['nurse']);
require_once '../db_connect.php';

$patients = $conn->query("
    SELECT p.*, 
    (SELECT MAX(recorded_at) FROM patient_vitals WHERE patient_id = p.patient_id) as last_vitals
    FROM patients p 
    ORDER BY p.patient_id DESC 
    LIMIT 50
")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Patients - Nurse Portal</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', sans-serif; background: #f0f2f5; }
        .navbar { background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%); color: white; padding: 1rem 2rem; display: flex; justify-content: space-between; }
        .navbar a { color: white; text-decoration: none; margin: 0 1rem; }
        .container { max-width: 1400px; margin: 2rem auto; padding: 0 2rem; }
        .page-header { background: white; padding: 2rem; border-radius: 15px; margin-bottom: 2rem; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .patients-table { background: white; border-radius: 15px; padding: 1.5rem; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        table { width: 100%; border-collapse: collapse; }
        th { background: #f7fafc; padding: 1rem; text-align: left; color: #2d3748; font-weight: 600; border-bottom: 2px solid #e2e8f0; }
        td { padding: 1rem; border-bottom: 1px solid #e2e8f0; color: #4a5568; }
        tr:hover { background: #f7fafc; }
        .btn { padding: 0.5rem 1rem; border: none; border-radius: 6px; cursor: pointer; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 0.5rem; font-size: 0.9rem; }
        .btn-success { background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%); color: white; }
        .btn-info { background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); color: white; }
    </style>
</head>
<body>
    <nav class="navbar">
        <div style="font-size: 1.5rem; font-weight: bold;"><i class="fas fa-heartbeat"></i> Nurse Portal</div>
        <div>
            <a href="nurse_patients.php"><i class="fas fa-users"></i> Patients</a>
            <a href="nurse_vitals.php"><i class="fas fa-heartbeat"></i> Vitals</a>
            <a href="nurse_notes.php"><i class="fas fa-notes-medical"></i> Notes</a>
            <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </nav>

    <div class="container">
        <div class="page-header">
            <h1><i class="fas fa-users"></i> Patient List</h1>
            <p style="color: #718096;">Manage patient care and vitals</p>
        </div>

        <div class="patients-table">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Patient Name</th>
                        <th>Gender</th>
                        <th>Contact</th>
                        <th>Last Vitals</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($patients as $p): ?>
                        <tr>
                            <td><?php echo $p['patient_id']; ?></td>
                            <td><strong><?php echo htmlspecialchars($p['first_name'] . ' ' . $p['last_name']); ?></strong></td>
                            <td><?php echo htmlspecialchars($p['gender']); ?></td>
                            <td><?php echo htmlspecialchars($p['phone']); ?></td>
                            <td><?php echo $p['last_vitals'] ? date('M d, Y H:i', strtotime($p['last_vitals'])) : 'Never'; ?></td>
                            <td>
                                <a href="nurse_vitals.php?patient_id=<?php echo $p['patient_id']; ?>" class="btn btn-success">
                                    <i class="fas fa-heartbeat"></i> Record Vitals
                                </a>
                                <a href="nurse_notes.php?patient_id=<?php echo $p['patient_id']; ?>" class="btn btn-info">
                                    <i class="fas fa-notes-medical"></i> Add Note
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>