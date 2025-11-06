<?php
session_start();

// ===== DATABASE CONNECTION =====
$conn = new mysqli("localhost", "root", "", "student");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

// ===== HANDLE ACTIONS =====
$actions = ['verify', 'resolve', 'approve', 'implement', 'delete'];
foreach ($actions as $action) {
    if (isset($_GET[$action])) {
        $id = $_GET[$action];
        $search = $_GET['search'] ?? ''; // Keep current search term

        switch ($action) {
            case 'verify':
                $conn->query("UPDATE complaints SET status='Verified' WHERE complaint_id='$id'");
                break;
            case 'resolve':
                $conn->query("UPDATE complaints SET status='Resolved' WHERE complaint_id='$id'");
                break;
            case 'approve':
                $conn->query("UPDATE suggestions SET status='Approved' WHERE suggestion_id='$id'");
                break;
            case 'implement':
                $conn->query("UPDATE suggestions SET status='Implemented' WHERE suggestion_id='$id'");
                break;
            case 'delete':
                $conn->query("DELETE FROM complaints WHERE complaint_id='$id'");
                $conn->query("DELETE FROM suggestions WHERE suggestion_id='$id'");
                break;
        }

        // ✅ Redirect back with same search value
        header("Location: admin-verify.php?search=" . urlencode($search) . "&success=1");
        exit;
    }
}

// ===== SEARCH LOGIC =====
$search = $_GET['search'] ?? ($_POST['search'] ?? "");
$student = null;
$complaints = [];
$suggestions = [];

