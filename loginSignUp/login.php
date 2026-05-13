<?php
session_start();
include '../connect.php'; // database connection

$message = '';

// Show message once, then clear
if (isset($_SESSION['message'])) {
    $message = $_SESSION['message'];
    unset($_SESSION['message']);
}

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    
    $account_type = $_POST['account_type'];
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    
    if (!empty($account_type) && !empty($email) && !empty($password)) {
        // Use prepared statement to prevent SQL injection
        $query = "SELECT * FROM signup WHERE email=? AND account_type=? LIMIT 1";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "ss", $email, $account_type);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
       
        if ($result && mysqli_num_rows($result) === 1) {
            $user = mysqli_fetch_assoc($result);
           
            // Debug: Check if password field exists and has value
            if (isset($user['password']) && !empty($user['password'])) {
                echo $password;
                if (password_verify($password, $user['password'])) {
                    // Email verification check
                    if ($user['status'] == 0) {
                        echo "<script>alert('⚠ Please verify your email before logging in.'); window.location.href='login.php';</script>";
                        exit;
                    }
                    $_SESSION['user_id'] = $user['id'];
                   
                    $_SESSION['user'] = $user;
                    echo "<script>alert('✅ Login successful!'); window.location.href='../index.php';</script>";
                    exit;
                } 
                else {
                    $_SESSION['message'] = "❌ Incorrect password.";
                    header("Location: login.php");
                    exit;
                }
            } 
            
            else {
                $_SESSION['message'] = "❌ Password field not found in database.";
                header("Location: login.php");
                exit;
            }
        } 
        else {
            $_SESSION['message'] = "❌ Account not found.";
            header("Location: login.php");
            exit;
        }
    } 
    else {
        $_SESSION['message'] = "❌ All fields are required.";
        header("Location: login.php");
        exit;
    }
}
?>

<html class="no-js" lang="">
<head>
    <meta charset="utf-8">
    <meta http-equiv="x-ua-compatible" content="ie=edge">
    <title>Balaji Furniture</title>
    <meta name="description" content="">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="img/favicon.ico" type="image/x-icon" rel="shortcut icon">
    <!-- google font -->
    <link href='https://fonts.googleapis.com/css?family=Lato:400,100,300,700,900' rel='stylesheet' type='text/css'>
    <link href='https://fonts.googleapis.com/css?family=Open+Sans:400,600,700,800,300' rel='stylesheet' type='text/css'>
    <!-- all css here -->
    <!-- bootstrap v3.3.6 css -->
    <link rel="stylesheet" href="../css/bootstrap.min.css">
    <!-- animate css -->
    <link rel="stylesheet" href="../css/animate.css">
    <!-- jquery-ui.min css -->
    <link rel="stylesheet" href="../css/jquery-ui.min.css">
    <!-- meanmenu css -->
    <link rel="stylesheet" href="../css/meanmenu.min.css">
    <!-- owl.carousel css -->
    <link rel="stylesheet" href="../css/owl.carousel.css">
    <!-- font-awesome css -->
    <link rel="stylesheet" href="../css/font-awesome.min.css">
    <!-- Font Awesome 6 for eye icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <!-- nivo-slider css -->
    <link rel="stylesheet" href="../css/nivo-slider.css">
    <!-- style css -->
    <link rel="stylesheet" href="../style.css">
    <link rel="stylesheet" href="login.css"> 
    <link rel="stylesheet" href="blog-detail.css">
    <!-- responsive css -->
    <link rel="stylesheet" href="../css/responsive.css">
    <!-- modernizr js -->
    <script src="../js/vendor/modernizr-2.8.3.min.js"></script>

    <style>
        .password-input-wrapper {
            position: relative;
            display: flex;
            align-items: center;
        }

        .password-input-wrapper input {
            width: 100%;
            padding-right: 45px;
        }

        .password-toggle {
            position: absolute;
            right: 10px;
            background: none;
            border: none;
            cursor: pointer;
            padding: 5px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #666;
            font-size: 18px;
            transition: color 0.3s;
        }

        .password-toggle:hover {
            color: #845848;
        }

        .password-toggle:focus {
            outline: none;
        }

        .password-toggle i {
            pointer-events: none;
        }
    </style>
