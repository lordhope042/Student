<?php
session_start();

// Only allow admin
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

// DB connection
$conn = new mysqli("localhost", "root", "", "student");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

// Handle Approve
if (isset($_GET['approve'])) {
    $sid = $_GET['approve'];
    $stmt = $conn->prepare("UPDATE suggestions SET status='Approved' WHERE suggestion_id=?");
    $stmt->bind_param("s", $sid);
    $stmt->execute();
    $stmt->close();
    header("Location: admin-suggestion.php");
    exit;
}

// Handle Implement
if (isset($_GET['implement'])) {
    $sid = $_GET['implement'];
    $stmt = $conn->prepare("UPDATE suggestions SET status='Implemented' WHERE suggestion_id=?");
    $stmt->bind_param("s", $sid);
    $stmt->execute();
    $stmt->close();
    header("Location: admin-suggestion.php");
    exit;
}

// Handle Delete
if (isset($_GET['delete'])) {
    $sid = $_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM suggestions WHERE suggestion_id=?");
    $stmt->bind_param("s", $sid);
    $stmt->execute();
    $stmt->close();
    header("Location: admin-suggestion.php");
    exit;
}

// Fetch all suggestions
$res = $conn->query("SELECT * FROM suggestions ORDER BY date_submitted DESC");
$suggestions = [];
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $suggestions[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin Suggestions – HAFEDPOLY</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="assets/style.css"><script src="assets/script.js"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
<style>
*{box-sizing:border-box;font-family:Poppins,system-ui,-apple-system,Segoe UI,Roboto,Ubuntu,Arial;}
body{margin:0;background:#eef2f7;color:#333;}
td.actions a {
  display:inline-block;
  margin-right:6px;
  padding:8px 14px;
  border-radius:8px;
  font-weight:600;
  font-size:0.85rem;
  text-decoration:none;
  transition:all 0.3s ease;
  box-shadow:0 3px 6px rgba(0,0,0,0.16);
  color:#fff;
}
.btn-approve {
  background:linear-gradient(135deg,#6c757d,#5a6268);
}
.btn-approve:hover {
  background:linear-gradient(135deg,#5a6268,#494f55);
  transform:translateY(-2px);
  box-shadow:0 6px 12px rgba(0,0,0,0.2);
}
.btn-implement {
  background:linear-gradient(135deg,#28a745,#218838);
}
.btn-implement:hover {
  background:linear-gradient(135deg,#218838,#1b6e2e);
  transform:translateY(-2px);
  box-shadow:0 6px 12px rgba(0,0,0,0.2);
}
.btn-delete {
  background:linear-gradient(135deg,#dc3545,#c82333);
}
.btn-delete:hover {
  background:linear-gradient(135deg,#c82333,#a71d2a);
  transform:translateY(-2px);
  box-shadow:0 6px 12px rgba(0,0,0,0.2);
}
td.actions a[disabled] {
  opacity:0.6;
  cursor:not-allowed;
  transform:none;
  box-shadow:none;
}
header{display:flex;justify-content:space-between;align-items:center;padding:16px 24px;background:#fff;box-shadow:0 2px 6px rgba(0,0,0,.1);position:sticky;top:0;z-index:1000;}
header h1{margin:0;color:#007bff;font-size:1.4rem;}
.hamburger{width:28px;height:20px;display:flex;flex-direction:column;justify-content:space-between;cursor:pointer;z-index:1300;}
.hamburger span{display:block;height:3px;background:#007bff;border-radius:2px;transition:.3s;}
.hamburger.active span:nth-child(1){transform:translateY(8.5px) rotate(45deg);}
.hamburger.active span:nth-child(2){opacity:0;}
.hamburger.active span:nth-child(3){transform:translateY(-8.5px) rotate(-45deg);}
#overlay{position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,.3);z-index:1100;display:none;}
#overlay.active{display:block;animation:fadeIn .3s;}
@keyframes fadeIn{from{opacity:0;}to{opacity:1;}}
nav{position:fixed;top:0;right:-250px;width:220px;height:100%;background:#fff;box-shadow:-2px 0 10px rgba(0,0,0,.15);padding:20px;transition:.3s;z-index:1200;}
nav.active{right:0;}
nav a{display:block;margin:14px 0;color:#007bff;text-decoration:none;font-weight:600;transition:.3s;}
nav a:hover{color:#0056b3;}
.container{padding:20px;max-width:1200px;margin:20px auto;}
.table-wrapper{overflow-x:auto;background:#fff;border-radius:10px;box-shadow:0 4px 12px rgba(0,0,0,.08);}
table{width:100%;border-collapse:collapse;min-width:900px;}
th,td{padding:14px 12px;text-align:left;border-bottom:1px solid #eee;}
th{background:#007bff;color:#fff;text-transform:uppercase;font-size:0.85rem;letter-spacing:.5px;}
tr{transition:.2s;}
tr:hover td{background:#f9fbff;}
.status{font-weight:600;padding:6px 12px;border-radius:20px;display:inline-block;font-size:0.8rem;}
.status.Pending{background:#dc3545;color:#fff;}
.status.Approved{background:#ffc107;color:#000;}
.status.Implemented{background:#28a745;color:#fff;}
@media(max-width:768px){th,td{padding:10px 8px;font-size:0.85rem;}}
</style>
</head>
<body>
<div id="spinnerOverlay">
  <div class="loader"></div>
</div>

<header>
  <h1>Admin Suggestions</h1>
  <div class="hamburger" id="hamburger"><span></span><span></span><span></span></div>
</header>
<div id="overlay"></div>
<nav id="nav">
  <a href="admin-dashboard.php">Dashboard</a>
  <a href="admin-complaint.php">Complaints</a>
  <a href="admin-suggestion.php">Suggestions</a>
  <a href="admin-verify.php">Verify IDs</a>
  <a href="admin-announcement.php">Announcements</a>
  <a href="admin-report.php">Admin Report</a>
  <a href="logout.php">Logout</a>
</nav>

<div class="container">
  <div class="table-wrapper">
    <table>
      <thead>
        <tr>
          <th>ID</th>
          <th>Suggestion ID</th>
          <th>Category</th>
          <th>Title</th>
          <th>Description</th>
          <th>Student ID</th>
          <th>Reg No</th>
          <th>Name</th>
          <th>Date</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach($suggestions as $s): ?>
        <tr>
          <td><?= htmlspecialchars($s['id']) ?></td>
          <td><?= htmlspecialchars($s['suggestion_id']) ?></td>
          <td><?= htmlspecialchars($s['category']) ?></td>
          <td><?= htmlspecialchars($s['title']) ?></td>
          <td><?= htmlspecialchars($s['description']) ?></td>
          <td><?= $s['anonymous'] ? 'Anonymous' : htmlspecialchars($s['student_id']) ?></td>
          <td><?= $s['anonymous'] ? 'Anonymous' : htmlspecialchars($s['regno']) ?></td>
          <td><?= $s['anonymous'] ? 'Anonymous' : htmlspecialchars($s['name']) ?></td>
          <td><?= htmlspecialchars($s['date_submitted']) ?></td>
          <td><span class="status <?= $s['status'] ?>"><?= $s['status'] ?></span></td>
          <td class="actions">
            <a href="?approve=<?= $s['suggestion_id'] ?>" class="btn-approve" <?= $s['status']!=='Pending'?'disabled':'' ?>>Approve</a>
            <a href="?implement=<?= $s['suggestion_id'] ?>" class="btn-implement" <?= $s['status']==='Implemented'?'disabled':'' ?>>Implement</a>
            <a href="?delete=<?= $s['suggestion_id'] ?>" class="btn-delete" onclick="return confirm('Delete this suggestion?')">Delete</a>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<script>
const $=id=>document.getElementById(id);
const hamburger=$("hamburger"), nav=$("nav"), overlay=$("overlay");
hamburger.onclick=e=>{e.stopPropagation();hamburger.classList.toggle("active");nav.classList.toggle("active");overlay.classList.toggle("active");};
nav.querySelectorAll("a").forEach(link=>link.onclick=()=>{hamburger.classList.remove("active");nav.classList.remove("active");overlay.classList.remove("active");});
overlay.onclick=()=>{hamburger.classList.remove("active");nav.classList.remove("active");overlay.classList.remove("active");};
</script>

<canvas id="particleCanvas"></canvas>
<script>
const canvas=document.getElementById('particleCanvas');
const ctx=canvas.getContext('2d');
canvas.width=window.innerWidth;canvas.height=window.innerHeight;
let particles=[];
for(let i=0;i<300;i++){particles.push({x:Math.random()*canvas.width,y:Math.random()*canvas.height,r:Math.random()*4+1,dx:(Math.random()-0.5)*2.5,dy:(Math.random()-0.5)*2.5});}
function animate(){ctx.clearRect(0,0,canvas.width,canvas.height);
particles.forEach(p=>{p.x+=p.dx;p.y+=p.dy;
if(p.x<0||p.x>canvas.width)p.dx*=-1;
if(p.y<0||p.y>canvas.height)p.dy*=-1;
ctx.beginPath();ctx.arc(p.x,p.y,p.r,0,Math.PI*2);
ctx.fillStyle="rgba(0,123,255,0.8)";
ctx.fill();});
requestAnimationFrame(animate);}
animate();
window.addEventListener('resize',()=>{canvas.width=window.innerWidth;canvas.height=window.innerHeight;});
</script>
</body>
</html>
<?php $conn->close(); ?>