if (!empty($search)) {
    $safe = $conn->real_escape_string($search);
    $student = $conn->query("SELECT * FROM students WHERE unique_id LIKE '%$safe%' OR name LIKE '%$safe%' OR regno LIKE '%$safe%' LIMIT 1")->fetch_assoc();

    if ($student) {
        $sid = $student['unique_id'];
        $complaints = $conn->query("SELECT * FROM complaints WHERE student_id='$sid' ORDER BY date_submitted DESC")->fetch_all(MYSQLI_ASSOC);
        $suggestions = $conn->query("SELECT * FROM suggestions WHERE student_id='$sid' ORDER BY date_submitted DESC")->fetch_all(MYSQLI_ASSOC);
    } else {
        // check direct IDs too
        $complaints = $conn->query("SELECT * FROM complaints WHERE complaint_id LIKE '%$safe%' LIMIT 1")->fetch_all(MYSQLI_ASSOC);
        $suggestions = $conn->query("SELECT * FROM suggestions WHERE suggestion_id LIKE '%$safe%' LIMIT 1")->fetch_all(MYSQLI_ASSOC);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin Verify – HAFEDPOLY</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="assets/style.css"><script src="assets/script.js"></script>
<style>
*{box-sizing:border-box;font-family:Poppins,system-ui,-apple-system,Segoe UI,Roboto,Ubuntu,Arial;}
body{margin:0;background:#f0f2f5;color:#333;overflow-x:hidden;}
header{display:flex;justify-content:space-between;align-items:center;padding:16px;background:#fff;box-shadow:0 2px 6px rgba(0,0,0,.1);position:relative;z-index:2;}
header h1{margin:0;color:#007bff;}
.hamburger{width:28px;height:20px;display:flex;flex-direction:column;justify-content:space-between;cursor:pointer;}
.hamburger span{height:3px;background:#007bff;border-radius:2px;display:block;transition:.3s;}
.hamburger.active span:nth-child(1){transform:translateY(8.5px) rotate(45deg);}
.hamburger.active span:nth-child(2){opacity:0;}
.hamburger.active span:nth-child(3){transform:translateY(-8.5px) rotate(-45deg);}
nav{position:fixed;top:0;right:-250px;width:220px;height:100%;background:#fff;box-shadow:-2px 0 10px rgba(0,0,0,.15);padding:20px;transition:.3s;overflow-y:auto;z-index:3;}
nav.active{right:0;}
nav a{display:block;margin:14px 0;color:#007bff;text-decoration:none;font-weight:600;}
.container{padding:20px;max-width:900px;margin:40px auto;position:relative;z-index:1;}
.search-bar{display:flex;gap:10px;}
input{flex:1;padding:12px 14px;border:1px solid #ccc;border-radius:30px;font-size:16px;}
input:focus{border-color:#007bff;box-shadow:0 0 0 4px rgba(0,123,255,.12);outline:none;}
button{padding:10px 16px;border:none;border-radius:30px;font-weight:600;cursor:pointer;transition:.2s;}
button:hover{opacity:.9;}
.close-btn{background:#6c757d;color:#fff;margin-left:10px;}
.card{background:#fff;padding:20px;border-radius:16px;box-shadow:0 4px 12px rgba(0,0,0,.1);margin-top:20px;}
.card h3{margin-top:0;color:#007bff;}
.badge{display:inline-block;padding:4px 10px;border-radius:12px;font-size:13px;font-weight:600;}
.badge.Pending{background:#ffc107;color:#000;}
.badge.Verified{background:#28a745;color:#fff;}
.badge.Resolved{background:#17a2b8;color:#fff;}
.badge.Approved{background:#007bff;color:#fff;}
.badge.Implemented{background:#20c997;color:#fff;}
a.btn{display:inline-block;padding:8px 14px;margin-right:8px;border-radius:20px;text-decoration:none;color:#fff;font-weight:600;transition:.2s;}
.btn-verify{background:#6c757d;}
.btn-resolve{background:#17a2b8;}
.btn-delete{background:#dc3545;}
.btn-approve{background:#007bff;}
.btn-implement{background:#20c997;}
.btn:disabled{background:#888;pointer-events:none;}
#particleCanvas{position:fixed;top:0;left:0;width:100%;height:100%;z-index:-1;background:linear-gradient(135deg,#e0f7ff,#eef2f7);}
</style>
</head>
<body>
<canvas id="particleCanvas"></canvas>
<div id="spinnerOverlay">
  <div class="loader"></div>
</div>

<header>
  <h1>Admin Verify</h1>
  <div class="hamburger" id="hamburger"><span></span><span></span><span></span></div>
</header>

<nav id="nav">
  <a href="admin-dashboard.php">Dashboard</a>
  <a href="admin-complaint.php">Complaints</a>
  <a href="admin-suggestion.php">Suggestions</a>
  <a href="admin-verify.php">Verify IDs</a>
  <a href="admin-report.php">Reports</a>
  <a href="logout.php">Logout</a>
</nav>

<div class="container">
  <form method="POST" class="search-bar">
    <input type="text" name="search" placeholder="Enter Student ID, Reg No, or Name" value="<?= htmlspecialchars($search) ?>" autofocus>
    <button type="submit">Search</button>
    <?php if ($search): ?>
      <a href="admin-verify.php" class="close-btn btn">Close Search</a>
    <?php endif; ?>
  </form>

  <?php if ($student): ?>
  <div class="card">
    <h3>Student – <?= htmlspecialchars($student['unique_id']) ?></h3>
    <p><strong>Name:</strong> <?= htmlspecialchars($student['name']) ?></p>
    <p><strong>Reg No:</strong> <?= htmlspecialchars($student['regno']) ?></p>
    <p><strong>Department:</strong> <?= htmlspecialchars($student['department']) ?></p>
    <p><strong>Level:</strong> <?= htmlspecialchars($student['level']) ?></p>
  </div>
  <?php endif; ?>

  <?php if (!empty($complaints)): ?>
    <h2>Complaints</h2>
    <?php foreach ($complaints as $c): ?>
      <div class="card">
        <h3><?= htmlspecialchars($c['title']) ?> <span class="badge <?= $c['status'] ?>"><?= $c['status'] ?></span></h3>
        <p><strong>ID:</strong> <?= $c['complaint_id'] ?></p>
        <p><strong>Category:</strong> <?= $c['category'] ?></p>
        <p><strong>Description:</strong> <?= nl2br(htmlspecialchars($c['description'])) ?></p>
        <p><strong>Date Submitted:</strong> <?= $c['date_submitted'] ?></p>
        <div class="actions">
          <a href="?verify=<?= $c['complaint_id'] ?>&search=<?= urlencode($search) ?>" class="btn btn-verify" <?= $c['status']!=='Pending'?'disabled':'' ?>>Verify</a>
          <a href="?resolve=<?= $c['complaint_id'] ?>&search=<?= urlencode($search) ?>" class="btn btn-resolve" <?= $c['status']==='Resolved'?'disabled':'' ?>>Resolve</a>
          <a href="?delete=<?= $c['complaint_id'] ?>&search=<?= urlencode($search) ?>" class="btn btn-delete" onclick="return confirm('Delete this complaint?')">Delete</a>
        </div>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>

  <?php if (!empty($suggestions)): ?>
    <h2>Suggestions</h2>
    <?php foreach ($suggestions as $s): ?>
      <div class="card">
        <h3><?= htmlspecialchars($s['title']) ?> <span class="badge <?= $s['status'] ?>"><?= $s['status'] ?></span></h3>
        <p><strong>ID:</strong> <?= $s['suggestion_id'] ?></p>
        <p><strong>Category:</strong> <?= $s['category'] ?></p>
        <p><strong>Description:</strong> <?= nl2br(htmlspecialchars($s['description'])) ?></p>
        <p><strong>Date Submitted:</strong> <?= $s['date_submitted'] ?></p>
        <div class="actions">
          <a href="?approve=<?= $s['suggestion_id'] ?>&search=<?= urlencode($search) ?>" class="btn btn-approve" <?= $s['status']!=='Pending'?'disabled':'' ?>>Approve</a>
          <a href="?implement=<?= $s['suggestion_id'] ?>&search=<?= urlencode($search) ?>" class="btn btn-implement" <?= $s['status']==='Implemented'?'disabled':'' ?>>Implement</a>
          <a href="?delete=<?= $s['suggestion_id'] ?>&search=<?= urlencode($search) ?>" class="btn btn-delete" onclick="return confirm('Delete this suggestion?')">Delete</a>
        </div>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>

  <?php if (empty($student) && empty($complaints) && empty($suggestions) && $search): ?>
    <p>No record found for <strong><?= htmlspecialchars($search) ?></strong>.</p>
  <?php endif; ?>
</div>

<script>
const hamburger=document.getElementById('hamburger');
const nav=document.getElementById('nav');
hamburger.onclick=()=>{hamburger.classList.toggle('active');nav.classList.toggle('active');};

// Particle background
const canvas=document.getElementById('particleCanvas');
const ctx=canvas.getContext('2d');
canvas.width=window.innerWidth;
canvas.height=window.innerHeight;
let particles=[];
for(let i=0;i<200;i++){
  particles.push({x:Math.random()*canvas.width,y:Math.random()*canvas.height,r:Math.random()*3+1,dx:(Math.random()-0.5)*2,dy:(Math.random()-0.5)*2});
}
function animate(){
  ctx.clearRect(0,0,canvas.width,canvas.height);
  particles.forEach(p=>{
    p.x+=p.dx;p.y+=p.dy;
    if(p.x<0||p.x>canvas.width)p.dx*=-1;
    if(p.y<0||p.y>canvas.height)p.dy*=-1;
    ctx.beginPath();
    ctx.arc(p.x,p.y,p.r,0,Math.PI*2);
    ctx.fillStyle='rgba(0,123,255,0.8)';
    ctx.fill();
  });
  requestAnimationFrame(animate);
}
animate();
window.onresize=()=>{canvas.width=window.innerWidth;canvas.height=window.innerHeight;};
</script>
</body>
</html>
