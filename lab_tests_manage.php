<?php
$page_title = "Lab Tests Management";
require_once 'db_connect.php';
require_once 'auth_check.php';

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['ajax'])) {
    header('Content-Type: application/json');
    $response = ['success' => false, 'message' => ''];
    
    if ($_POST['action'] == 'add') {
        $test_name = trim($_POST['test_name']);
        $description = trim($_POST['description']);
        
        if (empty($test_name)) {
            $response['message'] = 'Test name is required';
            echo json_encode($response);
            exit;
        }
        
        $stmt = $conn->prepare("INSERT INTO lab_tests (test_name, description) VALUES (?, ?)");
        $stmt->bind_param("ss", $test_name, $description);
        
        if ($stmt->execute()) {
            $response['success'] = true;
            $response['message'] = 'Lab test added successfully';
        } else {
            $response['message'] = 'Error adding lab test';
        }
        $stmt->close();
    }
    
    if ($_POST['action'] == 'edit') {
        $test_id = intval($_POST['test_id']);
        $test_name = trim($_POST['test_name']);
        $description = trim($_POST['description']);
        
        if (empty($test_name)) {
            $response['message'] = 'Test name is required';
            echo json_encode($response);
            exit;
        }
        
        $stmt = $conn->prepare("UPDATE lab_tests SET test_name = ?, description = ? WHERE test_id = ?");
        $stmt->bind_param("ssi", $test_name, $description, $test_id);
        
        if ($stmt->execute()) {
            $response['success'] = true;
            $response['message'] = 'Lab test updated successfully';
        } else {
            $response['message'] = 'Error updating lab test';
        }
        $stmt->close();
    }
    
    echo json_encode($response);
    exit;
}

// Handle get lab test data for editing
if (isset($_GET['get_test'])) {
    header('Content-Type: application/json');
    $id = intval($_GET['get_test']);
    $stmt = $conn->prepare("SELECT * FROM lab_tests WHERE test_id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $test = $result->fetch_assoc();
    $stmt->close();
    echo json_encode($test);
    exit;
}

// Handle delete action
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM lab_tests WHERE test_id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        header("Location: lab_tests_manage.php?msg=deleted");
    } else {
        header("Location: lab_tests_manage.php?error=Cannot delete lab test");
    }
    $stmt->close();
    exit;
}

include 'header.php';
include 'sidebar.php';

// Fetch all lab tests
$query = "SELECT * FROM lab_tests ORDER BY test_id DESC";
$result = $conn->query($query);
$tests = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $tests[] = $row;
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
</style>

<div class="content-wrapper">
    <section class="content-header">
        <h1>
            Lab Tests Management
            <small>Manage all lab tests</small>
        </h1>
        <ol class="breadcrumb">
            <li><a href="index.php"><i class="fa fa-dashboard"></i> Home</a></li>
            <li class="active">Lab Tests</li>
        </ol>
    </section>

    <section class="content">
        <div class="row">
            <div class="col-xs-12">
                <div class="box box-primary">
                    <div class="box-header with-border">
                        <h3 class="box-title">All Lab Tests</h3>
                        <div class="box-tools">
                            <button onclick="openAddModal()" class="btn btn-info btn-sm">
                                <i class="fa fa-plus"></i> Add Lab Test
                            </button>
                        </div>
                    </div>

                    <div class="box-body">
                        <?php if (isset($_GET['msg'])): ?>
                            <div class="alert alert-success alert-dismissible">
                                <button type="button" class="close" data-dismiss="alert">&times;</button>
                                <i class="fa fa-check"></i> Lab test deleted successfully!
                            </div>
                        <?php endif; ?>

                        <?php if (isset($_GET['error'])): ?>
                            <div class="alert alert-danger alert-dismissible">
                                <button type="button" class="close" data-dismiss="alert">&times;</button>
                                <i class="fa fa-warning"></i> <?php echo htmlspecialchars($_GET['error']); ?>
                            </div>
                        <?php endif; ?>

                        <div class="table-responsive">
                            <table id="labtestsTable" class="table table-hover table-bordered">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Test Name</th>
                                        <th>Description</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (count($tests) > 0): ?>
                                        <?php foreach ($tests as $test): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($test['test_id']); ?></td>
                                                <td><?php echo htmlspecialchars($test['test_name']); ?></td>
                                                <td><?php echo htmlspecialchars($test['description']); ?></td>
                                                <td class="text-nowrap">
                                                    <button onclick="openEditModal(<?php echo $test['test_id']; ?>)" class="btn btn-warning btn-xs">
                                                        <i class="fa fa-edit"></i> Edit
                                                    </button>
                                                    <a href="lab_tests_manage.php?delete=<?php echo $test['test_id']; ?>" 
                                                        onclick="return confirm('Are you sure you want to delete this lab test?')" 
                                                        class="btn btn-danger btn-xs">
                                                         <i class="fa fa-trash"></i> Delete
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="4" class="text-center">No lab tests found. Click "Add Lab Test" to create one.</td>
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
            <h2>Add New Lab Test</h2>
            <button class="modal-close" onclick="closeModal('addModal')">&times;</button>
        </div>
        <form id="addForm">
            <div class="modal-body">
                <div id="addError" class="alert-modal alert-danger" style="display: none;"></div>
                
                <div class="form-group">
                    <label for="add_test_name">Test Name *</label>
                    <input type="text" id="add_test_name" name="test_name" required>
                </div>

                <div class="form-group">
                    <label for="add_description">Description</label>
                    <textarea id="add_description" name="description"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-modal btn-modal-secondary" onclick="closeModal('addModal')">Cancel</button>
                <button type="submit" class="btn-modal btn-modal-success">Add Lab Test</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Modal -->
<div id="editModal" class="modal-overlay">
    <div class="modal-container">
        <div class="modal-header">
            <h2>Edit Lab Test</h2>
            <button class="modal-close" onclick="closeModal('editModal')">&times;</button>
        </div>
        <form id="editForm">
            <input type="hidden" id="edit_id" name="test_id">
            <div class="modal-body">
                <div id="editError" class="alert-modal alert-danger" style="display: none;"></div>
                
                <div class="form-group">
                    <label for="edit_test_name">Test Name *</label>
                    <input type="text" id="edit_test_name" name="test_name" required>
                </div>

                <div class="form-group">
                    <label for="edit_description">Description</label>
                    <textarea id="edit_description" name="description"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-modal btn-modal-secondary" onclick="closeModal('editModal')">Cancel</button>
                <button type="submit" class="btn-modal btn-modal-primary">Update Lab Test</button>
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
    fetch('lab_tests_manage.php?get_test=' + id)
        .then(response => response.json())
        .then(data => {
            document.getElementById('edit_id').value = data.test_id;
            document.getElementById('edit_test_name').value = data.test_name;
            document.getElementById('edit_description').value = data.description || '';
            document.getElementById('editError').style.display = 'none';
            document.getElementById('editModal').classList.add('active');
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
    
    fetch('lab_tests_manage.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            window.location.href = 'lab_tests_manage.php';
        } else {
            document.getElementById('addError').innerHTML = data.message;
            document.getElementById('addError').style.display = 'block';
        }
    });
});

// Handle Edit Form Submit
document.getElementById('editForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    formData.append('ajax', '1');
    formData.append('action', 'edit');
    
    fetch('lab_tests_manage.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            window.location.href = 'lab_tests_manage.php';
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
    if (!$.fn.DataTable.isDataTable('#labtestsTable')) {
        $('#labtestsTable').DataTable();
    }
});
</script>