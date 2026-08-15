<?php
$page_title = "Patients Management";
require_once 'db_connect.php';
require_once 'auth_check.php';

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['ajax'])) {
    header('Content-Type: application/json');
    $response = ['success' => false, 'message' => ''];
    
    if ($_POST['action'] == 'add') {
        $first_name = trim($_POST['first_name']);
        $last_name = trim($_POST['last_name']);
        $gender = trim($_POST['gender']);
        $date_of_birth = trim($_POST['date_of_birth']);
        $phone = trim($_POST['phone']);
        $email = trim($_POST['email']);
        $address = trim($_POST['address']);
        
        if (empty($first_name) || empty($last_name)) {
            $response['message'] = 'First name and last name are required';
            echo json_encode($response);
            exit;
        }
        
        $stmt = $conn->prepare("INSERT INTO patients (first_name, last_name, gender, date_of_birth, phone, email, address) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssssss", $first_name, $last_name, $gender, $date_of_birth, $phone, $email, $address);
        
        if ($stmt->execute()) {
            $response['success'] = true;
            $response['message'] = 'Patient added successfully';
        } else {
            $response['message'] = 'Error adding patient';
        }
        $stmt->close();
    }
    
    if ($_POST['action'] == 'edit') {
        $patient_id = intval($_POST['patient_id']);
        $first_name = trim($_POST['first_name']);
        $last_name = trim($_POST['last_name']);
        $gender = trim($_POST['gender']);
        $date_of_birth = trim($_POST['date_of_birth']);
        $phone = trim($_POST['phone']);
        $email = trim($_POST['email']);
        $address = trim($_POST['address']);
        
        if (empty($first_name) || empty($last_name)) {
            $response['message'] = 'First name and last name are required';
            echo json_encode($response);
            exit;
        }
        
        $stmt = $conn->prepare("UPDATE patients SET first_name = ?, last_name = ?, gender = ?, date_of_birth = ?, phone = ?, email = ?, address = ? WHERE patient_id = ?");
        $stmt->bind_param("sssssssi", $first_name, $last_name, $gender, $date_of_birth, $phone, $email, $address, $patient_id);
        
        if ($stmt->execute()) {
            $response['success'] = true;
            $response['message'] = 'Patient updated successfully';
        } else {
            $response['message'] = 'Error updating patient';
        }
        $stmt->close();
    }
    
    echo json_encode($response);
    exit;
}

// Handle get patient data
if (isset($_GET['get_patient'])) {
    header('Content-Type: application/json');
    $id = intval($_GET['get_patient']);
    $stmt = $conn->prepare("SELECT * FROM patients WHERE patient_id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $patient = $result->fetch_assoc();
    $stmt->close();
    echo json_encode($patient);
    exit;
}

// Handle delete
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    
    // Check if patient has medical records
    $check_stmt = $conn->prepare("SELECT COUNT(*) as count FROM medical_records WHERE patient_id = ?");
    $check_stmt->bind_param("i", $id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    $row = $check_result->fetch_assoc();
    $check_stmt->close();
    
    if ($row['count'] > 0) {
        header("Location: patients_manage.php?error=Cannot delete patient. This patient has " . $row['count'] . " medical record(s). Please delete the medical records first.");
        exit;
    }
    
    // Proceed with deletion if no medical records exist
    $stmt = $conn->prepare("DELETE FROM patients WHERE patient_id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        header("Location: patients_manage.php?msg=deleted");
    } else {
        header("Location: patients_manage.php?error=Cannot delete patient");
    }
    $stmt->close();
    exit;
}

include 'header.php';
include 'sidebar.php';

$query = "SELECT * FROM patients ORDER BY patient_id DESC";
$result = $conn->query($query);
$patients = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $patients[] = $row;
    }
}
?>

<style>
.modal-overlay {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0, 0, 0, 0.5);
    backdrop-filter: blur(5px);
    z-index: 9999;
    overflow-y: auto;
}

.modal-overlay.active {
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 20px;
}

.modal-container {
    background: white;
    max-width: 700px;
    width: 100%;
    border-radius: 8px;
    box-shadow: 0 10px 40px rgba(0,0,0,0.3);
    animation: slideDown 0.3s ease-out;
}

@keyframes slideDown {
    from {
        transform: translateY(-50px);
        opacity: 0;
    }
    to {
        transform: translateY(0);
        opacity: 1;
    }
}

.modal-header {
    padding: 20px 30px;
    border-bottom: 1px solid #e5e5e5;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.modal-header h2 {
    margin: 0;
    color: #333;
    font-size: 24px;
}

.modal-close {
    background: none;
    border: none;
    font-size: 28px;
    color: #999;
    cursor: pointer;
    padding: 0;
    width: 30px;
    height: 30px;
    line-height: 1;
}

.modal-close:hover {
    color: #333;
}

