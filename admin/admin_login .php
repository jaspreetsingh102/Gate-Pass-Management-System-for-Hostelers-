<?php
// ============ CONFIG ============
$DB_HOST = "localhost";
$DB_USER = "root";
$DB_PASS = "";
$DB_NAME = "gatepass";

session_start();

// Connect DB
$conn = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
if ($conn->connect_error) {
    die("DB Connection Failed: " . $conn->connect_error);
}

// Create admin table if not exists
$conn->query("CREATE TABLE IF NOT EXISTS admin (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

// Create first admin (only if no admin exists)
if (isset($_POST['setup'])) {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $pass = $_POST['password'];
    $cpass = $_POST['cpassword'];

    $check = $conn->query("SELECT id FROM admin LIMIT 1");
    if ($check->num_rows == 0) {
        if ($pass === $cpass && strlen($pass) >= 6) {
            $hash = password_hash($pass, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO admin(username,email,password) VALUES(?,?,?)");
            $stmt->bind_param("sss", $username, $email, $hash);
            if ($stmt->execute()) {
                $msg = "✅ Admin account created, you can now login.";
            } else {
                $error = "Error: " . $conn->error;
            }
        } else {
            $error = "Passwords do not match or too short!";
        }
    } else {
        $error = "Admin already exists.";
    }
}

// Login
if (isset($_POST['login'])) {
    $email = trim($_POST['email']);
    $pass = $_POST['password'];

    $stmt = $conn->prepare("SELECT id,username,password FROM admin WHERE email=?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();
    if ($stmt->num_rows > 0) {
        $stmt->bind_result($id, $uname, $hash);
        $stmt->fetch();
        if (password_verify($pass, $hash)) {
            $_SESSION['admin_id'] = $id;
            $_SESSION['admin_name'] = $uname;
            header("Location: admin.php");
            exit;
        } else {
            $error = "Invalid password.";
        }
    } else {
        $error = "No account found.";
    }
}
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: admin_login.php");
    exit;
}
$loggedIn = isset($_SESSION['admin_id']);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Admin Login</title>
    <style>
    body {
        margin: 0;
        font-family: Arial, sans-serif;
        background: linear-gradient(135deg, #0f172a, #1e293b);
        color: #e2e8f0;
        display: flex;
        height: 100vh;
        justify-content: center;
        align-items: center;
    }

    .card {
        background: rgba(255, 255, 255, 0.05);
        padding: 25px;
        border-radius: 16px;
        width: 350px;
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.5);
        animation: fadeIn .7s ease-in;
    }

    @keyframes fadeIn {
        from {
            opacity: 0;
            transform: translateY(20px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    h2 {
        margin-top: 0;
    }

    .input {
        width: 100%;
        padding: 10px;
        margin: 8px 0;
        border: none;
        border-radius: 10px;
        background: rgba(255, 255, 255, 0.1);
        color: #fff;
    }

    .btn {
        width: 100%;
        padding: 10px;
        background: linear-gradient(135deg, #6366f1, #22d3ee);
        color: #fff;
        border: none;
        border-radius: 10px;
        cursor: pointer;
        font-weight: bold;
    }

    .alert {
        padding: 8px;
        margin-bottom: 10px;
        border-radius: 8px;
    }

    .error {
        background: rgba(239, 68, 68, 0.2);
        color: #fecaca;
    }

    .success {
        background: rgba(34, 197, 94, 0.2);
        color: #bbf7d0;
    }
    </style>
</head>

<body>
    <div class="card">
        <?php if(isset($error)): ?><div class="alert error"><?= $error ?></div><?php endif; ?>
        <?php if(isset($msg)): ?><div class="alert success"><?= $msg ?></div><?php endif; ?>

        <?php if($loggedIn): ?>
        <h2>Welcome, <?= $_SESSION['admin_name'] ?> 🎉</h2>
        <p>You are logged in as Admin.</p>
        <a href="?logout=1"><button class="btn">Logout</button></a>
        <?php else: ?>
        <?php
  $res = $conn->query("SELECT COUNT(*) as c FROM admin");
  $row = $res->fetch_assoc();
  if($row['c']==0): ?>
        <h2>Setup Admin</h2>
        <form method="post">
            <input type="hidden" name="setup" value="1">
            <input class="input" type="text" name="username" placeholder="Full Name" required>
            <input class="input" type="email" name="email" placeholder="Email" required>
            <input class="input" type="password" name="password" placeholder="Password (min 6)" required>
            <input class="input" type="password" name="cpassword" placeholder="Confirm Password" required>
            <button class="btn" type="submit">Create Admin</button>
        </form>
        <?php else: ?>
        <h2>Admin Login</h2>
        <form method="post">
            <input type="hidden" name="login" value="1">
            <input class="input" type="email" name="email" placeholder="Email" required>
            <input class="input" type="password" name="password" placeholder="Password" required>
            <button class="btn" type="submit">Login</button>
        </form>
        <?php endif; ?>
        <?php endif; ?>
    </div>
</body>

</html>