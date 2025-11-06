<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ✅ Ensure student logged in
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

// ✅ Student info from session (consistent with suggestion system)
$student_id    = $_SESSION['user']['unique_id'] ?? null;
$student_name  = $_SESSION['user']['name'] ?? null;
$student_regno = $_SESSION['user']['regno'] ?? null;

// ✅ Handle AJAX complaint submission
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['action']) && $_POST['action'] === 'submit_complaint') {
    $conn = new mysqli("localhost", "root", "", "student");
    if ($conn->connect_error) {
        die(json_encode(["success" => false, "message" => "Database connection failed."]));
    }

    $category  = trim($_POST["category"]);
    $title     = trim($_POST["title"]);
    $desc      = trim($_POST["desc"]);
    $anonymous = isset($_POST["anonymous"]) ? 1 : 0;
    $complaint_id = "COM-" . strtoupper(substr(md5(uniqid(rand(), true)), 0, 6));

    // ✅ Handle anonymous complaints
    if ($anonymous) {
        $studentRefId = null;
        $studentRegNo = null;
        $studentName  = "Anonymous";
    } else {
        $studentRefId = $student_id;
        $studentRegNo = $student_regno;
        $studentName  = $student_name;
    }

    // ✅ Insert complaint record
    $stmt = $conn->prepare("
        INSERT INTO complaints 
        (complaint_id, category, title, description, student_id, regno, name, anonymous, date_submitted)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
    ");
    $stmt->bind_param("sssssssi", $complaint_id, $category, $title, $desc, $studentRefId, $studentRegNo, $studentName, $anonymous);

    if ($stmt->execute()) {
        // Optional: log the action in an activity table (if exists)
        if ($conn->query("SHOW TABLES LIKE 'activity_log'")->num_rows) {
            $log = $conn->prepare("
                INSERT INTO activity_log (student_id, action_type, action_ref, timestamp)
                VALUES (?, 'Complaint Submitted', ?, NOW())
            ");
            $log->bind_param("ss", $student_id, $complaint_id);
            $log->execute();
            $log->close();
        }

        echo json_encode(["success" => true, "message" => "Complaint submitted successfully!", "id" => $complaint_id]);
    } else {
        echo json_encode(["success" => false, "message" => "Database error: " . $stmt->error]);
    }

    $stmt->close();
    $conn->close();
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Submit Complaint – HAFEDPOLY</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="assets/style.css"><script src="assets/script.js"></script>
<style>
*{box-sizing:border-box;font-family:Poppins,system-ui,-apple-system,Segoe UI,Roboto,Ubuntu,Arial;margin:0;padding:0;}
body{min-height:100vh;background:#007bff;color:#333;position:relative;overflow-x:hidden;}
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

.container{padding:20px;max-width:650px;margin:40px auto;background:rgba(255,255,255,0.95);border-radius:16px;box-shadow:0 6px 20px rgba(0,0,0,.15);}
h2{margin-top:0;color:#007bff;text-align:center;}
label{display:block;margin-top:12px;font-weight:600;}
input,textarea,select{width:100%;padding:10px;margin-top:6px;border-radius:8px;border:1px solid #ccc;outline:none;transition:.2s;}
input:focus,textarea:focus,select:focus{border-color:#007bff;box-shadow:0 0 0 4px rgba(0,123,255,.12);}
button{margin-top:16px;padding:12px 18px;border:none;border-radius:8px;background:#007bff;color:#fff;font-weight:600;cursor:pointer;transition:.3s;width:100%;transform-origin:center;}
button:hover{background:#005ecb;transform:scale(1.05);}
.msg{text-align:center;margin-top:12px;font-weight:600;color:#28a745;}

.switch{position:relative;display:inline-block;width:50px;height:26px;margin-right:10px;}
.switch input{opacity:0;width:0;height:0;}
.slider{position:absolute;cursor:pointer;top:0;left:0;right:0;bottom:0;background-color:#ccc;transition:.4s;border-radius:34px;}
.slider:before{position:absolute;content:"";height:20px;width:20px;left:3px;bottom:3px;background-color:white;transition:.4s;border-radius:50%;}
input:checked + .slider{background-color:#007bff;}
input:checked + .slider:before{transform:translateX(24px);}

.preview{margin-top:20px;padding:15px;border-radius:12px;background:#f8f9fa;border:1px solid #ddd;}
.preview h4{color:#007bff;margin-bottom:6px;}
.preview small{display:block;margin-bottom:4px;color:#666;}
.preview p{margin:8px 0 0;}
</style>
</head>
<body>
<div id="spinnerOverlay">
  <div class="loader"></div>
</div>

<canvas id="bgCanvas"></canvas>

<header>
  <h1>Submit Complaint</h1>
<nav id="nav">
  <a href="student-dashboard.php">Dashboard</a>
  <a href="submit-complaint.php">Submit Complaint</a>
  <a href="student-submission.php">My Submissions</a>
  <a href="submit-suggestion.php">Submit Suggestion</a>
  <a href="logout.php">Logout</a>
</nav>
<div class="hamburger" id="hamburger"><span></span><span></span><span></span></div>
</header>
<div class="container">
  <h2>Complaint Form</h2>
  <form id="complaintForm">
    <label>Category</label>
    <select id="category" name="category" required>
      <option value="">-- Select Category --</option>
      <option value="Academic">Academic</option>
      <option value="Facilities">Facilities</option>
      <option value="Insecurity">Insecurity</option>
      <option value="Other">Other</option>
    </select>

    <label>Title</label>
    <input type="text" id="title" name="title" placeholder="Short title" required>
    
    <label>Description</label>
    <textarea id="desc" name="desc" placeholder="Explain your complaint..." rows="4" required></textarea>
    
    <div style="margin-top:15px;display:flex;align-items:center;">
      <label class="switch">
        <input type="checkbox" id="anonymous" name="anonymous">
        <span class="slider"></span>
      </label>
      <span style="font-weight:500;">Submit anonymously</span>
    </div>

    <button type="submit">Submit Complaint</button>
  </form>
  <div id="msg" class="msg"></div>

  <div id="preview" class="preview" style="display:none;">
    <h4>Complaint Preview</h4>
    <small id="prevCat"></small>
    <strong id="prevTitle"></strong>
    <p id="prevDesc"></p>
    <small id="prevAnon"></small>
  </div>
</div>

<script>
// --- Particle background ---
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

// Hamburger toggle
const ham=document.getElementById("hamburger"),nav=document.getElementById("nav");
ham.onclick=()=>{ham.classList.toggle("active");nav.classList.toggle("active");};

// --- Live Preview ---
const category=document.getElementById("category"),title=document.getElementById("title"),
desc=document.getElementById("desc"),anon=document.getElementById("anonymous"),
preview=document.getElementById("preview"),prevCat=document.getElementById("prevCat"),
prevTitle=document.getElementById("prevTitle"),prevDesc=document.getElementById("prevDesc"),
prevAnon=document.getElementById("prevAnon");

function updatePreview(){
  const cat=category.value.trim(), t=title.value.trim(), d=desc.value.trim();
  if(cat || t || d){
    preview.style.display="block";
    prevCat.textContent=cat?`Category: ${cat}`:"";
    prevTitle.textContent=t||"";
    prevDesc.textContent=d||"";
    prevAnon.textContent=anon.checked?"Submitted anonymously":"With your name attached";
  }else preview.style.display="none";
}
[category,title,desc,anon].forEach(el=>el.addEventListener("input",updatePreview));

// --- Submit complaint ---
const form=document.getElementById("complaintForm"),msg=document.getElementById("msg");
form.addEventListener("submit",async e=>{
  e.preventDefault();
  const data=new FormData(form);
  data.append("action","submit_complaint");
  const res=await fetch("",{method:"POST",body:data});
  const result=await res.json();
  if(result.success){
    msg.textContent=`${result.message} (ID: ${result.id})`;
    msg.style.color="#28a745";
    form.reset(); preview.style.display="none";
  }else{
    msg.textContent=result.message;
    msg.style.color="#dc3545";
  }
  setTimeout(()=>msg.textContent="",4000);
});
</script>
</body>
</html>
