<?php
$page_title = "Billing Management";
require_once 'db_connect.php';
require_once 'auth_check.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['ajax'])) {
    header('Content-Type: application/json');
    $response = ['success' => false, 'message' => ''];

    $action = isset($_POST['action']) ? $_POST['action'] : '';

    if ($action === 'add') {
        $patient_id = intval($_POST['patient_id']);
        // Handle NULL for optional fields
        $appointment_id = isset($_POST['appointment_id']) && $_POST['appointment_id'] !== '' ? intval($_POST['appointment_id']) : NULL;
        $amount = floatval($_POST['amount']);
        $payment_status = trim($_POST['payment_status']);
        $payment_date = isset($_POST['payment_date']) && $_POST['payment_date'] !== '' ? trim($_POST['payment_date']) : NULL;

        if (empty($patient_id) || $amount <= 0) {
            $response['message'] = 'Patient and a valid amount are required';
            echo json_encode($response);
            exit;
        }

        $stmt = $conn->prepare("INSERT INTO billing (patient_id, appointment_id, amount, payment_status, payment_date) VALUES (?, ?, ?, ?, ?)");
        if ($stmt === false) {
            $response['message'] = 'Prepare failed: ' . $conn->error;
            echo json_encode($response);
            exit;
        }

        // Using "iidss" for the types: integer, integer/null, double, string, string/null
        $stmt->bind_param("iidss", $patient_id, $appointment_id, $amount, $payment_status, $payment_date);

        if ($stmt->execute()) {
            $response['success'] = true;
            $response['message'] = 'Bill added successfully';
        } else {
            $response['message'] = 'Error adding bill: ' . $stmt->error;
        }
        $stmt->close();
    }

    if ($action === 'edit') {
        $bill_id = intval($_POST['bill_id']);
        $patient_id = intval($_POST['patient_id']);
        $appointment_id = isset($_POST['appointment_id']) && $_POST['appointment_id'] !== '' ? intval($_POST['appointment_id']) : NULL;
        $amount = floatval($_POST['amount']);
        $payment_status = trim($_POST['payment_status']);
        $payment_date = isset($_POST['payment_date']) && $_POST['payment_date'] !== '' ? trim($_POST['payment_date']) : NULL;

        if (empty($patient_id) || $amount <= 0) {
            $response['message'] = 'Patient and a valid amount are required';
            echo json_encode($response);
            exit;
        }

        $stmt = $conn->prepare("UPDATE billing SET patient_id = ?, appointment_id = ?, amount = ?, payment_status = ?, payment_date = ? WHERE bill_id = ?");
        if ($stmt === false) {
            $response['message'] = 'Prepare failed: ' . $conn->error;
            echo json_encode($response);
            exit;
        }

        $stmt->bind_param("iidssi", $patient_id, $appointment_id, $amount, $payment_status, $payment_date, $bill_id);

        if ($stmt->execute()) {
            $response['success'] = true;
            $response['message'] = 'Bill updated successfully';
        } else {
            $response['message'] = 'Error updating bill: ' . $stmt->error;
        }
        $stmt->close();
    }

    echo json_encode($response);
    exit;
}

if (isset($_GET['get_bill'])) {
    header('Content-Type: application/json');
    $id = intval($_GET['get_bill']);
    $stmt = $conn->prepare("SELECT * FROM billing WHERE bill_id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $bill = $result->fetch_assoc();
    $stmt->close();

    // ensure nulls are returned as empty strings for client convenience
    if ($bill) {
        if ($bill['appointment_id'] === null) $bill['appointment_id'] = '';
        if ($bill['payment_date'] === null) $bill['payment_date'] = '';
    }

    echo json_encode($bill);
    exit;
}

if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM billing WHERE bill_id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        header("Location: billing_manage.php?msg=deleted");
    } else {
        header("Location: billing_manage.php?error=Cannot delete bill");
    }
    $stmt->close();
    exit;
}

include 'header.php';
include 'sidebar.php';

$query = "SELECT b.*, CONCAT(p.first_name, ' ', p.last_name) as patient_name 
          FROM billing b 
          LEFT JOIN patients p ON b.patient_id = p.patient_id 
          ORDER BY b.bill_id DESC";
$result = $conn->query($query);
$bills = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $bills[] = $row;
    }
}

