<?php
session_start();
require_once '../db_connect.php';

$error = '';
$role_filter = isset($_GET['role']) ? $_GET['role'] : '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    
    if (empty($username) || empty($password)) {
        $error = 'Please enter both username and password';
    } else {
        $stmt = $conn->prepare("
            SELECT ua.user_id, ua.username, ua.email, ua.password, ua.entity_id, 
                   ur.role_name, ua.is_active
            FROM user_accounts ua
            JOIN user_roles ur ON ua.role_id = ur.role_id
            WHERE ua.username = ? OR ua.email = ?
        ");
        $stmt->bind_param("ss", $username, $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            
            if (!$user['is_active']) {
                $error = 'Your account has been deactivated. Please contact support.';
            } elseif (password_verify($password, $user['password'])) {
                // Update last login
                $update_stmt = $conn->prepare("UPDATE user_accounts SET last_login = NOW() WHERE user_id = ?");
                $update_stmt->bind_param("i", $user['user_id']);
                $update_stmt->execute();
                
                // Set session variables
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role_name'];
                $_SESSION['entity_id'] = $user['entity_id'];
                
                // Redirect based on role
                switch ($user['role_name']) {
                    case 'patient':
                        header("Location: user_dashboard.php");
                        break;
                    case 'doctor':
                        header("Location: doctor_patients.php");
                        break;
                    case 'nurse':
                        header("Location: nurse_patients.php");
                        break;
                    case 'receptionist':
                        header("Location: receptionist_register.php");
                        break;
                    default:
                        header("Location: user_dashboard.php");
                }
                exit();
            } else {
                $error = 'Invalid username or password';
            }
        } else {
            $error = 'Invalid username or password';
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - HealthCare Plus</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .login-container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            overflow: hidden;
            max-width: 1000px;
            width: 100%;
            display: grid;
            grid-template-columns: 1fr 1fr;
        }

        .login-left {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 3rem;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .login-left h1 {
            font-size: 2.5rem;
            margin-bottom: 1rem;
        }

        .login-left p {
            font-size: 1.1rem;
            margin-bottom: 2rem;
            opacity: 0.9;
        }

        .features-list {
            list-style: none;
        }

        .features-list li {
            padding: 0.8rem 0;
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .features-list i {
            font-size: 1.5rem;
        }

        .login-right {
            padding: 3rem;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .login-header {
            text-align: center;
            margin-bottom: 2rem;
        }

        .login-header h2 {
            color: #2d3748;
            font-size: 2rem;
            margin-bottom: 0.5rem;
        }

        .login-header p {
            color: #718096;
        }

        .role-selector {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .role-btn {
            padding: 1rem;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            background: white;
            cursor: pointer;
            transition: all 0.3s;
            text-align: center;
        }

        .role-btn.active {
            border-color: #667eea;
            background: #f7fafc;
        }

        .role-btn:hover {
            border-color: #667eea;
        }

        .role-btn i {
            font-size: 1.5rem;
            color: #667eea;
            display: block;
            margin-bottom: 0.5rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: #2d3748;
            font-weight: 600;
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
            padding: 1rem 1rem 1rem 3rem;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            font-size: 1rem;
            transition: border-color 0.3s;
        }

        .form-control:focus {
            outline: none;
            border-color: #667eea;
        }

        .alert {
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 1rem;
            background: #fed7d7;
            color: #c53030;
            border: 1px solid #fc8181;
        }

        .remember-forgot {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .remember-forgot a {
            color: #667eea;
            text-decoration: none;
        }

        .remember-forgot a:hover {
            text-decoration: underline;
        }

        .btn-login {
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

        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }

        .register-link {
            text-align: center;
            margin-top: 1.5rem;
            color: #718096;
        }

        .register-link a {
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
        }

        .register-link a:hover {
            text-decoration: underline;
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
            .login-container {
                grid-template-columns: 1fr;
            }
            
            .login-left {
                display: none;
            }

            .role-selector {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-left">
            <h1>Welcome Back!</h1>
            <p>Access your healthcare portal securely</p>
            <ul class="features-list">
                <li>
                    <i class="fas fa-check-circle"></i>
                    <span>Secure & encrypted access</span>
                </li>
                <li>
                    <i class="fas fa-check-circle"></i>
                    <span>24/7 medical record access</span>
                </li>
                <li>
                    <i class="fas fa-check-circle"></i>
                    <span>Easy appointment booking</span>
                </li>
                <li>
                    <i class="fas fa-check-circle"></i>
                    <span>Direct doctor communication</span>
                </li>
            </ul>
        </div>
        
        <div class="login-right">
            <div class="login-header">
                <h2>Sign In</h2>
                <p>Enter your credentials to access your portal</p>
            </div>

            <div class="role-selector">
                <div class="role-btn <?php echo $role_filter == 'patient' ? 'active' : ''; ?>" data-role="patient">
                    <i class="fas fa-user"></i>
                    <div>Patient</div>
                </div>
                <div class="role-btn <?php echo $role_filter == 'doctor' ? 'active' : ''; ?>" data-role="doctor">
                    <i class="fas fa-user-md"></i>
                    <div>Doctor</div>
                </div>
                <div class="role-btn <?php echo $role_filter == 'nurse' ? 'active' : ''; ?>" data-role="nurse">
                    <i class="fas fa-heartbeat"></i>
                    <div>Nurse</div>
                </div>
                <div class="role-btn <?php echo $role_filter == 'receptionist' ? 'active' : ''; ?>" data-role="receptionist">
                    <i class="fas fa-desktop"></i>
                    <div>Staff</div>
                </div>
            </div>

            <?php if ($error): ?>
                <div class="alert">
                    <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label>Username or Email</label>
                    <div class="input-wrapper">
                        <i class="fas fa-user"></i>
                        <input type="text" name="username" class="form-control" 
                               placeholder="Enter your username or email" required>
                    </div>
                </div>

                <div class="form-group">
                    <label>Password</label>
                    <div class="input-wrapper">
                        <i class="fas fa-lock"></i>
                        <input type="password" name="password" class="form-control" 
                               placeholder="Enter your password" required>
                    </div>
                </div>

                <div class="remember-forgot">
                    <label>
                        <input type="checkbox" name="remember"> Remember me
                    </label>
                    <a href="../forgot_password.php">Forgot password?</a>
                </div>

                <button type="submit" class="btn-login">
                    <i class="fas fa-sign-in-alt"></i> Sign In
                </button>
            </form>

            <div class="register-link">
                Don't have an account? <a href="user_register.php">Register here</a>
            </div>

            <div class="back-home">
                <a href="index.php">
                    <i class="fas fa-arrow-left"></i> Back to Home
                </a>
            </div>
        </div>
    </div>

    <script>
        // Role button functionality - provides visual feedback
        document.querySelectorAll('.role-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                document.querySelectorAll('.role-btn').forEach(b => b.classList.remove('active'));
                this.classList.add('active');
                
                // Optional: Update URL without reload (visual only)
                const role = this.getAttribute('data-role');
                const newUrl = new URL(window.location);
                newUrl.searchParams.set('role', role);
                window.history.pushState({}, '', newUrl);
            });
        });
    </script>
</body>
</html>