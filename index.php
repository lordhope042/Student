<?php
// Database connection
$conn = new mysqli("localhost", "root", "", "student");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Fetch latest 5 announcements
$sql = "SELECT id, title, `desc`, DATE_FORMAT(`date`, '%b %d, %Y') AS date_posted 
        FROM announcements 
        ORDER BY id DESC 
        LIMIT 5";
$result = $conn->query($sql);

$announcements = [];
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $announcements[] = $row;
    }
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>HAFEDPOLY Portal – Landing</title>
<link rel="icon" type="image/png" href="favicon-32x32.png">
<style>
/* ===== General ===== */
*{box-sizing:border-box;margin:0;padding:0;font-family:Poppins, sans-serif;}
body{background:#f4f7ff;color:#333;line-height:1.6;}
a{text-decoration:none;color:#007bff;}
a:hover{text-decoration:underline;}
h1,h2,h3,h4{color:#007bff;margin-bottom:10px;}
.btn{display:inline-block;padding:10px 20px;background:#007bff;color:#fff;border-radius:6px;margin:5px 0;transition:0.3s;}
.btn:hover{background:#0056b3;}

/* ===== Header / Menu ===== */
.hamburger {
    width:28px;height:20px;display:flex;flex-direction:column;justify-content:space-between;cursor:pointer;margin:20px;
    z-index:1001;position:fixed;top:20px;right:20px;
}
.hamburger span {
    display:block;height:3px;background:#007bff;border-radius:2px;transition:0.3s;
}
.hamburger.active span:nth-child(1){
    transform: rotate(45deg) translate(5px, 5px);
}
.hamburger.active span:nth-child(2){
    opacity:0;
}
.hamburger.active span:nth-child(3){
    transform: rotate(-45deg) translate(5px, -5px);
}
.menu {
    display:flex;gap:15px;flex-wrap:wrap;margin:10px;position:fixed;top:0;right:-300px;width:250px;height:100%;background:#fff;padding:50px 20px;
    flex-direction:column;transition:0.3s;box-shadow:-4px 0 10px rgba(0,0,0,0.1);z-index:1000;
}
.menu.active { right:0; }
.menu a { padding:10px 0;font-weight:600;color:#007bff; }
.menu a:hover { color:#0056b3; }
@media(min-width:769px){
    .hamburger{display:none;}
    .menu{position:static;width:auto;height:auto;flex-direction:row;box-shadow:none;padding:0;}
}

/* ===== Hero ===== */
.hero{padding:40px 20px;text-align:center;background:linear-gradient(135deg,#e0f7ff,#eef2f7);}
.hero img{width:100px;margin-bottom:20px;}
.counters{display:flex;justify-content:center;margin-top:20px;}
.counter-card{background:#fff;padding:20px 30px;border-radius:12px;box-shadow:0 4px 15px rgba(0,0,0,0.1);margin:0 10px;}

/* ===== How It Works ===== */
.how-it-works{padding:40px 20px;text-align:center;}
.steps{display:flex;justify-content:center;gap:20px;flex-wrap:wrap;}
.step{background:#fff;padding:20px;border-radius:12px;box-shadow:0 4px 15px rgba(0,0,0,0.1);width:220px;}
.step img{width:50px;margin-bottom:10px;}

/* ===== Features ===== */
.features{padding:40px 20px;display:flex;justify-content:center;gap:20px;flex-wrap:wrap;}
.feature-card{background:#fff;padding:20px;border-radius:12px;box-shadow:0 4px 15px rgba(0,0,0,0.1);width:220px;text-align:center;}
.feature-card img{width:50px;margin-bottom:10px;}

/* ===== Testimonials ===== */
.testimonials{padding:40px 20px;text-align:center;}
.testimonial-cards{display:flex;justify-content:center;gap:20px;flex-wrap:wrap;}
.testimonial{background:#fff;padding:20px;border-radius:12px;box-shadow:0 4px 15px rgba(0,0,0,0.1);width:250px;}

/* ===== Announcements ===== */
.announcements{padding:40px 20px;}
.announcement-list{display:flex;flex-direction:column;gap:15px;}
.announcement{background:#fff;padding:20px;border-radius:12px;box-shadow:0 4px 15px rgba(0,0,0,0.1);}
.announcement span{display:block;margin-top:10px;color:#555;font-size:0.9rem;}

/* ===== Contact ===== */
.contact{padding:40px 20px;text-align:center;}

/* ===== Footer ===== */
footer{padding:20px;text-align:center;background:#007bff;color:#fff;}

/* ===== Floating Contact ===== */
.contact-float{position:fixed;bottom:20px;right:20px;background:#28a745;color:#fff;padding:10px 15px;border-radius:50px;font-size:1.2rem;box-shadow:0 4px 15px rgba(0,0,0,0.2);}
.contact-float:hover{opacity:0.9;}

/* ===== Responsive ===== */
@media(max-width:768px){
  .steps,.features,.testimonial-cards{flex-direction:column;align-items:center;}
}
</style>
</head>
<body>

<!-- Navigation -->
<div class="hamburger" id="hamburger"><span></span><span></span><span></span></div>
<div class="menu" id="menu">
  <a href="#hero" class="active">Home</a>
  <a href="register.php">Register</a>
  <a href="login.php">Login</a>
  <a href="#how">How It Works</a>
  <a href="#features">Features</a>
  <a href="#testimonials">Testimonials</a>
  <a href="#announcements">Announcements</a>
  <a href="#contact">Contact</a>
</div>

<!-- Hero Section -->
<section class="hero" id="hero">
  <img src="https://cdn-icons-png.flaticon.com/512/3135/3135755.png" alt="Portal">
  <h1>Welcome to HAFEDPOLY Portal</h1>
  <p>Submit complaints, suggestions & track responses easily.</p>
  <a href="register.php" class="btn">Register</a>
  <a href="login.php" class="btn">Login</a>
  <div class="counters">
    <div class="counter-card">
      <h2><?= count($announcements) ?></h2>
      <p>Announcements</p>
    </div>
  </div>
</section>

<!-- How It Works -->
<section class="how-it-works" id="how">
  <h2>How It Works</h2>
  <div class="steps">
    <div class="step">
      <img src="https://cdn-icons-png.flaticon.com/512/1828/1828817.png">
      <h4>1. Register</h4>
      <p>Create an account using your matric number.</p>
    </div>
    <div class="step">
      <img src="https://cdn-icons-png.flaticon.com/512/1828/1828961.png">
      <h4>2. Submit</h4>
      <p>File a complaint or suggestion quickly.</p>
    </div>
    <div class="step">
      <img src="https://cdn-icons-png.flaticon.com/512/1828/1828919.png">
      <h4>3. Track</h4>
      <p>Monitor progress from your dashboard.</p>
    </div>
  </div>
</section>

<!-- Features -->
<section class="features" id="features">
  <div class="feature-card">
    <img src="https://cdn-icons-png.flaticon.com/512/2910/2910762.png">
    <h3>Submit Complaints</h3>
    <p>Report issues quickly with a simple form.</p>
  </div>
  <div class="feature-card">
    <img src="https://cdn-icons-png.flaticon.com/512/2910/2910763.png">
    <h3>Submit Suggestions</h3>
    <p>Provide feedback to improve campus life.</p>
  </div>
  <div class="feature-card">
    <img src="https://cdn-icons-png.flaticon.com/512/2910/2910764.png">
    <h3>Track Responses</h3>
    <p>Monitor your submissions in real time.</p>
  </div>
  <div class="feature-card">
    <img src="https://cdn-icons-png.flaticon.com/512/2910/2910765.png">
    <h3>Announcements</h3>
    <p>Stay updated with official news.</p>
  </div>
</section>

<!-- Testimonials -->
<section class="testimonials" id="testimonials">
  <h2>What Students Say</h2>
  <div class="testimonial-cards">
    <div class="testimonial">
      <p>“The HAFEDPOLY portal made it easy to submit complaints and get responses fast!”</p>
      <h4>– Amina Yusuf, ND2</h4>
    </div>
    <div class="testimonial">
      <p>“I love how suggestions are reviewed by the admin. Great transparency.”</p>
      <h4>– David Okon, HND1</h4>
    </div>
  </div>
</section>

<!-- Announcements -->
<section class="announcements" id="announcements">
  <h2>Recent Announcements</h2>
  <div class="announcement-list">
    <?php if (!empty($announcements)): ?>
      <?php foreach ($announcements as $a): ?>
        <div class="announcement">
          <h4><?= htmlspecialchars($a['title']) ?></h4>
          <p><?= htmlspecialchars($a['desc']) ?></p>
          <span><?= $a['date_posted'] ?></span>
        </div>
      <?php endforeach; ?>
    <?php else: ?>
      <p>No announcements yet.</p>
    <?php endif; ?>
  </div>
</section>

<!-- Contact -->
<section class="contact" id="contact">
  <h2>Contact Us</h2>
  <p>Email: <strong>support@hafedpoly.edu</strong> | Phone: <strong>+234 080 0000 0000</strong></p>
</section>

<footer>
  &copy; 2025 HAFEDPOLY. All rights reserved.
</footer>

<a href="mailto:support@hafedpoly.edu" class="contact-float">💬 Contact Support</a>

<!-- ===== Hamburger JS ===== -->
<script>
const hamburger = document.getElementById('hamburger');
const menu = document.getElementById('menu');
hamburger.addEventListener('click', () => {
    hamburger.classList.toggle('active');
    menu.classList.toggle('active');
});
document.querySelectorAll('#menu a').forEach(link => {
    link.addEventListener('click', () => {
        hamburger.classList.remove('active');
        menu.classList.remove('active');
    });
});
</script>

</body>
</html>
