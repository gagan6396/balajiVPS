<?php
session_start();
include '../connect.php';

if (!isset($_SESSION['otp_email'])) {
    header("Location: signup.php");
    exit;
}

$email = $_SESSION['otp_email'];
$message = "";

/* ================= VERIFY OTP ================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['verify_otp'])) {

    $otp = $_POST['otp'];

    $query = "SELECT * FROM signup 
              WHERE email='$email' 
              AND otp='$otp' 
              AND otp_expiry >= NOW()";

    $result = mysqli_query($conn, $query);

    if (mysqli_num_rows($result) === 1) {
        mysqli_query($conn, "UPDATE signup SET status=1, otp=NULL WHERE email='$email'");
        unset($_SESSION['otp_email']);

        echo "<script>
        alert('✅ Email verified successfully');
        window.location.href='login.php';
        </script>";
        exit;
    } else {
        $message = "❌ Invalid or expired OTP";
    }
}

/* ================= RESEND OTP ================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['resend_otp'])) {

    $otp = rand(100000, 999999);
    $otp_expiry = date("Y-m-d H:i:s", strtotime("+10 minutes"));

    mysqli_query($conn, "UPDATE signup 
        SET otp='$otp', otp_expiry='$otp_expiry' 
        WHERE email='$email'");

    // Send OTP Email
    require_once __DIR__ . '/../PHPMailer/src/PHPMailer.php';
    require_once __DIR__ . '/../PHPMailer/src/SMTP.php';
    require_once __DIR__ . '/../PHPMailer/src/Exception.php';


    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host = 'smtp.gmail.com';
    $mail->SMTPAuth = true;
    $mail->Username = 'pantprachi58@gmail.com';
    $mail->Password = 'hjlk jwdb dyvm qmwp'; // 🔐 app password
    $mail->SMTPSecure = 'tls';
    $mail->Port = 587;

    $mail->setFrom('pantprachi58@gmail.com', 'Balaji Furniture');
    $mail->addAddress($email);
    $mail->isHTML(true);
    $mail->Subject = "Resend OTP - Balaji Furniture";
    $mail->Body = "
        <h3>Your OTP is:</h3>
        <h2>$otp</h2>
        <p>Valid for 10 minutes</p>
    ";

    $mail->send();

    $message = "✅ OTP resent successfully!";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Verify OTP</title>
<meta name="viewport" content="width=device-width, initial-scale=1">

<style>
body{
    font-family: Arial, sans-serif;
    background:#f5f5f5;
}
.container{
    max-width:400px;
    margin:80px auto;
    background:#fff;
    padding:30px;
    border-radius:10px;
    box-shadow:0 0 10px rgba(0,0,0,0.1);
    text-align:center;
}
.otp-box{
    display:flex;
    justify-content:center;
    gap:10px;
    margin:20px 0;
}
.otp-input{
    width:45px;
    height:45px;
    font-size:20px;
    text-align:center;
    border:1px solid #ccc;
    border-radius:6px;
}
button{
    width:100%;
    padding:12px;
    background:#007bff;
    color:#fff;
    border:none;
    border-radius:6px;
    cursor:pointer;
    margin-top:10px;
}
.resend-btn{
    background:none;
    border:none;
    color:#007bff;
    cursor:pointer;
    margin-top:15px;
}
.timer{
    margin-top:10px;
    font-weight:bold;
    color:#ff5722;
}
.msg{
    margin-top:10px;
    font-weight:bold;
}
</style>
</head>

<body>

<div class="container">
    <h2>Email OTP Verification</h2>
    <p>Enter the 6-digit OTP sent to your email</p>

    <form method="POST">
        <div class="otp-box">
            <input type="text" maxlength="1" class="otp-input" autofocus>
            <input type="text" maxlength="1" class="otp-input">
            <input type="text" maxlength="1" class="otp-input">
            <input type="text" maxlength="1" class="otp-input">
            <input type="text" maxlength="1" class="otp-input">
            <input type="text" maxlength="1" class="otp-input">
        </div>

        <input type="hidden" name="otp" id="otpHidden">

        <button type="submit" name="verify_otp">Verify OTP</button>

        <button type="submit" name="resend_otp" class="resend-btn">
            Resend OTP
        </button>

        <div class="timer" id="timer"></div>

        <?php if($message) echo "<div class='msg'>$message</div>"; ?>
    </form>
</div>

<script>
// 🔹 OTP Auto Focus
const inputs = document.querySelectorAll(".otp-input");
const hiddenOtp = document.getElementById("otpHidden");

inputs.forEach((input, index) => {
    input.addEventListener("input", () => {
        input.value = input.value.replace(/\D/g,'');
        if (input.value && index < inputs.length - 1) {
            inputs[index + 1].focus();
        }
        hiddenOtp.value = [...inputs].map(i => i.value).join("");
    });

    input.addEventListener("keydown", e => {
        if (e.key === "Backspace" && !input.value && index > 0) {
            inputs[index - 1].focus();
        }
    });
});

// 🔹 10 Minute Countdown
let timeLeft = 600;
const timer = document.getElementById("timer");

const countdown = setInterval(() => {
    let m = Math.floor(timeLeft / 60);
    let s = timeLeft % 60;

    timer.textContent = `OTP expires in ${m}:${s < 10 ? '0' : ''}${s}`;

    if (timeLeft <= 0) {
        clearInterval(countdown);
        timer.textContent = "❌ OTP expired. Please resend.";
    }
    timeLeft--;
}, 1000);
</script>

</body>
</html>
