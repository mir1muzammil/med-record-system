<?php
$page_title = "Medicines Management";
require_once 'db_connect.php';
require_once 'auth_check.php';

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['ajax'])) {
    header('Content-Type: application/json');
    $response = ['success' => false, 'message' => ''];
    
    if ($_POST['action'] == 'add') {
        $medicine_name = trim($_POST['medicine_name']);
        $description = trim($_POST['description']);
        
        if (empty($medicine_name)) {
            $response['message'] = 'Medicine name is required';
            echo json_encode($response);
            exit;
        }
        
        $stmt = $conn->prepare("INSERT INTO medicines (medicine_name, description) VALUES (?, ?)");
        $stmt->bind_param("ss", $medicine_name, $description);
        
        if ($stmt->execute()) {
            $response['success'] = true;
            $response['message'] = 'Medicine added successfully';
        } else {
            $response['message'] = 'Error adding medicine: ' . $stmt->error;
        }
        $stmt->close();
    }
    
    if ($_POST['action'] == 'edit') {
        $medicine_id = intval($_POST['medicine_id']);
        $medicine_name = trim($_POST['medicine_name']);
        $description = trim($_POST['description']);
        
        if (empty($medicine_name)) {
            $response['message'] = 'Medicine name is required';
            echo json_encode($response);
            exit;
        }
        
        $stmt = $conn->prepare("UPDATE medicines SET medicine_name = ?, description = ? WHERE medicine_id = ?");
        $stmt->bind_param("ssi", $medicine_name, $description, $medicine_id);
        
        if ($stmt->execute()) {
            $response['success'] = true;
            $response['message'] = 'Medicine updated successfully';
        } else {
            $response['message'] = 'Error updating medicine: ' . $stmt->error;
        }
        $stmt->close();
    }
    
    echo json_encode($response);
    exit;
}

// Handle get medicine data for editing
if (isset($_GET['get_medicine'])) {
    header('Content-Type: application/json');
    $id = intval($_GET['get_medicine']);
    $stmt = $conn->prepare("SELECT * FROM medicines WHERE medicine_id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $medicine = $result->fetch_assoc();
    $stmt->close();
    echo json_encode($medicine);
    exit;
}

// Handle delete action
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    
    // Check if medicine is used in prescriptions
    $checkStmt = $conn->prepare("SELECT COUNT(*) as count FROM prescriptions WHERE medicine_id = ?");
    $checkStmt->bind_param("i", $id);
    $checkStmt->execute();
    $checkResult = $checkStmt->get_result();
    $row = $checkResult->fetch_assoc();
    $checkStmt->close();
    
    if ($row['count'] > 0) {
        // Medicine is being used in prescriptions
        header("Location: medicines_manage.php?error=Cannot delete this medicine. It is being used in " . $row['count'] . " prescription(s).");
        exit;
    }
    
    // Safe to delete
    $stmt = $conn->prepare("DELETE FROM medicines WHERE medicine_id = ?");
    $stmt->bind_param("i", $id);
    
    try {
        if ($stmt->execute()) {
            header("Location: medicines_manage.php?msg=deleted");
        } else {
            header("Location: medicines_manage.php?error=Cannot delete medicine");
        }
    } catch (mysqli_sql_exception $e) {
        header("Location: medicines_manage.php?error=Cannot delete medicine. It may be referenced in other records.");
    }
    
    $stmt->close();
    exit;
}

include 'header.php';
include 'sidebar.php';

// Fetch all medicines with prescription count
$query = "SELECT m.*, 
          (SELECT COUNT(*) FROM prescriptions WHERE medicine_id = m.medicine_id) as prescription_count 
          FROM medicines m 
          ORDER BY m.medicine_id DESC";
$result = $conn->query($query);
$medicines = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $medicines[] = $row;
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
    max-width: 600px;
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
}

