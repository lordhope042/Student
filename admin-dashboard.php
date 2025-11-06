<?php
session_start();

// Only allow admin
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$conn = new mysqli("localhost", "root", "", "student");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

// Handle delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete'])) {
    $regno = $_POST['delete'];
    $stmt = $conn->prepare("DELETE FROM register WHERE regno=? AND role='student'");
    $stmt->bind_param("s", $regno);
    $stmt->execute();
    $stmt->close();
    header("Location: admin-dashboard.php");
    exit;
}

// Handle edit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_regno'])) {
    $stmt = $conn->prepare("UPDATE register SET name=?, email=?, level=?, department=? WHERE regno=? AND role='student'");
    $stmt->bind_param("sssss", $_POST['name'], $_POST['email'], $_POST['level'], $_POST['department'], $_POST['edit_regno']);
    $stmt->execute();
    $stmt->close();
    header("Location: admin-dashboard.php");
    exit;
}

// Handle impersonate
if (isset($_GET['impersonate'])) {
    $regno = $_GET['impersonate'];
    $stmt = $conn->prepare("SELECT * FROM register WHERE regno=? AND role='student' LIMIT 1");
    $stmt->bind_param("s", $regno);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($user) {
        $_SESSION['impersonate'] = $user;
        header("Location: student-dashboard.php");
        exit;
    }
}

