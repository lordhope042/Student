<?php
// ---------- DATABASE CONNECTION ----------
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "student";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

// ---------- API HANDLER ----------
if ($_SERVER['REQUEST_METHOD'] !== 'GET' && isset($_GET['api'])) {
    header('Content-Type: application/json');
    $method = $_SERVER['REQUEST_METHOD'];
    $data = json_decode(file_get_contents('php://input'), true);

    if ($method === 'POST') {
        $title = $conn->real_escape_string($data['title']);
        $desc = $conn->real_escape_string($data['desc']);
        $conn->query("INSERT INTO announcements (title, `desc`) VALUES ('$title', '$desc')");
        echo json_encode(["success" => true]);
    } elseif ($method === 'PUT') {
        $id = (int)$data['id'];
        $title = $conn->real_escape_string($data['title']);
        $desc = $conn->real_escape_string($data['desc']);
        $conn->query("UPDATE announcements SET title='$title', `desc`='$desc' WHERE id=$id");
        echo json_encode(["success" => true]);
    } elseif ($method === 'DELETE') {
        $id = (int)$data['id'];
        $conn->query("DELETE FROM announcements WHERE id=$id");
        echo json_encode(["success" => true]);
    }
    $conn->close();
    exit;
}

// ---------- FETCH ALL ANNOUNCEMENTS ----------
$result = $conn->query("SELECT * FROM announcements ORDER BY date DESC");
$announcements = [];
while ($row = $result->fetch_assoc()) {
    $announcements[] = $row;
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin Announcements – HAFEDPOLY</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="assets/style.css"><script src="assets/script.js"></script>
<style>
*{box-sizing:border-box;font-family:Poppins,system-ui,-apple-system,Segoe UI,Roboto,Ubuntu,Arial;}
body{margin:0;background:#f0f2f5;color:#333;}
header{display:flex;justify-content:space-between;align-items:center;padding:16px;background:#fff;box-shadow:0 2px 6px rgba(0,0,0,.1);position:sticky;top:0;z-index:1000;}
header h1{margin:0;color:#007bff;}
.hamburger{width:28px;height:20px;display:flex;flex-direction:column;justify-content:space-between;cursor:pointer;z-index:1100;}
.hamburger span{height:3px;background:#007bff;border-radius:2px;display:block;transition:.3s;}
.hamburger.active span:nth-child(1){transform:translateY(8.5px) rotate(45deg);}
.hamburger.active span:nth-child(2){opacity:0;}
.hamburger.active span:nth-child(3){transform:translateY(-8.5px) rotate(-45deg);}
nav{position:fixed;top:0;right:-250px;width:220px;height:100%;background:#fff;box-shadow:-2px 0 10px rgba(0,0,0,.15);padding:20px;transition:.3s;z-index:1000;}
nav.active{right:0;}
nav a{display:block;margin:14px 0;color:#007bff;text-decoration:none;font-weight:600;}
.container{padding:20px;max-width:950px;margin:20px auto;}
form{background:#fff;padding:20px;border-radius:12px;box-shadow:0 4px 12px rgba(0,0,0,.1);margin-bottom:20px;}
label{font-weight:600;display:block;margin-top:10px;}
input,textarea{width:100%;padding:10px;border:1px solid #ccc;border-radius:8px;margin-top:6px;transition:.2s;}
input:focus,textarea:focus{border-color:#007bff;box-shadow:0 0 0 4px rgba(0,123,255,.12);outline:none;}
button{padding:10px 16px;border:none;border-radius:8px;font-weight:600;cursor:pointer;}
.btn-add{background:#007bff;color:#fff;margin-top:12px;}
.btn-add:hover{background:#005ecb;}
.table-wrapper{overflow-x:auto;border-radius:12px;}
table{width:100%;border-collapse:collapse;background:#fff;box-shadow:0 4px 12px rgba(0,0,0,.1);}
th,td{padding:12px;text-align:left;border-bottom:1px solid #ddd;}
th{background:#007bff;color:#fff;}
td.actions button{margin-right:6px;color:#fff;border:none;padding:6px 12px;border-radius:6px;cursor:pointer;font-weight:600;}
.btn-edit{background:#ffc107;}
.btn-edit:hover{background:#e0a800;}
.btn-delete{background:#dc3545;}
.btn-delete:hover{background:#c82333;}
.modal{position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,.5);display:none;align-items:center;justify-content:center;}
.modal-content{background:#fff;padding:20px;border-radius:12px;max-width:400px;width:100%;box-shadow:0 6px 16px rgba(0,0,0,.2);}
.modal-content h3{margin-top:0;color:#007bff;}
.modal-content input,.modal-content textarea{margin-bottom:10px;}
/* Particle Background */
#particleCanvas {position: fixed;top: 0;left: 0;width: 100%;height: 100%;z-index: -1;background: linear-gradient(135deg, #e0f7ff, #eef2f7);}
</style>
</head>
<body>
<canvas id="particleCanvas"></canvas>
<div id="spinnerOverlay">
  <div class="loader"></div>
</div>

<header>
  <h1>Admin Announcements</h1>
  <div class="hamburger" id="hamburger"><span></span><span></span><span></span></div>
</header>

<nav id="nav">
  <a href="admin-dashboard.php">Dashboard</a>
  <a href="admin-complaint.php">Complaints</a>
  <a href="admin-suggestion.php">Suggestions</a>
  <a href="admin-announcement.php">Announcements</a>
  <a href="admin-verify.php">Verify IDs</a>
  <a href="admin-report.php">Reports</a>
  <a href="#" id="logoutLink">Logout</a>
</nav>

<div class="container">
  <!-- Add Announcement -->
  <form id="announcementForm">
    <h2>Create Announcement</h2>
    <label>Title</label>
    <input type="text" id="title" required>
    <label>Description</label>
    <textarea id="desc" rows="3" required></textarea>
    <button type="submit" class="btn-add">Add Announcement</button>
  </form>

  <!-- Announcements Table -->
  <div class="table-wrapper">
    <table>
      <thead>
        <tr><th>ID</th><th>Title</th><th>Description</th><th>Date</th><th>Actions</th></tr>
      </thead>
      <tbody id="announcementsBody">
        <?php foreach($announcements as $a): ?>
          <tr>
            <td><?= $a['id'] ?></td>
            <td><?= htmlspecialchars($a['title']) ?></td>
            <td><?= htmlspecialchars($a['desc']) ?></td>
            <td><?= $a['date'] ?></td>
            <td class="actions">
              <button class="btn-edit" onclick="openEdit(<?= $a['id'] ?>,'<?= addslashes($a['title']) ?>','<?= addslashes($a['desc']) ?>')">Edit</button>
              <button class="btn-delete" onclick="deleteAnn(<?= $a['id'] ?>)">Delete</button>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Edit Modal -->
<div class="modal" id="editModal">
  <div class="modal-content">
    <h3>Edit Announcement</h3>
    <input type="text" id="editTitle" placeholder="Title">
    <textarea id="editDesc" rows="3" placeholder="Description"></textarea>
    <div style="text-align:right;">
      <button onclick="closeModal()">Cancel</button>
      <button id="saveEdit" style="background:#007bff;color:#fff;">Save</button>
    </div>
  </div>
</div>

<script>
// Navbar + logout
const $ = id => document.getElementById(id);
const hamburger = $("hamburger");
const nav = $("nav");
hamburger.onclick = e => { e.stopPropagation(); hamburger.classList.toggle("active"); nav.classList.toggle("active"); };
document.onclick = e => { if(!nav.contains(e.target) && !hamburger.contains(e.target)) { nav.classList.remove("active"); hamburger.classList.remove("active"); } };
$("logoutLink").onclick = () => { localStorage.removeItem("activeAdmin"); location.href="login.html"; };

// Modal + AJAX
let editId = null;
function openEdit(id, title, desc) {
  editId = id;
  $("editTitle").value = title;
  $("editDesc").value = desc;
  $("editModal").style.display = "flex";
}
function closeModal() { $("editModal").style.display = "none"; }

// Reload announcements without page refresh
async function reloadTable() {
  const res = await fetch(location.href);
  const html = await res.text();
  const parser = new DOMParser();
  const doc = parser.parseFromString(html, 'text/html');
  $("announcementsBody").innerHTML = doc.querySelector("#announcementsBody").innerHTML;
}

// Add new
$("announcementForm").addEventListener("submit", async e => {
  e.preventDefault();
  await fetch("?api=1", {
    method: "POST",
    headers: {"Content-Type": "application/json"},
    body: JSON.stringify({ title: $("title").value, desc: $("desc").value })
  });
  $("announcementForm").reset();
  reloadTable();
});

// Save edit
$("saveEdit").onclick = async () => {
  await fetch("?api=1", {
    method: "PUT",
    headers: {"Content-Type": "application/json"},
    body: JSON.stringify({ id: editId, title: $("editTitle").value, desc: $("editDesc").value })
  });
  closeModal();
  reloadTable();
};

// Delete
async function deleteAnn(id) {
  if (!confirm("Delete this announcement?")) return;
  await fetch("?api=1", {
    method: "DELETE",
    headers: {"Content-Type": "application/json"},
    body: JSON.stringify({ id })
  });
  reloadTable();
}

// Particle background animation
const canvas=document.getElementById('particleCanvas'),ctx=canvas.getContext('2d');
canvas.width=innerWidth;canvas.height=innerHeight;
let particles=[];
for(let i=0;i<250;i++){particles.push({x:Math.random()*canvas.width,y:Math.random()*canvas.height,r:Math.random()*3+1,dx:(Math.random()-.5)*2,dy:(Math.random()-.5)*2});}
function animate(){
ctx.clearRect(0,0,canvas.width,canvas.height);
particles.forEach(p=>{
p.x+=p.dx;p.y+=p.dy;
if(p.x<0||p.x>canvas.width)p.dx*=-1;
if(p.y<0||p.y>canvas.height)p.dy*=-1;
ctx.beginPath();ctx.arc(p.x,p.y,p.r,0,Math.PI*2);
ctx.fillStyle="rgba(0,123,255,0.8)";
ctx.fill();
});
requestAnimationFrame(animate);
}
animate();
window.onresize=()=>{canvas.width=innerWidth;canvas.height=innerHeight;};
</script>
</body>
</html>
