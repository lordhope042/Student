<?php
session_start();
if(!isset($_SESSION['regno'])){
    echo "<script>alert('Session expired. Please log in.'); window.location.href='login.php';</script>";
    exit;
}

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "student";

$conn = new mysqli($servername,$username,$password,$dbname);
if($conn->connect_error) die("Connection failed: ".$conn->connect_error);

$regno = $_SESSION['regno'];

// Fetch student info
$stmt = $conn->prepare("SELECT * FROM register WHERE regno=?");
$stmt->bind_param("s",$regno);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Fetch announcements
$annResult = $conn->query("SELECT * FROM announcements ORDER BY date DESC");
$announcements = [];
while($row = $annResult->fetch_assoc()) $announcements[] = $row;

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Student Dashboard – HAFEDPOLY</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css" integrity="sha512-..." crossorigin="anonymous" referrerpolicy="no-referrer" />
<style>
*{box-sizing:border-box;font-family:Poppins,system-ui,-apple-system,Segoe UI,Roboto,Ubuntu,Arial;margin:0;padding:0;}
body{min-height:100vh;background:#007bff;overflow-x:hidden;color:#333;position:relative;}
#networkCanvas{position:fixed;top:0;left:0;width:100%;height:100%;z-index:-1;}
header{display:flex;justify-content:space-between;align-items:center;padding:16px;background:#fff;box-shadow:0 4px 10px rgba(0,0,0,.1);position:sticky;top:0;z-index:1000;}
header h1{font-size:20px;color:#007bff;}
.hamburger{width:28px;height:20px;display:flex;flex-direction:column;justify-content:space-between;cursor:pointer;}
.hamburger span{display:block;height:3px;background:#007bff;border-radius:2px;transition:.3s;}
.hamburger.active span:nth-child(1){transform:translateY(8.5px) rotate(45deg);}
.hamburger.active span:nth-child(2){opacity:0;}
.hamburger.active span:nth-child(3){transform:translateY(-8.5px) rotate(-45deg);}
nav{position:fixed;top:0;right:-250px;width:220px;height:100%;background:#fff;box-shadow:-2px 0 10px rgba(0,0,0,.15);padding:20px;transition:.3s;z-index:999;}
nav.active{right:0;}
nav a{display:block;margin:14px 0;color:#007bff;text-decoration:none;font-weight:600;}
.container{padding:20px;max-width:1000px;margin:0 auto;}
.box{background:#fff;border-radius:16px;padding:20px;margin-bottom:20px;box-shadow:0 6px 20px rgba(0,0,0,.15);}
h2{margin-bottom:12px;color:#007bff;}
p{margin:6px 0;color:#444;}
button{padding:10px 16px;border:none;border-radius:8px;background:#007bff;color:#fff;font-weight:600;cursor:pointer;}
button:hover{background:#005ecb;}
.profile-row{display:flex;gap:18px;align-items:center;flex-wrap:wrap;}
.profile-img{width:120px;height:120px;border-radius:50%;object-fit:cover;border:4px solid #e6f3ff;background:#f0f6ff;}
.profile-info{flex:1;min-width:220px;}
.small{font-size:13px;color:#666;margin-top:6px;}
.img-actions{display:flex;gap:10px;margin-top:12px;flex-wrap:wrap;}
.btn-ghost{background:transparent;border:1px solid #ddd;color:#007bff;padding:8px 12px;border-radius:8px;cursor:pointer;}
.btn-danger{background:#dc3545;color:#fff;border:none;padding:8px 12px;border-radius:8px;cursor:pointer;}
.modal{display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,.5);align-items:center;justify-content:center;z-index:2000;}
.modal-content{background:#fff;padding:20px;border-radius:12px;width:90%;max-width:400px;box-shadow:0 6px 20px rgba(0,0,0,.25);}
.modal-content h3{margin-top:0;color:#007bff;}
.modal-content label{display:block;margin:10px 0 5px;font-weight:600;}
.modal-content input{width:100%;padding:10px;border:1px solid #ccc;border-radius:8px;}
.modal-content input:focus{border-color:#007bff;outline:none;box-shadow:0 0 0 3px rgba(0,123,255,.2);}
.modal-actions{margin-top:16px;text-align:right;}
.modal-actions button{margin-left:8px;}
.alert{padding:10px;margin-top:10px;border-radius:6px;font-weight:600;display:none;}
.alert.success{background:#d4edda;color:#155724;}
.alert.error{background:#f8d7da;color:#721c24;}

/* Password toggle & strength */
.pass-wrap{position:relative;}
.pass-wrap input{width:100%;padding-right:40px;}
.pass-wrap .toggle{position:absolute;top:50%;right:10px;transform:translateY(-50%);cursor:pointer;color:#007bff;}
#pass-popup{margin-top:10px;}
#pass-popup p{font-size:13px;color:#721c24;margin:2px 0;}
#pass-popup p.valid{color:green;}
</style>
</head>
<body>
<canvas id="networkCanvas"></canvas>

<header>
<h1>Student Dashboard</h1>
<div class="hamburger" id="hamburger" title="Menu"><span></span><span></span><span></span></div>
</header>

<nav id="nav">
<a href="#profile">Profile</a>
<a href="submit-complaint.php">Submit Complaint</a>
<a href="submit-suggestion.php">Submit Suggestion</a>
<a href="student-submission.php">My Submissions</a>
<a href="logout.php" id="logoutLink">Logout</a>
</nav>

<div class="container">
<div class="box" id="profile">
<h2>My Profile</h2>
<div class="profile-row">
<div>
<?php if(!empty($user['photo'])): ?>
<img src="data:image/jpeg;base64,<?= base64_encode($user['photo']); ?>" class="profile-img" alt="Profile picture">
<?php else: ?>
<img src="https://via.placeholder.com/240x240.png?text=No+Photo" class="profile-img" alt="Profile picture">
<?php endif; ?>

<div class="img-actions">
<form action="upload_photo.php" method="post" enctype="multipart/form-data" style="display:inline;">
<input type="file" name="photo" onchange="this.form.submit()" style="display:none" id="uploadPic">
<button type="button" class="btn-ghost" id="addPhotoBtn">
    <?= !empty($user['photo']) ? 'Change Photo' : 'Add Photo' ?>
</button>
</form>
<?php if(!empty($user['photo'])): ?>
<a href="remove_photo.php" class="btn-danger">Remove Photo</a>
<?php endif; ?>
</div>
</div>

<div class="profile-info">
<p><strong>Name:</strong> <?= htmlspecialchars($user['name']); ?></p>
<p><strong>Email:</strong> <?= htmlspecialchars($user['email']); ?></p>
<p><strong>Reg No:</strong> <?= htmlspecialchars($user['regno']); ?></p>
<p><strong>Level:</strong> <?= htmlspecialchars($user['level']); ?></p>
<p><strong>Department:</strong> <?= htmlspecialchars($user['department']); ?></p>
<p><strong>Unique ID:</strong> <?= htmlspecialchars($user['unique_id']); ?></p>
<div style="margin-top:12px">
<button onclick="document.getElementById('editProfileModal').style.display='flex'">Edit Profile</button>
<button onclick="document.getElementById('passwordModal').style.display='flex'" style="margin-left:8px;">Change Password</button>
</div>
</div>
</div>
</div>

<div class="box" id="announcements">
<h2>Announcements</h2>
<?php if(count($announcements)): foreach($announcements as $a): ?>
<div style="margin-bottom:12px;padding:10px;border:1px solid #ddd;border-radius:8px;background:#fafafa;">
<strong><?=htmlspecialchars($a['title']); ?></strong><br>
<small><?= htmlspecialchars($a['date']); ?></small>
<p><?= htmlspecialchars($a['desc']); ?></p>
</div>
<?php endforeach; else: ?>
<p>No announcements yet.</p>
<?php endif; ?>
</div>
</div>

<!-- Edit Profile Modal -->
<div class="modal" id="editProfileModal">
<div class="modal-content">
<h3>Edit Profile</h3>
<form action="edit_profile.php" method="post">
<label for="editName">Full Name</label>
<input type="text" name="name" id="editName" value="<?= htmlspecialchars($user['name']); ?>" required>
<label for="editEmail">Email</label>
<input type="email" name="email" id="editEmail" value="<?= htmlspecialchars($user['email']); ?>" required>
<label for="editConfirmPass">Confirm Password</label>
<input type="password" name="password" id="editConfirmPass" placeholder="Enter current password" required>
<div class="modal-actions">
<button type="button" onclick="document.getElementById('editProfileModal').style.display='none'" class="btn-ghost">Cancel</button>
<button type="submit">Save</button>
</div>
</form>
</div>
</div>

<!-- Change Password Modal -->
<div class="modal" id="passwordModal">
<div class="modal-content">
<h3>Change Password</h3>
<form action="change_password.php" method="post">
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
<label for="confirmPass">Confirm Password</label>
<input type="password" name="confirm_password" id="confirmPass" required>
<div class="modal-actions">
<button type="button" onclick="document.getElementById('passwordModal').style.display='none'" class="btn-ghost">Cancel</button>
<button type="submit">Update</button>
</div>
<div class="alert success" id="successMsg"></div>
<div class="alert error" id="errorMsg"></div>
</form>
</div>
</div>

<script>
// Hamburger menu
const ham = document.getElementById("hamburger");
const nav = document.getElementById("nav");
ham.onclick = ()=>{ ham.classList.toggle("active"); nav.classList.toggle("active"); };

// Photo upload trigger
document.getElementById("addPhotoBtn")?.addEventListener("click",()=>document.getElementById("uploadPic").click());

// Particle background
const canvas = document.getElementById("networkCanvas");
const ctx = canvas.getContext("2d");
let particles=[]; const particleCount=90;
function resizeCanvas(){canvas.width=window.innerWidth;canvas.height=window.innerHeight;}
window.addEventListener("resize",resizeCanvas); resizeCanvas();
class Particle{constructor(){this.x=Math.random()*canvas.width;this.y=Math.random()*canvas.height;this.r=Math.random()*3+1;this.vx=(Math.random()-0.5)*0.8;this.vy=(Math.random()-0.5)*0.8;}
update(){this.x+=this.vx;this.y+=this.vy;if(this.x<0||this.x>canvas.width)this.vx*=-1;if(this.y<0||this.y>canvas.height)this.vy*=-1;}
draw(){ctx.beginPath();ctx.arc(this.x,this.y,this.r,0,Math.PI*2);ctx.fillStyle="rgba(255,255,255,0.7)";ctx.fill();}}
for(let i=0;i<particleCount;i++)particles.push(new Particle());
function animate(){ctx.clearRect(0,0,canvas.width,canvas.height);particles.forEach(p=>{p.update();p.draw();});for(let i=0;i<particles.length;i++){for(let j=i+1;j<particles.length;j++){let dx=particles[i].x-particles[j].x,dy=particles[i].y-particles[j].y;let dist=Math.sqrt(dx*dx+dy*dy);if(dist<130){ctx.beginPath();ctx.moveTo(particles[i].x,particles[i].y);ctx.lineTo(particles[j].x,particles[j].y);ctx.strokeStyle=`rgba(255,255,255,${1-dist/130})`;ctx.stroke();}}}requestAnimationFrame(animate);}
animate();

// Password eye toggle
const togglePass = document.getElementById('togglePass1');
const passwordInput = document.getElementById('password');
togglePass.addEventListener('click', ()=>{
  const type = passwordInput.type === 'password' ? 'text' : 'password';
  passwordInput.type = type;
  togglePass.innerHTML = type === 'password' ? '<i class="fa-solid fa-eye"></i>' : '<i class="fa-solid fa-eye-slash"></i>';
});

// Password validation
const letter = document.getElementById("letter");
const capital = document.getElementById("capital");
const number = document.getElementById("number");
const special = document.getElementById("special");
const lengthEl = document.getElementById("length");

passwordInput.onkeyup = function() {
  const val = passwordInput.value;
  letter.className = /[a-z]/.test(val) ? "valid" : "invalid";
  capital.className = /[A-Z]/.test(val) ? "valid" : "invalid";
  number.className = /[0-9]/.test(val) ? "valid" : "invalid";
  special.className = /[\W_]/.test(val) ? "valid" : "invalid";
  lengthEl.className = val.length >= 8 ? "valid" : "invalid";
};
</script>

</body>
</html>
