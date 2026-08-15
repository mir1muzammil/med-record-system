<?php
$page_title = "Medical Records Management";
require_once 'db_connect.php';
require_once 'auth_check.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['ajax'])) {
    header('Content-Type: application/json');
    $response = ['success' => false, 'message' => ''];
    
    if ($_POST['action'] == 'add') {
        $patient_id = intval($_POST['patient_id']);
        $doctor_id = intval($_POST['doctor_id']);
        $visit_date = trim($_POST['visit_date']);
        $diagnosis = trim($_POST['diagnosis']);
        $notes = trim($_POST['notes']);
        
        if (empty($patient_id) || empty($doctor_id) || empty($visit_date)) {
            $response['message'] = 'Patient, doctor, and visit date are required';
            echo json_encode($response);
            exit;
        }
        
        $stmt = $conn->prepare("INSERT INTO medical_records (patient_id, doctor_id, visit_date, diagnosis, notes) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("iisss", $patient_id, $doctor_id, $visit_date, $diagnosis, $notes);
        
        if ($stmt->execute()) {
            $response['success'] = true;
            $response['message'] = 'Medical record added successfully';
        } else {
            $response['message'] = 'Error adding medical record: ' . $stmt->error;
        }
        $stmt->close();
    }
    
    if ($_POST['action'] == 'edit') {
        $record_id = intval($_POST['record_id']);
        $patient_id = intval($_POST['patient_id']);
        $doctor_id = intval($_POST['doctor_id']);
        $visit_date = trim($_POST['visit_date']);
        $diagnosis = trim($_POST['diagnosis']);
        $notes = trim($_POST['notes']);
        
        if (empty($patient_id) || empty($doctor_id) || empty($visit_date)) {
            $response['message'] = 'Patient, doctor, and visit date are required';
            echo json_encode($response);
            exit;
        }
        
        $stmt = $conn->prepare("UPDATE medical_records SET patient_id = ?, doctor_id = ?, visit_date = ?, diagnosis = ?, notes = ? WHERE record_id = ?");
        $stmt->bind_param("iisssi", $patient_id, $doctor_id, $visit_date, $diagnosis, $notes, $record_id);
        
        if ($stmt->execute()) {
            $response['success'] = true;
            $response['message'] = 'Medical record updated successfully';
        } else {
            $response['message'] = 'Error updating medical record: ' . $stmt->error;
        }
        $stmt->close();
    }
    
    echo json_encode($response);
    exit;
}

if (isset($_GET['get_record'])) {
    header('Content-Type: application/json');
    $id = intval($_GET['get_record']);
    $stmt = $conn->prepare("SELECT * FROM medical_records WHERE record_id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $record = $result->fetch_assoc();
    $stmt->close();
    echo json_encode($record);
    exit;
}

// Delete Medical Record Logic - FIXED VERSION
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    
    // Check if medical record has prescriptions
    $check_stmt = $conn->prepare("SELECT COUNT(*) as count FROM prescriptions WHERE record_id = ?");
    $check_stmt->bind_param("i", $id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    $row = $check_result->fetch_assoc();
    $check_stmt->close();
    
    if ($row['count'] > 0) {
        header("Location: medical_records_manage.php?error=Cannot delete medical record. This record has " . $row['count'] . " prescription(s). Please delete the prescriptions first.");
        exit;
    }
    
    // Proceed with deletion if no prescriptions exist
    $stmt = $conn->prepare("DELETE FROM medical_records WHERE record_id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        header("Location: medical_records_manage.php?msg=deleted");
    } else {
        header("Location: medical_records_manage.php?error=Cannot delete record. An error occurred.");
    }
    $stmt->close();
    exit;
}

include 'header.php';
include 'sidebar.php';

$query = "SELECT mr.*, CONCAT(p.first_name, ' ', p.last_name) as patient_name, CONCAT(d.first_name, ' ', d.last_name) as doctor_name 
          FROM medical_records mr 
          LEFT JOIN patients p ON mr.patient_id = p.patient_id 
          LEFT JOIN doctors d ON mr.doctor_id = d.doctor_id 
          ORDER BY mr.visit_date DESC";
$result = $conn->query($query);
$records = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $records[] = $row;
    }
}

