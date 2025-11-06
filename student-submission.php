<?php
session_start();

// ✅ Ensure student is logged in
if (!isset($_SESSION['activeStudent']) && !isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

// ✅ Support both session formats
$student_regno = $_SESSION['activeStudent']['regno'] ?? ($_SESSION['user']['regno'] ?? ($_SESSION['regno'] ?? null));
$student_id    = $_SESSION['activeStudent']['unique_id'] ?? ($_SESSION['user']['unique_id'] ?? null);
$student_name  = $_SESSION['activeStudent']['name'] ?? ($_SESSION['user']['name'] ?? null);

if (!$student_regno) {
    echo "<script>alert('Session data incomplete. Please log in again.'); window.location='login.php';</script>";
    exit;
}

// ✅ Connect to database
$conn = new mysqli("localhost", "root", "", "student");
if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}

// --- Fetch Complaints ---
$complaints = [];
$res = $conn->query("SELECT * FROM complaints WHERE regno='$student_regno' ORDER BY date_submitted DESC");
if ($res && $res->num_rows > 0) {
    while($row = $res->fetch_assoc()) $complaints[] = $row;
}

// --- Fetch Suggestions ---
$suggestions = [];
$res2 = $conn->query("SELECT * FROM suggestions WHERE regno='$student_regno' ORDER BY date_submitted DESC");
if ($res2 && $res2->num_rows > 0) {
    while($row = $res2->fetch_assoc()) $suggestions[] = $row;
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>My Submissions – HAFEDPOLY</title>
<meta name="viewport" content="width=device-width, initial-scale=1" />
<style>
*{box-sizing:border-box;font-family:'Poppins',system-ui;margin:0;padding:0;}
body{background:#007bff;min-height:100vh;color:#333;overflow-x:hidden;position:relative;}
canvas#bgCanvas{position:fixed;top:0;left:0;width:100%;height:100%;z-index:-1;}
/* ---------- HEADER ---------- */
header{display:flex;justify-content:space-between;align-items:center;background:#fff;padding:14px 20px;box-shadow:0 4px 8px rgba(0,0,0,0.1);position:sticky;top:0;z-index:1000;}
header h1{color:#007bff;font-size:20px;font-weight:600;}

/* NAVIGATION */
nav{display:flex;gap:18px;align-items:center;}
nav a{text-decoration:none;color:#007bff;font-weight:600;transition:color .2s;}
nav a:hover{color:#005ecb;}

/* HAMBURGER MENU */
.hamburger{width:28px;height:20px;display:none;flex-direction:column;justify-content:space-between;cursor:pointer;}
.hamburger span{display:block;height:3px;background:#007bff;border-radius:2px;transition:.3s;}
.hamburger.active span:nth-child(1){transform:translateY(8.5px) rotate(45deg);}
.hamburger.active span:nth-child(2){opacity:0;}
.hamburger.active span:nth-child(3){transform:translateY(-8.5px) rotate(-45deg);}

/* MOBILE NAV */
@media(max-width:768px){
  .hamburger{display:flex;}
  nav{position:fixed;top:0;right:-240px;width:220px;height:100%;background:#fff;flex-direction:column;align-items:flex-start;padding:70px 20px;box-shadow:-2px 0 10px rgba(0,0,0,.2);transition:right .3s;}
  nav.active{right:0;}
  nav a{color:#007bff;margin:14px 0;}
}
.container{padding:20px;max-width:1000px;margin:25px auto;background:rgba(255,255,255,0.95);border-radius:16px;box-shadow:0 6px 20px rgba(0,0,0,.15);}
.container h2{color:#007bff;margin-bottom:10px;}
.table-wrapper{overflow-x:auto;margin-top:15px;}
table{width:100%;border-collapse:collapse;background:#fff;border-radius:10px;overflow:hidden;}
th,td{padding:12px;text-align:left;border-bottom:1px solid #eee;}
th{background:#007bff;color:#fff;}
tr:hover{background:#f8f9fa;cursor:pointer;}
td[colspan="6"]{text-align:center;color:#666;font-style:italic;}

/* Status Badges */
.status{font-weight:600;padding:4px 10px;border-radius:12px;display:inline-block;}
.status.Pending{background:#dc3545;color:#fff;}
.status.Verified{background:#ffc107;color:#000;}
.status.Resolved{background:#28a745;color:#fff;}
.status.Implemented{background:#20c997;color:#fff;}

/* Floating Buttons */
.btn-container{position:fixed;bottom:30px;right:30px;display:flex;flex-direction:column;gap:15px;z-index:1000;}
.btn-link{background:#fff;color:#007bff;font-weight:600;border:none;border-radius:8px;box-shadow:0 4px 10px rgba(0,0,0,.2);padding:12px 22px;cursor:pointer;transition:.3s;}
.btn-link:hover{background:#007bff;color:#fff;transform:translateY(-3px);}

/* Modal */
.modal{display:none;position:fixed;z-index:2000;left:0;top:0;width:100%;height:100%;overflow:auto;background:rgba(0,0,0,0.6);}
.modal-content{background:#fff;margin:10% auto;padding:20px;border-radius:12px;max-width:500px;position:relative;}
.modal-content h3{color:#007bff;margin-bottom:10px;}
.modal-content p{margin:8px 0;}
.close{position:absolute;top:10px;right:15px;color:#333;font-size:20px;font-weight:bold;cursor:pointer;}
.close:hover{color:#007bff;}

/* 🔵 Spinner Overlay */
.loader{
  display:none;
  position:fixed;
  top:0;left:0;
  width:100%;height:100%;
  background:rgba(255,255,255,.8);
  z-index:3000;
  align-items:center;
  justify-content:center;
}
.loader.active{display:flex;}
.loader span{
  width:50px;
  height:50px;
  border:5px solid #007bff;
  border-top-color:transparent;
  border-radius:50%;
  animation:spin 1s linear infinite;
}
@keyframes spin{to{transform:rotate(360deg);}}
</style>
</head>
<body>

<div class="loader" id="loader"><span></span></div>
<canvas id="bgCanvas"></canvas>

<header>
  <h1>My Submissions</h1>

<nav id="nav">
  <a href="student-dashboard.php">Dashboard</a>
  <a href="student-submission.php">My Submissions</a>
  <a href="submit-complaint.php">Submit Complaint</a>
  <a href="submit-suggestion.php">Submit Suggestion</a>
  <a href="logout.php">Logout</a>
</nav>
<div class="hamburger" id="hamburger"><span></span><span></span><span></span></div>

</header>

<div class="container">
  <h2>Complaints</h2>
  <div class="table-wrapper">
    <table>
      <thead><tr><th>ID</th><th>Category</th><th>Title</th><th>Status</th><th>Date</th></tr></thead>
      <tbody>
        <?php if(empty($complaints)): ?>
          <tr><td colspan="5">No complaints submitted.</td></tr>
        <?php else: ?>
          <?php foreach($complaints as $c): ?>
            <tr class="clickable-row" data-type="Complaint" data-id="<?= htmlspecialchars($c['complaint_id']) ?>" 
                data-category="<?= htmlspecialchars($c['category']) ?>" 
                data-title="<?= htmlspecialchars($c['title']) ?>" 
                data-desc="<?= htmlspecialchars($c['description']) ?>" 
                data-status="<?= htmlspecialchars($c['status']) ?>" 
                data-date="<?= date('d M Y, h:i A', strtotime($c['date_submitted'])) ?>">
              <td><?= htmlspecialchars($c['complaint_id']) ?></td>
              <td><?= htmlspecialchars($c['category']) ?></td>
              <td><?= htmlspecialchars($c['title']) ?></td>
              <td><span class="status <?= htmlspecialchars($c['status']) ?>"><?= htmlspecialchars($c['status']) ?></span></td>
              <td><?= date("d M Y, h:i A", strtotime($c['date_submitted'])) ?></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <h2 style="margin-top:30px;">Suggestions</h2>
  <div class="table-wrapper">
    <table>
      <thead><tr><th>ID</th><th>Category</th><th>Title</th><th>Status</th><th>Date</th></tr></thead>
      <tbody>
        <?php if(empty($suggestions)): ?>
          <tr><td colspan="5">No suggestions submitted.</td></tr>
        <?php else: ?>
          <?php foreach($suggestions as $s): ?>
            <tr class="clickable-row" data-type="Suggestion" data-id="<?= htmlspecialchars($s['suggestion_id']) ?>" 
                data-category="<?= htmlspecialchars($s['category']) ?>" 
                data-title="<?= htmlspecialchars($s['title']) ?>" 
                data-desc="<?= htmlspecialchars($s['description']) ?>" 
                data-status="<?= htmlspecialchars($s['status']) ?>" 
                data-date="<?= date('d M Y, h:i A', strtotime($s['date_submitted'])) ?>">
              <td><?= htmlspecialchars($s['suggestion_id']) ?></td>
              <td><?= htmlspecialchars($s['category']) ?></td>
              <td><?= htmlspecialchars($s['title']) ?></td>
              <td><span class="status <?= htmlspecialchars($s['status']) ?>"><?= htmlspecialchars($s['status']) ?></span></td>
              <td><?= date("d M Y, h:i A", strtotime($s['date_submitted'])) ?></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="btn-container">
  <button class="btn-link" onclick="showLoader(); setTimeout(()=>window.location='submit-complaint.php',500)">Submit Complaint</button>
  <button class="btn-link" onclick="showLoader(); setTimeout(()=>window.location='submit-suggestion.php',500)">Submit Suggestion</button>
</div>

<!-- ✅ Modal -->
<div id="detailModal" class="modal">
  <div class="modal-content">
    <span class="close" id="closeModal">&times;</span>
    <h3 id="modalTitle"></h3>
    <p><strong>Type:</strong> <span id="modalType"></span></p>
    <p><strong>Category:</strong> <span id="modalCategory"></span></p>
    <p><strong>Status:</strong> <span id="modalStatus"></span></p>
    <p><strong>Date Submitted:</strong> <span id="modalDate"></span></p>
    <p><strong>Description:</strong></p>
    <p id="modalDesc" style="background:#f8f9fa;padding:10px;border-radius:8px;"></p>
  </div>
</div>

<script>
// Background animation
const canvas=document.getElementById("bgCanvas"),ctx=canvas.getContext("2d");
let particles=[];const count=80;
function resize(){canvas.width=innerWidth;canvas.height=innerHeight;}
window.addEventListener("resize",resize);resize();
function random(a,b){return Math.random()*(b-a)+a;}
class Particle{constructor(){this.x=random(0,canvas.width);this.y=random(0,canvas.height);this.r=random(2,5);this.sx=random(-0.5,0.5);this.sy=random(-0.5,0.5);}
update(){this.x+=this.sx;this.y+=this.sy;if(this.x<0||this.x>canvas.width)this.sx*=-1;if(this.y<0||this.y>canvas.height)this.sy*=-1;}
draw(){ctx.beginPath();ctx.arc(this.x,this.y,this.r,0,Math.PI*2);ctx.fillStyle="rgba(255,255,255,0.6)";ctx.fill();}}
for(let i=0;i<count;i++)particles.push(new Particle());
function animate(){ctx.clearRect(0,0,canvas.width,canvas.height);particles.forEach(p=>{p.update();p.draw();});
for(let i=0;i<particles.length;i++){for(let j=i+1;j<particles.length;j++){let dx=particles[i].x-particles[j].x,dy=particles[i].y-particles[j].y,dist=Math.sqrt(dx*dx+dy*dy);
if(dist<120){ctx.beginPath();ctx.strokeStyle="rgba(255,255,255,"+(1-dist/120)*0.3+")";ctx.lineWidth=1;ctx.moveTo(particles[i].x,particles[i].y);ctx.lineTo(particles[j].x,particles[j].y);ctx.stroke();}}}
requestAnimationFrame(animate);}animate();

/// Hamburger toggle
const ham=document.getElementById("hamburger"),nav=document.getElementById("nav");
ham.onclick=()=>{ham.classList.toggle("active");nav.classList.toggle("active");};

// Modal logic
const modal=document.getElementById("detailModal"),closeModal=document.getElementById("closeModal");
document.querySelectorAll(".clickable-row").forEach(row=>{
  row.onclick=()=>{
    showLoader();
    setTimeout(()=>{
      hideLoader();
      document.getElementById("modalTitle").innerText=row.dataset.title;
      document.getElementById("modalType").innerText=row.dataset.type;
      document.getElementById("modalCategory").innerText=row.dataset.category;
      document.getElementById("modalStatus").innerText=row.dataset.status;
      document.getElementById("modalDate").innerText=row.dataset.date;
      document.getElementById("modalDesc").innerText=row.dataset.desc;
      modal.style.display="block";
    },400);
  };
});
closeModal.onclick=()=>modal.style.display="none";
window.onclick=e=>{if(e.target===modal)modal.style.display="none";};

// Spinner functions
const loader=document.getElementById("loader");
function showLoader(){loader.classList.add("active");}
function hideLoader(){loader.classList.remove("active");}
window.addEventListener("load",()=>{setTimeout(hideLoader,400);});
showLoader();
</script>
</body>
</html>
