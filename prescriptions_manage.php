<?php
$page_title = "Prescriptions Management";
require_once 'db_connect.php';
require_once 'auth_check.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['ajax'])) {
    header('Content-Type: application/json');
    $response = ['success' => false, 'message' => ''];
    
    if ($_POST['action'] == 'add') {
        $record_id = intval($_POST['record_id']);
        $medicine_id = intval($_POST['medicine_id']);
        $dosage = trim($_POST['dosage']);
        $duration = trim($_POST['duration']);
        
        if (empty($record_id) || empty($medicine_id)) {
            $response['message'] = 'Medical record and medicine are required';
            echo json_encode($response);
            exit;
        }
        
        $stmt = $conn->prepare("INSERT INTO prescriptions (record_id, medicine_id, dosage, duration) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("iiss", $record_id, $medicine_id, $dosage, $duration);
        
        if ($stmt->execute()) {
            $response['success'] = true;
            $response['message'] = 'Prescription added successfully';
        } else {
            $response['message'] = 'Error adding prescription';
        }
        $stmt->close();
    }
    
    if ($_POST['action'] == 'edit') {
        $prescription_id = intval($_POST['prescription_id']);
        $record_id = intval($_POST['record_id']);
        $medicine_id = intval($_POST['medicine_id']);
        $dosage = trim($_POST['dosage']);
        $duration = trim($_POST['duration']);
        
        if (empty($record_id) || empty($medicine_id)) {
            $response['message'] = 'Medical record and medicine are required';
            echo json_encode($response);
            exit;
        }
        
        $stmt = $conn->prepare("UPDATE prescriptions SET record_id = ?, medicine_id = ?, dosage = ?, duration = ? WHERE prescription_id = ?");
        $stmt->bind_param("iissi", $record_id, $medicine_id, $dosage, $duration, $prescription_id);
        
        if ($stmt->execute()) {
            $response['success'] = true;
            $response['message'] = 'Prescription updated successfully';
        } else {
            $response['message'] = 'Error updating prescription';
        }
        $stmt->close();
    }
    
    echo json_encode($response);
    exit;
}

if (isset($_GET['get_prescription'])) {
    header('Content-Type: application/json');
    $id = intval($_GET['get_prescription']);
    $stmt = $conn->prepare("SELECT * FROM prescriptions WHERE prescription_id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $prescription = $result->fetch_assoc();
    $stmt->close();
    echo json_encode($prescription);
    exit;
}

if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM prescriptions WHERE prescription_id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        header("Location: prescriptions_manage.php?msg=deleted");
    } else {
        header("Location: prescriptions_manage.php?error=Cannot delete prescription");
    }
    $stmt->close();
    exit;
}

include 'header.php';
include 'sidebar.php';

$query = "SELECT pr.*, CONCAT(p.first_name, ' ', p.last_name, ' (', mr.visit_date, ')') as record_display, m.medicine_name 
          FROM prescriptions pr 
          LEFT JOIN medical_records mr ON pr.record_id = mr.record_id 
          LEFT JOIN patients p ON mr.patient_id = p.patient_id 
          LEFT JOIN medicines m ON pr.medicine_id = m.medicine_id 
          ORDER BY pr.prescription_id DESC";
$result = $conn->query($query);
$prescriptions = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $prescriptions[] = $row;
    }
}

$records = $conn->query("SELECT mr.record_id, CONCAT(p.first_name, ' ', p.last_name, ' - ', mr.visit_date) as record_display FROM medical_records mr JOIN patients p ON mr.patient_id = p.patient_id ORDER BY mr.visit_date DESC")->fetch_all(MYSQLI_ASSOC);
$medicines = $conn->query("SELECT medicine_id, medicine_name FROM medicines ORDER BY medicine_name")->fetch_all(MYSQLI_ASSOC);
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
        <h1>Prescriptions Management <small>Manage all prescriptions</small></h1>
        <ol class="breadcrumb">
            <li><a href="index.php"><i class="fa fa-dashboard"></i> Home</a></li>
            <li class="active">Prescriptions</li>
        </ol>
    </section>

    <section class="content">
        <div class="row">
            <div class="col-xs-12">
                <div class="box box-primary">
                    <div class="box-header with-border">
                        <h3 class="box-title">All Prescriptions</h3>
                        <div class="box-tools">
                            <button onclick="openAddModal()" class="btn btn-info btn-sm">
                                <i class="fa fa-plus"></i> Add Prescription
                            </button>
                        </div>
                    </div>

                    <div class="box-body">
                        <?php if (isset($_GET['msg'])): ?>
                            <div class="alert alert-success alert-dismissible">
                                <button type="button" class="close" data-dismiss="alert">&times;</button>
                                <i class="fa fa-check"></i> Prescription deleted successfully!
                            </div>
                        <?php endif; ?>

                        <div class="table-responsive">
                            <table id="prescriptionsTable" class="table table-bordered table-hover">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Patient & Visit</th>
                                        <th>Medicine</th>
                                        <th>Dosage</th>
                                        <th>Duration</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (count($prescriptions) > 0): ?>
                                        <?php foreach ($prescriptions as $pr): ?>
                                            <tr>
                                                <td><?php echo $pr['prescription_id']; ?></td>
                                                <td><?php echo htmlspecialchars($pr['record_display']); ?></td>
                                                <td><?php echo htmlspecialchars($pr['medicine_name']); ?></td>
                                                <td><?php echo htmlspecialchars($pr['dosage']); ?></td>
                                                <td><?php echo htmlspecialchars($pr['duration']); ?></td>
                                                <td class="text-nowrap">
                                                    <button onclick="openEditModal(<?php echo $pr['prescription_id']; ?>)" class="btn btn-warning btn-xs">
                                                        <i class="fa fa-edit"></i> Edit
                                                    </button>
                                                    <a href="prescriptions_manage.php?delete=<?php echo $pr['prescription_id']; ?>" 
                                                        onclick="return confirm('Are you sure?')" 
                                                        class="btn btn-danger btn-xs">
                                                         <i class="fa fa-trash"></i> Delete
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr><td colspan="6" class="text-center">No prescriptions found.</td></tr>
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

