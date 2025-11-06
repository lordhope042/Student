<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'PHPMailer-master/src/Exception.php';
require 'PHPMailer-master/src/PHPMailer.php';
require 'PHPMailer-master/src/SMTP.php';

$conn = new mysqli("localhost", "root", "", "student");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$msg = "";
$msg_type = "";
$redirectUrl = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $emailOrReg = trim($_POST['emailOrReg'] ?? '');

    if ($emailOrReg !== '') {
        $stmt = $conn->prepare("SELECT * FROM register WHERE email=? OR regno=? LIMIT 1");
        $stmt->bind_param("ss", $emailOrReg, $emailOrReg);
        $stmt->execute();
        $res = $stmt->get_result();

        if ($res->num_rows > 0) {
            $user = $res->fetch_assoc();
            $token = bin2hex(random_bytes(16));
            $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
            $update = $conn->prepare("UPDATE register SET reset_token=?, token_expires=? WHERE id=?");
            $update->bind_param("ssi", $token, $expires, $user['id']);
            $update->execute();

            $resetLink = "https://https://abcd1234.ngrok-free.app/Studentfeedback/reset-password.php?token=$token";

            // Send mail via PHPMailer
            $mail = new PHPMailer(true);
            try {
                $mail->isSMTP();
                $mail->Host = 'smtp.gmail.com';
                $mail->SMTPAuth = true;
                $mail->Username = '07033087993hope@gmail.com'; // Gmail
                $mail->Password = 'geimpivdeblyzqgf';           // App Password
                $mail->SMTPSecure = 'tls';
                $mail->Port = 587;

                $mail->setFrom('07033087993hope@gmail.com', 'Student Feedback System');
                $mail->addAddress($user['email'], $user['name']);
                $mail->isHTML(true);
                $mail->Subject = 'Password Reset Link';
                $mail->Body = "
                    <p>Hello <b>" . htmlspecialchars($user['name']) . "</b>,</p>
                    <p>Click the link below to reset your password:</p>
                    <a href='$resetLink'>$resetLink</a>
                    <p>If you didn’t request this, ignore this message.</p>
                ";

                $mail->send();
                $msg = "✅ Password reset link sent to your email.";
                $msg_type = "ok";
                $redirectUrl = "login.php"; // Redirect after success
            } catch (Exception $e) {
                $msg = "❌ Email could not be sent. Error: {$mail->ErrorInfo}";
                $msg_type = "err";
            }
        } else {
            $msg = "⚠️ No account found with that Email or Reg No!";
            $msg_type = "err";
        }
    } else {
        $msg = "⚠️ Please enter your Email or Reg No!";
        $msg_type = "err";
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Forgot Password | HAFEDPOLY</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
body { margin:0; font-family:Poppins,sans-serif; background:linear-gradient(135deg,#007bff,#0056b3); height:100vh; display:flex; justify-content:center; align-items:center;}
.container { background:white; border-radius:12px; box-shadow:0 8px 20px rgba(0,0,0,0.2); width:360px; padding:30px 25px; text-align:center; position:relative;}
h2 { color:#007bff; margin-bottom:10px;}
input { width:100%; padding:10px; margin:12px 0; border:1px solid #ccc; border-radius:6px; font-size:15px;}
button { width:100%; padding:10px; background:#007bff; border:none; color:white; font-weight:600; border-radius:6px; cursor:pointer; transition:0.3s;}
button:hover { background:#0056b3; }
.success, .ok { color:green; display:block; margin-bottom:10px; }
.error, .err { color:red; display:block; margin-bottom:10px; }
#spinner { display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(255,255,255,0.8); z-index:1000; justify-content:center; align-items:center;}
.spinner { border:6px solid #f3f3f3; border-top:6px solid #007bff; border-radius:50%; width:60px; height:60px; animation:spin 1s linear infinite;}
@keyframes spin { 100% { transform: rotate(360deg); } }
</style>
</head>
<body>

<div id="spinner"><div class="spinner"></div></div>

<div class="container">
  <h2>Forgot Password</h2>

  <?php if($msg): ?>
    <div class="<?= $msg_type ?>"><?= htmlspecialchars($msg) ?></div>
  <?php endif; ?>

  <form method="POST" onsubmit="showSpinner()">
    <input type="text" name="emailOrReg" placeholder="Enter Email or Reg No" required>
    <button type="submit">Send Reset Link</button>
  </form>
</div>

<?php if(!empty($redirectUrl) && $msg_type === 'ok'): ?>
<script>
setTimeout(function(){
    window.location.href = "<?= $redirectUrl ?>";
}, 2500); // 2.5 seconds delay
</script>
<?php endif; ?>

<script>
function showSpinner(){ document.getElementById('spinner').style.display = 'flex'; }
</script>
</body>
</html>
