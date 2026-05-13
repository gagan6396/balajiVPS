<?php
session_start();
include '../connect.php'; // your DB connection file

require_once __DIR__ . '/../PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/../PHPMailer/src/Exception.php';
require_once __DIR__ . '/../PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $account_type = $_POST['account_type'];
    $name = $_POST['name'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $address = $_POST['address'];
    $password = $_POST['password'];
    $cpassword = $_POST['cpassword'];

    $check_email_query = "SELECT * FROM signup WHERE email = '$email' AND account_type = '$account_type'";
    $check_result = mysqli_query($conn, $check_email_query);

    if (mysqli_num_rows($check_result) > 0) {
        echo "<script>alert('❌ Email already exists. Please use a different email.'); window.location.href='signup.php';</script>";
        exit;
    }

    // Check passwords match
    if ($password !== $cpassword) {
        $message = "❌ Passwords do not match.";
        echo $message;

    }
    // Add password validation
    elseif (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{8,}$/', $password)) {
        echo "<script>alert('❌ Password must be at least 8 characters long and contain at least one uppercase letter, one lowercase letter, and one number.'); window.location.href='signup.php';</script>";
        exit;
    }
    // Phone number validation
    elseif (!preg_match('/^\d{10}$/', $phone)) {
        echo "<script>alert('❌ Phone number must be exactly 10 digits.'); window.location.href='signup.php';</script>";
        exit;
    } else {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        if ($account_type === 'personal') {
            $sql = "INSERT INTO signup (name, email, phone, address, password, account_type)
                    VALUES ('$name', '$email', '$phone', '$address', '$hashed_password', '$account_type')";
        } elseif ($account_type === 'commercial') {
            $gst = $_POST['gst']; // Required
            $pan = !empty($_POST['pan']) ? $_POST['pan'] : NULL; // Optional
            $website = $_POST['website'];
            $company_name = $_POST['company_name'];

            $sql = "INSERT INTO signup (company_name, name, email, phone, address, gst, pan, website, password, account_type)
                    VALUES ('$company_name', '$name', '$email', '$phone', '$address', '$gst', " .
            ($pan ? "'$pan'" : "NULL") . ", '$website', '$hashed_password', '$account_type')";
        }

        if (mysqli_query($conn, $sql)) {
            $user_id = mysqli_insert_id($conn);

            // Generate email verification token
            $token = bin2hex(random_bytes(32));
            $updateToken = "UPDATE signup SET verify_token='$token', status=0 WHERE id=$user_id";
            mysqli_query($conn, $updateToken);

            // Initialize wallet for new user
            include_once '../includes/coin_system.php';
            $coinSystem = new CoinSystem($conn);
            $coinSystem->initializeWallet($user_id, 50);

            // Send verification email
            $mail = new PHPMailer(true);
            try {
                // Server settings
                $mail->isSMTP();
                $mail->Host = 'smtp.gmail.com';
                $mail->SMTPAuth = true;
                $mail->Username = 'princeraj908071@gmail.com'; // your email
                $mail->Password = 'avvl pbpq rsnb naxg';   // Gmail App password
                $mail->SMTPSecure = 'tls';
                $mail->Port = 587;

                // Recipients
                $mail->setFrom('princeraj908071@gmail.com', 'Balaji Furniture');
                $mail->addAddress($email, $name);

                // Content
                $verify_link = "https://decorwithbalajifurniture.in/loginSignUp/verify.php?token=$token";
                $mail->isHTML(true);
                $mail->Subject = "Verify Your Email - Balaji";
                $mail->Body = "Hi $name,<br><br>
                          Thanks for signing up! Please verify your email by clicking below:<br>
                          <a href='$verify_link'>Verify Email</a><br><br>
                          Balaji Furniture Team";

                $mail->send();
                echo "<script>alert('✅ Signup successful! Please check your email to verify your account.'); window.location.href='login.php';</script>";
            } catch (Exception $e) {
                echo "❌ Verification email could not be sent. Mailer Error: {$mail->ErrorInfo}";
            }

            exit;
        } else {
            echo "<script>alert('❌ Error: " . mysqli_error($conn) . "');</script>";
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

                                <div class="form-group">
                                    <label>Full Name:</label>
                                    <input type="text" name="name" required>
                                </div>

                                <div class="form-group">
                                    <label>Email:</label>
                                    <input type="email" name="email" required>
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
                                    <label>Password:</label>
                                    <input type="password" name="password" id="personalPasswordField" required>
                                    <div class="password-rules mt-2" id="personalPasswordRules">
                                        <div class="rule" id="personalRuleLength">❌ At least 8 characters</div>
                                        <div class="rule" id="personalRuleUpper">❌ One uppercase letter</div>
                                        <div class="rule" id="personalRuleLower">❌ One lowercase letter</div>
                                        <div class="rule" id="personalRuleNumber">❌ One number</div>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label>Confirm Password:</label>
                                    <input type="password" name="cpassword" required>
                                </div>

                                <div class="form-group">
                                    <input type="submit" name="submit" value="Signup">
                                </div>

                                <div class="form-group text-center mt-3">
                                    <a href="login.php" class="fw-bold SignupBack text-primary text-decoration-none">← Back to
                                        Login</a>
                                </div>
                            </form>

                            <!-- Commercial Signup Form -->
                            <form action="" method="POST" id="commercialForm" class="signup-form">
                                <input type="hidden" name="account_type" value="commercial">

                                <div class="form-group">
                                    <label>Company Name:</label>
                                    <input type="text" name="company_name" required>
                                </div>

                                <div class="form-group">
                                    <label>Contact Person Name:</label>
                                    <input type="text" name="name" required>
                                </div>

                                <div class="form-group">
                                    <label>Email:</label>
                                    <input type="email" name="email" required>
                                </div>

                               <div class="form-group">
        <label>Phone:</label>
        <div style="display: flex; align-items: center;">
            <span class="ind" >+91</span>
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
                                    <label>Password:</label>
                                    <input type="password" name="password" id="commercialPasswordField" required>
                                    <div class="password-rules mt-2" id="commercialPasswordRules">
                                        <div class="rule" id="commercialRuleLength">❌ At least 8 characters</div>
                                        <div class="rule" id="commercialRuleUpper">❌ One uppercase letter</div>
                                        <div class="rule" id="commercialRuleLower">❌ One lowercase letter</div>
                                        <div class="rule" id="commercialRuleNumber">❌ One number</div>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label>Confirm Password:</label>
                                    <input type="password" name="cpassword" required>
                                </div>

                                <div class="form-group">
                                    <input type="submit" name="submit" value="Signup">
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

        .password-rules .valid {
            color: green;
        }

        .password-rules .invalid {
            color: red;
        }
    </style>

    <script>
        function showForm(type) {
            const personalForm = document.getElementById("personalForm");
            const commercialForm = document.getElementById("commercialForm");
            const personalBtn = document.getElementById("personalBtn");
            const commercialBtn = document.getElementById("commercialBtn");

            if (type === 'personal') {
                personalForm.classList.add("active");
                commercialForm.classList.remove("active");
                personalBtn.classList.add("active");
                commercialBtn.classList.remove("active");
            } else {
                commercialForm.classList.add("active");
                personalForm.classList.remove("active");
                commercialBtn.classList.add("active");
                personalBtn.classList.remove("active");
            }
        }

        document.addEventListener("DOMContentLoaded", function () {
            // Password validation (already present)
            function setupPasswordValidation(fieldId, prefix) {
                const passwordField = document.getElementById(fieldId);
                const ruleLength = document.getElementById(prefix + "RuleLength");
                const ruleUpper = document.getElementById(prefix + "RuleUpper");
                const ruleLower = document.getElementById(prefix + "RuleLower");
                const ruleNumber = document.getElementById(prefix + "RuleNumber");

                if (!passwordField) return;

                passwordField.addEventListener("input", function () {
                    const val = passwordField.value;

                    // At least 8 characters
                    if (val.length >= 8) {
                        ruleLength.textContent = "✅ At least 8 characters";
                        ruleLength.classList.add("valid");
                    } else {
                        ruleLength.textContent = "❌ At least 8 characters";
                        ruleLength.classList.remove("valid");
                    }

                    // Uppercase
                    if (/[A-Z]/.test(val)) {
                        ruleUpper.textContent = "✅ One uppercase letter";
                        ruleUpper.classList.add("valid");
                    } else {
                        ruleUpper.textContent = "❌ One uppercase letter";
                        ruleUpper.classList.remove("valid");
                    }

                    // Lowercase
                    if (/[a-z]/.test(val)) {
                        ruleLower.textContent = "✅ One lowercase letter";
                        ruleLower.classList.add("valid");
                    } else {
                        ruleLower.textContent = "❌ One lowercase letter";
                        ruleLower.classList.remove("valid");
                    }

                    // Number
                    if (/[0-9]/.test(val)) {
                        ruleNumber.textContent = "✅ One number";
                        ruleNumber.classList.add("valid");
                    } else {
                        ruleNumber.textContent = "❌ One number";
                        ruleNumber.classList.remove("valid");
                    }
                });
            }

            setupPasswordValidation("personalPasswordField", "personal");
            setupPasswordValidation("commercialPasswordField", "commercial");

            // Phone validation
            function setupPhoneValidation(fieldId, ruleId) {
                const phoneField = document.getElementById(fieldId);
                const phoneRule = document.getElementById(ruleId);

                if (!phoneField) return;

                phoneField.addEventListener("input", function () {
                    // Remove non-digits
                    phoneField.value = phoneField.value.replace(/\D/g, '');
                    if (phoneField.value.length === 10) {
                        phoneRule.textContent = "✅ Must be exactly 10 digits";
                        phoneRule.style.color = "green";
                    } else {
                        phoneRule.textContent = "❌ Must be exactly 10 digits";
                        phoneRule.style.color = "#888";
                    }
                });
            }

            setupPhoneValidation("personalPhoneField", "personalPhoneRule");
            setupPhoneValidation("commercialPhoneField", "commercialPhoneRule");
        });
    </script>
    <script>
    function showForm(type) {
        const personalForm = document.getElementById("personalForm");
        const commercialForm = document.getElementById("commercialForm");
        const personalBtn = document.getElementById("personalBtn");
        const commercialBtn = document.getElementById("commercialBtn");

        if (type === 'personal') {
            personalForm.classList.add("active");
            commercialForm.classList.remove("active");
            personalBtn.classList.add("active");
            commercialBtn.classList.remove("active");
        } else {
            commercialForm.classList.add("active");
            personalForm.classList.remove("active");
            commercialBtn.classList.add("active");
            personalBtn.classList.remove("active");
        }
    }

    document.addEventListener("DOMContentLoaded", function () {
        // ✅ Password validation
        function setupPasswordValidation(fieldId, prefix) {
            const passwordField = document.getElementById(fieldId);
            const rulesBox = document.getElementById(prefix + "PasswordRules");
            const ruleLength = document.getElementById(prefix + "RuleLength");
            const ruleUpper = document.getElementById(prefix + "RuleUpper");
            const ruleLower = document.getElementById(prefix + "RuleLower");
            const ruleNumber = document.getElementById(prefix + "RuleNumber");

            if (!passwordField) return;

            passwordField.addEventListener("input", function () {
                const val = passwordField.value;

                // Show rules only when input exists
                rulesBox.style.display = val.length > 0 ? "block" : "none";

                // At least 8 characters
                if (val.length >= 8) {
                    ruleLength.textContent = "✅ At least 8 characters";
                    ruleLength.classList.add("valid");
                } else {
                    ruleLength.textContent = "❌ At least 8 characters";
                    ruleLength.classList.remove("valid");
                }

                // Uppercase
                if (/[A-Z]/.test(val)) {
                    ruleUpper.textContent = "✅ One uppercase letter";
                    ruleUpper.classList.add("valid");
                } else {
                    ruleUpper.textContent = "❌ One uppercase letter";
                    ruleUpper.classList.remove("valid");
                }

                // Lowercase
                if (/[a-z]/.test(val)) {
                    ruleLower.textContent = "✅ One lowercase letter";
                    ruleLower.classList.add("valid");
                } else {
                    ruleLower.textContent = "❌ One lowercase letter";
                    ruleLower.classList.remove("valid");
                }

                // Number
                if (/[0-9]/.test(val)) {
                    ruleNumber.textContent = "✅ One number";
                    ruleNumber.classList.add("valid");
                } else {
                    ruleNumber.textContent = "❌ One number";
                    ruleNumber.classList.remove("valid");
                }
            });
        }

        setupPasswordValidation("personalPasswordField", "personal");
        setupPasswordValidation("commercialPasswordField", "commercial");

        // ✅ Phone validation
       // ✅ Phone validation (only show after blur if < 10, but show instantly if > 10)
function setupPhoneValidation(fieldId, ruleId) {
    const phoneField = document.getElementById(fieldId);
    const phoneRule = document.getElementById(ruleId);

    if (!phoneField) return;

    // Hide initially
    phoneRule.style.display = "none";

    // On typing
    phoneField.addEventListener("input", function () {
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
    phoneField.addEventListener("blur", function () {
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

    });
</script>

</body>

</html>