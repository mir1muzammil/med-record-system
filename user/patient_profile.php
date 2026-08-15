
<?php
require_once 'user_auth_check.php';
checkRoleAccess(['patient']);
require_once '../db_connect.php';

$patient_id = $_SESSION['entity_id'];
$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    $email = trim($_POST['email']);
    
    $stmt = $conn->prepare("UPDATE patients SET first_name=?, last_name=?, phone=?, address=?, email=? WHERE patient_id=?");
    $stmt->bind_param("sssssi", $first_name, $last_name, $phone, $address, $email, $patient_id);
    $stmt->execute();
    
    $stmt2 = $conn->prepare("UPDATE user_accounts SET email=? WHERE user_id=?");
    $stmt2->bind_param("si", $email, $user_id);
    $stmt2->execute();
    
    header("Location: patient_profile.php?success=1");
    exit();
}

$patient = $conn->query("SELECT * FROM patients WHERE patient_id = $patient_id")->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Profile - HealthCare Plus</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', sans-serif; background: #f0f2f5; }
        .navbar { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 1rem 2rem; display: flex; justify-content: space-between; }
        .navbar a { color: white; text-decoration: none; margin: 0 1rem; }
        .container { max-width: 800px; margin: 2rem auto; padding: 0 2rem; }
        .profile-header { background: white; padding: 2rem; border-radius: 15px; margin-bottom: 2rem; text-align: center; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .avatar { width: 100px; height: 100px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 1rem; color: white; font-size: 3rem; }
        .profile-form { background: white; padding: 2rem; border-radius: 15px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .form-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 1.5rem; }
        .form-group { margin-bottom: 1.5rem; }
        .form-group.full { grid-column: 1/-1; }
        .form-group label { display: block; margin-bottom: 0.5rem; color: #2d3748; font-weight: 600; }
        .form-control { width: 100%; padding: 0.8rem; border: 2px solid #e2e8f0; border-radius: 8px; font-size: 1rem; }
        .btn-submit { width: 100%; padding: 1rem; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none; border-radius: 8px; font-weight: 600; cursor: pointer; }
        .alert { padding: 1rem; background: #d1fae5; color: #065f46; border-radius: 8px; margin-bottom: 1rem; }
    </style>
</head>
<body>
    <nav class="navbar">
        <div style="font-size: 1.5rem; font-weight: bold;"><i class="fas fa-hospital"></i> HealthCare Plus</div>
        <div>
            <a href="user_dashboard.php">Dashboard</a>
            <a href="patient_profile.php">Profile</a>
            <a href="logout.php">Logout</a>
        </div>
    </nav>
    <div class="container">
        <div class="profile-header">
            <div class="avatar"><i class="fas fa-user"></i></div>
            <h1><?php echo htmlspecialchars($patient['first_name'] . ' ' . $patient['last_name']); ?></h1>
            <p style="color: #718096;">Patient ID: #<?php echo $patient_id; ?></p>
        </div>
        
        <div class="profile-form">
            <?php if (isset($_GET['success'])): ?>
                <div class="alert"><i class="fas fa-check-circle"></i> Profile updated successfully!</div>
            <?php endif; ?>
            
            <h2 style="margin-bottom: 1.5rem;">Personal Information</h2>
            <form method="POST">
                <div class="form-grid">
                    <div class="form-group">
                        <label>First Name</label>
                        <input type="text" name="first_name" class="form-control" value="<?php echo htmlspecialchars($patient['first_name']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Last Name</label>
                        <input type="text" name="last_name" class="form-control" value="<?php echo htmlspecialchars($patient['last_name']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($patient['email']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Phone</label>
                        <input type="tel" name="phone" class="form-control" value="<?php echo htmlspecialchars($patient['phone']); ?>">
                    </div>
                    <div class="form-group full">
                        <label>Address</label>
                        <textarea name="address" class="form-control" rows="3"><?php echo htmlspecialchars($patient['address']); ?></textarea>
                    </div>
                </div>
                <button type="submit" class="btn-submit"><i class="fas fa-save"></i> Save Changes</button>
            </form>
        </div>
    </div>
</body>
</html>
