<?php
session_start();
require_once 'db_connect.php';
date_default_timezone_set('Asia/Karachi');

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'PHPMailer-master/src/Exception.php';
require 'PHPMailer-master/src/PHPMailer.php';
require 'PHPMailer-master/src/SMTP.php';

if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php"); // redirect if logged in
    exit();
}

// Clear previous reset sessions if page loads fresh
if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    unset($_SESSION['reset_email']);
    unset($_SESSION['reset_token_id']);
    unset($_SESSION['reset_user_id']);
}

$error = '';
$success = '';
$step = 1;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    // STEP 1: SEND PIN
    if (isset($_POST['step']) && $_POST['step'] == 1) {
        $input = trim($_POST['input']); // email or full_name

        if (empty($input)) {
            $error = 'Please enter your email or full name';
        } else {
            // Find user by email or full_name
            $stmt = $conn->prepare("SELECT id, email, full_name FROM users WHERE email = ? OR full_name = ? LIMIT 1");
            $stmt->bind_param("ss", $input, $input);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows > 0) {
                $user = $result->fetch_assoc();

                // Generate 6-digit PIN
                $pin = sprintf("%06d", mt_rand(0, 999999));
                $expires_at = date('Y-m-d H:i:s', strtotime('+15 minutes'));

                // Save in password_resets
                $stmt2 = $conn->prepare("INSERT INTO password_resets (email, token, expires_at) VALUES (?, ?, ?)");
                $stmt2->bind_param("sss", $user['email'], $pin, $expires_at);

                if ($stmt2->execute()) {
                    // Send email via PHPMailer
                    $mail = new PHPMailer(true);
                    try {
                        $mail->isSMTP();
                        $mail->Host       = 'smtp.gmail.com';
                        $mail->SMTPAuth   = true;
                        $mail->Username   = ''; // your email
                        $mail->Password   = '';   // app password
                        $mail->SMTPSecure = 'tls';
                        $mail->Port       = 587;

                        $mail->setFrom('', 'Medical Record System');
                        $mail->addAddress($user['email']);

                        $mail->isHTML(false);
                        $mail->Subject = "Password Reset PIN";
                        $mail->Body    = "Hello {$user['full_name']},\n\nYour password reset PIN is: {$pin}\nIt will expire in 15 minutes.\n\nIf you did not request this, please ignore.";

                        $mail->send();

                        $success = 'A 6-digit PIN has been sent to your email.';
                        $step = 2;
                        $_SESSION['reset_email'] = $user['email'];
                        $_SESSION['reset_user_id'] = $user['id'];
                    } catch (Exception $e) {
                        $error = 'Email could not be sent. Error: ' . $mail->ErrorInfo;
                    }
                } else {
                    $error = 'Error processing request. Please try again.';
                }
                $stmt2->close();
            } else {
                $error = 'No user found with that email or full name';
            }
            $stmt->close();
        }

    // STEP 2: VERIFY PIN
    } elseif (isset($_POST['step']) && $_POST['step'] == 2) {
        $pin = trim($_POST['pin']);
        $email = $_SESSION['reset_email'] ?? '';
        $user_id = $_SESSION['reset_user_id'] ?? 0;

        if (empty($pin)) {
            $error = 'Please enter the PIN';
            $step = 2;
        } else {
            $stmt = $conn->prepare("SELECT id FROM password_resets WHERE email = ? AND token = ? AND expires_at > NOW() ORDER BY id DESC LIMIT 1");
            $stmt->bind_param("ss", $email, $pin);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows > 0) {
                $token_data = $result->fetch_assoc();

                // Mark token as used
                $conn->query("UPDATE password_resets SET expires_at = NOW() WHERE id = {$token_data['id']}");

                $_SESSION['reset_token_id'] = $token_data['id'];

                $success = 'PIN verified! Please enter your new password.';
                $step = 3;
            } else {
                $error = 'Invalid or expired PIN';
                $step = 2;
            }
            $stmt->close();
        }

    // STEP 3: RESET PASSWORD
    } elseif (isset($_POST['step']) && $_POST['step'] == 3) {
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        $user_id = $_SESSION['reset_user_id'] ?? 0;

        if (empty($new_password) || empty($confirm_password)) {
            $error = 'Please fill both password fields';
            $step = 3;
        } elseif ($new_password !== $confirm_password) {
            $error = 'Passwords do not match';
            $step = 3;
        } elseif (strlen($new_password) < 6) {
            $error = 'Password must be at least 6 characters';
            $step = 3;
        } else {
            $hashed = password_hash($new_password, PASSWORD_DEFAULT);

            $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->bind_param("si", $hashed, $user_id);

            if ($stmt->execute()) {
                unset($_SESSION['reset_email']);
                unset($_SESSION['reset_user_id']);
                unset($_SESSION['reset_token_id']);

                $success = 'Password reset successfully! You can now login.';
                $step = 4;
            } else {
                $error = 'Error resetting password. Try again.';
                $step = 3;
            }
            $stmt->close();
        }
    }
} else {
    $step = 1;
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Forgot Password | Medical Record System</title>
    <link rel="stylesheet" href="bootstrap/css/bootstrap.min.css">
    <link rel="stylesheet" href="dist/css/AdminLTE.min.css">
</head>
<body class="hold-transition login-page">
<div class="login-box">
    <div class="login-logo"><b>Medical Record System</b></div>
    <div class="login-box-body">
        <p class="login-box-msg">Reset Your Password</p>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <?php if ($step == 1): ?>
        <form method="post">
            <input type="hidden" name="step" value="1">
            <div class="form-group">
                <input type="text" name="input" class="form-control" placeholder="Email or Full Name" required>
            </div>
            <div class="row">
                <div class="col-xs-8"><a href="login.php">Back to Login</a></div>
                <div class="col-xs-4"><button type="submit" class="btn btn-primary btn-block">Send PIN</button></div>
            </div>
        </form>

        <?php elseif ($step == 2): ?>
        <form method="post">
            <input type="hidden" name="step" value="2">
            <div class="form-group">
                <input type="text" name="pin" class="form-control" placeholder="Enter 6-digit PIN" maxlength="6" required>
            </div>
            <div class="row">
                <div class="col-xs-8"><a href="forgot_password.php">Resend PIN</a></div>
                <div class="col-xs-4"><button type="submit" class="btn btn-primary btn-block">Verify PIN</button></div>
            </div>
        </form>

        <?php elseif ($step == 3): ?>
        <form method="post">
            <input type="hidden" name="step" value="3">
            <div class="form-group">
                <input type="password" name="new_password" class="form-control" placeholder="New Password" required>
            </div>
            <div class="form-group">
                <input type="password" name="confirm_password" class="form-control" placeholder="Confirm Password" required>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Reset Password</button>
        </form>

        <?php elseif ($step == 4): ?>
        <div class="text-center">
            <a href="login.php" class="btn btn-success">Go to Login</a>
        </div>
        <?php endif; ?>
    </div>
</div>
<script src="bootstrap/js/bootstrap.min.js"></script>
</body>
</html>
