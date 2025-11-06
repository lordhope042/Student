<?php
session_start();
$conn = new mysqli("localhost", "root", "", "student");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$msg = ""; 
$msg_type = "";
$generated_id = "";

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $regno = strtoupper(trim($_POST['regno']));
    $level = $_POST['level'];
    $department = $_POST['department'];
    $password = $_POST['password'];

    $photo = null;
    if (isset($_FILES['photo']) && $_FILES['photo']['error'] == 0) {
        $photo = file_get_contents($_FILES['photo']['tmp_name']);
    }

    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    $conn->query("CREATE TABLE IF NOT EXISTS register (
        id INT AUTO_INCREMENT PRIMARY KEY,
        unique_id VARCHAR(100) NOT NULL,
        name VARCHAR(100) NOT NULL,
        email VARCHAR(100) NOT NULL,
        regno VARCHAR(50) NOT NULL,
        level VARCHAR(20) NOT NULL,
        department VARCHAR(100) NOT NULL,
        password VARCHAR(255) NOT NULL,
        photo LONGBLOB,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    $check = $conn->prepare("SELECT * FROM register WHERE email=? OR regno=?");
    $check->bind_param("ss", $email, $regno);
    $check->execute();
    $result = $check->get_result();

    if ($result->num_rows > 0) {
        $msg = "Email or Reg No already registered!";
        $msg_type = "err";
    } else {
        $generated_id = strtoupper("HAF-" . substr(md5(uniqid(mt_rand(), true)), 0, 8));

        $stmt = $conn->prepare("INSERT INTO register (unique_id, name, email, regno, level, department, password, photo) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssssss", $generated_id, $name, $email, $regno, $level, $department, $hashed_password, $photo);
        
        if ($stmt->execute()) {
            $msg = "✅ Registration successful!<br>Your Student ID: <strong>$generated_id</strong><br>Redirecting to login...";
            $msg_type = "ok";
            header("refresh:5;url=login.php");
        } else {
            $msg = "Error saving data! Please try again.";
            $msg_type = "err";
        }
        $stmt->close();
    }
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Student Registration – HAFEDPOLY</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
<style>
*{box-sizing:border-box;font-family:Poppins,system-ui,-apple-system,Segoe UI,Roboto,Ubuntu,Arial;margin:0;padding:0;}
body{min-height:100vh;display:flex;align-items:center;justify-content:center;padding:16px;background:#007bff;position:relative;overflow-x:auto;color:#222;}
#networkCanvas{position:fixed;top:0;left:0;width:100%;height:100%;z-index:-1;}
.box{width:100%;max-width:480px;background:#fff;border-radius:16px;padding:28px 24px;box-shadow:0 10px 30px rgba(0,0,0,.15);animation:fadeIn .5s ease;position:relative;z-index:1;}
@keyframes fadeIn{from{opacity:0;transform:translateY(10px)}to{opacity:1;transform:translateY(0)}}
h1{margin-bottom:8px;color:#007bff;font-size:24px;text-align:center;}
p.sub{margin-bottom:18px;text-align:center;color:#555;font-size:14px;}
label{display:block;margin-top:12px;font-weight:600;color:#333;}
input,select{width:100%;padding:12px;border:1px solid #ccc;border-radius:10px;margin-top:6px;outline:none;transition:.2s;font-size:14px;}
input:focus,select:focus{border-color:#007bff;box-shadow:0 0 0 4px rgba(0,123,255,.12);}
.row{display:grid;grid-template-columns:1fr 1fr;gap:10px;}
.pass-wrap{position:relative;}
.toggle{position:absolute;right:10px;top:50%;transform:translateY(-50%);font-size:14px;color:#007bff;cursor:pointer;user-select:none;}
button{width:100%;padding:12px;border:none;border-radius:10px;background:#007bff;color:#fff;font-weight:700;margin-top:16px;cursor:pointer;font-size:14px;transition:.3s;}
button:hover{background:#005ecb;}
.msg{margin-top:12px;text-align:center;font-weight:600;font-size:14px;}
.err{color:#d60000;}
.ok{color:#188038;}
.small{margin-top:14px;text-align:center;font-size:13px;}
.small a{color:#007bff;text-decoration:none;}
.small a:hover{text-decoration:underline;}
#pass-popup{display:none;background:#f9f9f9;border:1px solid #ccc;padding:10px;border-radius:8px;font-size:13px;margin-top:8px;}
#pass-popup p{margin:4px 0;}
.valid{color:green;}
.invalid{color:red;}

/* Spinner overlay */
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
<div class="loader" id="loader"><span></span></div>

<div class="box">
<h1>Student Registration</h1>
<p class="sub">HAFEDPOLY Portal</p>

<?php if($msg): ?>
<div class="msg <?= $msg_type ?>"><?= $msg ?></div>
<?php endif; ?>

<form id="form" action="" method="POST" enctype="multipart/form-data">
<label>Full Name</label>
<input id="name" name="name" placeholder="e.g. Aisha Bello" required>

<label>Email</label>
<input id="email" name="email" type="email" placeholder="e.g. aisha@mail.com" required>

<label>Reg No</label>
<input id="regno" name="regno" placeholder="e.g. NDCS/22/034" required>

<div class="row">
  <div>
    <label>Level</label>
    <select id="level" name="level" required>
      <option value="">-- Select Level --</option>
      <option>ND1</option>
      <option>ND2</option>
      <option>HND1</option>
      <option>HND2</option>
    </select>
  </div>
  <div>
    <label>Department (auto)</label>
    <input id="dept" name="department" placeholder="Auto from Reg No" readonly>
  </div>
</div>

<label>Profile Photo (optional)</label>
<input type="file" name="photo" accept="image/*">

<label>Password</label>
<div class="pass-wrap">
<input id="password" name="password" type="password" placeholder="Min 8 characters" required>
<span class="toggle" id="togglePass1"><i class="fa-solid fa-eye"></i></span>
</div>

<div id="pass-popup">
<p id="letter" class="invalid">At least one lowercase letter</p>
<p id="capital" class="invalid">At least one uppercase letter</p>
<p id="number" class="invalid">At least one number</p>
<p id="special" class="invalid">At least one special character</p>
<p id="length" class="invalid">Minimum 8 characters</p>
</div>

<label>Confirm Password</label>
<div class="pass-wrap">
<input id="confirm" name="confirm" type="password" placeholder="Re-enter password" required>
<span class="toggle" id="togglePass2"><i class="fa-solid fa-eye"></i></span>
</div>

<button type="submit">Create Account</button>
</form>

<div class="small">Already have an account? <a href="login.php">Login</a></div>
</div>

<script>
// Password toggle
function toggleVisibility(id, icon){
  const field = document.getElementById(id);
  field.type = field.type === "password" ? "text" : "password";
  icon.innerHTML = field.type === "password" 
    ? '<i class="fa-solid fa-eye"></i>' 
    : '<i class="fa-solid fa-eye-slash"></i>';
}
document.getElementById("togglePass1").onclick = () => toggleVisibility("password", document.getElementById("togglePass1"));
document.getElementById("togglePass2").onclick = () => toggleVisibility("confirm", document.getElementById("togglePass2"));

// Password validation popup
const password = document.getElementById("password");
const popup = document.getElementById("pass-popup");
password.onfocus = () => popup.style.display = "block";
password.onblur = () => popup.style.display = "none";
password.onkeyup = () => {
  const val = password.value;
  toggleValid("letter", /[a-z]/.test(val));
  toggleValid("capital", /[A-Z]/.test(val));
  toggleValid("number", /\d/.test(val));
  toggleValid("special", /[^A-Za-z0-9]/.test(val));
  toggleValid("length", val.length >= 8);
};
function toggleValid(id, valid){
  const el = document.getElementById(id);
  el.classList.toggle("valid", valid);
  el.classList.toggle("invalid", !valid);
}

// Auto detect department
const DEPARTMENTS = {CS:"Computer Science", SLT:"Science Lab Tech", BAM:"Business Admin", ACC:"Accountancy", BF:"Banking & Finance"};
const REGEX = /^(ND|HND)([A-Z]{2,5})\//;
document.getElementById("regno").addEventListener("input", () => {
  const reg = document.getElementById("regno").value.toUpperCase().trim();
  const m = reg.match(REGEX);
  document.getElementById("dept").value = m ? (DEPARTMENTS[m[2]] || "") : "";
});

// Loader on submit
const form = document.getElementById('form');
const loader = document.getElementById('loader');
form.addEventListener('submit', () => loader.classList.add('active'));

// Confirm password validation
form.addEventListener('submit', e => {
  if(password.value !== document.getElementById("confirm").value){
    e.preventDefault();
    alert("Passwords do not match!");
  }
});

// Particle background
const canvas = document.getElementById('networkCanvas');
const ctx = canvas.getContext('2d');
function resizeCanvas(){canvas.width=window.innerWidth;canvas.height=window.innerHeight;}
resizeCanvas(); window.addEventListener('resize', resizeCanvas);
let nodes = Array.from({length:80},()=>({x:Math.random()*canvas.width,y:Math.random()*canvas.height,vx:(Math.random()-0.5)*0.7,vy:(Math.random()-0.5)*0.7,r:Math.random()*3+1}));
function animate(){
  ctx.clearRect(0,0,canvas.width,canvas.height);
  nodes.forEach(n=>{n.x+=n.vx;n.y+=n.vy;if(n.x<0||n.x>canvas.width)n.vx*=-1;if(n.y<0||n.y>canvas.height)n.vy*=-1;ctx.beginPath();ctx.arc(n.x,n.y,n.r,0,Math.PI*2);ctx.fillStyle="rgba(255,255,255,0.7)";ctx.fill();});
  for(let i=0;i<nodes.length;i++){for(let j=i+1;j<nodes.length;j++){const dx=nodes[i].x-nodes[j].x,dy=nodes[i].y-nodes[j].y,dist=Math.sqrt(dx*dx+dy*dy);if(dist<120){ctx.beginPath();ctx.moveTo(nodes[i].x,nodes[i].y);ctx.lineTo(nodes[j].x,nodes[j].y);ctx.strokeStyle=`rgba(255,255,255,${1-dist/120})`;ctx.lineWidth=1;ctx.stroke();}}}
  requestAnimationFrame(animate);
}
animate();
</script>
</body>
</html>
