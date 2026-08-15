<?php
session_start();
require_once '../db_connect.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $role = trim($_POST['role']);
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);
    $confirm_password = trim($_POST['confirm_password']);
    
    // Patient-specific fields (only required for patients)
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $gender = trim($_POST['gender'] ?? '');
    $dob = trim($_POST['dob'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    
    // Basic validation
    if (empty($username) || empty($email) || empty($password)) {
        $error = 'Username, email and password are required';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters';
    } elseif ($role == 'patient' && (empty($first_name) || empty($last_name))) {
        $error = 'First name and last name are required for patients';
    } else {
        // Check if username/email exists
        $check_stmt = $conn->prepare("SELECT user_id FROM user_accounts WHERE username = ? OR email = ?");
        $check_stmt->bind_param("ss", $username, $email);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows > 0) {
            $error = 'Username or email already exists';
        } else {
            $hashed_password = password_hash($password, PASSWORD_BCRYPT);
            $entity_id = NULL;
            
            // Get role_id
            $role_stmt = $conn->prepare("SELECT role_id FROM user_roles WHERE role_name = ?");
            $role_stmt->bind_param("s", $role);
            $role_stmt->execute();
            $role_result = $role_stmt->get_result();
            $role_data = $role_result->fetch_assoc();
            $role_id = $role_data['role_id'];
            
            // Create entity record based on role
            if ($role == 'patient' && !empty($first_name) && !empty($last_name)) {
                $patient_stmt = $conn->prepare("INSERT INTO patients (first_name, last_name, gender, date_of_birth, phone, email, address) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $patient_stmt->bind_param("sssssss", $first_name, $last_name, $gender, $dob, $phone, $email, $address);
                
                if ($patient_stmt->execute()) {
                    $entity_id = $patient_stmt->insert_id;
                }
                $patient_stmt->close();
            } elseif ($role == 'doctor') {
                // Create doctor profile with username as name
                $doc_stmt = $conn->prepare("INSERT INTO doctors (first_name, last_name, email, specialization) VALUES (?, ?, ?, ?)");
                $default_specialization = 'General Practice';
                $doc_stmt->bind_param("ssss", $username, $username, $email, $default_specialization);
                
                if ($doc_stmt->execute()) {
                    $entity_id = $doc_stmt->insert_id;
                }
                $doc_stmt->close();
            } elseif ($role == 'nurse') {
                // Create nurse profile
                $nurse_stmt = $conn->prepare("INSERT INTO nurses (first_name, last_name, email) VALUES (?, ?, ?)");
                $nurse_stmt->bind_param("sss", $username, $username, $email);
                
                if ($nurse_stmt->execute()) {
                    $entity_id = $nurse_stmt->insert_id;
                }
                $nurse_stmt->close();
            } elseif ($role == 'receptionist') {
                // Create receptionist profile
                $recep_stmt = $conn->prepare("INSERT INTO receptionists (first_name, last_name, email) VALUES (?, ?, ?)");
                $recep_stmt->bind_param("sss", $username, $username, $email);
                
                if ($recep_stmt->execute()) {
                    $entity_id = $recep_stmt->insert_id;
                }
                $recep_stmt->close();
            }
            
            // Create user account
            $stmt = $conn->prepare("INSERT INTO user_accounts (username, email, password, role_id, entity_id) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("sssii", $username, $email, $hashed_password, $role_id, $entity_id);
            
            if ($stmt->execute()) {
                $success = 'Registration successful! You can now login.';
            } else {
                $error = 'Registration failed. Please try again.';
            }
            $stmt->close();
        }
        $check_stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - HealthCare Plus</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 40px 20px;
        }

        .register-container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            padding: 3rem;
        }

        .register-header {
            text-align: center;
            margin-bottom: 2rem;
        }

        .register-header h1 {
            color: #2d3748;
            font-size: 2.5rem;
            margin-bottom: 0.5rem;
        }

        .register-header p {
            color: #718096;
            font-size: 1.1rem;
        }

        .role-tabs {
            display: flex;
            gap: 1rem;
            margin-bottom: 2rem;
            overflow-x: auto;
        }

        .role-tab {
            flex: 1;
            padding: 1rem;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            background: white;
            cursor: pointer;
            transition: all 0.3s;
            text-align: center;
            min-width: 120px;
        }

        .role-tab.active {
            border-color: #667eea;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .role-tab:hover:not(.active) {
            border-color: #667eea;
        }

        .role-tab i {
            font-size: 1.5rem;
            display: block;
            margin-bottom: 0.5rem;
        }

        .form-section {
            display: none;
        }

        .form-section.active {
            display: block;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1.5rem;
            margin-bottom: 1.5rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group.full-width {
            grid-column: 1 / -1;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: #2d3748;
            font-weight: 600;
        }

        .form-group label .required {
            color: #e53e3e;
        }

        .input-wrapper {
            position: relative;
        }

        .input-wrapper i {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: #a0aec0;
        }

        .form-control {
            width: 100%;
            padding: 1rem;
            padding-left: 3rem;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            font-size: 1rem;
            transition: border-color 0.3s;
        }

        .form-control.no-icon {
            padding-left: 1rem;
        }

        .form-control:focus {
            outline: none;
            border-color: #667eea;
        }

        .alert {
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 1.5rem;
        }

        .alert-error {
            background: #fed7d7;
            color: #c53030;
            border: 1px solid #fc8181;
        }

        .alert-success {
            background: #c6f6d5;
            color: #2f855a;
            border: 1px solid #9ae6b4;
        }

        .btn-register {
            width: 100%;
            padding: 1rem;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.3s;
        }

        .btn-register:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }

        .login-link {
            text-align: center;
            margin-top: 1.5rem;
            color: #718096;
        }

        .login-link a {
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
        }

        .back-home {
            text-align: center;
            margin-top: 1rem;
        }

        .back-home a {
            color: #667eea;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        @media (max-width: 768px) {
            .form-grid {
                grid-template-columns: 1fr;
            }

            .register-container {
                padding: 2rem 1.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="register-container">
        <div class="register-header">
            <h1><i class="fas fa-user-plus"></i> Create Account</h1>
            <p>Join HealthCare Plus today</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success); ?>
                <a href="user_login.php" style="margin-left: 1rem;">Login now →</a>
            </div>
        <?php endif; ?>

        <div class="role-tabs">
            <div class="role-tab active" data-role="patient">
                <i class="fas fa-user"></i>
                <div>Patient</div>
            </div>
            <div class="role-tab" data-role="doctor">
                <i class="fas fa-user-md"></i>
                <div>Doctor</div>
            </div>
            <div class="role-tab" data-role="nurse">
                <i class="fas fa-heartbeat"></i>
                <div>Nurse</div>
            </div>
            <div class="role-tab" data-role="receptionist">
                <i class="fas fa-desktop"></i>
                <div>Staff</div>
            </div>
        </div>

        <form method="POST" id="registerForm">
            <input type="hidden" name="role" id="selectedRole" value="patient">

            <!-- Patient Registration Form -->
            <div class="form-section active" id="patient-form">
                <div class="form-grid">
                    <div class="form-group">
                        <label>First Name <span class="required">*</span></label>
                        <div class="input-wrapper">
                            <i class="fas fa-user"></i>
                            <input type="text" name="first_name" id="first_name" class="form-control" placeholder="First name">
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Last Name <span class="required">*</span></label>
                        <div class="input-wrapper">
                            <i class="fas fa-user"></i>
                            <input type="text" name="last_name" id="last_name" class="form-control" placeholder="Last name">
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Gender</label>
                        <select name="gender" class="form-control no-icon">
                            <option value="">Select Gender</option>
                            <option value="Male">Male</option>
                            <option value="Female">Female</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Date of Birth</label>
                        <input type="date" name="dob" class="form-control no-icon">
                    </div>

                    <div class="form-group">
                        <label>Phone</label>
                        <div class="input-wrapper">
                            <i class="fas fa-phone"></i>
                            <input type="tel" name="phone" class="form-control" placeholder="Phone number">
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Email <span class="required">*</span></label>
                        <div class="input-wrapper">
                            <i class="fas fa-envelope"></i>
                            <input type="email" name="email" id="email" class="form-control" placeholder="Email address" required>
                        </div>
                    </div>

                    <div class="form-group full-width">
                        <label>Address</label>
                        <textarea name="address" class="form-control no-icon" rows="2" placeholder="Full address"></textarea>
                    </div>
                </div>
            </div>

            <!-- Common Fields for all roles -->
            <div class="form-grid">
                <div class="form-group">
                    <label>Username <span class="required">*</span></label>
                    <div class="input-wrapper">
                        <i class="fas fa-user-circle"></i>
                        <input type="text" name="username" class="form-control" placeholder="Choose a username" required>
                    </div>
                </div>

                <div class="form-group" id="email-group-other" style="display: none;">
                    <label>Email <span class="required">*</span></label>
                    <div class="input-wrapper">
                        <i class="fas fa-envelope"></i>
                        <input type="email" name="email_other" id="email_other" class="form-control" placeholder="Email address">
                    </div>
                </div>

                <div class="form-group">
                    <label>Password <span class="required">*</span></label>
                    <div class="input-wrapper">
                        <i class="fas fa-lock"></i>
                        <input type="password" name="password" class="form-control" placeholder="Password (min 6 chars)" required>
                    </div>
                </div>

                <div class="form-group">
                    <label>Confirm Password <span class="required">*</span></label>
                    <div class="input-wrapper">
                        <i class="fas fa-lock"></i>
                        <input type="password" name="confirm_password" class="form-control" placeholder="Confirm password" required>
                    </div>
                </div>
            </div>

            <button type="submit" class="btn-register">
                <i class="fas fa-user-plus"></i> Create Account
            </button>
        </form>

        <div class="login-link">
            Already have an account? <a href="user_login.php">Login here</a>
        </div>

        <div class="back-home">
            <a href="index.php">
                <i class="fas fa-arrow-left"></i> Back to Home
            </a>
        </div>
    </div>

    <script>
        document.querySelectorAll('.role-tab').forEach(tab => {
            tab.addEventListener('click', function() {
                // Remove active from all tabs
                document.querySelectorAll('.role-tab').forEach(t => t.classList.remove('active'));
                this.classList.add('active');
                
                const role = this.dataset.role;
                document.getElementById('selectedRole').value = role;
                
                const patientForm = document.getElementById('patient-form');
                const emailGroup = document.getElementById('email-group-other');
                const emailInput = document.getElementById('email');
                const emailOther = document.getElementById('email_other');
                const firstNameInput = document.getElementById('first_name');
                const lastNameInput = document.getElementById('last_name');
                
                if (role === 'patient') {
                    // Show patient form
                    patientForm.classList.add('active');
                    emailGroup.style.display = 'none';
                    
                    // Set email field as required
                    emailInput.required = true;
                    emailOther.required = false;
                    emailOther.value = '';
                    
                    // Set patient fields as required
                    firstNameInput.required = true;
                    lastNameInput.required = true;
                } else {
                    // Hide patient form for other roles
                    patientForm.classList.remove('active');
                    emailGroup.style.display = 'block';
                    
                    // Use the other email field
                    emailInput.required = false;
                    emailOther.required = true;
                    
                    // Patient fields not required
                    firstNameInput.required = false;
                    lastNameInput.required = false;
                }
            });
        });
        
        // Copy email value before submit
        document.getElementById('registerForm').addEventListener('submit', function(e) {
            const role = document.getElementById('selectedRole').value;
            if (role !== 'patient') {
                // Copy email from other field
                const emailOther = document.getElementById('email_other').value;
                document.getElementById('email').value = emailOther;
            }
        });
    </script>
</body>
</html>