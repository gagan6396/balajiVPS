<?php
session_start();
include '../connect.php';
require_once __DIR__ . '/../PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/../PHPMailer/src/Exception.php';
require_once __DIR__ . '/../PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$message = "";

// Get referral code from URL if present
$referral_code = isset($_GET['ref']) ? $_GET['ref'] : '';

// Rate limiting function
function checkRateLimit($key, $max_attempts = 3, $time_window = 300) {
    // $time_window = 300 seconds (5 minutes)
    if (!isset($_SESSION['rate_limit'][$key])) {
        $_SESSION['rate_limit'][$key] = [];
    }
    
    $current_time = time();
    $attempts = &$_SESSION['rate_limit'][$key];
    
    // Remove old attempts outside time window
    $attempts = array_filter($attempts, function($timestamp) use ($current_time, $time_window) {
        return ($current_time - $timestamp) < $time_window;
    });
    
    // Check if limit exceeded
    if (count($attempts) >= $max_attempts) {
        $oldest_attempt = min($attempts);
        $wait_time = $time_window - ($current_time - $oldest_attempt);
        return [
            'allowed' => false,
            'wait_time' => ceil($wait_time / 60) 
        ];
    }
    
    
    $attempts[] = $current_time;
    
    return ['allowed' => true];
}


if (isset($_POST['send_otp'])) {
    
    $rate_limit = checkRateLimit('otp_send_' . $_SERVER['REMOTE_ADDR'], 3, 300);
    
    if (!$rate_limit['allowed']) {
        echo json_encode([
            'success' => false, 
            'message' => 'Too many OTP requests. Please wait ' . $rate_limit['wait_time'] . ' minutes before trying again.'
        ]);
        exit;
    }
    
    $email = trim($_POST['email']);
    
    // Validate email format
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['success' => false, 'message' => 'Invalid email format']);
        exit;
    }

    // Check if email already exists - USING PREPARED STATEMENT
    $stmt = $conn->prepare("SELECT id FROM signup WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        echo json_encode(['success' => false, 'message' => 'Email already registered']);
        $stmt->close();
        exit;
    }
    $stmt->close();

    // Generate 6-digit OTP using secure random
    $otp = random_int(100000, 999999);

    // Store OTP in session with timestamp
    $_SESSION['signup_otp'] = $otp;
    $_SESSION['signup_email'] = $email;
    $_SESSION['otp_time'] = time();

    // Send OTP via email
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'decorwithbalaji@gmail.com';
        $mail->Password = 'bocl cmmb zyqy zpfj';
        $mail->SMTPSecure = 'tls';
        $mail->Port = 587;

        $mail->setFrom('decorwithbalaji@gmail.com', 'Balaji Furniture');
        $mail->addAddress($email);

        $mail->isHTML(true);
        $mail->Subject = "Your OTP for Signup - Balaji Furniture";
        $mail->Body = "
            <div style='font-family: Arial, sans-serif; padding: 20px;'>
                <h2>Email Verification OTP</h2>
                <p>Your One-Time Password (OTP) is:</p>
                <h1 style='color: #4CAF50; font-size: 32px; letter-spacing: 5px;'>$otp</h1>
                <p>This OTP is valid for 10 minutes.</p>
                <p>If you didn't request this, please ignore this email.</p>
                <br>
                <p>Best regards,<br>Balaji Furniture Team</p>
            </div>
        ";

        $mail->send();
        echo json_encode(['success' => true, 'message' => 'OTP sent successfully']);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Failed to send OTP: ' . $mail->ErrorInfo]);
    }
    exit;
}

