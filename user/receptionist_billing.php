
<?php
require_once 'user_auth_check.php';
checkRoleAccess(['receptionist']);
require_once '../db_connect.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $patient_id = intval($_POST['patient_id']);
    $amount = floatval($_POST['amount']);
    $payment_status = $_POST['payment_status'];
    $payment_date = !empty($_POST['payment_date']) ? $_POST['payment_date'] : NULL;
    
    $stmt = $conn->prepare("INSERT INTO billing (patient_id, amount, payment_status, payment_date) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("idss", $patient_id, $amount, $payment_status, $payment_date);
    $stmt->execute();
    
    logActivity($conn, 'Created billing record', 'billing', $stmt->insert_id, "Patient ID: $patient_id, Amount: $amount");
    
    header("Location: receptionist_billing.php?success=1");
    exit();
}

$bills = $conn->query("
    SELECT b.*, CONCAT(p.first_name, ' ', p.last_name) as patient_name, p.phone
    FROM billing b 
    LEFT JOIN patients p ON b.patient_id = p.patient_id 
    ORDER BY b.bill_id DESC 
    LIMIT 50
")->fetch_all(MYSQLI_ASSOC);

$patients = $conn->query("SELECT patient_id, CONCAT(first_name, ' ', last_name) as name FROM patients ORDER BY first_name")->fetch_all(MYSQLI_ASSOC);

$total_paid = $conn->query("SELECT SUM(amount) as total FROM billing WHERE payment_status = 'Paid'")->fetch_assoc()['total'] ?? 0;
$total_pending = $conn->query("SELECT SUM(amount) as total FROM billing WHERE payment_status = 'Pending' OR payment_status = 'Unpaid'")->fetch_assoc()['total'] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Billing - Reception Portal</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', sans-serif; background: #f0f2f5; }
        .navbar { background: linear-gradient(135deg, #fa709a 0%, #fee140 100%); color: white; padding: 1rem 2rem; display: flex; justify-content: space-between; }
        .navbar a { color: white; text-decoration: none; margin: 0 1rem; }
        .container { max-width: 1400px; margin: 2rem auto; padding: 0 2rem; }
        .page-header { background: white; padding: 2rem; border-radius: 15px; margin-bottom: 2rem; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .stats-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 1.5rem; margin-bottom: 2rem; }
        .stat-card { background: white; padding: 1.5rem; border-radius: 15px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .stat-value { font-size: 2rem; font-weight: 600; color: #2d3748; margin-bottom: 0.5rem; }
        .stat-label { color: #718096; font-size: 0.9rem; }
        .billing-form { background: white; padding: 2rem; border-radius: 15px; margin-bottom: 2rem; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .form-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 1.5rem; }
        .form-group { margin-bottom: 1.5rem; }
        .form-group label { display: block; margin-bottom: 0.5rem; color: #2d3748; font-weight: 600; }
        .form-control { width: 100%; padding: 0.8rem; border: 2px solid #e2e8f0; border-radius: 8px; font-size: 1rem; }
        .btn-submit { width: 100%; padding: 1rem; background: linear-gradient(135deg, #fa709a 0%, #fee140 100%); color: white; border: none; border-radius: 8px; font-weight: 600; cursor: pointer; }
        .bills-table { background: white; padding: 1.5rem; border-radius: 15px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        table { width: 100%; border-collapse: collapse; }
        th { background: #f7fafc; padding: 1rem; text-align: left; color: #2d3748; font-weight: 600; border-bottom: 2px solid #e2e8f0; }
        td { padding: 1rem; border-bottom: 1px solid #e2e8f0; }
        .status-badge { padding: 0.4rem 1rem; border-radius: 20px; font-size: 0.85rem; font-weight: 600; }
        .status-paid { background: #d1fae5; color: #065f46; }
        .status-pending { background: #fef3c7; color: #92400e; }
        .status-unpaid { background: #fee2e2; color: #991b1b; }
        .alert { padding: 1rem; background: #d1fae5; color: #065f46; border-radius: 8px; margin-bottom: 1rem; }
    </style>
</head>
<body>
    <nav class="navbar">
        <div style="font-size: 1.5rem; font-weight: bold;"><i class="fas fa-desktop"></i> Reception Portal</div>
        <div>
            <a href="receptionist_register.php">Register</a>
            <a href="receptionist_appointments.php">Appointments</a>
            <a href="receptionist_billing.php">Billing</a>
            <a href="logout.php">Logout</a>
        </div>
    </nav>

    <div class="container">
        <div class="page-header">
            <h1><i class="fas fa-file-invoice-dollar"></i> Billing Management</h1>
            <p style="color: #718096; margin-top: 0.5rem;">Manage patient billing and payments</p>
        </div>

        <?php if (isset($_GET['success'])): ?>
            <div class="alert"><i class="fas fa-check-circle"></i> Bill created successfully!</div>
        <?php endif; ?>

        <div class="stats-grid">
            <div class="stat-card" style="border-left: 5px solid #10b981;">
                <div class="stat-value">$<?php echo number_format($total_paid, 2); ?></div>
                <div class="stat-label"><i class="fas fa-check-circle"></i> Total Paid</div>
            </div>
            <div class="stat-card" style="border-left: 5px solid #f59e0b;">
                <div class="stat-value">$<?php echo number_format($total_pending, 2); ?></div>
                <div class="stat-label"><i class="fas fa-clock"></i>
                // ==================== Completing FILE 22: receptionist_billing.php (ending) ====================
                <div class="stat-label"><i class="fas fa-clock"></i> Total Pending</div>
            </div>
        </div>

        <div class="billing-form">
            <h2 style="margin-bottom: 1.5rem;"><i class="fas fa-plus-circle"></i> Create New Bill</h2>
            <form method="POST">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Patient *</label>
                        <select name="patient_id" class="form-control" required>
                            <option value="">Select patient...</option>
                            <?php foreach ($patients as $p): ?>
                                <option value="<?php echo $p['patient_id']; ?>"><?php echo htmlspecialchars($p['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Amount *</label>
                        <input type="number" step="0.01" name="amount" class="form-control" placeholder="0.00" required>
                    </div>
                    <div class="form-group">
                        <label>Payment Status *</label>
                        <select name="payment_status" class="form-control" required>
                            <option value="Pending">Pending</option>
                            <option value="Paid">Paid</option>
                            <option value="Unpaid">Unpaid</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Payment Date</label>
                        <input type="date" name="payment_date" class="form-control">
                    </div>
                </div>
                <button type="submit" class="btn-submit">
                    <i class="fas fa-save">Create Bill</i> 
                </button>
            </form>
        </div>

        <div class="bills-table">
            <h2 style="margin-bottom: 1.5rem;"><i class="fas fa-list"></i> Recent Bills</h2>
            <table>
                <thead>
                    <tr>
                        <th>Bill ID</th>
                        <th>Patient</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Payment Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($bills as $bill): ?>
                        <tr>
                            <td><strong>#<?php echo $bill['bill_id']; ?></strong></td>
                            <td><?php echo htmlspecialchars($bill['patient_name']); ?></td>
                            <td><strong>$<?php echo number_format($bill['amount'], 2); ?></strong></td>
                            <td>
                                <span class="status-badge status-<?php echo strtolower($bill['payment_status']); ?>">
                                    <?php echo $bill['payment_status']; ?>
                                </span>
                            </td>
                            <td><?php echo $bill['payment_date'] ? date('M d, Y', strtotime($bill['payment_date'])) : 'N/A'; ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
