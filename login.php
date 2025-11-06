<?php
session_start();

// Redirect if already logged in
if (isset($_SESSION['user'])) {
    if ($_SESSION['user']['role'] === 'admin') {
        header("Location: admin-dashboard.php");
    } else {
        header("Location: student-dashboard.php");
    }
    exit;
}

// Database connection
$conn = new mysqli("localhost", "root", "", "student");
if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}

$msg = "";
$msg_type = "";

// Handle login form
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $identifier = trim($_POST['identifier'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);

    if ($identifier !== "" && $password !== "") {
        $stmt = $conn->prepare("
            SELECT * FROM register
            WHERE UPPER(email)=UPPER(?)
               OR UPPER(name)=UPPER(?)
               OR UPPER(regno)=UPPER(?)
            LIMIT 1
        ");
        $stmt->bind_param("sss", $identifier, $identifier, $identifier);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();

            if (password_verify($password, $user['password']) || $user['password'] === $password) {
                $role = $user['role'] ?? 'student';

                $_SESSION['user'] = [
                    'unique_id' => $user['unique_id'] ?? null,
                    'name' => $user['name'],
                    'email' => $user['email'],
                    'regno' => $user['regno'],
                    'role' => $role
                ];

                // Remember Me cookie (valid for 7 days)
                if ($remember) {
                    setcookie("remember_user", $identifier, time() + (86400 * 7), "/");
                } else {
                    setcookie("remember_user", "", time() - 3600, "/");
                }

                $msg = "✅ Login successful! Redirecting...";
                $msg_type = "ok";

                if ($role === 'admin') {
                    header("refresh:1.5;url=admin-dashboard.php");
                } else {
                    header("refresh:1.5;url=student-dashboard.php");
                }
            } else {
                $msg = "❌ Incorrect password!";
                $msg_type = "err";
            }
        } else {
            $msg = "⚠️ No account found with that Name, Email, or Reg No.";
            $msg_type = "err";
        }

        $stmt->close();
    } else {
        $msg = "Please fill in all fields!";
        $msg_type = "err";
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Login – HAFEDPOLY Portal</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
<style>
*{box-sizing:border-box;font-family:Poppins,system-ui,-apple-system,Segoe UI,Roboto,Ubuntu,Arial;margin:0;padding:0;}
body{
  height:100vh;
  background:#007bff;
  display:flex;
  align-items:center;
  justify-content:center;
  overflow:hidden;
  color:#222;
  position:relative;
}
#networkCanvas{
  position:fixed;
  top:0;left:0;
  width:100%;height:100%;
  z-index:-1;
}
.box{
  width:100%;
  max-width:400px;
  background:#fff;
  border-radius:20px;
  padding:35px 28px;
  box-shadow:0 10px 40px rgba(0,0,0,.2);
  position:relative;
  animation:slideUp .7s ease;
  z-index:2;
}
@keyframes slideUp{from{opacity:0;transform:translateY(40px);}to{opacity:1;transform:translateY(0);}}
h1{text-align:center;margin-bottom:10px;color:#007bff;}
p.sub{text-align:center;color:#555;margin-bottom:22px;font-size:14px;}
label{display:block;margin-top:12px;font-weight:600;color:#333;}
input{
  width:100%;
  padding:12px;
  border:1px solid #ccc;
  border-radius:10px;
  margin-top:6px;
  outline:none;
  transition:.2s;
  font-size:14px;
}
input:focus{border-color:#007bff;box-shadow:0 0 0 4px rgba(0,123,255,.12);}
.pass-wrap{position:relative;}
.toggle{position:absolute;right:10px;top:50%;transform:translateY(-50%);font-size:14px;color:#007bff;cursor:pointer;}
.remember{margin-top:10px;display:flex;align-items:center;gap:8px;font-size:13px;color:#444;}
.remember input{width:auto;margin:0;}
button{
  width:100%;
  padding:12px;
  border:none;
  border-radius:10px;
  background:#007bff;
  color:#fff;
  font-weight:700;
  margin-top:18px;
  cursor:pointer;
  font-size:15px;
  transition:.3s;
}
button:hover{background:#005ecb;transform:translateY(-2px);}
.msg{margin-top:12px;text-align:center;font-weight:600;font-size:14px;}
.err{color:#d60000;}
.ok{color:#188038;}
.small{text-align:center;margin-top:14px;font-size:13px;}
.small a{color:#007bff;text-decoration:none;}
.small a:hover{text-decoration:underline;}
.loader{
  display:none;
  position:absolute;
  top:0;left:0;
  width:100%;height:100%;
  background:rgba(255,255,255,.8);
  border-radius:20px;
  align-items:center;
  justify-content:center;
  z-index:5;
}
.loader.active{display:flex;}
.loader span{
  width:40px;height:40px;
  border:4px solid #007bff;
  border-top-color:transparent;
  border-radius:50%;
  animation:spin 1s linear infinite;
}
@keyframes spin{to{transform:rotate(360deg);}}
</style>
</head>
<body>
<canvas id="networkCanvas"></canvas>
<div class="box">
  <div class="loader" id="loader"><span></span></div>
  <h1>Login</h1>
  <p class="sub">Access your HAFEDPOLY Portal</p>

  <?php if($msg): ?>
  <div class="msg <?= $msg_type ?>"><?= htmlspecialchars($msg) ?></div>
  <?php endif; ?>

  <form action="" method="POST" id="loginForm">
    <label>Name, Email, or Reg No</label>
    <input type="text" name="identifier" placeholder="Enter your Name, Email, or Reg No" 
      value="<?= htmlspecialchars($_COOKIE['remember_user'] ?? '') ?>" required>

    <label>Password</label>
    <div class="pass-wrap">
      <input type="password" name="password" id="password" placeholder="Enter Password" required>
      <span class="toggle" id="togglePass"><i class="fa-solid fa-eye"></i></span>
    </div>

    <div class="remember">
      <input type="checkbox" name="remember" id="remember" <?= isset($_COOKIE['remember_user']) ? 'checked' : '' ?>>
      <label for="remember">Remember me</label>
    </div>

    <button type="submit">Login</button>
  </form>

  <div class="small">
    <a href="forgot-password.php">Forgot Password?</a> |
    <a href="register.php">Register</a>
  </div>
</div>

<script>
// Password toggle
const passwordField = document.getElementById('password');
const toggle = document.getElementById('togglePass');
toggle.onclick = () => {
  const type = passwordField.type === 'password' ? 'text' : 'password';
  passwordField.type = type;
  toggle.innerHTML = type === 'password'
    ? '<i class="fa-solid fa-eye"></i>'
    : '<i class="fa-solid fa-eye-slash"></i>';
};

// Loader
const form = document.getElementById('loginForm');
const loader = document.getElementById('loader');
form.addEventListener('submit', () => loader.classList.add('active'));

// Network background (blue)
const canvas = document.getElementById('networkCanvas');
const ctx = canvas.getContext('2d');
function resizeCanvas(){canvas.width=window.innerWidth;canvas.height=window.innerHeight;}
resizeCanvas(); window.addEventListener('resize', resizeCanvas);
let nodes = Array.from({length:90},()=>({
  x:Math.random()*canvas.width,
  y:Math.random()*canvas.height,
  vx:(Math.random()-0.5)*0.8,
  vy:(Math.random()-0.5)*0.8,
  r:Math.random()*3+1
}));
function animate(){
  ctx.clearRect(0,0,canvas.width,canvas.height);
  nodes.forEach(n=>{
    n.x+=n.vx; n.y+=n.vy;
    if(n.x<0||n.x>canvas.width) n.vx*=-1;
    if(n.y<0||n.y>canvas.height) n.vy*=-1;
    ctx.beginPath();
    ctx.arc(n.x,n.y,n.r,0,Math.PI*2);
    ctx.fillStyle="rgba(255,255,255,0.7)";
    ctx.fill();
  });
  for(let i=0;i<nodes.length;i++){
    for(let j=i+1;j<nodes.length;j++){
      const dx=nodes[i].x-nodes[j].x, dy=nodes[i].y-nodes[j].y;
      const dist=Math.sqrt(dx*dx+dy*dy);
      if(dist<130){
        ctx.beginPath();
        ctx.moveTo(nodes[i].x,nodes[i].y);
        ctx.lineTo(nodes[j].x,nodes[j].y);
        ctx.strokeStyle=`rgba(255,255,255,${1-dist/130})`;
        ctx.stroke();
      }
    }
  }
  requestAnimationFrame(animate);
}
animate();
</script>
</body>
</html>