// Handle OTP Verification
if (isset($_POST['verify_otp'])) {
    // Rate limiting: 5 verification attempts per 5 minutes
    $rate_limit = checkRateLimit('otp_verify_' . $_SERVER['REMOTE_ADDR'], 5, 300);
    
    if (!$rate_limit['allowed']) {
        echo json_encode([
            'success' => false, 
            'message' => 'Too many verification attempts. Please wait ' . $rate_limit['wait_time'] . ' minutes.'
        ]);
        exit;
    }
    
    $entered_otp = trim($_POST['otp']);

    // Check if OTP exists and is not expired (10 minutes)
    if (!isset($_SESSION['signup_otp']) || !isset($_SESSION['otp_time'])) {
        echo json_encode(['success' => false, 'message' => 'No OTP found. Please request a new one.']);
        exit;
    }

    $time_diff = time() - $_SESSION['otp_time'];
    if ($time_diff > 600) { // 10 minutes = 600 seconds
        unset($_SESSION['signup_otp']);
        unset($_SESSION['otp_time']);
        echo json_encode(['success' => false, 'message' => 'OTP expired. Please request a new one.']);
        exit;
    }

    if ($entered_otp == $_SESSION['signup_otp']) {
        $_SESSION['otp_verified'] = true;
        echo json_encode(['success' => true, 'message' => 'OTP verified successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid OTP. Please try again.']);
    }
    exit;
}