// load dropdown data
$patients = $conn->query("SELECT patient_id, CONCAT(first_name, ' ', last_name) as full_name FROM patients ORDER BY first_name")->fetch_all(MYSQLI_ASSOC);
$appointments = $conn->query("SELECT a.appointment_id, CONCAT(p.first_name, ' ', p.last_name, ' - ', d.first_name, ' ', d.last_name, ' (', a.appointment_date, ')') as appointment_display FROM appointments a JOIN patients p ON a.patient_id = p.patient_id JOIN doctors d ON a.doctor_id = d.doctor_id ORDER BY a.appointment_date DESC")->fetch_all(MYSQLI_ASSOC);
?>
<link rel="stylesheet" href="plugins/datatables/dataTables.bootstrap.css">

<style>
/* Modal styles (kept as in your page) */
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
        <h1>Billing Management <small>Manage all billing records</small></h1>
        <ol class="breadcrumb">
            <li><a href="index.php"><i class="fa fa-dashboard"></i> Home</a></li>
            <li class="active">Billing</li>
        </ol>
    </section>

    <section class="content">
        <div class="row">
            <div class="col-xs-12">
                <div class="box box-primary">
                    <div class="box-header with-border">
                        <h3 class="box-title">All Bills</h3>
                        <div class="box-tools">
                            <button onclick="openAddModal()" class="btn btn-info btn-sm">
                                <i class="fa fa-plus"></i> Add Bill
                            </button>
                        </div>
                    </div>

                    <div class="box-body">
                        <?php if (isset($_GET['msg'])): ?>
                            <div class="alert alert-success alert-dismissible">
                                <button type="button" class="close" data-dismiss="alert">&times;</button>
                                <i class="fa fa-check"></i> Bill deleted successfully!
                            </div>
                        <?php endif; ?>

                        <div class="table-responsive">
                            <table id="billingTable" class="table table-hover table-bordered">
                                <thead>
                                    <tr>
                                        <th>Bill ID</th>
                                        <th>Patient</th>
                                        <th>Amount</th>
                                        <th>Payment Status</th>
                                        <th>Payment Date</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (count($bills) > 0): ?>
                                        <?php foreach ($bills as $bill): ?>
                                            <tr>
                                                <td><?php echo $bill['bill_id']; ?></td>
                                                <td><?php echo htmlspecialchars($bill['patient_name']); ?></td>
                                                <td>$<?php echo number_format($bill['amount'], 2); ?></td>
                                                <td>
                                                    <?php 
                                                    $badge = 'default';
                                                    if($bill['payment_status'] == 'Paid') $badge = 'success';
                                                    if($bill['payment_status'] == 'Pending') $badge = 'warning';
                                                    if($bill['payment_status'] == 'Cancelled') $badge = 'danger';
                                                    ?>
                                                    <span class="label label-<?php echo $badge; ?>"><?php echo htmlspecialchars($bill['payment_status']); ?></span>
                                                </td>
                                                <td><?php echo $bill['payment_date'] ? date('M d, Y', strtotime($bill['payment_date'])) : 'N/A'; ?></td>
                                                <td class="text-nowrap">
                                                    <button onclick="openEditModal(<?php echo $bill['bill_id']; ?>)" class="btn btn-warning btn-xs">
                                                        <i class="fa fa-edit"></i> Edit
                                                    </button>
                                                    <a href="billing_manage.php?delete=<?php echo $bill['bill_id']; ?>" 
                                                        onclick="return confirm('Are you sure?')" 
                                                        class="btn btn-danger btn-xs">
                                                         <i class="fa fa-trash"></i> Delete
                                                     </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr><td colspan="6" class="text-center">No bills found.</td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div> </div> </div> </section> </div> <div id="billingModal" class="modal-overlay" aria-hidden="true">
    <div class="modal-container" role="dialog" aria-modal="true">
        <div class="modal-header">
            <h2 id="modalTitle">Add Bill</h2>
            <button class="modal-close" onclick="closeModal()">&times;</button>
        </div>

        <form id="billingForm">
            <input type="hidden" id="bill_id" name="bill_id" value="">

            <div class="modal-body">
                <div id="modalAlert"></div>

                <div class="form-group">
                    <label>Patient *</label>
                    <select id="patient_id" name="patient_id" required>
                        <option value="">Select Patient</option>
                        <?php foreach ($patients as $p): ?>
                            <option value="<?php echo $p['patient_id']; ?>"><?php echo htmlspecialchars($p['full_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Appointment (optional)</label>
                    <select id="appointment_id" name="appointment_id">
                        <option value="">No Appointment</option>
                        <?php foreach ($appointments as $a): ?>
                            <option value="<?php echo $a['appointment_id']; ?>"><?php echo htmlspecialchars($a['appointment_display']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Amount *</label>
                    <input type="number" step="0.01" id="amount" name="amount" required placeholder="e.g., 2500.00">
                </div>

                <div class="form-group">
                    <label>Payment Status</label>
                    <select id="payment_status" name="payment_status">
                        <option value="Paid">Paid</option>
                        <option value="Pending" selected>Pending</option>
                        <option value="Cancelled">Cancelled</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Payment Date</label>
                    <input type="date" id="payment_date" name="payment_date">
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" onclick="closeModal()" class="btn-modal btn-modal-secondary">Cancel</button>
                <button type="submit" class="btn-modal btn-modal-primary">Save</button>
            </div>
        </form>
    </div>
</div>
<?php include 'footer.php'; ?>
<script src="plugins/datatables/jquery.dataTables.min.js"></script>
<script src="plugins/datatables/dataTables.bootstrap.min.js"></script>

<script>
/*= Modal control =*/
function openAddModal() {
    $('#modalTitle').text('Add Bill');
    $('#bill_id').val('');
    $('#billingForm')[0].reset();
    $('#modalAlert').html('');
    $('#billingModal').addClass('active').attr('aria-hidden', 'false');
}

function openEditModal(id) {
    $('#modalAlert').html('');
    // fetch bill data
    $.getJSON('billing_manage.php', { get_bill: id }, function(data) {
        if (!data) {
            $('#modalAlert').html('<div class="alert-modal alert-danger">Cannot load bill data.</div>');
            return;
        }
        $('#modalTitle').text('Edit Bill');
        $('#bill_id').val(data.bill_id);
        $('#patient_id').val(data.patient_id);
        $('#appointment_id').val(data.appointment_id);
        $('#amount').val(data.amount);
        $('#payment_status').val(data.payment_status);
        $('#payment_date').val(data.payment_date);
        $('#billingModal').addClass('active').attr('aria-hidden', 'false');
    }).fail(function() {
        $('#modalAlert').html('<div class="alert-modal alert-danger">Server error while fetching bill.</div>');
    });
}

function closeModal() {
    $('#billingModal').removeClass('active').attr('aria-hidden', 'true');
}

/* Close modal when clicking backdrop */
$(document).on('click', '.modal-overlay', function(e) {
    if (e.target === this) closeModal();
});

/*= Form submit (Add/Edit) =*/
$('#billingForm').on('submit', function(e) {
    e.preventDefault();

    // client-side validation
    var patient_id = $('#patient_id').val();
    var amount = parseFloat($('#amount').val());
    if (!patient_id) {
        $('#modalAlert').html('<div class="alert-modal alert-danger">Please select a patient.</div>');
        return;
    }
    if (isNaN(amount) || amount <= 0) {
        $('#modalAlert').html('<div class="alert-modal alert-danger">Please enter a valid amount.</div>');
        return;
    }

    var formData = $(this).serializeArray();
    formData.push({ name: 'ajax', value: '1' });

    var isEdit = $('#bill_id').val() !== '';
    formData.push({ name: 'action', value: isEdit ? 'edit' : 'add' });

    $.post('billing_manage.php', $.param(formData), function(response) {
        if (response.success) {
            // reload to refresh table (keeps logic simple)
            window.location.href = 'billing_manage.php';
        } else {
            $('#modalAlert').html('<div class="alert-modal alert-danger">' + (response.message || 'Server error') + '</div>');
        }
    }, 'json').fail(function() {
        $('#modalAlert').html('<div class="alert-modal alert-danger">Request failed. Try again.</div>');
    });
});

/*= DataTable initialization =*/
$(document).ready(function() {
    // Check if DataTables plugin is loaded before trying to initialize
    if ($.fn.DataTable) {
        // Initialize DataTables on the main table
        $('#billingTable').DataTable({
            "paging": true,
            "lengthChange": true, // Enables 'Show X Entries' dropdown
            "searching": true,    // Enables the global search box
            "ordering": true,     // Enables column sorting
            "info": true,
            "autoWidth": false
            // "responsive": true // Uncomment if you have the responsive DataTables plugin
        });
    }

    // auto-hide global alerts
    setTimeout(function() {
        $('.alert').fadeOut('slow');
    }, 5000);
});
</script>

