<?php
$page_title = "Lab Reports Management";
require_once 'db_connect.php';
require_once 'auth_check.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['ajax'])) {
    header('Content-Type: application/json');
    $response = ['success' => false, 'message' => ''];
    
    if ($_POST['action'] == 'add') {
        $patient_id = intval($_POST['patient_id']);
        $doctor_id = intval($_POST['doctor_id']);
        $test_id = intval($_POST['test_id']);
        $test_date = trim($_POST['test_date']);
        $result = trim($_POST['result']);
        
        if (empty($patient_id) || empty($doctor_id) || empty($test_id) || empty($test_date)) {
            $response['message'] = 'All fields except result are required';
            echo json_encode($response);
            exit;
        }
        
        $stmt = $conn->prepare("INSERT INTO lab_reports (patient_id, doctor_id, test_id, test_date, result) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("iiiss", $patient_id, $doctor_id, $test_id, $test_date, $result);
        
        if ($stmt->execute()) {
            $response['success'] = true;
            $response['message'] = 'Lab report added successfully';
        } else {
            $response['message'] = 'Error adding lab report';
        }
        $stmt->close();
    }
    
    if ($_POST['action'] == 'edit') {
        $report_id = intval($_POST['report_id']);
        $patient_id = intval($_POST['patient_id']);
        $doctor_id = intval($_POST['doctor_id']);
        $test_id = intval($_POST['test_id']);
        $test_date = trim($_POST['test_date']);
        $result = trim($_POST['result']);
        
        if (empty($patient_id) || empty($doctor_id) || empty($test_id) || empty($test_date)) {
            $response['message'] = 'All fields except result are required';
            echo json_encode($response);
            exit;
        }
        
        $stmt = $conn->prepare("UPDATE lab_reports SET patient_id = ?, doctor_id = ?, test_id = ?, test_date = ?, result = ? WHERE report_id = ?");
        $stmt->bind_param("iiissi", $patient_id, $doctor_id, $test_id, $test_date, $result, $report_id);
        
        if ($stmt->execute()) {
            $response['success'] = true;
            $response['message'] = 'Lab report updated successfully';
        } else {
            $response['message'] = 'Error updating lab report';
        }
        $stmt->close();
    }
    
    echo json_encode($response);
    exit;
}

if (isset($_GET['get_report'])) {
    header('Content-Type: application/json');
    $id = intval($_GET['get_report']);
    $stmt = $conn->prepare("SELECT * FROM lab_reports WHERE report_id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $report = $result->fetch_assoc();
    $stmt->close();
    echo json_encode($report);
    exit;
}

if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM lab_reports WHERE report_id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        header("Location: lab_reports_manage.php?msg=deleted");
    } else {
        header("Location: lab_reports_manage.php?error=Cannot delete report");
    }
    $stmt->close();
    exit;
}

include 'header.php';
include 'sidebar.php';

$query = "SELECT lr.*, CONCAT(p.first_name, ' ', p.last_name) as patient_name, 
          CONCAT(d.first_name, ' ', d.last_name) as doctor_name, lt.test_name 
          FROM lab_reports lr 
          LEFT JOIN patients p ON lr.patient_id = p.patient_id 
          LEFT JOIN doctors d ON lr.doctor_id = d.doctor_id 
          LEFT JOIN lab_tests lt ON lr.test_id = lt.test_id 
          ORDER BY lr.test_date DESC";
$result = $conn->query($query);
$reports = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $reports[] = $row;
    }
}

