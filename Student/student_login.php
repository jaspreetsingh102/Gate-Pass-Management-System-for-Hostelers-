<?php
session_start();

// ✅ Database connection
$conn = new mysqli("localhost", "root", "", "gatepass");
if ($conn->connect_error) {
    die("❌ Database connection failed: " . $conn->connect_error);
}

$error = "";

// ✅ Handle form submission
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $studentId = trim($_POST["studentId"]);
    $password  = trim($_POST["password"]);

    // Fetch student record
    $sql = "SELECT * FROM s_db WHERE Enrollment_No = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $studentId);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        // Plain text password check
        if ($password === $row["Password"]) {
            $_SESSION["username"] = $row["Enrollment_No"];
            header("Location: student.php");
            exit();
        } else {
            $error = "❌ Invalid password!";
        }
    } else {
        $error = "❌ Student ID not found!";
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>Student Login - GatePass Management System</title>
  <style>
    :root{
      --bg:#060617;
      --card:#0f1724;
      --accent:#6ee7b7;
      --muted:#9aa4b2;
    }
    html,body{height:100%;margin:0;font-family:Inter,system-ui,-apple-system,"Segoe UI",Roboto,"Helvetica Neue",Arial; background:var(--bg); color:#e6eef6;}
    .background-container{position:fixed;inset:0;overflow:hidden;z-index:0}
    .gradient-orb{position:absolute;border-radius:50%;filter:blur(60px);opacity:.35;animation:float 12s ease-in-out infinite;}
    .orb-1{width:420px;height:420px;left:-80px;top:-60px;background:linear-gradient(135deg,#7dd3fc,#60a5fa);animation-duration:18s}
    .orb-2{width:320px;height:320px;right:-100px;top:40px;background:linear-gradient(135deg,#a78bfa,#f472b6);animation-duration:14s}
    .orb-3{width:260px;height:260px;left:20%;bottom:-80px;background:linear-gradient(135deg,#34d399,#fbbf24);animation-duration:20s}
    @keyframes float{0%,100%{transform:translateY(0)}50%{transform:translateY(-30px)}}
    .wave-container{position:absolute;left:0;right:0;bottom:-10vh;height:50vh;pointer-events:none;opacity:.12}
    .wave{position:absolute;width:200%;height:100%;left:-50%;bottom:0;background:radial-gradient(circle at 10% 20%, rgba(255,255,255,0.06), transparent 20%), radial-gradient(circle at 80% 80%, rgba(255,255,255,0.03), transparent 20%);transform-origin:center;animation:wave 8s linear infinite}
    .wave-1{animation-duration:20s}
    .wave-2{animation-duration:14s;opacity:.7}
    .wave-3{animation-duration:10s;opacity:.5}
    @keyframes wave{from{transform:translateX(0)}to{transform:translateX(-25%)}}
    .particles-container{position:absolute;inset:0;pointer-events:none}
    .particle{position:absolute;width:6px;height:6px;border-radius:50%;background:rgba(255,255,255,0.06);filter:blur(0.5px)}
    .particle-1{left:6%;top:8%}.particle-2{left:18%;top:22%}.particle-3{left:30%;top:10%}.particle-4{left:42%;top:28%}.particle-5{left:55%;top:6%}
    .particle-6{left:68%;top:18%}.particle-7{left:80%;top:12%}.particle-8{left:88%;top:26%}.particle-9{left:14%;top:70%}.particle-10{left:26%;top:62%}
    .particle-11{left:36%;top:78%}.particle-12{left:48%;top:66%}.particle-13{left:60%;top:80%}.particle-14{left:72%;top:70%}.particle-15{left:84%;top:78%}
    .particle-16{left:6%;top:84%}.particle-17{left:22%;top:86%}.particle-18{left:40%;top:88%}.particle-19{left:58%;top:92%}.particle-20{left:76%;top:90%}
    .geometric-shapes{position:absolute;inset:auto 4% 20% auto;display:flex;gap:10px}
    .shape{width:48px;height:48px;background:rgba(255,255,255,0.03);backdrop-filter:blur(2px);border-radius:8px}
    .shape.triangle{clip-path:polygon(50% 0,0 100%,100% 100%);background:linear-gradient(135deg,#60a5fa,#7dd3fc)}
    .shape.hexagon{clip-path:polygon(25% 0,75% 0,100% 50%,75% 100%,25% 100%,0 50%);background:linear-gradient(135deg,#f472b6,#a78bfa)}
    .shape.diamond{transform:rotate(45deg);background:linear-gradient(135deg,#34d399,#86efac)}
    .shape.pentagon{clip-path:polygon(50% 0,100% 38%,82% 100%,18% 100%,0 38%);background:linear-gradient(135deg,#fbbf24,#fb7185)}
    .energy-rings{position:absolute;right:2rem;top:8%;display:flex;flex-direction:column;gap:12px}
    .energy-ring{width:90px;height:90px;border-radius:50%;border:2px solid rgba(255,255,255,0.04);box-shadow:0 8px 30px rgba(0,0,0,0.6)}
    .ring-1{transform:scale(1);animation:spin 8s linear infinite}
    .ring-2{transform:scale(.9);animation:spin 12s linear reverse infinite}
    .ring-3{transform:scale(.8);animation:spin 14s linear infinite}
    @keyframes spin{from{transform:rotate(0)}to{transform:rotate(360deg)}}
    .main-container{position:relative;z-index:2;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:3rem}
    .login-card{width:360px;background:linear-gradient(180deg, rgba(255,255,255,0.03), rgba(255,255,255,0.02));border-radius:16px;padding:20px;box-shadow:0 12px 40px rgba(2,6,23,0.6);backdrop-filter:blur(6px)}
    .login-header{text-align:center;margin-bottom:14px}
    .lock-icon{font-size:32px;margin-bottom:6px}
    .login-header h1{margin:0;font-size:20px}
    .login-header p{margin:4px 0 0;color:var(--muted);font-size:13px}
    .login-form{display:flex;flex-direction:column;gap:14px}
    .form-group{display:flex;flex-direction:column;gap:6px}
    label{font-size:13px;color:var(--muted)}
    input[type="text"],input[type="password"]{padding:10px 12px;border-radius:8px;border:1px solid rgba(255,255,255,0.04);background:transparent;color:inherit;outline:none}
    .password-container{display:flex;align-items:center;gap:8px}
    .password-toggle{background:transparent;border:none;color:inherit;cursor:pointer;padding:6px;border-radius:8px}
    .login-button{position:relative;overflow:hidden;padding:12px;border-radius:10px;border:0;background:linear-gradient(90deg,#06b6d4,#7c3aed);color:#042c3c;font-weight:700;cursor:pointer}
    .button-text{position:relative;z-index:2}
    .error-msg{color:#f87171;font-size:14px;text-align:center;margin-top:8px}
  </style>
</head>
<body>
  <!-- Background visuals -->
  <div class="background-container">
    <div class="gradient-orb orb-1"></div>
    <div class="gradient-orb orb-2"></div>
    <div class="gradient-orb orb-3"></div>
    <div class="wave-container">
      <div class="wave wave-1"></div>
      <div class="wave wave-2"></div>
      <div class="wave wave-3"></div>
    </div>
    <div class="particles-container">
      <div class="particle particle-1"></div><div class="particle particle-2"></div><div class="particle particle-3"></div><div class="particle particle-4"></div>
      <div class="particle particle-5"></div><div class="particle particle-6"></div><div class="particle particle-7"></div><div class="particle particle-8"></div>
      <div class="particle particle-9"></div><div class="particle particle-10"></div><div class="particle particle-11"></div><div class="particle particle-12"></div>
      <div class="particle particle-13"></div><div class="particle particle-14"></div><div class="particle particle-15"></div><div class="particle particle-16"></div>
      <div class="particle particle-17"></div><div class="particle particle-18"></div><div class="particle particle-19"></div><div class="particle particle-20"></div>
    </div>
    <div class="geometric-shapes">
      <div class="shape triangle"></div><div class="shape hexagon"></div><div class="shape diamond"></div><div class="shape pentagon"></div>
    </div>
    <div class="energy-rings">
      <div class="energy-ring ring-1"></div><div class="energy-ring ring-2"></div><div class="energy-ring ring-3"></div>
    </div>
  </div>

  <!-- Main Content -->
  <div class="main-container">
    <div class="login-card">
      <div class="login-header">
        <div class="lock-icon">🔒</div>
        <h1>Student Login</h1>
        <p>Access your GatePass Management System</p>
      </div>

      <?php if (!empty($error)): ?>
        <div class="error-msg"><?= $error ?></div>
      <?php endif; ?>

      <form class="login-form" method="POST">
        <div class="form-group">
          <label for="studentId">Student ID</label>
          <input type="text" id="studentId" name="studentId" required />
        </div>
        <div class="form-group">
          <label for="password">Password</label>
          <div class="password-container">
            <input type="password" id="password" name="password" required />
            <button type="button" class="password-toggle" onclick="togglePassword()">👁️</button>
          </div>
        </div>
        <button type="submit" class="login-button">
          <span class="button-text">Sign In</span>
        </button>
      </form>
    </div>
  </div>

  <script>
    function togglePassword(){
      const input = document.getElementById("password");
      if(input.type === "password"){
        input.type = "text";
      } else {
        input.type = "password";
      }
    }
  </script>
</body>
</html>