</head>
<body>
    <section class="LoginPageSection">
        <div class="container">
            <div class="row">
                <div class="col-lg-6 col-md-6 col-sm-12">
                    <div class="signup-container">
                        <div class="aboutUniversal">
                            <a href="../index.php"><img src="../img/balaji-TOP-LOGO.png" class="LoginImage"/></a>
                            <h1 class="py-4">LOGIN</h1>
                            <div class="tab-buttons">
                                <button id="personalBtn" class="active" onclick="showForm('personal')">👤 Personal Login</button>
                                <button id="commercialBtn" onclick="showForm('commercial')">🏢 Commercial Login</button>
                            </div>

                            <?php if (!empty($message)) : ?>
                            <p class="forgetLogin"><?= $message ?></p>
                            <?php endif; ?>

                            <!-- Personal Login Form -->
                            <form method="POST" id="personalForm" class="signup-form active">
                                <input type="hidden" name="account_type" value="personal">
                                <div class="form-group">
                                    <label>Email:</label>
                                    <input type="email" name="email" required>
                                </div>
                                <div class="form-group">
                                    <label>Password:</label>
                                    <div class="password-input-wrapper">
                                        <input type="password" name="password" id="personalPassword" required>
                                        <button type="button" class="password-toggle" onclick="togglePassword('personalPassword')">
                                            <i class="fa-regular fa-eye" id="personalPassword-icon"></i>
                                        </button>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <input type="submit" value="Login">
                                </div>
                                <div class="LoginAccount">
                                    <p>Don't have an account? <a href="signup.php">Sign up here</a></p>
                                    <p><a href="forget-password.php">Forget Password?</a></p>
                                </div>
                                <div class="form-group text-center">
                                    <a href="../index.php" class="btn btn-default back-home-btn">← Go to Homepage</a>
                                </div>
                            </form>

                            <!-- Commercial Login Form -->
                            <form method="POST" id="commercialForm" class="signup-form">
                                <input type="hidden" name="account_type" value="commercial">
                                <div class="form-group">
                                    <label class="loginLabel">Email:</label>
                                    <input type="email" name="email" required>
                                </div>
                                <div class="form-group">
                                    <label class="loginLabel">Password:</label>
                                    <div class="password-input-wrapper">
                                        <input type="password" name="password" id="commercialPassword" required>
                                        <button type="button" class="password-toggle" onclick="togglePassword('commercialPassword')">
                                            <i class="fa-regular fa-eye" id="commercialPassword-icon"></i>
                                        </button>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <input type="submit" name="submit" value="Login">
                                </div>
                                <div class="LoginAccount">
                                    <p>Don't have an account? <a href="signup.php">Sign up here</a></p>
                                    <p><a href="forget-password.php">Forget Password?</a></p>
                                </div>
                                <div class="form-group text-center">
                                    <a href="../index.php" class="btn btn-default back-home-btn">← Go to Homepage</a>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 col-lg-6 image-column">
                    <div class="signupImage">
                        <img src="../img/balaji/login.jpg" class="LoginImg"/>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <script>
        function togglePassword(fieldId) {
            const field = document.getElementById(fieldId);
            const icon = document.getElementById(fieldId + '-icon');
            
            if (field.type === 'password') {
                field.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                field.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }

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
    </script>

    <!-- modal end -->
    <!-- all js here -->
    <!-- jquery latest version -->
    <script src="../js/vendor/jquery-1.12.4.min.js"></script>
    <!-- bootstrap js -->
    <script src="../js/bootstrap.min.js"></script>
    <!--jquery scrollUp js -->
    <script src="../js/jquery.scrollUp.js"></script>
    <!-- owl.carousel js -->
    <script src="../js/owl.carousel.min.js"></script>
    <!-- meanmenu js -->
    <script src="../js/jquery.meanmenu.js"></script>
    <!-- jquery-ui js -->
    <script src="../js/jquery-ui.min.js"></script>
    <!-- wow js -->
    <script src="../js/wow.min.js"></script>
    <!-- nivo slider js -->
    <script src="../js/jquery.nivo.slider.pack.js"></script>
    <!-- countdown js -->
    <script src="../js/countdown.js"></script>
    <!-- plugins js -->
    <script src="../js/plugins.js"></script>
    <!-- main js -->
    <script src="../js/main.js"></script>
</body>
</html>