.modal-body {
    padding: 30px;
    max-height: 70vh;
    overflow-y: auto;
}

.form-row {
    display: flex;
    gap: 15px;
}

.form-group {
    margin-bottom: 20px;
    flex: 1;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    color: #333;
    font-weight: 500;
}

.form-group input,
.form-group textarea,
.form-group select {
    width: 100%;
    padding: 10px;
    border: 1px solid #ddd;
    border-radius: 4px;
    font-size: 14px;
}

.form-group textarea {
    min-height: 80px;
    resize: vertical;
}

.form-group input:focus,
.form-group textarea:focus,
.form-group select:focus {
    outline: none;
    border-color: #FF8C00;
}

.modal-footer {
    padding: 20px 30px;
    border-top: 1px solid #e5e5e5;
    display: flex;
    gap: 10px;
    justify-content: flex-end;
}

.btn-modal {
    padding: 10px 20px;
    border: none;
    border-radius: 4px;
    cursor: pointer;
    font-size: 14px;
}

.btn-modal-primary {
    background-color: #FF8C00;
    color: white;
}

.btn-modal-primary:hover {
    background-color: #E07B00;
}

.btn-modal-success {
    background-color: #00CED1;
    color: white;
}

.btn-modal-success:hover {
    background-color: #00B0B3;
}

.btn-modal-secondary {
    background-color: #A9A9A9;
    color: white;
}

.btn-modal-secondary:hover {
    background-color: #909090;
}

.alert-modal {
    padding: 12px;
    border-radius: 4px;
    margin-bottom: 20px;
}

.alert-modal.alert-danger {
    background-color: #f8d7da;
    color: #721c24;
    border: 1px solid #f5c6cb;
}
</style>

<div class="content-wrapper">
    <section class="content-header">
        <h1>
            Patients Management
            <small>Manage all patients</small>
        </h1>
        <ol class="breadcrumb">
            <li><a href="index.php"><i class="fa fa-dashboard"></i> Home</a></li>
            <li class="active">Patients</li>
        </ol>
    </section>

    <section class="content">
        <div class="row">
            <div class="col-xs-12">
                <div class="box box-primary">
                    <div class="box-header with-border">
                        <h3 class="box-title">All Patients</h3>
                        <div class="box-tools">
                            <button onclick="openAddModal()" class="btn btn-info btn-sm">
                                <i class="fa fa-plus"></i> Add Patient
                            </button>
                        </div>
                    </div>

                    <div class="box-body">
                        <?php if (isset($_GET['msg'])): ?>
                            <div class="alert alert-success alert-dismissible">
                                <button type="button" class="close" data-dismiss="alert">&times;</button>
                                <i class="fa fa-check"></i> Patient deleted successfully!
                            </div>
                        <?php endif; ?>

                        <?php if (isset($_GET['error'])): ?>
                            <div class="alert alert-danger alert-dismissible">
                                <button type="button" class="close" data-dismiss="alert">&times;</button>
                                <i class="fa fa-warning"></i> <?php echo htmlspecialchars($_GET['error']); ?>
                            </div>
                        <?php endif; ?>

                        <div class="table-responsive">
                            <table id="patientsTable" class="table table-hover table-bordered">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Name</th>
                                        <th>Gender</th>
                                        <th>DOB</th>
                                        <th>Phone</th>
                                        <th>Email</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (count($patients) > 0): ?>
                                        <?php foreach ($patients as $patient): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($patient['patient_id']); ?></td>
                                                <td><?php echo htmlspecialchars($patient['first_name'] . ' ' . $patient['last_name']); ?></td>
                                                <td><?php echo htmlspecialchars($patient['gender']); ?></td>
                                                <td><?php echo $patient['date_of_birth'] ? date('M d, Y', strtotime($patient['date_of_birth'])) : 'N/A'; ?></td>
                                                <td><?php echo htmlspecialchars($patient['phone']); ?></td>
                                                <td><?php echo htmlspecialchars($patient['email']); ?></td>
                                                <td class="text-nowrap">
                                                    <button onclick="openEditModal(<?php echo $patient['patient_id']; ?>)" class="btn btn-warning btn-xs">
                                                        <i class="fa fa-edit"></i> Edit
                                                    </button>
                                                    <a href="patients_manage.php?delete=<?php echo $patient['patient_id']; ?>" 
                                                        onclick="return confirm('Are you sure?')" 
                                                        class="btn btn-danger btn-xs">
                                                         <i class="fa fa-trash"></i> Delete
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="7" class="text-center">No patients found.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<!-- Add Modal -->
<div id="addModal" class="modal-overlay">
    <div class="modal-container">
        <div class="modal-header">
            <h2>Add New Patient</h2>
            <button class="modal-close" onclick="closeModal('addModal')">&times;</button>
        </div>
        <form id="addForm">
            <div class="modal-body">
                <div id="addError" class="alert-modal alert-danger" style="display: none;"></div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="add_first_name">First Name *</label>
                        <input type="text" id="add_first_name" name="first_name" required>
                    </div>
                    <div class="form-group">
                        <label for="add_last_name">Last Name *</label>
                        <input type="text" id="add_last_name" name="last_name" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="add_gender">Gender</label>
                        <select id="add_gender" name="gender">
                            <option value="">Select Gender</option>
                            <option value="Male">Male</option>
                            <option value="Female">Female</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="add_date_of_birth">Date of Birth</label>
                        <input type="date" id="add_date_of_birth" name="date_of_birth">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="add_phone">Phone</label>
                        <input type="text" id="add_phone" name="phone">
                    </div>
                    <div class="form-group">
                        <label for="add_email">Email</label>
                        <input type="email" id="add_email" name="email">
                    </div>
                </div>

                <div class="form-group">
                    <label for="add_address">Address</label>
                    <textarea id="add_address" name="address"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-modal btn-modal-secondary" onclick="closeModal('addModal')">Cancel</button>
                <button type="submit" class="btn-modal btn-modal-success">Add Patient</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Modal -->
