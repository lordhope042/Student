<?php
session_start();

// ✅ Ensure user is logged in
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

// ✅ Impersonation support
$impersonating = false;
if (isset($_SESSION['impersonate']) && $_SESSION['user']['role'] === 'admin') {
    $impersonated = $_SESSION['impersonate'];
    $regno = $impersonated['regno'];
    $role = 'student';
    $impersonating = true;
} elseif ($_SESSION['user']['role'] === 'student') {
    $regno = $_SESSION['user']['regno'];
    $role = 'student';
} else {
    header("Location: login.php");
    exit;
}

// ✅ DB connection
$conn = new mysqli("localhost", "root", "", "student");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

// ✅ Fetch user
$stmt = $conn->prepare("SELECT * FROM register WHERE regno=? LIMIT 1");
$stmt->bind_param("s", $regno);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

// ✅ Fetch announcements
$ann = $conn->query("SELECT * FROM announcements ORDER BY date DESC");
$announcements = $ann->fetch_all(MYSQLI_ASSOC);
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Student Dashboard – HAFEDPOLY</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<style>
/* ---------- GLOBAL ---------- */
*{margin:0;padding:0;box-sizing:border-box;font-family:'Poppins',system-ui;}
body{background:#007bff;min-height:100vh;overflow-x:hidden;color:#333;}

/* ---------- SPINNER ---------- */
#spinnerOverlay{position:fixed;top:0;left:0;width:100%;height:100%;background:#007bff;display:flex;align-items:center;justify-content:center;z-index:3000;}
.loader{border:6px solid rgba(255,255,255,0.3);border-top:6px solid #fff;border-radius:50%;width:60px;height:60px;animation:spin 1s linear infinite;}
@keyframes spin{0%{transform:rotate(0);}100%{transform:rotate(360deg);}}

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

/* ---------- CONTAINER ---------- */
.container{padding:20px;max-width:1000px;margin:0 auto;}
.box{background:#fff;padding:20px;border-radius:14px;margin-bottom:20px;box-shadow:0 6px 18px rgba(0,0,0,0.1);}
h2{color:#007bff;margin-bottom:12px;}
p{margin:6px 0;}

/* ---------- PROFILE SECTION ---------- */
.profile-row{display:flex;gap:20px;flex-wrap:wrap;align-items:center;}
.profile-img{width:120px;height:120px;border-radius:50%;object-fit:cover;border:4px solid #e6f3ff;background:#f0f6ff;}
.profile-info{flex:1;min-width:240px;}
.img-actions{display:flex;gap:10px;margin-top:10px;flex-wrap:wrap;}
button{background:#007bff;color:#fff;border:none;padding:10px 16px;border-radius:8px;cursor:pointer;font-weight:600;}
button:hover{background:#005ecb;}
.btn-ghost{background:transparent;border:1px solid #007bff;color:#007bff;}
.btn-danger{background:#dc3545;}
.alert{padding:10px;margin-top:10px;border-radius:6px;font-weight:600;display:none;}
.alert.success{background:#d4edda;color:#155724;}
.alert.error{background:#f8d7da;color:#721c24;}

/* ---------- MODAL ---------- */
.modal{display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,.5);align-items:center;justify-content:center;z-index:2000;}
.modal-content{background:#fff;padding:20px;border-radius:12px;width:90%;max-width:400px;}
.modal-content h3{color:#007bff;margin-bottom:10px;}
.modal-content label{display:block;margin:10px 0 5px;font-weight:600;}
.modal-content input{width:100%;padding:10px;border:1px solid #ccc;border-radius:8px;}
.modal-content input:focus{border-color:#007bff;outline:none;box-shadow:0 0 0 2px rgba(0,123,255,0.2);}
.modal-actions{text-align:right;margin-top:12px;}
.modal-actions button{margin-left:6px;}

/* ---------- IMPERSONATION ---------- */
.impersonation-banner{background:#007bff;color:#fff;text-align:center;padding:10px;font-weight:600;}
.impersonation-banner a{background:#fff;color:#007bff;padding:6px 12px;border-radius:6px;text-decoration:none;margin-left:10px;}
.impersonation-banner a:hover{background:#e6f0ff;}
</style>
</head>
<body>

<!-- SPINNER -->
<div id="spinnerOverlay"><div class="loader"></div></div>

<!-- IMPERSONATION -->
<?php if ($impersonating): ?>
<div class="impersonation-banner">
👤 You are impersonating <strong><?= htmlspecialchars($user['name']); ?></strong> (<?= htmlspecialchars($user['regno']); ?>)
<a href="stop-impersonation.php">Return to Admin Dashboard</a>
</div>
<?php endif; ?>

<!-- HEADER -->
<header>
  <h1>🎓 Student Dashboard</h1>
  <nav id="nav">
    <a href="#profile">Profile</a>
    <a href="submit-complaint.php">Submit Complaint</a>
    <a href="submit-suggestion.php">Submit Suggestion</a>
    <a href="student-submission.php">My Submissions</a>
    <a href="logout.php">Logout</a>
  </nav>
  <div class="hamburger" id="hamburger"><span></span><span></span><span></span></div>
</header>

<!-- MAIN CONTENT -->
<div class="container">

<!-- PROFILE -->
<div class="box" id="profile">
<h2>My Profile</h2>
<div class="profile-row">
  <div>
    <?php if (!empty($user['photo'])): ?>
      <img src="data:image/jpeg;base64,<?= base64_encode($user['photo']); ?>" class="profile-img" alt="Profile">
    <?php else: ?>
      <img src="https://via.placeholder.com/120.png?text=No+Photo" class="profile-img" alt="Profile">
    <?php endif; ?>

    <div class="img-actions">
      <form action="upload_photo.php" method="post" enctype="multipart/form-data">
        <input type="file" name="photo" id="uploadPic" style="display:none" onchange="this.form.submit()">
        <button type="button" class="btn-ghost" id="addPhotoBtn">
          <?= !empty($user['photo']) ? 'Change Photo' : 'Add Photo' ?>
        </button>
      </form>
      <?php if(!empty($user['photo'])): ?>
        <a href="remove_photo.php" class="btn-danger" style="padding:10px 12px;text-decoration:none;">Remove</a>
      <?php endif; ?>
    </div>
  </div>

  <div class="profile-info" id="profileInfo">
    <p><strong>Name:</strong> <?= htmlspecialchars($user['name']); ?></p>
    <p><strong>Email:</strong> <?= htmlspecialchars($user['email']); ?></p>
    <p><strong>Reg No:</strong> <?= htmlspecialchars($user['regno']); ?></p>
    <p><strong>Level:</strong> <?= htmlspecialchars($user['level']); ?></p>
    <p><strong>Department:</strong> <?= htmlspecialchars($user['department']); ?></p>
    <p><strong>Unique ID:</strong> <?= htmlspecialchars($user['unique_id']); ?></p>
    <div style="margin-top:12px;">
      <button onclick="document.getElementById('editProfileModal').style.display='flex'">Edit Profile</button>
      <button onclick="document.getElementById('passwordModal').style.display='flex'" style="margin-left:8px;">Change Password</button>
    </div>
  </div>
</div>
</div>

<!-- ANNOUNCEMENTS -->
<div class="box">
<h2>Announcements</h2>
<?php if(count($announcements)): foreach($announcements as $a): ?>
  <div style="margin-bottom:10px;padding:10px;border:1px solid #ddd;border-radius:8px;background:#fafafa;">
    <strong><?= htmlspecialchars($a['title']); ?></strong><br>
    <small><?= htmlspecialchars($a['date']); ?></small>
    <p><?= htmlspecialchars($a['desc']); ?></p>
  </div>
<?php endforeach; else: ?>
  <p>No announcements yet.</p>
<?php endif; ?>
</div>
</div>

<!-- EDIT PROFILE MODAL -->
<div class="modal" id="editProfileModal">
  <div class="modal-content">
    <h3>Edit Profile</h3>
    <form id="editProfileForm">
      <label>Name</label>
      <input type="text" name="name" value="<?= htmlspecialchars($user['name']); ?>" required>
      <label>Email</label>
      <input type="email" name="email" value="<?= htmlspecialchars($user['email']); ?>" required>
      <label>Level</label>
      <input type="text" name="level" value="<?= htmlspecialchars($user['level']); ?>" required>
      <label>Department</label>
      <input type="text" name="department" value="<?= htmlspecialchars($user['department']); ?>" required>
      <div class="modal-actions">
        <button type="button" onclick="document.getElementById('editProfileModal').style.display='none'">Cancel</button>
        <button type="submit">Save</button>
      </div>
      <div id="editAlert" class="alert"></div>
    </form>
  </div>
</div>

<!-- CHANGE PASSWORD MODAL -->
<div class="modal" id="passwordModal">
  <div class="modal-content">
    <h3>Change Password</h3>
    <form id="passwordForm">
      <label>Current Password</label>
      <input type="password" name="current_password" required>
      <label>New Password</label>
      <input type="password" name="new_password" required>
      <label>Confirm New Password</label>
      <input type="password" name="confirm_password" required>
      <div class="modal-actions">
        <button type="button" onclick="document.getElementById('passwordModal').style.display='none'">Cancel</button>
        <button type="submit">Change</button>
      </div>
      <div id="passwordAlert" class="alert"></div>
    </form>
  </div>
</div>

<!-- JAVASCRIPT -->
<script>
window.addEventListener('load',()=>document.getElementById('spinnerOverlay').style.display='none');

// Hamburger toggle
const ham=document.getElementById("hamburger"),nav=document.getElementById("nav");
ham.onclick=()=>{ham.classList.toggle("active");nav.classList.toggle("active");};

// Auto close on link click (mobile)
document.querySelectorAll("#nav a").forEach(a=>a.addEventListener("click",()=>{nav.classList.remove("active");ham.classList.remove("active");}));

// Add Photo button trigger
document.getElementById("addPhotoBtn")?.addEventListener("click",()=>document.getElementById("uploadPic").click());

// Edit Profile AJAX
document.getElementById("editProfileForm").addEventListener("submit",async e=>{
  e.preventDefault();
  const f=new FormData(e.target);
  const res=await fetch("update_profile.php",{method:"POST",body:f});
  const data=await res.json();
  const alert=document.getElementById("editAlert");
  alert.textContent=data.message;
  alert.className="alert "+(data.success?"success":"error");
  alert.style.display="block";
  if(data.success){
    document.getElementById("profileInfo").innerHTML=`
      <p><strong>Name:</strong> ${f.get("name")}</p>
      <p><strong>Email:</strong> ${f.get("email")}</p>
      <p><strong>Reg No:</strong> <?= htmlspecialchars($user['regno']); ?></p>
      <p><strong>Level:</strong> ${f.get("level")}</p>
      <p><strong>Department:</strong> ${f.get("department")}</p>
      <p><strong>Unique ID:</strong> <?= htmlspecialchars($user['unique_id']); ?></p>
      <div style="margin-top:12px">
        <button onclick="document.getElementById('editProfileModal').style.display='flex'">Edit Profile</button>
        <button onclick="document.getElementById('passwordModal').style.display='flex'" style="margin-left:8px;">Change Password</button>
      </div>`;
    setTimeout(()=>document.getElementById("editProfileModal").style.display='none',1200);
  }
});

// Change Password AJAX
document.getElementById("passwordForm").addEventListener("submit",async e=>{
  e.preventDefault();
  const f=new FormData(e.target);
  const res=await fetch("change_password.php",{method:"POST",body:f});
  const data=await res.json();
  const alert=document.getElementById("passwordAlert");
  alert.textContent=data.message;
  alert.className="alert "+(data.success?"success":"error");
  alert.style.display="block";
});
</script>
</body>
</html>