<div id="addModal" class="modal-overlay">
    <div class="modal-container">
        <div class="modal-header">
            <h2>Add Prescription</h2>
            <button class="modal-close" onclick="closeModal('addModal')">&times;</button>
        </div>
        <form id="addForm">
            <div class="modal-body">
                <div id="addError" class="alert-modal alert-danger" style="display:none;"></div>
                <div class="form-group">
                    <label>Medical Record *</label>
                    <select name="record_id" required>
                        <option value="">Select Record</option>
                        <?php foreach($records as $r): ?>
                            <option value="<?php echo $r['record_id']; ?>"><?php echo htmlspecialchars($r['record_display']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Medicine *</label>
                    <select name="medicine_id" required>
                        <option value="">Select Medicine</option>
                        <?php foreach($medicines as $m): ?>
                            <option value="<?php echo $m['medicine_id']; ?>"><?php echo htmlspecialchars($m['medicine_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Dosage</label>
                    <input type="text" name="dosage" placeholder="e.g., 500mg twice daily">
                </div>
                <div class="form-group">
                    <label>Duration</label>
                    <input type="text" name="duration" placeholder="e.g., 7 days">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-modal btn-modal-secondary" onclick="closeModal('addModal')">Cancel</button>
                <button type="submit" class="btn-modal btn-modal-success">Add Prescription</button>
            </div>
        </form>
    </div>
</div>

<div id="editModal" class="modal-overlay">
    <div class="modal-container">
        <div class="modal-header">
            <h2>Edit Prescription</h2>
            <button class="modal-close" onclick="closeModal('editModal')">&times;</button>
        </div>
        <form id="editForm">
            <input type="hidden" id="edit_id" name="prescription_id">
            <div class="modal-body">
                <div id="editError" class="alert-modal alert-danger" style="display:none;"></div>
                <div class="form-group">
                    <label>Medical Record *</label>
                    <select id="edit_record_id" name="record_id" required>
                        <option value="">Select Record</option>
                        <?php foreach($records as $r): ?>
                            <option value="<?php echo $r['record_id']; ?>"><?php echo htmlspecialchars($r['record_display']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Medicine *</label>
                    <select id="edit_medicine_id" name="medicine_id" required>
                        <option value="">Select Medicine</option>
                        <?php foreach($medicines as $m): ?>
                            <option value="<?php echo $m['medicine_id']; ?>"><?php echo htmlspecialchars($m['medicine_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Dosage</label>
                    <input type="text" id="edit_dosage" name="dosage">
                </div>
                <div class="form-group">
                    <label>Duration</label>
                    <input type="text" id="edit_duration" name="duration">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-modal btn-modal-secondary" onclick="closeModal('editModal')">Cancel</button>
                <button type="submit" class="btn-modal btn-modal-primary">Update Prescription</button>
            </div>
        </form>
    </div>
</div>

<script>
function openAddModal(){document.getElementById('addModal').classList.add('active');document.getElementById('addForm').reset();document.getElementById('addError').style.display='none'}
function openEditModal(id){fetch('prescriptions_manage.php?get_prescription='+id).then(r=>r.json()).then(d=>{document.getElementById('edit_id').value=d.prescription_id;document.getElementById('edit_record_id').value=d.record_id;document.getElementById('edit_medicine_id').value=d.medicine_id;document.getElementById('edit_dosage').value=d.dosage||'';document.getElementById('edit_duration').value=d.duration||'';document.getElementById('editError').style.display='none';document.getElementById('editModal').classList.add('active')})}
function closeModal(id){document.getElementById(id).classList.remove('active')}
document.querySelectorAll('.modal-overlay').forEach(o=>o.addEventListener('click',function(e){if(e.target===this)closeModal(this.id)}));
document.getElementById('addForm').addEventListener('submit',function(e){e.preventDefault();const fd=new FormData(this);fd.append('ajax','1');fd.append('action','add');fetch('prescriptions_manage.php',{method:'POST',body:fd}).then(r=>r.json()).then(d=>{if(d.success){window.location.href='prescriptions_manage.php'}else{document.getElementById('addError').innerHTML=d.message;document.getElementById('addError').style.display='block'}})});
document.getElementById('editForm').addEventListener('submit',function(e){e.preventDefault();const fd=new FormData(this);fd.append('ajax','1');fd.append('action','edit');fetch('prescriptions_manage.php',{method:'POST',body:fd}).then(r=>r.json()).then(d=>{if(d.success){window.location.href='prescriptions_manage.php'}else{document.getElementById('editError').innerHTML=d.message;document.getElementById('editError').style.display='block'}})});
</script>

<?php include 'footer.php'; ?>>
            </div>
        </div>
    </section>
</div>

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
                    <textarea name="diagnosis"></textarea>
                </div>
                <div class="form-group">
                    <label>Notes</label>
                    <textarea name="notes"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-modal btn-modal-secondary" onclick="closeModal('addModal')">Cancel</button>
                <button type="submit" class="btn-modal btn-modal-success">Add Record</button>
            </div>
        </form>
    </div>
</div>

<div id="editModal" class="modal-overlay">
    <div class="modal-container">
        <div class="modal-header">
            <h2>Edit Medical Record</h2>
            <button class="modal-close" onclick="closeModal('editModal')">&times;</button>
        </div>
        <form id="editForm">
            <input type="hidden" id="edit_id" name="record_id">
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
                    <textarea id="edit_diagnosis" name="diagnosis"></textarea>
                </div>
                <div class="form-group">
                    <label>Notes</label>
                    <textarea id="edit_notes" name="notes"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-modal btn-modal-secondary" onclick="closeModal('editModal')">Cancel</button>
                <button type="submit" class="btn-modal btn-modal-primary">Update Record</button>
            </div>
        </form>
    </div>
</div>

<script>
function openAddModal(){
    document.getElementById('addModal').classList.add('active');
    document.getElementById('addForm').reset();
    document.getElementById('addError').style.display='none';
}

function openEditModal(id){
    fetch('prescriptions_manage.php?get_prescription='+id)
        .then(r=>r.json())
        .then(d=>{
            document.getElementById('edit_id').value=d.prescription_id;
            document.getElementById('edit_record_id').value=d.record_id;
            document.getElementById('edit_medicine_id').value=d.medicine_id;
            document.getElementById('edit_dosage').value=d.dosage||'';
            document.getElementById('edit_duration').value=d.duration||'';
            document.getElementById('editError').style.display='none';
            document.getElementById('editModal').classList.add('active');
        });
}

function closeModal(id){
    document.getElementById(id).classList.remove('active');
}

document.querySelectorAll('.modal-overlay').forEach(o=>o.addEventListener('click',function(e){
    if(e.target===this)closeModal(this.id);
}));

document.getElementById('addForm').addEventListener('submit',function(e){
    e.preventDefault();
    const fd=new FormData(this);
    fd.append('ajax','1');
    fd.append('action','add');
    fetch('prescriptions_manage.php',{method:'POST',body:fd})
        .then(r=>r.json())
        .then(d=>{
            if(d.success){
                window.location.href='prescriptions_manage.php';
            }else{
                document.getElementById('addError').innerHTML=d.message;
                document.getElementById('addError').style.display='block';
            }
        });
});

document.getElementById('editForm').addEventListener('submit',function(e){
    e.preventDefault();
    const fd=new FormData(this);
    fd.append('ajax','1');
    fd.append('action','edit');
    fetch('prescriptions_manage.php',{method:'POST',body:fd})
        .then(r=>r.json())
        .then(d=>{
            if(d.success){
                window.location.href='prescriptions_manage.php';
            }else{
                document.getElementById('editError').innerHTML=d.message;
                document.getElementById('editError').style.display='block';
            }
        });
});

// Initialize DataTable and attach event handlers
$(document).ready(function() {
    if (!$.fn.DataTable.isDataTable('#prescriptionsTable')) {
        $('#prescriptionsTable').DataTable();
    }
    
    // Use event delegation to handle dynamically added rows
    $('#prescriptionsTable').on('click', '.btn-warning', function(e) {
        e.preventDefault();
        const id = $(this).closest('tr').find('td:first').text();
        openEditModal(parseInt(id));
    });
});
</script>

<?php include 'footer.php'; ?>