<div id="editModal" class="modal-overlay">
    <div class="modal-container">
        <div class="modal-header">
            <h2>Edit Patient</h2>
            <button class="modal-close" onclick="closeModal('editModal')">&times;</button>
        </div>
        <form id="editForm">
            <input type="hidden" id="edit_id" name="patient_id">
            <div class="modal-body">
                <div id="editError" class="alert-modal alert-danger" style="display: none;"></div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="edit_first_name">First Name *</label>
                        <input type="text" id="edit_first_name" name="first_name" required>
                    </div>
                    <div class="form-group">
                        <label for="edit_last_name">Last Name *</label>
                        <input type="text" id="edit_last_name" name="last_name" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="edit_gender">Gender</label>
                        <select id="edit_gender" name="gender">
                            <option value="">Select Gender</option>
                            <option value="Male">Male</option>
                            <option value="Female">Female</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="edit_date_of_birth">Date of Birth</label>
                        <input type="date" id="edit_date_of_birth" name="date_of_birth">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="edit_phone">Phone</label>
                        <input type="text" id="edit_phone" name="phone">
                    </div>
                    <div class="form-group">
                        <label for="edit_email">Email</label>
                        <input type="email" id="edit_email" name="email">
                    </div>
                </div>

                <div class="form-group">
                    <label for="edit_address">Address</label>
                    <textarea id="edit_address" name="address"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-modal btn-modal-secondary" onclick="closeModal('editModal')">Cancel</button>
                <button type="submit" class="btn-modal btn-modal-primary">Update Patient</button>
            </div>
        </form>
    </div>
</div>

<script>
function openAddModal() {
    document.getElementById('addModal').classList.add('active');
    document.getElementById('addForm').reset();
    document.getElementById('addError').style.display = 'none';
}

function openEditModal(id) {
    fetch('patients_manage.php?get_patient=' + id)
        .then(response => response.json())
        .then(data => {
            document.getElementById('edit_id').value = data.patient_id;
            document.getElementById('edit_first_name').value = data.first_name;
            document.getElementById('edit_last_name').value = data.last_name;
            document.getElementById('edit_gender').value = data.gender || '';
            document.getElementById('edit_date_of_birth').value = data.date_of_birth || '';
            document.getElementById('edit_phone').value = data.phone || '';
            document.getElementById('edit_email').value = data.email || '';
            document.getElementById('edit_address').value = data.address || '';
            document.getElementById('editError').style.display = 'none';
            document.getElementById('editModal').classList.add('active');
        });
}

function closeModal(modalId) {
    document.getElementById(modalId).classList.remove('active');
}

document.querySelectorAll('.modal-overlay').forEach(overlay => {
    overlay.addEventListener('click', function(e) {
        if (e.target === this) {
            closeModal(this.id);
        }
    });
});

document.getElementById('addForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    formData.append('ajax', '1');
    formData.append('action', 'add');
    
    fetch('patients_manage.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            window.location.href = 'patients_manage.php';
        } else {
            document.getElementById('addError').innerHTML = data.message;
            document.getElementById('addError').style.display = 'block';
        }
    });
});

document.getElementById('editForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    formData.append('ajax', '1');
    formData.append('action', 'edit');
    
    fetch('patients_manage.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            window.location.href = 'patients_manage.php';
        } else {
            document.getElementById('editError').innerHTML = data.message;
            document.getElementById('editError').style.display = 'block';
        }
    });
});
</script>

<?php include 'footer.php'; ?>
<script>
$(document).ready(function() {
    if (!$.fn.DataTable.isDataTable('#patientsTable')) {
        $('#patientsTable').DataTable();
    }
});
</script>