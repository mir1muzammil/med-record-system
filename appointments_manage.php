<?php
$page_title = "Appointments Management";
require_once 'db_connect.php';
require_once 'auth_check.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['ajax'])) {
    header('Content-Type: application/json');
    $response = ['success' => false, 'message' => ''];
    
    if ($_POST['action'] == 'add') {
        $patient_id = intval($_POST['patient_id']);
        $doctor_id = intval($_POST['doctor_id']);
        $appointment_date = trim($_POST['appointment_date']);
        $appointment_time = trim($_POST['appointment_time']);
        $status = trim($_POST['status']);
        
        if (empty($patient_id) || empty($doctor_id) || empty($appointment_date) || empty($appointment_time)) {
            $response['message'] = 'All fields are required';
            echo json_encode($response);
            exit;
        }
        
        $stmt = $conn->prepare("INSERT INTO appointments (patient_id, doctor_id, appointment_date, appointment_time, status) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("iisss", $patient_id, $doctor_id, $appointment_date, $appointment_time, $status);
        
        if ($stmt->execute()) {
            $response['success'] = true;
            $response['message'] = 'Appointment added successfully';
        } else {
            $response['message'] = 'Error adding appointment';
        }
        $stmt->close();
    }
    
    if ($_POST['action'] == 'edit') {
        $appointment_id = intval($_POST['appointment_id']);
        $patient_id = intval($_POST['patient_id']);
        $doctor_id = intval($_POST['doctor_id']);
        $appointment_date = trim($_POST['appointment_date']);
        $appointment_time = trim($_POST['appointment_time']);
        $status = trim($_POST['status']);
        
        if (empty($patient_id) || empty($doctor_id) || empty($appointment_date) || empty($appointment_time)) {
            $response['message'] = 'All fields are required';
            echo json_encode($response);
            exit;
        }
        
        $stmt = $conn->prepare("UPDATE appointments SET patient_id = ?, doctor_id = ?, appointment_date = ?, appointment_time = ?, status = ? WHERE appointment_id = ?");
        $stmt->bind_param("iisssi", $patient_id, $doctor_id, $appointment_date, $appointment_time, $status, $appointment_id);
        
        if ($stmt->execute()) {
            $response['success'] = true;
            $response['message'] = 'Appointment updated successfully';
        } else {
            $response['message'] = 'Error updating appointment';
        }
        $stmt->close();
    }
    
    echo json_encode($response);
    exit;
}

if (isset($_GET['get_appointment'])) {
    header('Content-Type: application/json');
    $id = intval($_GET['get_appointment']);
    $stmt = $conn->prepare("SELECT * FROM appointments WHERE appointment_id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $appointment = $result->fetch_assoc();
    $stmt->close();
    echo json_encode($appointment);
    exit;
}

if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM appointments WHERE appointment_id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        header("Location: appointments_manage.php?msg=deleted");
    } else {
        header("Location: appointments_manage.php?error=Cannot delete appointment");
    }
    $stmt->close();
    exit;
}

include 'header.php';
// NOTE: Make sure the DataTables CSS is included in your header.php, typically:
// <link rel="stylesheet" href="plugins/datatables/dataTables.bootstrap.css">

include 'sidebar.php';

$query = "SELECT a.*, CONCAT(p.first_name, ' ', p.last_name) as patient_name, CONCAT(d.first_name, ' ', d.last_name) as doctor_name 
          FROM appointments a 
          LEFT JOIN patients p ON a.patient_id = p.patient_id 
          LEFT JOIN doctors d ON a.doctor_id = d.doctor_id 
          ORDER BY a.appointment_date DESC, a.appointment_time DESC";
$result = $conn->query($query);
$appointments = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $appointments[] = $row;
    }
}

// Fetch patients for dropdown
$patients = $conn->query("SELECT patient_id, CONCAT(first_name, ' ', last_name) as full_name FROM patients ORDER BY first_name")->fetch_all(MYSQLI_ASSOC);

