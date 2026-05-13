<?php
include '../connect.php';

if (isset($_GET['token'])) {
    $token = $_GET['token'];

    $query = "SELECT * FROM signup WHERE verify_token='$token' LIMIT 1";
    $result = mysqli_query($conn, $query);

    if (mysqli_num_rows($result) > 0) {
        $user = mysqli_fetch_assoc($result);
        if ($user['status'] == 0) {
            $update = "UPDATE signup SET status=1, verify_token=NULL WHERE verify_token='$token'";
            mysqli_query($conn, $update);
            echo "<h2>✅ Email verified successfully! You can now <a href='login.php'>login</a>.</h2>";
        } else {
            echo "<h2>⚠️ Email already verified. <a href='login.php'>Login here</a>.</h2>";
        }
    } else {
        echo "<h2>❌ Invalid token.</h2>";
    }
} else {
    echo "<h2>❌ No token provided.</h2>";
}
?>