$patients = $conn->query("SELECT patient_id, CONCAT(first_name, ' ', last_name) as full_name FROM patients ORDER BY first_name")->fetch_all(MYSQLI_ASSOC);
$doctors = $conn->query("SELECT doctor_id, CONCAT(first_name, ' ', last_name) as full_name FROM doctors ORDER BY first_name")->fetch_all(MYSQLI_ASSOC);
$tests = $conn->query("SELECT test_id, test_name FROM lab_tests ORDER BY test_name")->fetch_all(MYSQLI_ASSOC);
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
        <h1>Lab Reports Management <small>Manage all lab reports</small></h1>
        <ol class="breadcrumb">
            <li><a href="index.php"><i class="fa fa-dashboard"></i> Home</a></li>
            <li class="active">Lab Reports</li>
        </ol>
    </section>

    <section class="content">
        <div class="row">
            <div class="col-xs-12">
                <div class="box box-primary">
                    <div class="box-header with-border">
                        <h3 class="box-title">All Lab Reports</h3>
                        <div class="box-tools">
                            <button onclick="openAddModal()" class="btn btn-info btn-sm">
                                <i class="fa fa-plus"></i> Add Lab Report
                            </button>
                        </div>
                    </div>

                    <div class="box-body">
                        <?php if (isset($_GET['msg'])): ?>
                            <div class="alert alert-success alert-dismissible">
                                <button type="button" class="close" data-dismiss="alert">&times;</button>
                                <i class="fa fa-check"></i> Lab report deleted successfully!
                            </div>
                        <?php endif; ?>

                        <div class="table-responsive">
                            <table id="labreportsTable" class="table table-hover table-bordered">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Patient</th>
                                        <th>Doctor</th>
                                        <th>Test</th>
                                        <th>Test Date</th>
                                        <th>Result</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (count($reports) > 0): ?>
                                        <?php foreach ($reports as $rep): ?>
                                            <tr>
                                                <td><?php echo $rep['report_id']; ?></td>
                                                <td><?php echo htmlspecialchars($rep['patient_name']); ?></td>
                                                <td><?php echo htmlspecialchars($rep['doctor_name']); ?></td>
                                                <td><?php echo htmlspecialchars($rep['test_name']); ?></td>
                                                <td><?php echo date('M d, Y', strtotime($rep['test_date'])); ?></td>
                                                <td><?php echo htmlspecialchars(substr($rep['result'], 0, 30)) . '...'; ?></td>
                                                <td class="text-nowrap">
                                                    <button onclick="openEditModal(<?php echo $rep['report_id']; ?>)" class="btn btn-warning btn-xs">
                                                        <i class="fa fa-edit"></i> Edit
                                                    </button>
                                                    <a href="lab_reports_manage.php?delete=<?php echo $rep['report_id']; ?>" 
                                                        onclick="return confirm('Are you sure?')" 
                                                        class="btn btn-danger btn-xs">
                                                         <i class="fa fa-trash"></i> Delete
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr><td colspan="7" class="text-center">No lab reports found.</td></tr>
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
            <h2>Add Lab Report</h2>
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
                    <label>Lab Test *</label>
                    <select name="test_id" required>
                        <option value="">Select Test</option>
                        <?php foreach($tests as $t): ?>
                            <option value="<?php echo $t['test_id']; ?>"><?php echo htmlspecialchars($t['test_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Test Date *</label>
                    <input type="date" name="test_date" required>
                </div>
                <div class="form-group">
                    <label>Result</label>
                    <textarea name="result"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-modal btn-modal-secondary" onclick="closeModal('addModal')">Cancel</button>
                <button type="submit" class="btn-modal btn-modal-success">Add Report</button>
            </div>
        </form>
    </div>
</div>

<div id="editModal" class="modal-overlay">
    <div class="modal-container">
        <div class="modal-header">
            <h2>Edit Lab Report</h2>
            <button class="modal-close" onclick="closeModal('editModal')">&times;</button>
        </div>
        <form id="editForm">
            <input type="hidden" id="edit_id" name="report_id">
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
                    <label>Lab Test *</label>
                    <select id="edit_test_id" name="test_id" required>
                        <option value="">Select Test</option>
                        <?php foreach($tests as $t): ?>
                            <option value="<?php echo $t['test_id']; ?>"><?php echo htmlspecialchars($t['test_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Test Date *</label>
                    <input type="date" id="edit_test_date" name="test_date" required>
                </div>
                <div class="form-group">
                    <label>Result</label>
                    <textarea id="edit_result" name="result"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-modal btn-modal-secondary" onclick="closeModal('editModal')">Cancel</button>
                <button type="submit" class="btn-modal btn-modal-primary">Update Report</button>
            </div>
        </form>
    </div>
</div>

<script>
function openAddModal(){document.getElementById('addModal').classList.add('active');document.getElementById('addForm').reset();document.getElementById('addError').style.display='none'}
function openEditModal(id){fetch('lab_reports_manage.php?get_report='+id).then(r=>r.json()).then(d=>{document.getElementById('edit_id').value=d.report_id;document.getElementById('edit_patient_id').value=d.patient_id;document.getElementById('edit_doctor_id').value=d.doctor_id;document.getElementById('edit_test_id').value=d.test_id;document.getElementById('edit_test_date').value=d.test_date;document.getElementById('edit_result').value=d.result||'';document.getElementById('editError').style.display='none';document.getElementById('editModal').classList.add('active')})}
function closeModal(id){document.getElementById(id).classList.remove('active')}
document.querySelectorAll('.modal-overlay').forEach(o=>o.addEventListener('click',function(e){if(e.target===this)closeModal(this.id)}));
document.getElementById('addForm').addEventListener('submit',function(e){e.preventDefault();const fd=new FormData(this);fd.append('ajax','1');fd.append('action','add');fetch('lab_reports_manage.php',{method:'POST',body:fd}).then(r=>r.json()).then(d=>{if(d.success){window.location.href='lab_reports_manage.php'}else{document.getElementById('addError').innerHTML=d.message;document.getElementById('addError').style.display='block'}})});
document.getElementById('editForm').addEventListener('submit',function(e){e.preventDefault();const fd=new FormData(this);fd.append('ajax','1');fd.append('action','edit');fetch('lab_reports_manage.php',{method:'POST',body:fd}).then(r=>r.json()).then(d=>{if(d.success){window.location.href='lab_reports_manage.php'}else{document.getElementById('editError').innerHTML=d.message;document.getElementById('editError').style.display='block'}})});
</script>

<?php include 'footer.php'; ?>

<script>
$(document).ready(function() {
    if (!$.fn.DataTable.isDataTable('#labreportsTable')) {
        $('#labreportsTable').DataTable();
    }
});
</script>