// Fetch doctors for dropdown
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
        <h1>Appointments Management <small>Manage all appointments</small></h1>
        <ol class="breadcrumb">
            <li><a href="index.php"><i class="fa fa-dashboard"></i> Home</a></li>
            <li class="active">Appointments</li>
        </ol>
    </section>

    <section class="content">
        <div class="row">
            <div class="col-xs-12">
                <div class="box box-primary">
                    <div class="box-header with-border">
                        <h3 class="box-title">All Appointments</h3>
                        <div class="box-tools">
                            <button onclick="openAddModal()" class="btn btn-info btn-sm">
                                <i class="fa fa-plus"></i> Add Appointment
                            </button>
                        </div>
                    </div>

                    <div class="box-body">
                        <?php if (isset($_GET['msg'])): ?>
                            <div class="alert alert-success alert-dismissible">
                                <button type="button" class="close" data-dismiss="alert">&times;</button>
                                <i class="fa fa-check"></i> Appointment deleted successfully!
                            </div>
                        <?php endif; ?>

                        <div class="table-responsive">
                            <table id="appointmentsTable" class="table table-hover table-bordered">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Patient</th>
                                        <th>Doctor</th>
                                        <th>Date</th>
                                        <th>Time</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (count($appointments) > 0): ?>
                                        <?php foreach ($appointments as $apt): ?>
                                            <tr>
                                                <td><?php echo $apt['appointment_id']; ?></td>
                                                <td><?php echo htmlspecialchars($apt['patient_name']); ?></td>
                                                <td><?php echo htmlspecialchars($apt['doctor_name']); ?></td>
                                                <td><?php echo date('M d, Y', strtotime($apt['appointment_date'])); ?></td>
                                                <td><?php echo date('h:i A', strtotime($apt['appointment_time'])); ?></td>
                                                <td>
                                                    <?php 
                                                    $badge = 'default';
                                                    if($apt['status'] == 'Completed') $badge = 'success';
                                                    if($apt['status'] == 'Pending') $badge = 'warning';
                                                    if($apt['status'] == 'Cancelled') $badge = 'danger';
                                                    ?>
                                                    <span class="label label-<?php echo $badge; ?>"><?php echo htmlspecialchars($apt['status']); ?></span>
                                                </td>
                                                <td class="text-nowrap">
                                                    <button onclick="openEditModal(<?php echo $apt['appointment_id']; ?>)" class="btn btn-warning btn-xs">
                                                        <i class="fa fa-edit"></i> Edit
                                                    </button>
                                                    <a href="appointments_manage.php?delete=<?php echo $apt['appointment_id']; ?>" 
                                                        onclick="return confirm('Are you sure?')" 
                                                        class="btn btn-danger btn-xs">
                                                         <i class="fa fa-trash"></i> Delete
                                                     </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr><td colspan="7" class="text-center">No appointments found.</td></tr>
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
            <h2>Add New Appointment</h2>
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
                <div class="form-row">
                    <div class="form-group">
                        <label>Appointment Date *</label>
                        <input type="date" name="appointment_date" required>
                    </div>
                    <div class="form-group">
                        <label>Appointment Time *</label>
                        <input type="time" name="appointment_time" required>
                    </div>
                </div>
                <div class="form-group">
                    <label>Status</label>
                    <select name="status">
                        <option value="Pending">Pending</option>
                        <option value="Completed">Completed</option>
                        <option value="Cancelled">Cancelled</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-modal btn-modal-secondary" onclick="closeModal('addModal')">Cancel</button>
                <button type="submit" class="btn-modal btn-modal-success">Add Appointment</button>
            </div>
        </form>
    </div>
</div>

<div id="editModal" class="modal-overlay">
    <div class="modal-container">
        <div class="modal-header">
            <h2>Edit Appointment</h2>
            <button class="modal-close" onclick="closeModal('editModal')">&times;</button>
        </div>
        <form id="editForm">
            <input type="hidden" id="edit_id" name="appointment_id">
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
                <div class="form-row">
                    <div class="form-group">
                        <label>Appointment Date *</label>
                        <input type="date" id="edit_date" name="appointment_date" required>
                    </div>
                    <div class="form-group">
                        <label>Appointment Time *</label>
                        <input type="time" id="edit_time" name="appointment_time" required>
                    </div>
                </div>
                <div class="form-group">
                    <label>Status</label>
                    <select id="edit_status" name="status">
                        <option value="Pending">Pending</option>
                        <option value="Completed">Completed</option>
                        <option value="Cancelled">Cancelled</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-modal btn-modal-secondary" onclick="closeModal('editModal')">Cancel</button>
                <button type="submit" class="btn-modal btn-modal-primary">Update Appointment</button>
            </div>
        </form>
    </div>
</div>

<script src="plugins/jQuery/jquery-2.2.3.min.js"></script>
<script src="plugins/datatables/jquery.dataTables.min.js"></script>
<script src="plugins/datatables/dataTables.bootstrap.min.js"></script>

<script>
// DataTables Initialization Script
$(function () {
    // This activates the Show Entries, Search box, and column sorting features
    $('#appointmentsTable').DataTable({
        "paging": true,
        "lengthChange": true, // Enables 'Show X Entries' dropdown
        "searching": true,    // Enables the global search box
        "ordering": true,     // Enables column sorting
        "info": true,
        "autoWidth": false
    });
});

// Existing Modal and AJAX Handlers
function openAddModal(){document.getElementById('addModal').classList.add('active');document.getElementById('addForm').reset();document.getElementById('addError').style.display='none'}
function openEditModal(id){fetch('appointments_manage.php?get_appointment='+id).then(r=>r.json()).then(d=>{document.getElementById('edit_id').value=d.appointment_id;document.getElementById('edit_patient_id').value=d.patient_id;document.getElementById('edit_doctor_id').value=d.doctor_id;document.getElementById('edit_date').value=d.appointment_date;document.getElementById('edit_time').value=d.appointment_time;document.getElementById('edit_status').value=d.status||'Pending';document.getElementById('editError').style.display='none';document.getElementById('editModal').classList.add('active')})}
function closeModal(id){document.getElementById(id).classList.remove('active')}
document.querySelectorAll('.modal-overlay').forEach(o=>o.addEventListener('click',function(e){if(e.target===this)closeModal(this.id)}));
document.getElementById('addForm').addEventListener('submit',function(e){e.preventDefault();const fd=new FormData(this);fd.append('ajax','1');fd.append('action','add');fetch('appointments_manage.php',{method:'POST',body:fd}).then(r=>r.json()).then(d=>{if(d.success){window.location.href='appointments_manage.php'}else{document.getElementById('addError').innerHTML=d.message;document.getElementById('addError').style.display='block'}})});
document.getElementById('editForm').addEventListener('submit',function(e){e.preventDefault();const fd=new FormData(this);fd.append('ajax','1');fd.append('action','edit');fetch('appointments_manage.php',{method:'POST',body:fd}).then(r=>r.json()).then(d=>{if(d.success){window.location.href='appointments_manage.php'}else{document.getElementById('editError').innerHTML=d.message;document.getElementById('editError').style.display='block'}})});
</script>

<?php include 'footer.php'; ?>