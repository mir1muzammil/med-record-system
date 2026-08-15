<?php
$page_title = "Doctors Management";
require_once 'db_connect.php';

// --- PHP Backend Logic for Doctors Management ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['ajax'])) {
    header('Content-Type: application/json');
    $response = ['success' => false, 'message' => ''];
    
    // Add Doctor Logic
    if ($_POST['action'] == 'add') {
        $first_name = trim($_POST['first_name']);
        $last_name = trim($_POST['last_name']);
        $specialization = trim($_POST['specialization']);
        $phone = trim($_POST['phone']);
        $email = trim($_POST['email']);
        
        if (empty($first_name) || empty($last_name) || empty($specialization) || empty($phone) || empty($email)) {
            $response['message'] = 'All fields are required';
            echo json_encode($response);
            exit;
        }
        
        $stmt = $conn->prepare("INSERT INTO doctors (first_name, last_name, specialization, phone, email) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssss", $first_name, $last_name, $specialization, $phone, $email);
        
        if ($stmt->execute()) {
            $response['success'] = true;
            $response['message'] = 'Doctor added successfully';
        } else {
            $response['message'] = 'Error adding doctor: ' . $conn->error;
        }
        $stmt->close();
    }
    
    // Edit Doctor Logic
    if ($_POST['action'] == 'edit') {
        $doctor_id = intval($_POST['doctor_id']);
        $first_name = trim($_POST['first_name']);
        $last_name = trim($_POST['last_name']);
        $specialization = trim($_POST['specialization']);
        $phone = trim($_POST['phone']);
        $email = trim($_POST['email']);
        
        if (empty($first_name) || empty($last_name) || empty($specialization) || empty($phone) || empty($email)) {
            $response['message'] = 'All fields are required';
            echo json_encode($response);
            exit;
        }
        
        $stmt = $conn->prepare("UPDATE doctors SET first_name = ?, last_name = ?, specialization = ?, phone = ?, email = ? WHERE doctor_id = ?");
        $stmt->bind_param("sssssi", $first_name, $last_name, $specialization, $phone, $email, $doctor_id);
        
        if ($stmt->execute()) {
            $response['success'] = true;
            $response['message'] = 'Doctor updated successfully';
        } else {
            $response['message'] = 'Error updating doctor: ' . $conn->error;
        }
        $stmt->close();
    }
    
    echo json_encode($response);
    exit;
}

// Fetch Single Doctor Data for Edit Modal
if (isset($_GET['get_doctor'])) {
    header('Content-Type: application/json');
    $id = intval($_GET['get_doctor']);
    $stmt = $conn->prepare("SELECT * FROM doctors WHERE doctor_id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $doctor = $result->fetch_assoc();
    $stmt->close();
    echo json_encode($doctor);
    exit;
}

// Delete Doctor Logic - FIXED VERSION
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    
    // Check if doctor has medical records
    $check_stmt = $conn->prepare("SELECT COUNT(*) as count FROM medical_records WHERE doctor_id = ?");
    $check_stmt->bind_param("i", $id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    $row = $check_result->fetch_assoc();
    $check_stmt->close();
    
    if ($row['count'] > 0) {
        header("Location: doctors_manage.php?error=Cannot delete doctor. This doctor has " . $row['count'] . " medical record(s). Please reassign or delete the medical records first.");
        exit;
    }
    
    // Proceed with deletion if no medical records exist
    $stmt = $conn->prepare("DELETE FROM doctors WHERE doctor_id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        header("Location: doctors_manage.php?msg=deleted");
    } else {
        header("Location: doctors_manage.php?error=Cannot delete doctor. An error occurred.");
    }
    $stmt->close();
    exit;
}

include 'header.php';
include 'sidebar.php';

// --- Fetch All Doctors for Display Table ---
$query = "SELECT * FROM doctors ORDER BY last_name ASC";
$result = $conn->query($query);
$doctors = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $doctors[] = $row;
    }
}
?>