// Fetch totals
$totalCounts = $conn->query("
    SELECT 
        (SELECT COUNT(*) FROM register WHERE role='student') AS totalStudents,
        (SELECT COUNT(*) FROM complaints) AS totalComplaints,
        (SELECT COUNT(*) FROM suggestions) AS totalSuggestions
")->fetch_assoc();

$totalStudents = $totalCounts['totalStudents'];
$totalComplaints = $totalCounts['totalComplaints'];
$totalSuggestions = $totalCounts['totalSuggestions'];

// Fetch all students
$students = [];
$res = $conn->query("SELECT * FROM register WHERE role='student'");
if ($res) while ($row = $res->fetch_assoc()) $students[] = $row;

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin Dashboard – HAFEDPOLY</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
<style>
/* Basic Styles */
*{box-sizing:border-box;font-family:Poppins,system-ui,-apple-system,Segoe UI,Roboto,Ubuntu,Arial;}
body{margin:0;background:#f0f6ff;color:#333;overflow-x:hidden;}
a{text-decoration:none;}
button{outline:none;cursor:pointer;}

/* Header & Sidebar */
header{display:flex;justify-content:space-between;align-items:center;padding:16px;background:#fff;box-shadow:0 4px 10px rgba(0,0,0,.1);position:sticky;top:0;z-index:1000;}
header h1{margin:0;font-size:20px;color:#007bff;}
.hamburger{width:28px;height:20px;display:flex;flex-direction:column;justify-content:space-between;cursor:pointer;}
.hamburger span{display:block;height:3px;background:#007bff;border-radius:2px;transition:.3s;}
.hamburger.active span:nth-child(1){transform:translateY(8.5px) rotate(45deg);}
.hamburger.active span:nth-child(2){opacity:0;}
.hamburger.active span:nth-child(3){transform:translateY(-8.5px) rotate(-45deg);}
nav{position:fixed;top:0;right:-250px;width:220px;height:100%;background:#fff;box-shadow:-2px 0 10px rgba(0,0,0,.15);padding:20px;transition:.3s;z-index:999;}
nav.active{right:0;}
nav a{display:block;margin:14px 0;color:#007bff;font-weight:600;transition:.2s;}
nav a:hover{color:#0056b3;}

/* Container & Boxes */
.container{padding:20px;max-width:1200px;margin:0 auto;}
.box{background:#fff;border-radius:16px;padding:20px;margin-bottom:20px;box-shadow:0 6px 20px rgba(0,0,0,.1);}
h2{margin:0 0 12px;font-size:18px;color:#007bff;}
.table-wrap{overflow-x:auto;}
table{width:100%;border-collapse:collapse;margin-top:12px;min-width:700px;}
th,td{border:1px solid #ccc;padding:8px;text-align:left;font-size:14px;}
th{background:#007bff;color:#fff;}
tbody tr:nth-child(even){background:#f9f9f9;}
tbody tr:hover{background:#e6f0ff;transition:0.2s;}

/* Action buttons */
button.action, a.action{padding:6px 10px;margin:2px;border:none;border-radius:6px;color:#fff;font-size:13px;display:inline-flex;align-items:center;gap:4px;transition:.2s;text-decoration:none;}
.impersonate{background:#28a745;}
.showpw{background:#17a2b8;}
.edit{background:#ffc107;color:#000;}
.delete{background:#dc3545;}
button.action:hover,a.action:hover{opacity:.85;transform:scale(1.05);}

/* Modal */
.modal{display:none;position:fixed;top:0;left:0;width:100%;height:100%;backdrop-filter: blur(6px);background: rgba(0,0,0,0.5);z-index:3000;justify-content:center;align-items:center;}
.modal-content{background:#fff;border-radius:12px;padding:24px;width:360px;max-width:90%;box-shadow:0 10px 30px rgba(0,0,0,0.25);transform: translateY(-50px);opacity:0;animation:slideIn 0.3s forwards;position:relative;}
.modal-content h2{margin-top:0;color:#007bff;text-align:center;}
.modal-content label{display:block;margin-top:12px;font-weight:600;font-size:0.9rem;}
.modal-content input{width:100%;padding:8px 12px;margin-top:4px;border-radius:6px;border:1px solid #ccc;font-size:0.9rem;}
.modal-actions{margin-top:16px;text-align:right;}
.modal-actions .btn{padding:6px 14px;border-radius:6px;border:none;cursor:pointer;font-weight:600;margin-left:8px;transition:0.2s;}
.modal-actions .btn.save{background:#28a745;color:#fff;}
.modal-actions .btn.cancel{background:#dc3545;color:#fff;}
.password-text{background:#f8f9fa;padding:10px;border-radius:6px;border:1px solid #ccc;text-align:center;font-weight:600;margin-top:12px;font-size:0.95rem;}
@keyframes slideIn{to{transform:translateY(0);opacity:1;}}

/* Particle & Spinner */
#particleCanvas{position: fixed;top:0;left:0;width:100%;height:100%;z-index:-1;background: linear-gradient(135deg,#e0f7ff,#eef2f7);}
#spinnerOverlay{display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(255,255,255,0.7);z-index:4000;align-items:center;justify-content:center;}
.loader{width:40px;height:40px;border:4px solid #007bff;border-top-color:transparent;border-radius:50%;animation:spin 1s linear infinite;}
@keyframes spin{to{transform:rotate(360deg);}}

/* Responsive */
@media(max-width:768px){header h1{font-size:18px;}table,th,td{font-size:12px;}}
</style>
</head>
<body>

<canvas id="particleCanvas"></canvas>
<div id="spinnerOverlay"><div class="loader"></div></div>

<header>
  <h1>Admin Dashboard</h1>
  <div class="hamburger" id="hamburger"><span></span><span></span><span></span></div>
</header>

<nav id="nav">
  <a href="#dashboard">Dashboard</a>
  <a href="#students">Students</a>
  <a href="admin-complaint.php">Complaints</a>
  <a href="admin-suggestion.php">Suggestions</a>
  <a href="admin-verify.php">Verify IDs</a>
  <a href="admin-announcement.php">Announcements</a>
  <a href="admin-report.php">Admin Report</a>
  <a href="logout.php">Logout</a>
</nav>

<div class="container">
  <div class="box" id="dashboard">
    <h2>Dashboard Overview</h2>
    <p>Total Students: <span><?= $totalStudents ?></span></p>
    <p>Total Complaints: <span><?= $totalComplaints ?></span></p>
    <p>Total Suggestions: <span><?= $totalSuggestions ?></span></p>
  </div>

  <div class="box" id="students">
    <h2>Students Management</h2>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>ID</th><th>Name</th><th>Reg No</th><th>Email</th><th>Level</th><th>Department</th><th>Actions</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach($students as $s): ?>
          <tr>
            <td><?= htmlspecialchars($s['unique_id']??"-") ?></td>
            <td><?= htmlspecialchars($s['name']) ?></td>
            <td><?= htmlspecialchars($s['regno']) ?></td>
            <td><?= htmlspecialchars($s['email']) ?></td>
            <td><?= htmlspecialchars($s['level']??"-") ?></td>
            <td><?= htmlspecialchars($s['department']??"-") ?></td>
            <td>
              <a class="action impersonate" href="?impersonate=<?= $s['regno'] ?>"><i class="fa-solid fa-user-check"></i> Impersonate</a>
              <button class="action showpw" onclick="openPasswordModal('***hashed***')"><i class="fa-solid fa-eye"></i> Show PW</button>
              <button class="action edit" onclick="openEditModal('<?= $s['regno'] ?>','<?= addslashes($s['name']) ?>','<?= addslashes($s['email']) ?>','<?= addslashes($s['level']) ?>','<?= addslashes($s['department']) ?>')"><i class="fa-solid fa-pen"></i> Edit</button>
              <form style="display:inline" method="POST">
                <input type="hidden" name="delete" value="<?= $s['regno'] ?>">
                <button type="submit" class="action delete"><i class="fa-solid fa-trash"></i> Delete</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Edit Modal -->
<div id="editModal" class="modal">
  <div class="modal-content">
    <h2>Edit Student</h2>
    <form method="POST">
      <input type="hidden" id="editRegno" name="edit_regno">
      <label>Name:</label><input type="text" name="name" id="editName" required>
      <label>Email:</label><input type="email" name="email" id="editEmail" required>
      <label>Level:</label><input type="text" name="level" id="editLevel">
      <label>Department:</label><input type="text" name="department" id="editDepartment">
      <div class="modal-actions">
        <button type="button" class="btn cancel" onclick="closeEditModal()">Cancel</button>
        <button type="submit" class="btn save">Save</button>
      </div>
    </form>
  </div>
</div>

<!-- Password Modal -->
<div id="passwordModal" class="modal">
  <div class="modal-content">
    <h2>Student Password</h2>
    <div class="password-text" id="passwordText">***hashed***</div>
    <div class="modal-actions">
      <button type="button" class="btn cancel" onclick="closePasswordModal()">Close</button>
    </div>
  </div>
</div>

<script>
// Sidebar toggle
const hamburger = document.getElementById('hamburger');
const nav = document.getElementById('nav');
hamburger.onclick = () => { hamburger.classList.toggle('active'); nav.classList.toggle('active'); };

// Edit modal
function openEditModal(regno,name,email,level,department){
  document.getElementById('editRegno').value=regno;
  document.getElementById('editName').value=name;
  document.getElementById('editEmail').value=email;
  document.getElementById('editLevel').value=level;
  document.getElementById('editDepartment').value=department;
  document.getElementById('editModal').style.display='flex';
}
function closeEditModal(){ document.getElementById('editModal').style.display='none'; }

// Password modal
function openPasswordModal(pw){ document.getElementById('passwordText').textContent=pw; document.getElementById('passwordModal').style.display='flex'; }
function closePasswordModal(){ document.getElementById('passwordModal').style.display='none'; }

// Close modals on outside click
window.onclick = e => { if(e.target===document.getElementById('editModal')) closeEditModal(); if(e.target===document.getElementById('passwordModal')) closePasswordModal(); }

// Particle background
const canvas = document.getElementById('particleCanvas');
const ctx = canvas.getContext('2d');
canvas.width=window.innerWidth; canvas.height=window.innerHeight;
let particles=[];
for(let i=0;i<300;i++){particles.push({x:Math.random()*canvas.width,y:Math.random()*canvas.height,r:Math.random()*4+1,dx:(Math.random()-0.5)*2.5,dy:(Math.random()-0.5)*2.5});}
function animateParticles(){ctx.clearRect(0,0,canvas.width,canvas.height);particles.forEach(p=>{p.x+=p.dx;p.y+=p.dy;if(p.x<0||p.x>canvas.width)p.dx*=-1;if(p.y<0||p.y>canvas.height)p.dy*=-1;ctx.beginPath();ctx.arc(p.x,p.y,p.r,0,Math.PI*2);ctx.fillStyle="rgba(0,123,255,0.3)";ctx.fill();});requestAnimationFrame(animateParticles);}
animateParticles();
window.addEventListener('resize',()=>{canvas.width=window.innerWidth;canvas.height=window.innerHeight;});
</script>

</body>
</html>