.form-group {
    margin-bottom: 20px;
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
    min-height: 100px;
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

.badge-usage {
    font-size: 11px;
    padding: 3px 7px;
    border-radius: 10px;
    margin-left: 5px;
}
</style>

<div class="content-wrapper">
    <section class="content-header">
        <h1>
            Medicines Management
            <small>Manage all medicines</small>
        </h1>
        <ol class="breadcrumb">
            <li><a href="index.php"><i class="fa fa-dashboard"></i> Home</a></li>
            <li class="active">Medicines</li>
        </ol>
    </section>

    <section class="content">
        <div class="row">
            <div class="col-xs-12">
                <div class="box box-primary">
                    <div class="box-header with-border">
                        <h3 class="box-title">All Medicines</h3>
                        <div class="box-tools">
                            <button onclick="openAddModal()" class="btn btn-info btn-sm">
                                <i class="fa fa-plus"></i> Add Medicine
                            </button>
                        </div>
                    </div>

                    <div class="box-body">
                        <?php if (isset($_GET['msg'])): ?>
                            <div class="alert alert-success alert-dismissible">
                                <button type="button" class="close" data-dismiss="alert">&times;</button>
                                <i class="fa fa-check"></i> Medicine deleted successfully!
                            </div>
                        <?php endif; ?>

                        <?php if (isset($_GET['error'])): ?>
                            <div class="alert alert-danger alert-dismissible">
                                <button type="button" class="close" data-dismiss="alert">&times;</button>
                                <i class="fa fa-warning"></i> <?php echo htmlspecialchars($_GET['error']); ?>
                            </div>
                        <?php endif; ?>

                        <div class="table-responsive">
                            <table id="medicinesTable" class="table table-hover table-bordered">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Medicine Name</th>
                                        <th>Description</th>
                                        <th>Usage</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (count($medicines) > 0): ?>
                                        <?php foreach ($medicines as $medicine): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($medicine['medicine_id']); ?></td>
                                                <td><?php echo htmlspecialchars($medicine['medicine_name']); ?></td>
                                                <td><?php echo htmlspecialchars($medicine['description']); ?></td>
                                                <td>
                                                    <?php if ($medicine['prescription_count'] > 0): ?>
                                                        <span class="label label-info">
                                                            <?php echo $medicine['prescription_count']; ?> prescription(s)
                                                        </span>
                                                    <?php else: ?>
                                                        <span class="label label-default">Not used</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="text-nowrap">
                                                    <button onclick="openEditModal(<?php echo $medicine['medicine_id']; ?>)" class="btn btn-warning btn-xs">
                                                        <i class="fa fa-edit"></i> Edit
                                                    </button>
                                                    <?php if ($medicine['prescription_count'] == 0): ?>
                                                        <a href="medicines_manage.php?delete=<?php echo $medicine['medicine_id']; ?>" 
                                                            onclick="return confirm('Are you sure you want to delete this medicine?')" 
                                                            class="btn btn-danger btn-xs">
                                                             <i class="fa fa-trash"></i> Delete
                                                        </a>
                                                    <?php else: ?>
                                                        <button 
                                                            onclick="alert('Cannot delete this medicine. It is being used in <?php echo $medicine['prescription_count']; ?> prescription(s).')" 
                                                            class="btn btn-danger btn-xs" 
                                                            title="This medicine is being used">
                                                             <i class="fa fa-trash"></i> Delete
                                                        </button>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="5" class="text-center">No medicines found. Click "Add Medicine" to create one.</td>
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
            <h2>Add New Medicine</h2>
            <button class="modal-close" onclick="closeModal('addModal')">&times;</button>
        </div>
        <form id="addForm">
            <div class="modal-body">
                <div id="addError" class="alert-modal alert-danger" style="display: none;"></div>
                
                <div class="form-group">
                    <label for="add_medicine_name">Medicine Name *</label>
                    <input type="text" id="add_medicine_name" name="medicine_name" required>
                </div>

                <div class="form-group">
                    <label for="add_description">Description</label>
                    <textarea id="add_description" name="description" placeholder="Enter medicine description, dosage information, etc."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-modal btn-modal-secondary" onclick="closeModal('addModal')">Cancel</button>
                <button type="submit" class="btn-modal btn-modal-success">Add Medicine</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Modal -->
<div id="editModal" class="modal-overlay">
    <div class="modal-container">
        <div class="modal-header">
            <h2>Edit Medicine</h2>
            <button class="modal-close" onclick="closeModal('editModal')">&times;</button>
        </div>
        <form id="editForm">
            <input type="hidden" id="edit_id" name="medicine_id">
            <div class="modal-body">
                <div id="editError" class="alert-modal alert-danger" style="display: none;"></div>
                
                <div class="form-group">
                    <label for="edit_medicine_name">Medicine Name *</label>
                    <input type="text" id="edit_medicine_name" name="medicine_name" required>
                </div>

                <div class="form-group">
                    <label for="edit_description">Description</label>
                    <textarea id="edit_description" name="description" placeholder="Enter medicine description, dosage information, etc."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-modal btn-modal-secondary" onclick="closeModal('editModal')">Cancel</button>
                <button type="submit" class="btn-modal btn-modal-primary">Update Medicine</button>
            </div>
        </form>
    </div>
</div>

<?php include 'footer.php'; ?>

<script>
$(document).ready(function() {
    // Initialize DataTables
    if (!$.fn.DataTable.isDataTable('#medicinesTable')) {
        $('#medicinesTable').DataTable({
            "order": [[0, "desc"]]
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
    fetch('medicines_manage.php?get_medicine=' + id)
        .then(response => {
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            return response.json();
        })
        .then(data => {
            if (data) {
                document.getElementById('edit_id').value = data.medicine_id;
                document.getElementById('edit_medicine_name').value = data.medicine_name;
                document.getElementById('edit_description').value = data.description || '';
                document.getElementById('editError').style.display = 'none';
                document.getElementById('editModal').classList.add('active');
            }
        })
        .catch(error => {
            console.error('Error fetching medicine:', error);
            alert('Error loading medicine data. Please try again.');
        });
}

function closeModal(modalId) {
    document.getElementById(modalId).classList.remove('active');
}

// Close modal on overlay click
document.querySelectorAll('.modal-overlay').forEach(overlay => {
    overlay.addEventListener('click', function(e) {
        if (e.target === this) {
            closeModal(this.id);
        }
    });
});

// Handle Add Form Submit
document.getElementById('addForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    formData.append('ajax', '1');
    formData.append('action', 'add');
    
    fetch('medicines_manage.php', {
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
            window.location.href = 'medicines_manage.php';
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

// Handle Edit Form Submit
document.getElementById('editForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    formData.append('ajax', '1');
    formData.append('action', 'edit');
    
    fetch('medicines_manage.php', {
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
            window.location.href = 'medicines_manage.php';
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