$patients = $conn->query("SELECT patient_id, CONCAT(first_name, ' ', last_name) as full_name FROM patients ORDER BY first_name")->fetch_all(MYSQLI_ASSOC);
$doctors = $conn->query("SELECT doctor_id, CONCAT(first_name, ' ', last_name) as full_name FROM doctors ORDER BY first_name")->fetch_all(MYSQLI_ASSOC);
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
.form-group{margin-bottom:20px}
.form-group label{display:block;margin-bottom:8px;color:#333;font-weight:500}
.form-group input,.form-group textarea,.form-group select{width:100%;padding:10px;border:1px solid #ddd;border-radius:4px;font-size:14px}
.form-group textarea{min-height:100px;resize:vertical}
.form-group input:focus,.form-group textarea:focus,.form-group select:focus{outline:none;border-color:#FF8C00}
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
        <h1>Medical Records Management <small>Manage all medical records</small></h1>
        <ol class="breadcrumb">
            <li><a href="index.php"><i class="fa fa-dashboard"></i> Home</a></li>
            <li class="active">Medical Records</li>
        </ol>
    </section>

    <section class="content">
        <div class="row">
            <div class="col-xs-12">
                <div class="box box-primary">
                    <div class="box-header with-border">
                        <h3 class="box-title">All Medical Records</h3>
                        <div class="box-tools">
                            <button onclick="openAddModal()" class="btn btn-info btn-sm">
                                <i class="fa fa-plus"></i> Add Record
                            </button>
                        </div>
                    </div>

                    <div class="box-body">
                        <?php if (isset($_GET['msg'])): ?>
                            <div class="alert alert-success alert-dismissible">
                                <button type="button" class="close" data-dismiss="alert">&times;</button>
                                <i class="fa fa-check"></i> Record deleted successfully!
                            </div>
                        <?php endif; ?>

                        <?php if (isset($_GET['error'])): ?>
                            <div class="alert alert-danger alert-dismissible">
                                <button type="button" class="close" data-dismiss="alert">&times;</button>
                                <i class="fa fa-warning"></i> <?php echo htmlspecialchars($_GET['error']); ?>
                            </div>
                        <?php endif; ?>

                        <div class="table-responsive">
                            <table id="medicalrecordsTable" class="table table-hover table-bordered">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Patient</th>
                                        <th>Doctor</th>
                                        <th>Visit Date</th>
                                        <th>Diagnosis</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (count($records) > 0): ?>
                                        <?php foreach ($records as $rec): ?>
                                            <tr>
                                                <td><?php echo $rec['record_id']; ?></td>
                                                <td><?php echo htmlspecialchars($rec['patient_name']); ?></td>
                                                <td><?php echo htmlspecialchars($rec['doctor_name']); ?></td>
                                                <td><?php echo date('M d, Y', strtotime($rec['visit_date'])); ?></td>
                                                <td><?php echo htmlspecialchars(substr($rec['diagnosis'], 0, 50)) . '...'; ?></td>
                                                <td class="text-nowrap">
                                                    <button onclick="openEditModal(<?php echo $rec['record_id']; ?>)" class="btn btn-warning btn-xs">
                                                        <i class="fa fa-edit"></i> Edit
                                                    </button>
                                                    <a href="medical_records_manage.php?delete=<?php echo $rec['record_id']; ?>" 
                                                        onclick="return confirm('Are you sure?')" 
                                                        class="btn btn-danger btn-xs">
                                                         <i class="fa fa-trash"></i> Delete
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr><td colspan="6" class="text-center">No records found.</td></tr>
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

<!-- Add Medical Record Modal -->
<div id="addModal" class="modal-overlay">
    <div class="modal-container">
        <div class="modal-header">
            <h2>Add Medical Record</h2>
            <button class="modal-close" onclick="closeModal('addModal')">&times;</button>
        </div>
        <form id="addForm">
            <div class="modal-body">
                <div id="addError" class="alert-modal alert-danger" style="display:none;"></div>
                
                <div class="form-group">
                    <label>Patient *</label>
                    <select name="patient_id" required>
                        <option value="">Select Patient</option>
                        <?php foreach($patients as $p): ?>
                            <option value="<?php echo $p['patient_id']; ?>"><?php echo htmlspecialchars($p['full_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Doctor *</label>
                    <select name="doctor_id" required>
                        <option value="">Select Doctor</option>
                        <?php foreach($doctors as $d): ?>
                            <option value="<?php echo $d['doctor_id']; ?>"><?php echo htmlspecialchars($d['full_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Visit Date *</label>
                    <input type="date" name="visit_date" required>
                </div>
                
                <div class="form-group">
                    <label>Diagnosis</label>
                    <textarea name="diagnosis" placeholder="Enter diagnosis details"></textarea>
                </div>
                
                <div class="form-group">
                    <label>Notes</label>
                    <textarea name="notes" placeholder="Additional notes"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-modal btn-modal-secondary" onclick="closeModal('addModal')">Cancel</button>
                <button type="submit" class="btn-modal btn-modal-success">Add Record</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Medical Record Modal -->
<div id="editModal" class="modal-overlay">
    <div class="modal-container">
        <div class="modal-header">
            <h2>Edit Medical Record</h2>
            <button class="modal-close" onclick="closeModal('editModal')">&times;</button>
        </div>
        <form id="editForm">
            <input type="hidden" id="edit_record_id" name="record_id">
            <div class="modal-body">
                <div id="editError" class="alert-modal alert-danger" style="display:none;"></div>
                
                <div class="form-group">
                    <label>Patient *</label>
                    <select id="edit_patient_id" name="patient_id" required>
                        <option value="">Select Patient</option>
                        <?php foreach($patients as $p): ?>
                            <option value="<?php echo $p['patient_id']; ?>"><?php echo htmlspecialchars($p['full_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Doctor *</label>
                    <select id="edit_doctor_id" name="doctor_id" required>
                        <option value="">Select Doctor</option>
                        <?php foreach($doctors as $d): ?>
                            <option value="<?php echo $d['doctor_id']; ?>"><?php echo htmlspecialchars($d['full_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Visit Date *</label>
                    <input type="date" id="edit_visit_date" name="visit_date" required>
                </div>
                
                <div class="form-group">
                    <label>Diagnosis</label>
                    <textarea id="edit_diagnosis" name="diagnosis" placeholder="Enter diagnosis details"></textarea>
                </div>
                
                <div class="form-group">
                    <label>Notes</label>
                    <textarea id="edit_notes" name="notes" placeholder="Additional notes"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-modal btn-modal-secondary" onclick="closeModal('editModal')">Cancel</button>
                <button type="submit" class="btn-modal btn-modal-primary">Update Record</button>
            </div>
        </form>
    </div>
</div>

<?php include 'footer.php'; ?>

<script>
$(document).ready(function() {
    // Initialize DataTables
    if (!$.fn.DataTable.isDataTable('#medicalrecordsTable')) {
        $('#medicalrecordsTable').DataTable({
            "order": [[3, "desc"]] // Sort by visit date descending
        });
    }
});

// Modal Functions
function openAddModal() {
    document.getElementById('addModal').classList.add('active');
    document.getElementById('addForm').reset();
    document.getElementById('addError').style.display = 'none';
}

function openEditModal(id) {
    fetch('medical_records_manage.php?get_record=' + id)
        .then(response => {
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            return response.json();
        })
        .then(data => {
            if (data) {
                document.getElementById('edit_record_id').value = data.record_id;
                document.getElementById('edit_patient_id').value = data.patient_id;
                document.getElementById('edit_doctor_id').value = data.doctor_id;
                document.getElementById('edit_visit_date').value = data.visit_date;
                document.getElementById('edit_diagnosis').value = data.diagnosis || '';
                document.getElementById('edit_notes').value = data.notes || '';
                document.getElementById('editError').style.display = 'none';
                document.getElementById('editModal').classList.add('active');
            }
        })
        .catch(error => {
            console.error('Error fetching record:', error);
            alert('Error loading record data. Please try again.');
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

// Add Form Submit
document.getElementById('addForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    formData.append('ajax', '1');
    formData.append('action', 'add');
    
    fetch('medical_records_manage.php', {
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
            window.location.href = 'medical_records_manage.php';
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

// Edit Form Submit
document.getElementById('editForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    formData.append('ajax', '1');
    formData.append('action', 'edit');
    
    fetch('medical_records_manage.php', {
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
            window.location.href = 'medical_records_manage.php';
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