// Handle Signup Submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['signup'])) {

    // Verify OTP was verified
    if (!isset($_SESSION['otp_verified']) || $_SESSION['otp_verified'] !== true) {
        echo "<script>alert('Please verify your email with OTP first.'); window.location.href='signup.php';</script>";
        exit;
    }

    $account_type = trim($_POST['account_type']);
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    $password = $_POST['password'];
    $cpassword = $_POST['cpassword'];
    $referral_code_input = isset($_POST['referral_code']) ? trim($_POST['referral_code']) : ''; // Get referral code from form

    // Verify email matches OTP verified email
    if ($email !== $_SESSION['signup_email']) {
        echo "<script>alert('Email mismatch. Please verify the correct email.'); window.location.href='signup.php';</script>";
        exit;
    }
    
    // Validate email format
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo "<script>alert('❌ Invalid email format.'); window.location.href='signup.php';</script>";
        exit;
    }

    // Check if email already exists - USING PREPARED STATEMENT
    $stmt = $conn->prepare("SELECT id FROM signup WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        echo "<script>alert('❌ Email already exists. Please use a different email.'); window.location.href='signup.php';</script>";
        $stmt->close();
        exit;
    }
    $stmt->close();

    if ($password !== $cpassword) {
        echo "<script>alert('❌ Passwords do not match.'); window.location.href='signup.php';</script>";
        exit;
    } elseif (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{8,}$/', $password)) {
        echo "<script>alert('❌ Password must be at least 8 characters with uppercase, lowercase, and number.'); window.location.href='signup.php';</script>";
        exit;
    } elseif (!preg_match('/^\d{10}$/', $phone)) {
        echo "<script>alert('❌ Phone number must be 10 digits.'); window.location.href='signup.php';</script>";
        exit;
    } else {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        // Generate unique referral code for new user
        $new_user_referral_code = strtoupper(substr($name, 0, 3) . rand(1000, 9999));
        
        // Check if referral code already exists, regenerate if needed
        $check_ref = $conn->prepare("SELECT id FROM signup WHERE referral_code = ?");
        $check_ref->bind_param("s", $new_user_referral_code);
        $check_ref->execute();
        $ref_result = $check_ref->get_result();
        
        while ($ref_result->num_rows > 0) {
            $new_user_referral_code = strtoupper(substr($name, 0, 3) . rand(1000, 9999));
            $check_ref->bind_param("s", $new_user_referral_code);
            $check_ref->execute();
            $ref_result = $check_ref->get_result();
        }
        $check_ref->close();

        // Use prepared statements to prevent SQL injection
        if ($account_type === 'personal') {
            $stmt = $conn->prepare("INSERT INTO signup (name, email, phone, address, password, account_type, referral_code) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sssssss", $name, $email, $phone, $address, $hashed_password, $account_type, $new_user_referral_code);
        } elseif ($account_type === 'commercial') {
            $gst = trim($_POST['gst']);
            $pan = !empty($_POST['pan']) ? trim($_POST['pan']) : NULL;
            $website = trim($_POST['website']);
            $company_name = trim($_POST['company_name']);
            
            // Validate GST format (15 characters alphanumeric)
            if (!preg_match('/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z]{1}[1-9A-Z]{1}Z[0-9A-Z]{1}$/', $gst)) {
                echo "<script>alert('❌ Invalid GST format.'); window.location.href='signup.php';</script>";
                exit;
            }
            
            // Validate PAN format if provided (10 characters: 5 letters, 4 digits, 1 letter)
            if ($pan && !preg_match('/^[A-Z]{5}[0-9]{4}[A-Z]{1}$/', $pan)) {
                echo "<script>alert('❌ Invalid PAN format.'); window.location.href='signup.php';</script>";
                exit;
            }

            $stmt = $conn->prepare("INSERT INTO signup (company_name, name, email, phone, address, gst, pan, website, password, account_type, referral_code) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sssssssssss", $company_name, $name, $email, $phone, $address, $gst, $pan, $website, $hashed_password, $account_type, $new_user_referral_code);
        }

        if ($stmt->execute()) {
            $user_id = $stmt->insert_id;
            $stmt->close();

            // Generate email verification token
            $token = bin2hex(random_bytes(32));
            
            // Update token using prepared statement
            $stmt = $conn->prepare("UPDATE signup SET verify_token = ?, status = 0 WHERE id = ?");
            $stmt->bind_param("si", $token, $user_id);
            $stmt->execute();
            $stmt->close();

            // Initialize wallet
            include_once '../includes/coin_system.php';
            $coinSystem = new CoinSystem($conn);
            $coinSystem->initializeWallet($user_id, 100);

            // Handle referral if provided
            if (!empty($referral_code_input)) {
                // Find referrer by referral code
                $referrer_stmt = $conn->prepare("SELECT id FROM signup WHERE referral_code = ?");
                $referrer_stmt->bind_param("s", $referral_code_input);
                $referrer_stmt->execute();
                $referrer_result = $referrer_stmt->get_result();
                
                if ($referrer_result->num_rows > 0) {
                    $referrer = $referrer_result->fetch_assoc();
                    $referrer_id = $referrer['id'];
                    
                    // Check if this user hasn't been referred before (extra safety)
                    $check_existing_stmt = $conn->prepare("SELECT id FROM referrals WHERE referred_id = ?");
                    $check_existing_stmt->bind_param("i", $user_id);
                    $check_existing_stmt->execute();
                    $existing_result = $check_existing_stmt->get_result();
                    
                    if ($existing_result->num_rows == 0) {
                        // Insert into referrals table
                        $referral_insert_stmt = $conn->prepare("INSERT INTO referrals (referral_id, referred_id) VALUES (?, ?)");
                        $referral_insert_stmt->bind_param("ii", $referrer_id, $user_id);
                        
                        if ($referral_insert_stmt->execute()) {
                            // Give bonus coins to referrer (100 coins)
                            $coinSystem->addCoins($referrer_id, 100, 'Referral bonus for referring new user');
                            
                            // Give bonus coins to referred user (100 coins)
                            $coinSystem->addCoins($user_id, 100, 'Bonus for using referral code');
                        }
                        $referral_insert_stmt->close();
                    }
                    $check_existing_stmt->close();
                }
                $referrer_stmt->close();
            }

            // Send verification email
            $mail = new PHPMailer(true);
            try {
                $mail->isSMTP();
                $mail->Host = 'smtp.gmail.com';
                $mail->SMTPAuth = true;
                $mail->Username = 'decorwithbalaji@gmail.com';
                $mail->Password = 'bocl cmmb zyqy zpfj';
                $mail->SMTPSecure = 'tls';
                $mail->Port = 587;

                $mail->setFrom('decorwithbalaji@gmail.com', 'Balaji Furniture');
                $mail->addAddress($email, $name);

                $verify_link = "https://decorwithbalajifurniture.in/loginSignUp/verify.php?token=$token";
                $mail->isHTML(true);
                $mail->Subject = "Verify Your Email - Balaji";
                $mail->Body = "
                    <div style='font-family: Arial, sans-serif; padding: 20px;'>
                        <h2>Hi " . htmlspecialchars($name) . ",</h2>
                        <p>Thanks for signing up!</p>
                        <p>Please verify your email by clicking below:</p>
                        <a href='$verify_link' style='background-color: #4CAF50; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; display: inline-block;'>Verify Email</a>
                        <br><br>
                        <p>Best regards,<br>Balaji Furniture Team</p>
                    </div>
                ";

                $mail->send();

                // Clear OTP session data
                unset($_SESSION['signup_otp']);
                unset($_SESSION['otp_time']);
                unset($_SESSION['signup_email']);
                unset($_SESSION['otp_verified']);

                echo "<script>alert('✅ Signup successful! Please check your email to verify your account.'); window.location.href='login.php';</script>";
            } catch (Exception $e) {
                echo "❌ Verification email could not be sent. Mailer Error: {$mail->ErrorInfo}";
            }
            exit;
        } else {
            echo "<script>alert('❌ Signup failed. Please try again.'); window.location.href='signup.php';</script>";
        }
    }
}
?>
<html class="no-js" lang="">

