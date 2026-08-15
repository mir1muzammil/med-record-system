
<?php
require_once 'user_auth_check.php';
checkRoleAccess(['receptionist']);
require_once '../db_connect.php';

$search = isset($_GET['search']) ? trim($_GET['search']) : '';

$query = "SELECT p.*, 
          (SELECT COUNT(*) FROM appointments WHERE patient_id = p.patient_id) as total_appointments
          FROM patients p";

if (!empty($search)) {
    $search_term = "%$search%";
    $stmt = $conn->prepare("$query WHERE p.first_name LIKE ? OR p.last_name LIKE ? OR p.phone LIKE ? OR p.email LIKE ? ORDER BY p.patient_id DESC");
    $stmt->bind_param("ssss", $search_term, $search_term, $search_term, $search_term);
    $stmt->execute();
    $result = $stmt->get_result();
    $patients = $result->fetch_all(MYSQLI_ASSOC);
} else {
    $patients = $conn->query("$query ORDER BY p.patient_id DESC LIMIT 50")->fetch_all(MYSQLI_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Patient Directory - Reception Portal</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', sans-serif; background: #f0f2f5; }
        .navbar { background: linear-gradient(135deg, #fa709a 0%, #fee140 100%); color: white; padding: 1rem 2rem; display: flex; justify-content: space-between; }
        .navbar a { color: white; text-decoration: none; margin: 0 1rem; }
        .container { max-width: 1400px; margin: 2rem auto; padding: 0 2rem; }
        .page-header { background: white; padding: 2rem; border-radius: 15px; margin-bottom: 2rem; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .search-box { background: white; padding: 1.5rem; border-radius: 15px; margin-bottom: 2rem; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .search-form { display: flex; gap: 1rem; }
        .search-input { flex: 1; padding: 0.8rem 1rem; border: 2px solid #e2e8f0; border-radius: 8px; font-size: 1rem; }
        .btn-search { padding: 0.8rem 2rem; background: linear-gradient(135deg, #fa709a 0%, #fee140 100%); color: white; border: none; border-radius: 8px; font-weight: 600; cursor: pointer; }
        .patients-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(350px, 1fr)); gap: 1.5rem; }
        .patient-card { background: white; border-radius: 15px; padding: 1.5rem; box-shadow: 0 2px 10px rgba(0,0,0,0.05); transition: transform 0.3s; border-top: 4px solid #fa709a; }
        .patient-card:hover { transform: translateY(-3px); box-shadow: 0 5px 20px rgba(0,0,0,0.1); }
        .patient-header { display: flex; align-items: center; gap: 1rem; margin-bottom: 1rem; }
        .patient-avatar { width: 60px; height: 60px; background: linear-gradient(135deg, #fa709a 0%, #fee140 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-size: 1.5rem; font-weight: bold; }
        .patient-info h3 { color: #2d3748; margin-bottom: 0.3rem; }
        .patient-details { color: #718096; font-size: 0.9rem; margin: 0.3rem 0; }
        .patient-stats { display: flex; gap: 1rem; margin-top: 1rem; padding-top: 1rem; border-top: 2px solid #f0f2f5; }
        .stat-box { flex: 1; text-align: center; background: #f7fafc; padding: 0.8rem; border-radius: 8px; }
        .stat-value { font-size: 1.3rem; font-weight: 600; color: #2d3748; }
        .stat-label { font-size: 0.8rem; color: #718096; margin-top: 0.3rem; }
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
            <h1><i class="fas fa-users"></i> Patient Directory</h1>
            <p style="color: #718096; margin-top: 0.5rem;">View and search patient information</p>
        </div>

        <div class="search-box">
            <form method="GET" class="search-form">
                <input type="text" name="search" class="search-input" 
                       placeholder="Search by name, phone, or email..." 
                       value="<?php echo htmlspecialchars($search); ?>">
                <button type="submit" class="btn-search">
                    <i class="fas fa-search"></i> Search
                </button>
                <?php if (!empty($search)): ?>
                    <a href="receptionist_patients.php" class="btn-search" style="background: #718096; text-decoration: none; display: flex; align-items: center;">
                        <i class="fas fa-times"></i> Clear
                    </a>
                <?php endif; ?>
            </form>
        </div>

        <?php if (!empty($search)): ?>
            <p style="color: #718096; margin-bottom: 1rem;">
                Found <?php echo count($patients); ?> patient(s) matching "<?php echo htmlspecialchars($search); ?>"
            </p>
        <?php endif; ?>

        <div class="patients-grid">
            <?php if (count($patients) > 0): ?>
                <?php foreach ($patients as $p): ?>
                    <div class="patient-card">
                        <div class="patient-header">
                            <div class="patient-avatar">
                                <?php echo strtoupper(substr($p['first_name'], 0, 1) . substr($p['last_name'], 0, 1)); ?>
                            </div>
                            <div class="patient-info">
                                <h3><?php echo htmlspecialchars($p['first_name'] . ' ' . $p['last_name']); ?></h3>
                                <div class="patient-details">
                                    <i class="fas fa-id-badge"></i> Patient ID: #<?php echo $p['patient_id']; ?>
                                </div>
                            </div>
                        </div>
                        
                        <div class="patient-details">
                            <i class="fas fa-phone"></i> <?php echo htmlspecialchars($p['phone']); ?>
                        </div>
                        <div class="patient-details">
                            <i class="fas fa-envelope"></i> <?php echo htmlspecialchars($p['email']); ?>
                        </div>
                        <div class="patient-details">
                            <i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($p['address'] ?: 'No address'); ?>
                        </div>
                        
                        <div class="patient-stats">
                            <div class="stat-box">
                                <div class="stat-value"><?php echo $p['gender'] ?: 'N/A'; ?></div>
                                <div class="stat-label">Gender</div>
                            </div>
                            <div class="stat-box">
                                <div class="stat-value"><?php echo $p['date_of_birth'] ? date('Y', strtotime($p['date_of_birth'])) : 'N/A'; ?></div>
                                <div class="stat-label">Birth Year</div>
                            </div>
                            <div class="stat-box">
                                <div class="stat-value"><?php echo $p['total_appointments']; ?></div>
                                <div class="stat-label">Appointments</div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div style="grid-column: 1/-1; background: white; padding: 3rem; border-radius: 15px; text-align: center;">
                    <i class="fas fa-user-slash" style="font-size: 4rem; color: #cbd5e0; margin-bottom: 1rem;"></i>
                    <h3 style="color: #2d3748;">No Patients Found</h3>
                    <p style="color: #718096;">Try a different search term or register a new patient</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
