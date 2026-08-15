<?php
require_once 'user_auth_check.php';
checkRoleAccess(['nurse']);
require_once '../db_connect.php';

$nurse_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $patient_id = intval($_POST['patient_id']);
    $note_type = trim($_POST['note_type']);
    $note_text = trim($_POST['note_text']);
    
    $stmt = $conn->prepare("INSERT INTO nurse_notes (patient_id, nurse_id, note_type, note_text) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("iiss", $patient_id, $nurse_id, $note_type, $note_text);
    $stmt->execute();
    
    logActivity($conn, 'Added nurse note', 'nurse_notes', $stmt->insert_id, "Patient ID: $patient_id");
    
    header("Location: nurse_notes.php?success=1");
    exit();
}

$notes = $conn->query("
    SELECT nn.*, CONCAT(p.first_name, ' ', p.last_name) as patient_name, u.username
    FROM nurse_notes nn
    LEFT JOIN patients p ON nn.patient_id = p.patient_id
    LEFT JOIN user_accounts u ON nn.nurse_id = u.user_id
    ORDER BY nn.created_at DESC
    LIMIT 30
")->fetch_all(MYSQLI_ASSOC);

$patients = $conn->query("SELECT patient_id, CONCAT(first_name, ' ', last_name) as name FROM patients ORDER BY first_name")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Nursing Notes - Nurse Portal</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', sans-serif; background: #f0f2f5; }
        .navbar { background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%); color: white; padding: 1rem 2rem; display: flex; justify-content: space-between; }
        .navbar a { color: white; text-decoration: none; margin: 0 1rem; }
        .container { max-width: 1200px; margin: 2rem auto; padding: 0 2rem; }
        .page-header { background: white; padding: 2rem; border-radius: 15px; margin-bottom: 2rem; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .note-form { background: white; padding: 2rem; border-radius: 15px; margin-bottom: 2rem; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .form-group { margin-bottom: 1.5rem; }
        .form-group label { display: block; margin-bottom: 0.5rem; color: #2d3748; font-weight: 600; }
        .form-control { width: 100%; padding: 0.8rem; border: 2px solid #e2e8f0; border-radius: 8px; font-size: 1rem; }
        textarea.form-control { min-height: 120px; resize: vertical; }
        .btn-submit { width: 100%; padding: 1rem; background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%); color: white; border: none; border-radius: 8px; font-weight: 600; cursor: pointer; }
        .note-card { background: white; border-radius: 15px; padding: 1.5rem; margin-bottom: 1rem; box-shadow: 0 2px 10px rgba(0,0,0,0.05); border-left: 5px solid #43e97b; }
        .note-header { display: flex; justify-content: space-between; margin-bottom: 1rem; padding-bottom: 1rem; border-bottom: 2px solid #f0f2f5; }
        .note-badge { padding: 0.4rem 1rem; border-radius: 20px; font-size: 0.9rem; font-weight: 600; background: #d1fae5; color: #065f46; }
        .alert { padding: 1rem; background: #d1fae5; color: #065f46; border-radius: 8px; margin-bottom: 1rem; }
    </style>
</head>
<body>
    <nav class="navbar">
        <div style="font-size: 1.5rem; font-weight: bold;"><i class="fas fa-heartbeat"></i> Nurse Portal</div>
        <div>
            <a href="nurse_patients.php">Patients</a>
            <a href="nurse_notes.php">Notes</a>
            <a href="logout.php">Logout</a>
        </div>
    </nav>

    <div class="container">
        <div class="page-header">
            <h1><i class="fas fa-notes-medical"></i> Nursing Notes</h1>
            <p style="color: #718096;">Document patient care activities</p>
        </div>

        <?php if (isset($_GET['success'])): ?>
            <div class="alert"><i class="fas fa-check-circle"></i> Note added successfully!</div>
        <?php endif; ?>

        <div class="note-form">
            <h2 style="margin-bottom: 1.5rem;">Add New Note</h2>
            <form method="POST">
                <div class="form-group">
                    <label>Patient</label>
                    <select name="patient_id" class="form-control" required>
                        <option value="">Select patient...</option>
                        <?php foreach ($patients as $p): ?>
                            <option value="<?php echo $p['patient_id']; ?>"><?php echo htmlspecialchars($p['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Note Type</label>
                    <select name="note_type" class="form-control">
                        <option value="general">General</option>
                        <option value="admission">Admission</option>
                        <option value="progress">Progress</option>
                        <option value="discharge">Discharge</option>
                        <option value="medication">Medication</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Note</label>
                    <textarea name="note_text" class="form-control" placeholder="Enter nursing note..." required></textarea>
                </div>
                <button type="submit" class="btn-submit">
                    <i class="fas fa-save"></i> Save Note
                </button>
            </form>
        </div>

        <h2 style="margin: 2rem 0 1rem; color: #2d3748;">Recent Notes</h2>
        
        <?php foreach ($notes as $note): ?>
            <div class="note-card">
                <div class="note-header">
                    <div>
                        <h3 style="color: #2d3748; margin-bottom: 0.3rem;"><?php echo htmlspecialchars($note['patient_name']); ?></h3>
                        <p style="color: #718096; font-size: 0.9rem;">By: <?php echo htmlspecialchars($note['username']); ?></p>
                    </div>
                    <div>
                        <div class="note-badge"><?php echo ucfirst($note['note_type']); ?></div>
                        <p style="color: #43e97b; font-weight: 600; margin-top: 0.5rem; text-align: right;">
                            <?php echo date('M d, Y H:i', strtotime($note['created_at'])); ?>
                        </p>
                    </div>
                </div>
                <div style="color: #4a5568; line-height: 1.6;">
                    <?php echo nl2br(htmlspecialchars($note['note_text'])); ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</body>
</html>