<style>
.modal-overlay{display:none;position:fixed;top:0;left:0;width:100%;height:100%;background-color:rgba(0,0,0,0.5);backdrop-filter:blur(5px);z-index:9999;overflow-y:auto}
.modal-overlay.active{display:flex;align-items:center;justify-content:center;padding:20px}
.modal-container{background:white;max-width:700px;width:100%;border-radius:8px;box-shadow:0 10px 40px rgba(0,0,0,0.3);animation:slideDown 0.3s ease-out}
@keyframes slideDown{from{transform:translateY(-50px);opacity:0}to{transform:translateY(0);opacity:1}}
.modal-header{padding:20px 30px;border-bottom:1px solid #e5e5e5;display:flex;justify-content:space-between;align-items:center}
.modal-header h2{margin:0;color:#333;font-size:24px}
.modal-close{background:none;border:none;font-size:28px;color:#999;cursor:pointer;padding:0;width:30px;height:30px;line-height:1}
.modal-close:hover{color:#333}
.modal-body{padding:30px;max-height:70vh;overflow-y:auto}
.form-row{display:flex;gap:15px}
.form-group{margin-bottom:20px;flex:1}
.form-group label{display:block;margin-bottom:8px;color:#333;font-weight:500}
.form-group input,.form-group select{width:100%;padding:10px;border:1px solid #ddd;border-radius:4px;font-size:14px}
.form-group input:focus,.form-group select:focus{outline:none;border-color:#FF8C00}
.modal-footer{padding:20px 30px;border-top:1px solid #e5e5e5;display:flex;gap:10px;justify-content:flex-end}
.btn-modal{padding:10px 20px;border:none;border-radius:4px;cursor:pointer;font-size:14px}
.btn-modal-primary{background-color:#FF8C00;color:white}
.btn-modal-primary:hover{background-color:#E07B00}
.btn-modal-success{background-color:#00CED1;color:white}
.btn-modal-success:hover{background-color:#00B0B3}
.btn-modal-secondary{background-color:#A9A9A9;color:white}
.btn-modal-secondary:hover{background-color:#909090}
.alert-modal{padding:12px;border-radius:4px;margin-bottom:20px}
.alert-modal.alert-danger{background-color:#f8d7da;color:#721c24;border:1px solid #f5c6cb}
</style>

<div class="content-wrapper">
    <section class="content-header">
        <h1>Doctors Management <small>Manage all doctors</small></h1>
        <ol class="breadcrumb">
            <li><a href="index.php"><i class="fa fa-dashboard"></i> Home</a></li>
            <li class="active">Doctors</li>
        </ol>
    </section>

    <section class="content">
        <div class="row">
            <div class="col-xs-12">
                <div class="box box-primary">
                    <div class="box-header with-border">
                        <h3 class="box-title">All Doctors</h3>
                        <div class="box-tools">
                            <button onclick="openAddModal()" class="btn btn-info btn-sm">
                                <i class="fa fa-plus"></i> Add New Doctor
                            </button>
                        </div>
                    </div>

                    <div class="box-body">
                        <?php if (isset($_GET['msg']) && $_GET['msg'] == 'deleted'): ?>
                            <div class="alert alert-success alert-dismissible">
                                <button type="button" class="close" data-dismiss="alert">&times;</button>
                                <i class="fa fa-check"></i> Doctor deleted successfully!
                            </div>
                        <?php elseif (isset($_GET['error'])): ?>
                             <div class="alert alert-danger alert-dismissible">
                                <button type="button" class="close" data-dismiss="alert">&times;</button>
                                <i class="fa fa-ban"></i> <?php echo htmlspecialchars($_GET['error']); ?>
                            </div>
                        <?php endif; ?>

                        <div class="table-responsive">
                            <table id="doctorsTable" class="table table-bordered table-hover">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Name</th>
                                        <th>Specialization</th>
                                        <th>Phone</th>
                                        <th>Email</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (count($doctors) > 0): ?>
                                        <?php foreach ($doctors as $doc): ?>
                                            <tr>
                                                <td><?php echo $doc['doctor_id']; ?></td>
                                                <td><?php echo htmlspecialchars($doc['first_name'] . ' ' . $doc['last_name']); ?></td>
                                                <td><?php echo htmlspecialchars($doc['specialization']); ?></td>
                                                <td><?php echo htmlspecialchars($doc['phone']); ?></td>
                                                <td><?php echo htmlspecialchars($doc['email']); ?></td>
                                                <td class="text-nowrap">
                                                    <button onclick="openEditModal(<?php echo $doc['doctor_id']; ?>)" class="btn btn-warning btn-xs">
                                                        <i class="fa fa-edit"></i> Edit
                                                    </button>
                                                    <a href="doctors_manage.php?delete=<?php echo $doc['doctor_id']; ?>" 
                                                        onclick="return confirm('Are you sure you want to delete Dr. <?php echo htmlspecialchars($doc['last_name']); ?>?')" 
                                                        class="btn btn-danger btn-xs">
                                                        <i class="fa fa-trash"></i> Delete
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr><td colspan="6" class="text-center">No doctors found.</td></tr>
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

<!-- Add Doctor Modal -->
<div id="addModal" class="modal-overlay">
    <div class="modal-container">
        <div class="modal-header">
            <h2>Add New Doctor</h2>
            <button class="modal-close" onclick="closeModal('addModal')">&times;</button>
        </div>
        <form id="addForm">
            <div class="modal-body">
                <div id="addError" class="alert-modal alert-danger" style="display:none;"></div>
                <div class="form-row">
                    <div class="form-group">
                        <label>First Name *</label>
                        <input type="text" name="first_name" required>
                    </div>
                    <div class="form-group">
                        <label>Last Name *</label>
                        <input type="text" name="last_name" required>
                    </div>
                </div>
                <div class="form-group">
                    <label>Specialization *</label>
                    <input type="text" name="specialization" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Phone *</label>
                        <input type="text" name="phone" required>
                    </div>
                    <div class="form-group">
                        <label>Email *</label>
                        <input type="email" name="email" required>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-modal btn-modal-secondary" onclick="closeModal('addModal')">Cancel</button>
                <button type="submit" class="btn-modal btn-modal-success">Add Doctor</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Doctor Modal -->
<div id="editModal" class="modal-overlay">
    <div class="modal-container">
        <div class="modal-header">
            <h2>Edit Doctor</h2>
            <button class="modal-close" onclick="closeModal('editModal')">&times;</button>
        </div>
        <form id="editForm">
            <input type="hidden" id="edit_id" name="doctor_id">
            <div class="modal-body">
                <div id="editError" class="alert-modal alert-danger" style="display:none;"></div>
                <div class="form-row">
                    <div class="form-group">
                        <label>First Name *</label>
                        <input type="text" id="edit_first_name" name="first_name" required>
                    </div>
                    <div class="form-group">
                        <label>Last Name *</label>
                        <input type="text" id="edit_last_name" name="last_name" required>
                    </div>
                </div>
                <div class="form-group">
                    <label>Specialization *</label>
                    <input type="text" id="edit_specialization" name="specialization" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Phone *</label>
                        <input type="text" id="edit_phone" name="phone" required>
                    </div>
                    <div class="form-group">
                        <label>Email *</label>
                        <input type="email" id="edit_email" name="email" required>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-modal btn-modal-secondary" onclick="closeModal('editModal')">Cancel</button>
                <button type="submit" class="btn-modal btn-modal-primary">Update Doctor</button>
            </div>
        </form>
    </div>
</div>

<?php include 'footer.php'; ?>

<script>
// Initialize DataTables only once
$(document).ready(function() {
    if (!$.fn.DataTable.isDataTable('#doctorsTable')) {
        $('#doctorsTable').DataTable({
            "pageLength": 10,
            "order": [[1, "asc"]]
        });
    }
});

// Modal functions
function openAddModal() {
    document.getElementById('addModal').classList.add('active');
    document.getElementById('addForm').reset();
    document.getElementById('addError').style.display = 'none';
}

function openEditModal(id) {
    fetch('doctors_manage.php?get_doctor=' + id)
        .then(response => {
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            return response.json();
        })
        .then(data => {
            if (data) {
                document.getElementById('edit_id').value = data.doctor_id;
                document.getElementById('edit_first_name').value = data.first_name;
                document.getElementById('edit_last_name').value = data.last_name;
                document.getElementById('edit_specialization').value = data.specialization;
                document.getElementById('edit_phone').value = data.phone;
                document.getElementById('edit_email').value = data.email;
                document.getElementById('editError').style.display = 'none';
                document.getElementById('editModal').classList.add('active');
            }
        })
        .catch(error => {
            console.error('Error fetching doctor data:', error);
            alert('Error loading doctor data. Please try again.');
        });
}

function closeModal(id) {
    document.getElementById(id).classList.remove('active');
}

// Close modal when clicking outside
document.querySelectorAll('.modal-overlay').forEach(overlay => {
    overlay.addEventListener('click', function(e) {
        if (e.target === this) {
            closeModal(this.id);
        }
    });
});

// AJAX for Add Doctor
document.getElementById('addForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    formData.append('ajax', '1');
    formData.append('action', 'add');
    
    fetch('doctors_manage.php', {
        method: 'POST',
        body: formData
    })
    .then(response => {
        if (!response.ok) {
            throw new Error('Network response was not ok');
        }
        return response.json();
    })
    .then(data => {
        if (data.success) {
            window.location.href = 'doctors_manage.php';
        } else {
            document.getElementById('addError').innerHTML = data.message;
            document.getElementById('addError').style.display = 'block';
        }
    })
    .catch(error => {
        console.error('Error:', error);
        document.getElementById('addError').innerHTML = 'An error occurred. Please try again.';
        document.getElementById('addError').style.display = 'block';
    });
});

// AJAX for Edit Doctor
document.getElementById('editForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    formData.append('ajax', '1');
    formData.append('action', 'edit');
    
    fetch('doctors_manage.php', {
        method: 'POST',
        body: formData
    })
    .then(response => {
        if (!response.ok) {
            throw new Error('Network response was not ok');
        }
        return response.json();
    })
    .then(data => {
        if (data.success) {
            window.location.href = 'doctors_manage.php';
        } else {
            document.getElementById('editError').innerHTML = data.message;
            document.getElementById('editError').style.display = 'block';
        }
    })
    .catch(error => {
        console.error('Error:', error);
        document.getElementById('editError').innerHTML = 'An error occurred. Please try again.';
        document.getElementById('editError').style.display = 'block';
    });
});
</script>