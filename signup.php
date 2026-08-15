<?php
require "db_connect.php"; // Assuming this file connects to your database

$msg = "";
$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = trim($_POST["full_name"]);
    $email = trim($_POST["email"]);
    $pass = trim($_POST["password"]);

    // Basic validation
    if (empty($name) || empty($email) || empty($pass)) {
        $error = "Please fill in all fields.";
    } elseif (strlen($pass) < 6) {
        $error = "Password must be at least 6 characters long.";
    } else {
        // Hash the password
        $hash = password_hash($pass, PASSWORD_BCRYPT);

        // Check if the database connection object ($conn) exists
        if (isset($conn)) {
            // Prepare the statement to insert user
            $stmt = $conn->prepare("INSERT INTO users (full_name, email, password) VALUES (?, ?, ?)");
            // Handle potential unique constraint violation (email)
            $stmt->bind_param("sss", $name, $email, $hash);

            if ($stmt->execute()) {
                $msg = "Account successfully created! You can now <a href='login.php'>Login</a>.";
            } else {
                // Check if the error is due to a duplicate email (assuming email is unique)
                if ($conn->errno == 1062) { // 1062 is the MySQL error code for Duplicate entry
                    $error = "The email address is already registered. Please use a different one or <a href='login.php'>login</a>.";
                } else {
                    $error = "An error occurred during registration. Please try again.";
                }
            }
            $stmt->close();
        } else {
            $error = "Database connection error.";
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Registration | Admin Panel</title>
    <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/twitter-bootstrap/3.3.7/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/ionicons/2.0.1/css/ionicons.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/admin-lte/2.4.8/css/AdminLTE.min.css">

    <link href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,600,700,300italic,400italic,600italic" rel="stylesheet">
</head>

<body class="hold-transition register-page">
<div class="register-box">
    <div class="register-logo">
        <a href="index.php"><b>Admin</b>SIGNUP</a>
    </div>

    <div class="register-box-body">
        <p class="login-box-msg">Register a new membership</p>

        <?php if (!empty($msg)): ?>
            <div class="alert alert-success">
                <i class="icon fa fa-check"></i> <?php echo $msg; ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger">
                <i class="icon fa fa-ban"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group has-feedback">
                <input type="text" name="full_name" class="form-control" placeholder="Full name" value="<?php echo isset($name) ? htmlspecialchars($name) : ''; ?>" required>
                <span class="glyphicon glyphicon-user form-control-feedback"></span>
            </div>
            <div class="form-group has-feedback">
                <input type="email" name="email" class="form-control" placeholder="Email" value="<?php echo isset($email) ? htmlspecialchars($email) : ''; ?>" required>
                <span class="glyphicon glyphicon-envelope form-control-feedback"></span>
            </div>
            <div class="form-group has-feedback">
                <input type="password" name="password" class="form-control" placeholder="Password (min 6 chars)" required>
                <span class="glyphicon glyphicon-lock form-control-feedback"></span>
            </div>
            <div class="row">
                <div class="col-xs-8">
                    </div>
                <div class="col-xs-4">
                    <button type="submit" class="btn btn-primary btn-block btn-flat">Register</button>
                </div>
                </div>
        </form>

        <a href="login.php" class="text-center">I already have a membership</a>
    </div>
    </div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.3.1/jquery.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/twitter-bootstrap/3.3.7/js/bootstrap.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/admin-lte/2.4.8/js/adminlte.min.js"></script>
</body>
</html>