<head>
    <meta charset="utf-8">
    <meta http-equiv="x-ua-compatible" content="ie=edge">
    <title>Balaji Furniture</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="img/favicon.ico" type="image/x-icon" rel="shortcut icon">

    <!-- Bootstrap CSS -->
    <link rel="stylesheet" href="../css/bootstrap.min.css">
    <link rel="stylesheet" href="../style.css">
    <link rel="stylesheet" href="signup1.css">
    <link rel="stylesheet" href="blog-detail.css">
    <link rel="stylesheet" href="../css/responsive.css">
</head>

<body>

    <section class="LoginPageSection">
        <div class="container">
            <div class="row">

                <div class="col-md-6 col-lg-6 image-column">
                    <div class="signupImage">
                        <img src="../img/balaji/login.jpg" class="LoginImg" />
                    </div>
                </div>

                <div class="col-lg-6 col-md-6 col-sm-12">
                    <div class="signup-container">
                        <div class="aboutUniversal">
                            <img src="../img/balaji-TOP-LOGO.png" class="LoginImage" />
                            <h1 class="py-4">SIGN UP</h1>
                            <div class="tab-buttons">
                                <button id="personalBtn" class="active" onclick="showForm('personal')">👤 Personal
                                    Signup</button>
                                <button id="commercialBtn" onclick="showForm('commercial')">🏢 Commercial
                                    Signup</button>
                            </div>


                            <!-- Personal Signup Form -->
                            <form action="" method="POST" id="personalForm" class="signup-form active">
                                <input type="hidden" name="account_type" value="personal">
                                <input type="hidden" name="signup" value="1">

                                <div class="form-group">
                                    <label>Full Name:</label>
                                    <input type="text" name="name" required>
                                </div>

                                <div class="form-group otp-section">
                                    <label>Email:</label>
                                    <input type="email" name="email" id="personal_email" required>
                                    <div class="otp-input-group">
                                        <input type="text" id="personal_otp" placeholder="Enter OTP" maxlength="6" pattern="\d{6}" disabled>
                                        <button type="button" class="btn btn-primary verify_otp_btn" id="personal_send_otp" onclick="sendOTP('personal')">Send OTP</button>
                                        <button type="button" class="btn btn-primary verify_otp_btn" id="personal_verify_otp" onclick="verifyOTP('personal')" style="display:none;">Verify</button>
                                    </div>
                                    <div id="personal_otp_status" class="otp-status"></div>
                                    <div id="personal_timer" class="timer"></div>
                                </div>

                                <div class="form-group">
                                    <label>Phone:</label>
                                    <div style="display: flex; align-items: center;">
                                        <span class="ind">+91</span>
                                        <input type="text" name="phone" id="personalPhoneField" required maxlength="10"
                                            pattern="\d{10}" style="flex: 1; border-radius: 0 4px 4px 0;">
                                    </div>
                                    <div class="phone-rule" id="personalPhoneRule"
                                        style="font-size:13px;color:#888;margin-top:2px; display:none;"></div>
                                </div>

                                <div class="form-group">
                                    <label>Address:</label>
                                    <input type="text" name="address" required>
                                </div>

                                <div class="form-group">
                                    <label>Referral Code (Optional):</label>
                                    <input type="text" name="referral_code" value="<?php echo htmlspecialchars($referral_code); ?>" placeholder="Enter referral code">
                                    <small style="color: #666; display: block; margin-top: 5px; font-size: 12px;">🎁 Get 100 bonus coins with a valid referral code!</small>
                                </div>

                                <div class="form-group">
                                    <label>Password:</label>
                                    <input type="password" name="password" id="personalPasswordField" required onkeyup="checkPassword('personal')">
                                    <div class="password-rules mt-2" id="personalPasswordRules">
                                        <div class="rule requirement" id="personalRuleLength">❌ At least 8 characters</div>
                                        <div class="rule requirement" id="personalRuleUpper">❌ One uppercase letter</div>
                                        <div class="rule requirement" id="personalRuleLower">❌ One lowercase letter</div>
                                        <div class="rule requirement" id="personalRuleNumber">❌ One number</div>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label>Confirm Password:</label>
                                    <input type="password" name="cpassword" required>
                                </div>

                                <div class="form-group">
                                    <input type="submit" name="submit" value="Signup" id="personal_submit" disabled>
                                </div>

                                <div class="form-group text-center mt-3">
                                    <a href="login.php" class="fw-bold SignupBack text-primary text-decoration-none">← Back to
                                        Login</a>
                                </div>
                            </form>

                            <!-- Commercial Signup Form -->
                            <form action="" method="POST" id="commercialForm" class="signup-form">
                                <input type="hidden" name="account_type" value="commercial">
                                <input type="hidden" name="signup" value="1">

                                <div class="form-group">
                                    <label>Company Name:</label>
                                    <input type="text" name="company_name" required>
                                </div>

                                <div class="form-group">
                                    <label>Contact Person Name:</label>
                                    <input type="text" name="name" required>
                                </div>

                                <div class="form-group otp-section">
                                    <label>Email:</label>
                                    <input type="email" name="email" id="commercial_email" required>
                                    <div class="otp-input-group">
                                        <input type="text" id="commercial_otp" placeholder="Enter OTP" maxlength="6" pattern="\d{6}" disabled>
                                        <button type="button" class="btn btn-primary verify_otp_btn" id="commercial_send_otp" onclick="sendOTP('commercial')">Send OTP</button>
                                        <button type="button" class="btn btn-primary verify_otp_btn" id="commercial_verify_otp" onclick="verifyOTP('commercial')" style="display:none;">Verify</button>
                                    </div>
                                    <div id="commercial_otp_status" class="otp-status"></div>
                                    <div id="commercial_timer" class="timer"></div>
                                </div>

                                <div class="form-group">
                                    <label>Phone:</label>
                                    <div style="display: flex; align-items: center;">
                                        <span class="ind">+91</span>
                                        <input type="text" name="phone" id="commercialPhoneField" required maxlength="10"
                                            pattern="\d{10}" style="flex: 1; border-radius: 0 4px 4px 0;">
                                    </div>
                                    <div class="phone-rule" id="commercialPhoneRule"
                                        style="font-size:13px;color:#888;margin-top:2px; display:none;"></div>
                                </div>
                                <div class="form-group">
                                    <label>Business Address:</label>
                                    <input type="text" name="address" required>
                                </div>

                                <!-- GST Required with Star -->
                                <div class="form-group">
                                    <label>GST Number <span class="text-danger">*</span>:</label>
                                    <input type="text" name="gst" required>
                                </div>

                                <!-- PAN Optional -->
                                <div class="form-group">
                                    <label>PAN Number (Optional):</label>
                                    <input type="text" name="pan">
                                </div>

                                <div class="form-group">
                                    <label>Website (optional):</label>
                                    <input type="text" name="website">
                                </div>

                                <div class="form-group">
                                    <label>Referral Code (Optional):</label>
                                    <input type="text" name="referral_code" value="<?php echo htmlspecialchars($referral_code); ?>" placeholder="Enter referral code">
                                    <small style="color: #666; display: block; margin-top: 5px; font-size: 12px;">🎁 Get 100 bonus coins with a valid referral code!</small>
                                </div>

                                <div class="form-group">
                                    <label>Password:</label>
                                    <input type="password" name="password" id="commercialPasswordField" required onkeyup="checkPassword('commercial')">
                                    <div class="password-rules mt-2" id="commercialPasswordRules">
                                        <div class="rule requirement" id="commercialRuleLength">❌ At least 8 characters</div>
                                        <div class="rule requirement" id="commercialRuleUpper">❌ One uppercase letter</div>
                                        <div class="rule requirement" id="commercialRuleLower">❌ One lowercase letter</div>
                                        <div class="rule requirement" id="commercialRuleNumber">❌ One number</div>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label>Confirm Password:</label>
                                    <input type="password" name="cpassword" required>
                                </div>

                                <div class="form-group">
                                    <input type="submit" name="submit" value="Signup" id="commercial_submit" disabled>
                                </div>

                                <div class="form-group text-center mt-3">
                                    <a href="login.php" class="fw-bold SignupBack text-primary text-decoration-none">← Back to
                                        Login</a>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
    </section>

    <style>
        /* OTP Section Styles */
        .otp-section {
            margin-bottom: 20px;
        }

        .otp-input-group {
            display: flex;
            gap: 10px;
            margin-top: 10px;
        }

        .otp-input-group input {
            flex: 1;
            padding: 5px 10px;
        }

        .otp-input-group button {
            padding: 12px 20px;
            white-space: nowrap;
            border-radius: 10px;
        }

        .otp-status {
            margin-top: 10px;
            padding: 10px;
            border-radius: 5px;
            font-size: 14px;
            display: none;
        }

        .otp-status.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .otp-status.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .timer {
            font-size: 12px;
            color: #666;
            margin-top: 5px;
        }

        /* Password Requirements Styles */
        .password-rules {
            font-size: 14px;
            margin-top: 6px;
            padding: 8px;
            background: #f9f9f9;
            border-radius: 6px;
            border: 1px solid #ddd;
        }

        .password-rules .rule {
            color: #888;
            margin-bottom: 4px;
            font-weight: 500;
        }

        .requirement {
            display: flex;
            align-items: center;
            gap: 5px;
            margin: 5px 0;
            color: #dc3545;
        }

        .requirement.valid,
        .password-rules .valid {
            color: green;
        }

        .password-rules .invalid {
            color: red;
        }

        .verify_otp_btn {
            background: #845848;
            color: #ffffff;
        }

        .verify_otp_btn:hover {
            background: #8a695dff;
            border: none;
        }
    </style>

    <script>
        let otpTimers = {
            personal: null,
            commercial: null
        };

        function showForm(type) {
            const personalForm = document.getElementById("personalForm");
            const commercialForm = document.getElementById("commercialForm");
            const personalBtn = document.getElementById("personalBtn");
            const commercialBtn = document.getElementById("commercialBtn");

            if (type === 'personal') {
                // Show personal form, hide commercial
                personalForm.style.display = "block";
                personalForm.classList.add("active");
                commercialForm.style.display = "none";
                commercialForm.classList.remove("active");

                // Update button states
                personalBtn.classList.add("active");
                commercialBtn.classList.remove("active");
            } else {
                // Show commercial form, hide personal
                commercialForm.style.display = "block";
                commercialForm.classList.add("active");
                personalForm.style.display = "none";
                personalForm.classList.remove("active");

                // Update button states
                commercialBtn.classList.add("active");
                personalBtn.classList.remove("active");
            }
        }

        function checkPassword(type) {
            const password = document.getElementById(type + 'PasswordField').value;
            const ruleLength = document.getElementById(type + "RuleLength");
            const ruleUpper = document.getElementById(type + "RuleUpper");
            const ruleLower = document.getElementById(type + "RuleLower");
            const ruleNumber = document.getElementById(type + "RuleNumber");
            const rulesBox = document.getElementById(type + "PasswordRules");

            if (!password) return;

            // Show rules only when input exists
            rulesBox.style.display = password.length > 0 ? "block" : "none";

            const requirements = {
                length: password.length >= 8,
                uppercase: /[A-Z]/.test(password),
                lowercase: /[a-z]/.test(password),
                number: /\d/.test(password)
            };

            // Update Length
            if (requirements.length) {
                ruleLength.textContent = "✅ At least 8 characters";
                ruleLength.classList.add("valid");
            } else {
                ruleLength.textContent = "❌ At least 8 characters";
                ruleLength.classList.remove("valid");
            }

            // Update Uppercase
            if (requirements.uppercase) {
                ruleUpper.textContent = "✅ One uppercase letter";
                ruleUpper.classList.add("valid");
            } else {
                ruleUpper.textContent = "❌ One uppercase letter";
                ruleUpper.classList.remove("valid");
            }

            // Update Lowercase
            if (requirements.lowercase) {
                ruleLower.textContent = "✅ One lowercase letter";
                ruleLower.classList.add("valid");
            } else {
                ruleLower.textContent = "❌ One lowercase letter";
                ruleLower.classList.remove("valid");
            }

            // Update Number
            if (requirements.number) {
                ruleNumber.textContent = "✅ One number";
                ruleNumber.classList.add("valid");
            } else {
                ruleNumber.textContent = "❌ One number";
                ruleNumber.classList.remove("valid");
            }

            // Enable submit only if OTP is verified and password is valid
            const allValid = Object.values(requirements).every(v => v);
            const otpVerified = document.getElementById(type + '_otp_status').classList.contains('success');
            document.getElementById(type + '_submit').disabled = !(allValid && otpVerified);
        }

        function sendOTP(type) {
            const email = document.getElementById(type + '_email').value;
            if (!email) {
                alert('Please enter your email address');
                return;
            }

            const sendBtn = document.getElementById(type + '_send_otp');
            const otpInput = document.getElementById(type + '_otp');
            const verifyBtn = document.getElementById(type + '_verify_otp');
            const statusDiv = document.getElementById(type + '_otp_status');

            sendBtn.disabled = true;
            sendBtn.textContent = 'Sending...';

            fetch('signup.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded'
                    },
                    body: 'send_otp=1&email=' + encodeURIComponent(email)
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        statusDiv.className = 'otp-status success';
                        statusDiv.textContent = data.message;
                        statusDiv.style.display = 'block';

                        otpInput.disabled = false;
                        verifyBtn.style.display = 'inline-block';
                        sendBtn.style.display = 'none';

                        startTimer(type);
                    } else {
                        statusDiv.className = 'otp-status error';
                        statusDiv.textContent = data.message;
                        statusDiv.style.display = 'block';
                        sendBtn.disabled = false;
                        sendBtn.textContent = 'Send OTP';
                    }
                })
                .catch(error => {
                    statusDiv.className = 'otp-status error';
                    statusDiv.textContent = 'Error sending OTP. Please try again.';
                    statusDiv.style.display = 'block';
                    sendBtn.disabled = false;
                    sendBtn.textContent = 'Send OTP';
                });
        }

        function verifyOTP(type) {
            const otp = document.getElementById(type + '_otp').value;
            if (!otp || otp.length !== 6) {
                alert('Please enter a valid 6-digit OTP');
                return;
            }

            const verifyBtn = document.getElementById(type + '_verify_otp');
            const statusDiv = document.getElementById(type + '_otp_status');

            verifyBtn.disabled = true;
            verifyBtn.textContent = 'Verifying...';

            fetch('signup.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded'
                    },
                    body: 'verify_otp=1&otp=' + otp
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        statusDiv.className = 'otp-status success';
                        statusDiv.textContent = '✅ ' + data.message;
                        statusDiv.style.display = 'block';

                        document.getElementById(type + '_otp').disabled = true;
                        verifyBtn.style.display = 'none';
                        clearInterval(otpTimers[type]);
                        document.getElementById(type + '_timer').textContent = '';

                        // Re-check password to enable submit if valid
                        checkPassword(type);
                    } else {
                        statusDiv.className = 'otp-status error';
                        statusDiv.textContent = '❌ ' + data.message;
                        statusDiv.style.display = 'block';
                        verifyBtn.disabled = false;
                        verifyBtn.textContent = 'Verify';
                    }
                })
                .catch(error => {
                    statusDiv.className = 'otp-status error';
                    statusDiv.textContent = 'Error verifying OTP. Please try again.';
                    statusDiv.style.display = 'block';
                    verifyBtn.disabled = false;
                    verifyBtn.textContent = 'Verify';
                });
        }

        function startTimer(type) {
            let timeLeft = 600; // 10 minutes in seconds
            const timerDiv = document.getElementById(type + '_timer');
            const sendBtn = document.getElementById(type + '_send_otp');

            otpTimers[type] = setInterval(() => {
                timeLeft--;
                const minutes = Math.floor(timeLeft / 60);
                const seconds = timeLeft % 60;
                timerDiv.textContent = `OTP expires in ${minutes}:${seconds.toString().padStart(2, '0')}`;

                if (timeLeft <= 0) {
                    clearInterval(otpTimers[type]);
                    timerDiv.textContent = 'OTP expired. Please request a new one.';
                    sendBtn.style.display = 'inline-block';
                    sendBtn.disabled = false;
                    sendBtn.textContent = 'Resend OTP';
                    document.getElementById(type + '_verify_otp').style.display = 'none';
                    document.getElementById(type + '_otp').disabled = true;
                }
            }, 1000);
        }

        document.addEventListener("DOMContentLoaded", function() {
            // Phone validation
            function setupPhoneValidation(fieldId, ruleId) {
                const phoneField = document.getElementById(fieldId);
                const phoneRule = document.getElementById(ruleId);

                if (!phoneField) return;

                // Hide initially
                phoneRule.style.display = "none";

                // On typing
                phoneField.addEventListener("input", function() {
                    // Remove non-digits
                    phoneField.value = phoneField.value.replace(/\D/g, '');

                    if (phoneField.value.length > 10) {
                        phoneRule.style.display = "block";
                        phoneRule.textContent = "❌ Phone number cannot be more than 10 digits";
                        phoneRule.style.color = "red";
                    } else {
                        // Hide while typing if <= 10
                        phoneRule.style.display = "none";
                    }
                });

                // On leaving field
                phoneField.addEventListener("blur", function() {
                    if (phoneField.value.length === 0) {
                        phoneRule.style.display = "none"; // Empty → hide
                    } else if (phoneField.value.length < 10) {
                        phoneRule.style.display = "block";
                        phoneRule.textContent = "❌ Phone number must be exactly 10 digits";
                        phoneRule.style.color = "red";
                    } else if (phoneField.value.length === 10) {
                        phoneRule.style.display = "block";
                        phoneRule.textContent = "✅ Must be exactly 10 digits";
                        phoneRule.style.color = "green";
                    }
                });
            }

            setupPhoneValidation("personalPhoneField", "personalPhoneRule");
            setupPhoneValidation("commercialPhoneField", "commercialPhoneRule");
        });
    </script>
    </body>

</html>