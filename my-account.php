<style>
    .Account-body {
        /* border: 1px solid; */
        padding: 15px 30px;
        margin-bottom: 20px;
        box-shadow: 2px 5px 22px #e9ecef
    }

    .account-para {
        font-size: 18px;
        color: #555;
        ;
        font-weight: 400;
    }
</style>
<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: loginSignUp/login.php");
    exit;
}

include 'connect.php';
$user_id = $_SESSION['user_id'];

// Create addresses table if it doesn't exist
$createTableQuery = "CREATE TABLE IF NOT EXISTS addresses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    address_line VARCHAR(255) NOT NULL,
    city VARCHAR(100) NOT NULL,
    state VARCHAR(100) NOT NULL,
    zipcode VARCHAR(20) NOT NULL,
    contact_no VARCHAR(15),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES signup(id) ON DELETE CASCADE
)";
$conn->query($createTableQuery);

// Fetch user data
$user_query = mysqli_query($conn, "SELECT * FROM signup WHERE id = $user_id");
$user = mysqli_fetch_assoc($user_query);


// =====================
// Save Address
// =====================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_address'])) {
    $address_line = trim($_POST['address_line']);
    $city = trim($_POST['city']);
    $state = trim($_POST['state']);
    $zipcode = trim($_POST['zipcode']);
    $contact_no = trim($_POST['contact_no']);

    if (!empty($address_line) && !empty($city) && !empty($state) && !empty($zipcode) && !empty($contact_no)) {

        // ✅ Restrict shipping only to Uttarakhand
        if (strtolower($state) !== "uttarakhand") {
            echo "<script>alert('⚠️ Sorry! We only ship within Uttarakhand.'); window.history.back();</script>";
            exit;
        }

        $stmt = $conn->prepare("INSERT INTO addresses (user_id, address_line, city, state, zipcode, contact_no) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("isssss", $user_id, $address_line, $city, $state, $zipcode, $contact_no);

        if ($stmt->execute()) {
            $stmt->close();
            header("Location: my-account.php#address");
            exit;
        } else {
            echo "<script>alert('❌ Failed to save address: " . $stmt->error . "');</script>";
            $stmt->close();
        }
    } else {
        echo "<script>alert('⚠️ Please fill in all fields.');</script>";
    }
}

// =====================
// Delete Address
// =====================
if (isset($_GET['delete_address'])) {
    $delete_id = intval($_GET['delete_address']);

    // Validate delete_id and user_id
    if ($delete_id > 0 && $user_id) {
        $stmt = $conn->prepare("DELETE FROM addresses WHERE id = ? AND user_id = ?");
        $stmt->bind_param("ii", $delete_id, $user_id);

        if ($stmt->execute()) {
            $stmt->close();
            header("Location: my-account.php#address");
            exit;
        } else {
            echo "<script>alert('❌ Failed to delete address: " . $stmt->error . "');</script>";
            $stmt->close();
        }
    } else {
        echo "<script>alert('⚠️ Invalid delete request.');</script>";
    }
}



// Logout action
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    session_destroy();
    header("Location: index.php");
    exit;
}
?>

<?php
// =====================
// Fetch Referral Data
// =====================

// Get total referrals count
$referral_count_query = $conn->prepare("SELECT COUNT(*) as total FROM referrals WHERE referral_id = ?");
$referral_count_query->bind_param("i", $user_id);
$referral_count_query->execute();
$referral_count_result = $referral_count_query->get_result();
$referral_data = $referral_count_result->fetch_assoc();
$total_referrals = $referral_data['total'];
$referral_count_query->close();

// Calculate total earnings (₹100 per referral)
$total_earnings = $total_referrals * 100;

// Fetch referred users details
$referred_users_query = $conn->prepare("
    SELECT s.name, s.email, s.created_at 
    FROM referrals r 
    JOIN signup s ON r.referred_id = s.id 
    WHERE r.referral_id = ? 
    ORDER BY r.id DESC
");
$referred_users_query->bind_param("i", $user_id);
$referred_users_query->execute();
$referred_users_result = $referred_users_query->get_result();
?>

<!doctype html>
<html class="no-js" lang="en">

<head>
    <meta charset="utf-8">
    <meta http-equiv="x-ua-compatible" content="ie=edge">
    <title>Balaji Furniture</title>
    <meta name="description" content="">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="img/Balaji.png" type="image/x-icon" rel="shortcut icon">
    <link href='https://fonts.googleapis.com/css?family=Lato:400,100,300,700,900' rel='stylesheet' type='text/css'>
    <link href='https://fonts.googleapis.com/css?family=Open+Sans:400,600,700,800,300' rel='stylesheet' type='text/css'>
    <link rel="stylesheet" href="css/bootstrap.min.css">
    <link rel="stylesheet" href="css/animate.css">
    <link rel="stylesheet" href="css/jquery-ui.min.css">
    <link rel="stylesheet" href="css/meanmenu.min.css">
    <link rel="stylesheet" href="css/owl.carousel.css">
    <link rel="stylesheet" href="css/font-awesome.min.css">
    <link rel="stylesheet" href="css/nivo-slider.css">
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="css/responsive.css">
    <script src="js/vendor/modernizr-2.8.3.min.js"></script>

    <style>
        .aboutSection {
            display: flex;
            justify-content: center;
            gap: 100px;
        }

        /* Base Styles & Typography */
        body {
            font-family: 'Open Sans', sans-serif;
            background-color: #f4f7f6;
            color: #333;
            line-height: 1.6;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }

        h1,
        h2,
        h3,
        h4,
        h5,
        h6 {
            font-family: 'Lato', sans-serif;
            color: #2c3e50;
            margin-top: 0;
            margin-bottom: 0.5em;
        }

        p {
            margin-bottom: 1em;
        }

        /* Main Account Wrapper */
        .account-wrapper {
            margin-top: 50px;
            /* Increased margin-top for better spacing from header */
            margin-bottom: 50px;
            /* Increased margin-bottom */
            background-color: #ffffff;
            border-radius: 12px;
            /* Slightly more rounded corners */
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.08);
            /* Stronger, softer shadow */
            padding: 0;
            /* Remove padding from wrapper to manage within sidebar/content */
            overflow: hidden;
            /* Ensures border-radius applies correctly */
        }

        /* Sidebar Navigation */
        .account-sidebar {
            background: #fdfdfd;
            padding: 30px 0;
            /* Increased vertical padding */
            border-right: 1px solid #eee;
            border-radius: 12px 0 0 12px;
            /* Matches wrapper radius */
        }

        .account-sidebar h4 {
            font-size: 26px;
            /* Slightly larger */
            color: #2c3e50;
            padding: 15px 30px;
            /* Increased horizontal padding */
            margin-bottom: 25px;
            /* More space below heading */
            border-bottom: 1px solid #eee;
            font-weight: 700;
            /* Bolder */
        }

        .account-sidebar .nav-link {
            display: flex;
            align-items: center;
            padding: 18px 30px;
            /* More padding for larger clickable area */
            color: #555;
            text-decoration: none;
            transition: all 0.3s ease;
            font-weight: 600;
            /* Bolder for better visibility */
            font-size: 17px;
            /* Slightly larger font */
            border-left: 5px solid transparent;
            /* Prepare for active border */
        }

        .account-sidebar .nav-link i {
            margin-right: 15px;
            /* More space between icon and text */
            font-size: 20px;
            /* Larger icons */
            color: #888;
        }

        .account-sidebar .nav-link:hover {
            background-color: #f1f3f5;
            /* Lighter hover background */
            color: #845848;
            /* Primary color on hover */
            border-left-color: #845848;
            /* Active border color on hover */
        }

        .account-sidebar .nav-link.active {
            background-color: #e9ecef;
            color: #845848;
            /* Primary color for active state */
            border-left: 5px solid #845848;
            /* Accent border */
        }

        .account-sidebar .nav-link.active i {
            color: #845848;
        }

        /* Content Area */
        .account-content {
            padding: 30px 40px;
            /* More padding for content */
            border-radius: 0 12px 12px 0;
            /* Matches wrapper radius */
        }

        .account-content .section-header {
            font-size: 32px;
            /* Larger heading */
            color: black;
            margin-bottom: 35px;
            /* More space below header */
            padding-bottom: 15px;
            border-bottom: 3px solid #845848;
            /* Thicker accent border */
            font-weight: 700;
        }

        .content-section {
            display: none;
            animation: fadeIn 0.5s ease-in-out;
        }

        .content-section.active {
            display: block;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(15px);
            }

            /* Stronger translate effect */
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Personal Info Section */
        /* Personal Info Section */
        .personal-info {
            background-color: #f9f9f9;
            padding: 25px 30px;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
            font-family: 'Segoe UI', sans-serif;
        }

        .personal-info p {
            font-size: 16px;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            line-height: 1.6;
            color: #34495e;
            border-bottom: 1px solid #eee;
            padding-bottom: 8px;
        }

        .personal-info p:last-child {
            border-bottom: none;
        }

        .personal-info p strong {
            color: #2c3e50;
            min-width: 160px;
            display: inline-block;
            font-weight: 600;
        }


        /* Orders Section - Updated UI */
        .order-card {
            background-color: #ffffff;
            border: 1px solid #e0e0e0;
            border-radius: 10px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.06);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .order-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
        }

        .order-card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 1px dashed #e9ecef;
            flex-wrap: wrap;
            /* Allows wrapping on smaller screens */
            gap: 10px;
        }

        .order-card-header h5 {
            font-size: 20px;
            color: #845848;
            margin: 0;
            flex-grow: 1;
        }

        .order-card-header .order-date,
        .order-card-header .order-total {
            font-size: 16px;
            color: #555;
            font-weight: 600;
        }

        .order-card-header .order-total {
            color: #28a745;
            /* Green for total amount */
        }

        .order-card-body p {
            margin-bottom: 8px;
            font-size: 15px;
        }

        .order-card-body p strong {
            color: #333;
            min-width: 100px;
            /* For alignment */
            display: inline-block;
        }

        .order-card-footer {
            margin-top: 20px;
            padding-top: 15px;
            border-top: 1px solid #e9ecef;
            text-align: right;
        }

        .order-card-footer .btn-primary {
            background-color: #845848;
            border-color: #845848;
            padding: 10px 20px;
            border-radius: 5px;
            font-weight: 600;
            transition: background-color 0.3s ease, transform 0.2s ease;
        }

        .order-card-footer .btn-primary:hover {
            background-color: #a85d71;
            border-color: #a85d71;
            transform: translateY(-2px);
        }

        /* Addresses Section */
        .address-form {
            background-color: #fdfdfd;
            border: 1px solid #e9ecef;
            border-radius: 10px;
            padding: 30px;
            margin-bottom: 40px;
            /* Space below the form */
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.04);
        }

        .address-form h4 {
            font-size: 22px;
            /* Slightly larger heading for "Add New Address" */
            margin-bottom: 25px;
            color: #2c3e50;
            font-weight: 600;
        }

        .address-form .form-group {
            margin-bottom: 25px;
            /* More spacing between form groups */
        }

        .address-form label {
            font-weight: 600;
            color: #444;
            margin-bottom: 10px;
            /* More space below label */
            display: block;
            /* Ensure label is on its own line */
            font-size: 15px;
        }

        .address-form .form-control {
            border-radius: 6px;
            /* Slightly more rounded inputs */
            border: 1px solid #d4d8dc;
            /* Slightly darker border */
            padding: 12px 18px;
            /* More padding inside inputs */
            font-size: 16px;
            box-shadow: inset 0 1px 3px rgba(0, 0, 0, 0.03);
            /* Subtle inner shadow */
        }

        .address-form .form-control:focus {
            border-color: #845848;
            box-shadow: 0 0 0 0.2rem rgba(192, 107, 129, 0.25);
            /* Focus ring with primary color */
        }

        .address-form .btn-primary {
            background-color: #845848;
            border-color: #845848;
            padding: 12px 30px;
            /* Larger button */
            border-radius: 6px;
            font-weight: 600;
            font-size: 18px;
            transition: background-color 0.3s ease, transform 0.2s ease;
        }

        .address-form .btn-primary:hover {
            background-color: #a85d71;
            /* Darker shade on hover */
            border-color: #a85d71;
            transform: translateY(-2px);
            /* Slight lift effect */
        }

        .saved-address-card {
            background-color: #ffffff;
            border: 1px solid #e0e0e0;
            border-radius: 10px;
            /* More rounded card corners */
            padding: 25px;
            /* More internal padding */
            margin-bottom: 25px;
            /* More spacing between cards */
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.06);
            /* Stronger card shadow */
            position: relative;
            transition: transform 0.2s ease;
            /* Add transition for hover effect */
        }

        .saved-address-card:hover {
            transform: translateY(-3px);
            /* Slight lift on hover */
        }

        .saved-address-card p {
            margin-bottom: 10px;
            /* More spacing between lines in card */
            font-size: 16px;
            line-height: 1.5;
        }

        .saved-address-card p strong {
            color: #333;
            width: 110px;
            /* Increased width for alignment */
            display: inline-block;
            font-weight: 600;
        }

        .saved-address-card .btn-danger {
            background-color: #dc3545;
            border-color: #dc3545;
            padding: 8px 16px;
            /* Larger delete button */
            font-size: 15px;
            /* Larger font for delete button */
            border-radius: 5px;
            position: absolute;
            top: 25px;
            /* Aligns with padding */
            right: 25px;
            /* Aligns with padding */
            transition: background-color 0.3s ease, transform 0.2s ease;
        }

        .saved-address-card .btn-danger:hover {
            background-color: #c82333;
            border-color: #bd2130;
            transform: translateY(-1px);
        }

        /* Horizontal Rule */
        hr.my-5 {
            border-top: 1px dashed #e0e0e0;
            /* Dashed line for subtle separation */
            margin-top: 50px !important;
            margin-bottom: 50px !important;
        }

        /* Empty States */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            /* More padding */
            color: #6c757d;
            font-size: 18px;
            background-color: #f8f9fa;
            border-radius: 10px;
            border: 1px dashed #e0e0e0;
            margin-top: 30px;
        }

        .empty-state i {
            font-size: 60px;
            /* Larger icons */
            margin-bottom: 25px;
            /* More space below icon */
            color: #adb5bd;
        }

        .empty-state p {
            font-size: 18px;
            /* Larger text for empty state */
            color: #555;
            line-height: 1.5;
        }

        /* Responsive Adjustments */
        @media (max-width: 991.98px) {

            /* Target tablets and smaller desktops */
            .account-wrapper {
                margin-top: 30px;
                margin-bottom: 30px;
                padding: 0;
                /* Remove padding for smaller screens as columns handle it */
                box-shadow: none;
                /* Remove shadow to simplify layout on smaller screens */
                border-radius: 0;
                /* Remove border radius */
            }

            .account-sidebar {
                border-right: none;
                border-bottom: 1px solid #eee;
                border-radius: 0;
                /* Remove border radius */
                padding: 20px 0;
            }

            .account-sidebar h4 {
                text-align: center;
                margin-bottom: 15px;
                padding: 10px 15px;
            }

            .account-sidebar .nav-link {
                justify-content: flex-start;
                /* Align left */
                padding: 12px 20px;
                font-size: 16px;
                border-left: none;
                /* No border on left for collapsed view */
                border-bottom: 3px solid transparent;
                /* Use bottom border for active state */
            }

            .account-sidebar .nav-link.active {
                border-left: none;
                border-bottom: 3px solid #845848;
                /* Active bottom border */
            }

            .account-sidebar .nav-link:hover {
                border-left-color: transparent;
                /* No left border on hover */
                border-bottom-color: #845848;
                /* Hover bottom border */
            }

            .account-sidebar i {
                margin-right: 10px;
            }
        }

        @media (max-width: 767.98px) {

            /* Target mobile devices */
            .account-sidebar {
                padding: 15px 0;
                display: flex;
                /* Make sidebar items display as a row */
                overflow-x: auto;
                /* Enable horizontal scrolling */
                -webkit-overflow-scrolling: touch;
                /* Smooth scrolling on iOS */
                white-space: nowrap;
                /* Prevent items from wrapping */
                justify-content: flex-start;
                border-bottom: 1px solid #eee;
            }

            .account-sidebar h4 {
                display: none;
                /* Hide 'My Account' title on very small screens */
            }

            .account-sidebar .nav-link {
                flex-shrink: 0;
                /* Prevent items from shrinking */
                padding: 10px 15px;
                font-size: 14px;
                white-space: nowrap;
                flex-direction: column;
                /* Stack icon and text */
                text-align: center;
                gap: 5px;
                /* Space between icon and text */
                border-bottom: 3px solid transparent;
                /* Maintain active/hover indicator */
            }

            .account-sidebar .nav-link i {
                margin-right: 0;
                margin-bottom: 5px;
                /* Space between icon and text */
                font-size: 18px;
            }

            .account-content {
                padding: 20px 15px;
                border-radius: 0;
                /* Remove border radius */
            }

            .account-content .section-header {
                font-size: 26px;
                margin-bottom: 25px;
                padding-bottom: 10px;
            }

            .address-form {
                padding: 20px;
            }

            .address-form h4 {
                font-size: 20px;
                margin-bottom: 20px;
            }

            .saved-address-card {
                padding: 20px;
                margin-bottom: 15px;
            }

            .saved-address-card .btn-danger {
                position: static;
                /* Position normally within flow */
                margin-top: 15px;
                display: block;
                /* Make button full width */
                width: 100%;
                text-align: center;
            }

            .order-card-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 5px;
            }

            .order-card-header h5 {
                width: 100%;
            }

            .order-card-footer {
                text-align: center;
                /* Center the button on small screens */
            }

            .empty-state {
                padding: 30px 15px;
                font-size: 16px;
            }

            .empty-state i {
                font-size: 40px;
                margin-bottom: 15px;
            }
        }


        .wishlist-wrapper {
            margin-top: 20px;
        }

        .wishlist-table {
            width: 100%;
            border-collapse: collapse;
        }

        .wishlist-table th,
        .wishlist-table td {
            padding: 12px;
            border-bottom: 1px solid #ddd;
            text-align: center;
        }

        .wishlist-table th {
            background: #f8f9fa;
            font-weight: 600;
        }

        .wishlist-table img {
            max-width: 60px;
            border-radius: 6px;
        }

        .badge-success {
            background: #28a745;
            color: #fff;
            padding: 5px 10px;
            border-radius: 4px;
        }

        .badge-danger {
            background: #dc3545;
            color: #fff;
            padding: 5px 10px;
            border-radius: 4px;
        }

        .empty-state {
            text-align: center;
            padding: 40px;
            color: #666;
        }

        .empty-state i {
            font-size: 48px;
            color: #ccc;
            margin-bottom: 10px;
        }
    </style>
</head>

<body>

    <?php include 'header.php'; ?>

    <div class="container account-wrapper">
        <div class="row no-gutters">
            <div class="col-lg-3 col-md-4 account-sidebar">
                <h4>My Account</h4>
                <a href="#" class="nav-link active" data-section="personal-info">
                    <i class="fa fa-user"></i> Personal Info
                </a>
                <a href="#" class="nav-link" data-section="my-orders">
                    <i class="fa fa-shopping-bag"></i> My Orders
                </a>
                <a href="#" class="nav-link" data-section="wishlist">
                    <i class="fa fa-heart"></i> Wishlist
                </a>
                <a href="#" class="nav-link" data-section="my-reviews">
                    <i class="fa fa-star"></i> My Reviews
                </a>
                <a href="#" class="nav-link" data-section="Refer-Earn">
                    <i class="fa fa-share-alt"></i> Refer & Earn
                </a>
                <a href="#" class="nav-link" data-section="address" id="address">
                    <i class="fa fa-map-marker"></i> Address
                </a>
                <a href="#" class="nav-link" data-section="support">
                    <i class="fa fa-life-ring"></i> Support
                </a>
                <a href="?action=logout" class="nav-link">
                    <i class="fa fa-sign-out"></i> Logout
                </a>
            </div>

            <div class="col-lg-9 col-md-8 account-content">
                <div id="personal-info" class="content-section active">
                    <h3 class="section-header">Personal Information</h3>
                    <div class="personal-info">
                        <p><strong>Name:</strong> <?= htmlspecialchars($user['name']) ?></p>
                        <p><strong>Email:</strong> <?= htmlspecialchars($user['email']) ?></p>
                        <p><strong>Phone:</strong> <?= htmlspecialchars($user['phone']) ?></p>

                        <?php if (isset($user['account_type']) && $user['account_type'] === 'commercial'): ?>
                            <p><strong>Company Name:</strong>
                                <?= !empty($user['company_name']) ? htmlspecialchars($user['company_name']) : 'Not Provided' ?>
                            </p>
                            <p><strong>GST Number:</strong>
                                <?= !empty($user['gst']) ? htmlspecialchars($user['gst']) : 'Not Provided' ?></p>
                            <p><strong>PAN Number:</strong>
                                <?= !empty($user['pan']) ? htmlspecialchars($user['pan']) : 'Not Provided' ?></p>
                        <?php endif; ?>
                    </div>
                </div>

                <div id="my-orders" class="content-section">
                    <h3 class="section-header">My Orders</h3>
                    <?php
                    // Prepare the SQL statement to prevent SQL injection
                    $stmt = $conn->prepare("SELECT id, order_id, amount, discount, status, payment_status, payment_method, created_at, address_line, city, state, zipcode, contact_no FROM orders WHERE user_id = ? AND payment_status = 'paid' ORDER BY created_at DESC");
                    $stmt->bind_param("i", $user_id); // "i" means the variable is an integer
                    $stmt->execute();
                    $orders_query = $stmt->get_result();

                    if ($orders_query->num_rows > 0) {
                        while ($order = $orders_query->fetch_assoc()) {
                            // Calculate time difference for cancel button visibility
                            $order_time = strtotime($order['created_at']);
                            $current_time = time();
                            $time_diff = $current_time - $order_time;
                            $can_cancel = ($time_diff <= 300 && !in_array(strtolower($order['status']), ['cancelled', 'delivered', 'shipped', 'amount refunded'])); // 300 seconds = 5 minutes
                            $remaining_time = max(0, 300 - $time_diff);
                    ?>
                            <div class='order-card'>
                                <div class='order-card-header'>
                                    <h5>Order ID: #<strong><?= htmlspecialchars($order['order_id']) ?></strong></h5>
                                    <span class='order-date'>Placed On:
                                        <?= date("M d, Y H:i A", strtotime($order['created_at'])) ?></span>
                                    <span class='order-total'>Total: ₹<?= number_format($order['amount'], 2) ?></span>
                                </div>

                                <div class='order-card-body'>
                                    <p><strong>Status:</strong>
                                        <?php if ($order['status'] === 'Amount Refunded'): ?>
                                            <span class="badge bg-success">
                                                <i class="fa fa-check-circle"></i> Amount Refunded
                                            </span>
                                        <?php else: ?>
                                            <?= htmlspecialchars(ucfirst($order['status'])) ?>
                                        <?php endif; ?>
                                    </p>
                                    <p><strong>Payment Status:</strong>
                                        <?= htmlspecialchars(ucfirst($order['payment_status'])) ?>
                                        (<?= htmlspecialchars($order['payment_method']) ?>)</p>
                                    <p><strong>Delivery To:</strong>
                                        <?= htmlspecialchars($order['address_line'] . ", " . $order['city'] . ", " . $order['state'] . " - " . $order['zipcode']) ?>
                                    </p>
                                    <p><strong>Contact:</strong> <?= htmlspecialchars($order['contact_no']) ?></p>

                                    <?php if ($can_cancel): ?>
                                        <p><strong>Cancel Time:</strong>
                                            <span class="cancel-countdown" data-remaining="<?= $remaining_time ?>" style="color: #dc3545; font-weight: 600;">
                                                <?= gmdate("i:s", $remaining_time) ?> remaining
                                            </span>
                                        </p>
                                    <?php endif; ?>
                                </div>

                                <div class='order-card-footer'>
                                    <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                                        <a href='order-details.php?order_id=<?= urlencode($order['order_id']) ?>'
                                            class='btn btn-primary'>View Details</a>

                                        <?php if ($can_cancel && $order['status'] !== 'Amount Refunded'): ?>
                                            <button class='btn btn-danger cancel-order-btn'
                                                data-order-id='<?= htmlspecialchars($order['order_id']) ?>'
                                                data-remaining='<?= $remaining_time ?>'>
                                                <i class="fa fa-times"></i> Cancel Order
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                    <?php
                        }
                    } else {
                        echo "<div class='empty-state'><i class='fa fa-shopping-basket'></i><p>No paid orders found. Start shopping!</p></div>";
                    }

                    $stmt->close();
                    ?>
                </div>

                <div id="wishlist" class="content-section">
                    <h3 class="section-header">My Wishlist</h3>
                    <?php
                    // Fetch wishlist items
                    $wishlist_stmt = $conn->prepare("SELECT product_id FROM wishlist WHERE user_id = ?");
                    $wishlist_stmt->bind_param("i", $user_id);
                    $wishlist_stmt->execute();
                    $wishlist_result = $wishlist_stmt->get_result();

                    $wishlist_items = [];
                    while ($wishlist_row = $wishlist_result->fetch_assoc()) {
                        $product_id = $wishlist_row['product_id'];

                        // Try from products
                        $product_stmt = $conn->prepare("SELECT id, product_name, price, images, stock FROM products WHERE id = ?");
                        $product_stmt->bind_param("i", $product_id);
                        $product_stmt->execute();
                        $product_result = $product_stmt->get_result();
                        $product = $product_result->fetch_assoc();

                        // If not found, check home_daily_deal
                        if (!$product) {
                            $deal_stmt = $conn->prepare("SELECT id, product_name, price, images, stock FROM home_daily_deal WHERE id = ?");
                            $deal_stmt->bind_param("i", $product_id);
                            $deal_stmt->execute();
                            $deal_result = $deal_stmt->get_result();
                            $product = $deal_result->fetch_assoc();
                        }

                        if ($product) {
                            $image_array = json_decode($product['images'], true);
                            $image = isset($image_array[0]) ? $image_array[0] : 'default.jpg';

                            $wishlist_items[] = [
                                'id' => $product['id'],
                                'name' => $product['product_name'],
                                'price' => $product['price'],
                                'image' => $image,
                                'stock' => $product['stock']
                            ];
                        }
                    }

                    if (!empty($wishlist_items)): ?>
                        <div class="wishlist-wrapper">
                            <table class="wishlist-table">
                                <thead>
                                    <tr>
                                        <th>Image</th>
                                        <th>Product</th>
                                        <th>Price</th>
                                        <th>Stock</th>
                                        <th>Add to Cart</th>
                                        <th>Remove</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($wishlist_items as $item): ?>
                                        <tr>
                                            <td>
                                                <a href="product-details.php?id=<?= $item['id'] ?>">
                                                    <img src="./admin/<?= htmlspecialchars($item['image']) ?>"
                                                        alt="<?= htmlspecialchars($item['name']) ?>" style="width:60px; border-radius:8px;">
                                                </a>
                                            </td>
                                            <td><?= htmlspecialchars($item['name']) ?></td>
                                            <td>
                                                <?php
                                                $price = isset($item['price']) ? floatval($item['price']) : 0;
                                                $discount = isset($item['discount']) ? floatval($item['discount']) : 0;
                                                $corporate_discount = isset($item['corporate_discount']) ? floatval($item['corporate_discount']) : 0;

                                                $old_price = $price;
                                                $final_price = $price - $discount;

                                                if (!empty($user_account_type) && $user_account_type === 'commercial' && $corporate_discount > 0) {
                                                    $final_price -= $corporate_discount;
                                                }

                                                $final_price = max($final_price, 0);
                                                $total_discount = $old_price - $final_price;
                                                $discount_percent = ($old_price > 0 && $total_discount > 0) ? ($total_discount / $old_price) * 100 : 0;

                                                if ($discount_percent > 0): ?>
                                                    <span class="vonia-amount-price">₹<?= number_format($final_price, 2) ?></span>
                                                    <del class="old-price">₹<?= number_format($old_price, 2) ?></del>
                                                    <span class="discount-percent">(<?= round($discount_percent) ?>% OFF)</span>
                                                <?php else: ?>
                                                    <span class="vonia-amount-price">₹<?= number_format($final_price, 2) ?></span>
                                                <?php endif; ?>
                                            </td>

                                            <td>
                                                <?php if ($item['stock'] > 0): ?>
                                                    <span class="badge badge-success">In Stock</span>
                                                <?php else: ?>
                                                    <span class="badge badge-danger">Out of Stock</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($item['stock'] > 0): ?>
                                                    <a href="shopping-cart.php?action=add&id=<?= $item['id'] ?>" class="btn btn-sm btn-primary">
                                                        <i class="fa fa-shopping-cart"></i> Add
                                                    </a>
                                                <?php else: ?>
                                                    <button class="btn btn-sm btn-secondary" disabled>
                                                        <i class="fa fa-ban"></i> Unavailable
                                                    </button>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <a href="wishlist.php?action=remove&id=<?= $item['id'] ?>" class="btn btn-sm btn-danger">
                                                    <i class="fa fa-trash"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fa fa-heart"></i>
                            <p>Your wishlist is empty. Start adding your favorites!</p>
                            <a href="shop.php" class="btn btn-primary">Start Shopping</a>
                        </div>
                    <?php endif; ?>
                </div>

                <div id="my-reviews" class="content-section">
                    <h3 class="section-header">My Reviews</h3>

                    <div class="empty-state">
                        <i class="fa fa-comments-o"></i>
                        <?php
                        include 'connect.php'; // or adjust the path if already included above

                        if (isset($_SESSION['user']['name'])) {
                            $username = $_SESSION['user']['name'];

                            $stmt = $conn->prepare("SELECT review_text, rating, created_at FROM reviews WHERE user_name = ? ORDER BY created_at DESC");
                            $stmt->bind_param("s", $username);
                            $stmt->execute();
                            $result = $stmt->get_result();

                            if ($result->num_rows > 0) {
                                while ($review = $result->fetch_assoc()) {
                                    echo "<div class='review-item'>";
                                    echo "<p><strong>Review:</strong> " . htmlspecialchars($review['review_text']) . "</p>";
                                    echo "<p><strong>Rating:</strong> " . str_repeat("★", (int)$review['rating']) . "</p>";
                                    echo "<p><strong>Date:</strong> " . date("d M Y, h:i A", strtotime($review['created_at'])) . "</p>";
                                    echo "<hr>";
                                    echo "</div>";
                                }
                            } else {
                                echo "<p>You haven't submitted any reviews yet.</p>";
                            }

                            $stmt->close();
                        } else {
                            echo "<p>⚠️ User not logged in.</p>";
                        }
                        ?>
                    </div>

                </div>


                <!-- Refer & Earn Section HTML -->
                <div id="Refer-Earn" class="content-section">
                    <div class="refer-section">
                        <h3>Refer & Earn</h3>
                        <p class="description">Invite your friends and family to shop with us</p>

                        <!-- Referral Code Display -->
                        <div class="referral-code-box">
                            <h4>Your Unique Referral Code</h4>
                            <div class="code-display">
                                <input type="text" id="referralCode" value="<?php echo htmlspecialchars($user['referral_code']); ?>" readonly>
                                <button onclick="copyReferralCode()" class="btn-copy">📋 Copy Code</button>
                            </div>
                            <div class="share-buttons">
                                <a href="https://wa.me/?text=Hey! Use my referral code <?php echo urlencode($user['referral_code']); ?> to get amazing deals!"
                                    target="_blank" class="btn-share whatsapp">
                                    Share on WhatsApp
                                </a>
                                <a href="mailto:?subject=Join with my referral code&body=Hey! Use my referral code <?php echo urlencode($user['referral_code']); ?> to get amazing deals!"
                                    class="btn-share email">
                                    Share via Email
                                </a>
                            </div>
                        </div>

                        <!-- Stats Display -->
                        <div class="stats-container">
                            <div class="stat-box">
                                <div class="stat-number"><?php echo $total_referrals; ?></div>
                                <div class="stat-label">Total Referrals</div>
                            </div>
                            <div class="stat-box">
                                <div class="stat-number">₹<?php echo number_format($total_earnings); ?></div>
                                <div class="stat-label">Total Earnings</div>
                            </div>
                            <div class="stat-box">
                                <div class="stat-number">₹100</div>
                                <div class="stat-label">Per Referral</div>
                            </div>
                        </div>

                        <!-- How It Works -->
                        <div class="how-it-works">
                            <h4>How It Works</h4>
                            <div class="steps">
                                <div class="step">
                                    <div class="step-number">1</div>
                                    <h5>Share Your Code</h5>
                                    <p>Share your unique referral code with friends and family</p>
                                </div>
                                <div class="step">
                                    <div class="step-number">2</div>
                                    <h5>They Sign Up</h5>
                                    <p>Your friends register using your referral code</p>
                                </div>
                                <div class="step">
                                    <div class="step-number">3</div>
                                    <h5>You Earn Rewards</h5>
                                    <p>Get ₹100 for each successful referral!</p>
                                </div>
                            </div>
                        </div>

                        <!-- Referred Users List -->
                        <?php if ($referred_users_result->num_rows > 0): ?>
                            <div class="referred-users">
                                <h4>🎉 Your Referred Friends (<?php echo $total_referrals; ?>)</h4>
                                <div class="users-list">
                                    <?php while ($referred_user = $referred_users_result->fetch_assoc()): ?>
                                        <div class="user-card">
                                            <div class="user-avatar">
                                                <?php echo strtoupper(substr($referred_user['name'], 0, 1)); ?>
                                            </div>
                                            <div class="user-details">
                                                <h5><?php echo htmlspecialchars($referred_user['name']); ?></h5>
                                                <p><?php echo htmlspecialchars($referred_user['email']); ?></p>
                                                <span class="join-date">
                                                    Joined: <?php echo date('d M Y', strtotime($referred_user['created_at'])); ?>
                                                </span>
                                            </div>
                                            <div class="user-reward">
                                                <span class="reward-amount">₹100</span>
                                                <span class="reward-label">Earned</span>
                                            </div>
                                        </div>
                                    <?php endwhile; ?>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="no-referrals">
                                <p>You haven't referred anyone yet. Start sharing your code to earn rewards!</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <?php
                $referred_users_query->close();
                ?>

                <script>
                    function copyReferralCode() {
                        const codeInput = document.getElementById('referralCode');
                        codeInput.select();
                        codeInput.setSelectionRange(0, 99999); // For mobile devices

                        navigator.clipboard.writeText(codeInput.value).then(function() {
                            alert('✅ Referral code copied to clipboard!');
                        }, function() {
                            // Fallback for older browsers
                            document.execCommand('copy');
                            alert('✅ Referral code copied to clipboard!');
                        });
                    }
                </script>

                <style>
                    /* Refer & Earn Styling */
                    .refer-section {
                        max-width: 1000px;
                        margin: 0 auto;
                        padding: 20px;
                    }

                    .refer-section h3 {
                        font-size: 28px;
                        color: #333;
                        margin-bottom: 10px;
                        text-align: center;
                    }

                    .subtitle {
                        font-size: 20px;
                        color: #666;
                        text-align: center;
                        margin-bottom: 5px;
                        font-weight: 600;
                    }

                    .description {
                        text-align: center;
                        color: #888;
                        margin-bottom: 30px;
                    }

                    /* Referral Code Box */
                    .referral-code-box {
                        background: #845848;
                        border-radius: 15px;
                        padding: 30px;
                        margin-bottom: 30px;
                        color: white;
                        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
                    }

                    .referral-code-box h4 {
                        margin-bottom: 15px;
                        font-size: 18px;
                        opacity: 0.9;
                    }

                    .code-display {
                        display: flex;
                        gap: 10px;
                        margin-bottom: 20px;
                    }

                    .code-display input {
                        flex: 1;
                        padding: 15px;
                        font-size: 24px;
                        font-weight: bold;
                        text-align: center;
                        border: none;
                        border-radius: 10px;
                        background: white;
                        color: #845848;
                        letter-spacing: 2px;
                    }

                    .btn-copy {
                        padding: 15px 25px;
                        background: white;
                        color: #845848;
                        border: none;
                        border-radius: 10px;
                        font-weight: bold;
                        cursor: pointer;
                        transition: all 0.3s;
                    }

                    .btn-copy:hover {
                        transform: translateY(-2px);
                        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
                    }

                    .share-buttons {
                        display: flex;
                        gap: 10px;
                    }

                    .btn-share {
                        flex: 1;
                        padding: 12px 20px;
                        text-align: center;
                        text-decoration: none;
                        border-radius: 10px;
                        font-weight: 600;
                        transition: all 0.3s;
                    }

                    .btn-share.whatsapp {
                        background: #25D366;
                        color: white;
                    }

                    .btn-share.email {
                        background: white;
                        color: #845848;
                    }

                    .btn-share:hover {
                        transform: translateY(-2px);
                        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
                    }

                    /* Stats Container */
                    .stats-container {
                        display: grid;
                        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
                        gap: 20px;
                        margin-bottom: 30px;
                    }

                    .stat-box {
                        background: white;
                        border-radius: 15px;
                        padding: 30px;
                        text-align: center;
                        box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
                        transition: all 0.3s;
                    }

                    .stat-box:hover {
                        transform: translateY(-5px);
                        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
                    }

                    .stat-number {
                        font-size: 36px;
                        font-weight: bold;
                        color: #845848;
                        margin-bottom: 10px;
                    }

                    .stat-label {
                        color: #888;
                        font-size: 14px;
                    }

                    /* How It Works */
                    .how-it-works {
                        background: #f8f9fa;
                        border-radius: 15px;
                        padding: 30px 60px;
                        margin-bottom: 30px;
                    }

                    .how-it-works h4 {
                        text-align: center;
                        margin-bottom: 30px;
                        font-size: 22px;
                        color: #333;
                    }

                    .steps {
                        display: grid;
                        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
                        gap: 1px;
                    }

                    .step {
                        text-align: center;
                        padding: 20px;
                    }

                    .step-number {
                        width: 50px;
                        height: 50px;
                        background: linear-gradient(135deg, #845848 0%, #764ba2 100%);
                        color: white;
                        border-radius: 50%;
                        display: flex;
                        align-items: center;
                        justify-content: center;
                        font-size: 24px;
                        font-weight: bold;
                        margin: 0 auto 15px;
                    }

                    .step h5 {
                        font-size: 18px;
                        color: #333;
                        margin-bottom: 10px;
                    }

                    .step p {
                        color: #666;
                        font-size: 14px;
                    }

                    /* Referred Users */
                    .referred-users {
                        background: white;
                        border-radius: 15px;
                        padding: 30px;
                        box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
                    }

                    .referred-users h4 {
                        margin-bottom: 20px;
                        color: #333;
                        font-size: 20px;
                    }

                    .users-list {
                        display: flex;
                        flex-direction: column;
                        gap: 15px;
                    }

                    .user-card {
                        display: flex;
                        align-items: center;
                        padding: 20px;
                        background: #f8f9fa;
                        border-radius: 10px;
                        transition: all 0.3s;
                    }

                    .user-card:hover {
                        background: #e9ecef;
                        transform: translateX(5px);
                    }

                    .user-avatar {
                        width: 50px;
                        height: 50px;
                        background: linear-gradient(135deg, #845848 0%, #764ba2 100%);
                        color: white;
                        border-radius: 50%;
                        display: flex;
                        align-items: center;
                        justify-content: center;
                        font-size: 20px;
                        font-weight: bold;
                        margin-right: 15px;
                    }

                    .user-details {
                        flex: 1;
                    }

                    .user-details h5 {
                        margin: 0 0 5px 0;
                        font-size: 16px;
                        color: #333;
                    }

                    .user-details p {
                        margin: 0 0 5px 0;
                        font-size: 14px;
                        color: #666;
                    }

                    .join-date {
                        font-size: 12px;
                        color: #999;
                    }

                    .user-reward {
                        text-align: right;
                    }

                    .reward-amount {
                        display: block;
                        font-size: 20px;
                        font-weight: bold;
                        color: #28a745;
                    }

                    .reward-label {
                        font-size: 12px;
                        color: #888;
                    }

                    .no-referrals {
                        text-align: center;
                        padding: 20px 40px;
                        background: #f8f9fa;
                        border-radius: 15px;
                    }

                    .no-referrals p {
                        font-size: 16px;
                        color: #666;
                    }

                    /* Responsive Design */
                    @media (max-width: 768px) {
                        .code-display {
                            flex-direction: column;
                        }

                        .share-buttons {
                            flex-direction: column;
                        }

                        .stats-container {
                            grid-template-columns: 1fr;
                        }

                        .steps {
                            grid-template-columns: 1fr;
                        }

                        .user-card {
                            flex-direction: column;
                            text-align: center;
                        }

                        .user-avatar {
                            margin: 0 auto 10px;
                        }

                        .user-reward {
                            margin-top: 10px;
                        }
                    }
                </style>

                <div id="address" class="content-section">
                    <h3 class="section-header">Manage Addresses</h3>
                    <div class="address-form">
                        <h4>Add New Address</h4>
                        <form method="POST" id="addressForm">
                            <input type="hidden" name="save_address" value="1">
                            <div class="row">

                                <!-- Pincode First -->
                                <div class="col-md-6 form-group">
                                    <label for="zipcode">Pincode</label>
                                    <input type="text" id="zipcode" name="zipcode" required class="form-control" maxlength="6">
                                    <small id="pincode-msg" class="text-danger"></small>
                                </div>

                                <div class="col-md-6 form-group">
                                    <label for="city">City</label>
                                    <input type="text" id="city" name="city" required class="form-control" readonly>
                                </div>

                                <div class="col-md-6 form-group">
                                    <label for="state">State</label>
                                    <input type="text" id="state" name="state" required class="form-control" readonly>
                                </div>

                                <div class="col-md-6 form-group">
                                    <label for="address_line">Address Line</label>
                                    <input type="text" id="address_line" name="address_line" required class="form-control">
                                </div>

                                <div class="col-md-6 form-group">
                                    <label for="contact_no">Contact No.</label>
                                    <input type="text" id="contact_no" name="contact_no" required class="form-control">
                                </div>
                            </div>
                            <button type="submit" name="save_address" id="saveBtn" class="btn btn-primary mt-3" disabled>
                                Save Address
                            </button>
                        </form>
                    </div>

                    <hr class="my-5">

                    <h4>Saved Addresses</h4>
                    <?php
                    $stmt = $conn->prepare("SELECT * FROM addresses WHERE user_id = ? ORDER BY created_at DESC");
                    $stmt->bind_param("i", $user_id);
                    $stmt->execute();
                    $result = $stmt->get_result();

                    if ($result->num_rows > 0) {
                        while ($row = $result->fetch_assoc()) {
                            echo "<div class='saved-address-card'>";
                            echo "<p><strong>Address:</strong> " . htmlspecialchars($row['address_line']) . "</p>";
                            echo "<p><strong>City:</strong> " . htmlspecialchars($row['city']) . "</p>";
                            echo "<p><strong>State:</strong> " . htmlspecialchars($row['state']) . "</p>";
                            echo "<p><strong>Pincode:</strong> " . htmlspecialchars($row['zipcode']) . "</p>";
                            echo "<p><strong>Phone No.:</strong> " . htmlspecialchars($row['contact_no']) . "</p>";
                            echo "<a href='my-account.php?delete_address=" . $row['id'] . "' class='btn btn-sm btn-danger' onclick='return confirm(\"Are you sure you want to delete this address?\")'>Delete</a>";
                            echo "</div>";
                        }
                    } else {
                        echo "<div class='empty-state'><i class='fa fa-map-marker'></i><p>No saved addresses. Add one to speed up checkout!</p></div>";
                    }

                    $stmt->close();
                    ?>
                </div>


                <div id="support" class="content-section">

                    <h3 class="section-header">How Can We Help You?</h3>
                    <div class="Account-body">
                        <h3>Conatct Us:</h3>
                        <p class="mb-1 account-para">+91-8979892185</p>
                    </div>
                    <div class="Account-body">
                        <h3>Address:</Address>
                            </h1>
                            <p class="mb-1 account-para">Jay Shri Balaji Foam & Furniture, Opp. Mall Of Dehradun, Near Miyawala Underpass, Haridwar Road, Dehradun, Uttarakhand-248005</p>
                    </div>
                    <div class="Account-body">
                        <h3>Email:</h3>
                        <p class="mb-1 account-para">Decorwithbalaji@gmail.com</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="">
        <div class="aboutSection">
            <div class="single-brands"><img src="img/brand/highway logo.png" class="d-block w-100" alt="..." height="20" /></div>
            <div class="single-brands"><img src="img/brand/sharda logo.png" class="d-block w-100" alt="..." height="20" /></div>
            <div class="single-brands"><img src="img/brand/wave.png" class="d-block w-100" alt="..." height="20" /></div>
            <div class="single-brands"><img src="img/brand/amul logo.png" class="d-block w-100" alt="..." height="20" /></div>
            <div class="single-brands"><img src="img/brand/atleo.png" class="d-block w-100" alt="..." height="20" /></div>
            <!-- <div class="single-brands"><img src="img/brand/highway logo.png" class="d-block w-100" alt="..." height="20"/></div>
               <div class="single-brands"><img src="img/brand/sharda logo.png" class="d-block w-100" alt="..." height="20"/></div>
               <div class="single-brands"><img src="img/brand/wave.png" class="d-block w-100" alt="..." height="20"/></div>
               <div class="single-brands"><img src="img/brand/amul logo.png" class="d-block w-100" alt="..." height="20"/></div>
               <div class="single-brands"><img src="img/brand/atleo.png" class="d-block w-100" alt="..." height="20"/></div> -->

        </div>
    </div>

    <?php include 'footer.php'; ?>

    <script src="js/vendor/jquery-1.12.4.min.js"></script>
    <script src="js/bootstrap.min.js"></script>
    <script src="js/jquery.scrollUp.js"></script>
    <script src="js/owl.carousel.min.js"></script>
    <script src="js/jquery.meanmenu.js"></script>
    <script src="js/jquery-ui.min.js"></script>
    <script src="js/wow.min.js"></script>
    <script src="js/jquery.nivo.slider.pack.js"></script>
    <script src="js/countdown.js"></script>
    <script src="js/plugins.js"></script>
    <script src="js/main.js"></script>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const navLinks = document.querySelectorAll('.account-sidebar .nav-link');
            const contentSections = document.querySelectorAll('.content-section');

            function showSection(id) {
                // Hide all sections
                contentSections.forEach(function(section) {
                    section.classList.remove('active');
                });

                // Remove active class from all nav links
                navLinks.forEach(function(link) {
                    link.classList.remove('active');
                });

                // Show selected section
                const section = document.getElementById(id);
                if (section) {
                    section.classList.add('active');

                    // Add active class to corresponding nav link
                    const targetLink = document.querySelector(`.account-sidebar .nav-link[data-section="${id}"]`);
                    if (targetLink) {
                        targetLink.classList.add('active');
                    }

                    // Update URL hash without page reload
                    if (history.pushState) {
                        history.pushState(null, null, '#' + id);
                    } else {
                        window.location.hash = '#' + id;
                    }
                } else {
                    console.warn(`Section with ID '${id}' not found.`);
                }
            }

            // Event listeners for navigation links
            navLinks.forEach(link => {
                link.addEventListener('click', function(e) {
                    const sectionId = this.getAttribute('data-section');
                    const href = this.getAttribute('href');

                    // Only prevent default and show section if it has a data-section attribute
                    if (sectionId) {
                        e.preventDefault();
                        showSection(sectionId);
                    }
                    // Let logout link work normally (it doesn't have data-section)
                });
            });

            // Show section from URL hash on page load
            const hash = window.location.hash.substring(1);
            const validSections = ['personal-info', 'my-orders', 'wishlist', 'my-reviews', 'Refer-Earn', 'address', 'support'];

            if (hash && validSections.includes(hash)) {
                showSection(hash);
            } else {
                showSection('personal-info');
            }
        });
    </script>

    <script>
        const pincodeInput = document.getElementById("zipcode");
        const pincodeMsg = document.getElementById("pincode-msg");
        const saveBtn = document.getElementById("saveBtn");

        pincodeInput.addEventListener("input", function() {
            let pincode = this.value.trim();

            // Reset UI
            pincodeMsg.textContent = "";
            saveBtn.disabled = true;
            document.getElementById("city").value = "";
            document.getElementById("state").value = "";

            if (pincode.length === 6) {
                pincodeMsg.textContent = "Searching...";
                pincodeMsg.classList.remove("text-success", "text-danger");
                pincodeMsg.classList.add("text-warning");

                fetch("https://api.postalpincode.in/pincode/" + pincode)
                    .then(response => response.json())
                    .then(data => {
                        if (data[0].Status === "Success") {
                            let postOffice = data[0].PostOffice[0];
                            document.getElementById("city").value = postOffice.District;
                            document.getElementById("state").value = postOffice.State;

                            if (postOffice.State.toLowerCase() === "uttarakhand") {
                                pincodeMsg.textContent = "✅ Pincode serviceable in Uttarakhand";
                                pincodeMsg.classList.remove("text-danger", "text-warning");
                                pincodeMsg.classList.add("text-success");
                                saveBtn.disabled = false;
                            } else {
                                pincodeMsg.textContent = "❌ We only deliver within Uttarakhand";
                                pincodeMsg.classList.remove("text-success", "text-warning");
                                pincodeMsg.classList.add("text-danger");
                                saveBtn.disabled = true;
                            }
                        } else {
                            pincodeMsg.textContent = "❌ Invalid Pincode, please enter again.";
                            pincodeMsg.classList.remove("text-success", "text-warning");
                            pincodeMsg.classList.add("text-danger");
                            saveBtn.disabled = true;
                        }
                    })
                    .catch(() => {
                        pincodeMsg.textContent = "⚠️ Error fetching pincode details.";
                        pincodeMsg.classList.remove("text-success", "text-warning");
                        pincodeMsg.classList.add("text-danger");
                        saveBtn.disabled = true;
                    });
            }
        });
    </script>

    <script>
        const cancelCountdowns = document.querySelectorAll('.cancel-countdown');

        cancelCountdowns.forEach(countdown => {
            const remainingTime = parseInt(countdown.getAttribute('data-remaining'));
            const intervalId = setInterval(() => {
                remainingTime -= 1;
                countdown.textContent = $ {
                    gmdate("i:s", remainingTime)
                }
                remaining;

                if (remainingTime <= 0) {
                    clearInterval(intervalId);
                    countdown.textContent = 'Time\'s up!';
                    countdown.style.color = 'red';
                    countdown.style.fontWeight = 'bold';
                }
            }, 1000);
        });
    </script>

    <script>
        const cancelOrderBtns = document.querySelectorAll('.cancel-order-btn');

        cancelOrderBtns.forEach(btn => {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                const orderId = this.getAttribute('data-order-id');
                const remainingTime = parseInt(this.getAttribute('data-remaining'));

                if (remainingTime > 0) {
                    fetch(cancel - order.php ? order_id = $ {
                            orderId
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                alert('Order cancelled successfully!');
                                window.location.reload();
                            } else {
                                alert('Failed to cancel order. Please try again.');
                            }
                        })
                        .catch(() => {
                            alert('Error cancelling order. Please try again.');
                        });
                } else {
                    alert('Time\'s up! You can no longer cancel this order.');
                }
            });
        });
    </script>

    <script>
        // Function to update countdown timers
        function updateCountdowns() {
            document.querySelectorAll('.cancel-countdown').forEach(timer => {
                let remaining = parseInt(timer.dataset.remaining);
                if (remaining > 0) {
                    remaining--;
                    timer.dataset.remaining = remaining;
                    const minutes = Math.floor(remaining / 60);
                    const seconds = remaining % 60;
                    timer.textContent = $ {
                        minutes
                    }: $ {
                        seconds.toString().padStart(2, '0')
                    }
                    remaining;

                    // Update button's data-remaining attribute
                    const orderCard = timer.closest('.order-card');
                    if (orderCard) {
                        const cancelBtn = orderCard.querySelector('.cancel-order-btn');
                        if (cancelBtn) {
                            cancelBtn.dataset.remaining = remaining;
                        }
                    }
                } else {
                    // Time's up, disable cancel button and update UI
                    timer.textContent = 'Time expired';
                    timer.style.color = '#6c757d';

                    const orderCard = timer.closest('.order-card');
                    if (orderCard) {
                        const cancelBtn = orderCard.querySelector('.cancel-order-btn');
                        if (cancelBtn) {
                            cancelBtn.disabled = true;
                            cancelBtn.classList.remove('btn-danger');
                            cancelBtn.classList.add('btn-secondary');
                            cancelBtn.innerHTML = '<i class="fa fa-times"></i> Cancel Order (Expired)';
                        }
                    }
                }
            });
        }

        // Function to handle cancel order
        function handleCancelOrder(button) {
            const orderId = button.dataset.orderId;
            const remaining = parseInt(button.dataset.remaining);

            if (remaining <= 0) {
                alert('Cancellation time has expired');
                return;
            }

            if (!confirm('Are you sure you want to cancel this order? This action cannot be undone.')) {
                return;
            }

            // Disable button and show loading state
            button.disabled = true;
            button.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Cancelling...';

            // Send AJAX request to cancel order
            fetch('cancel-order.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'order_id=' + encodeURIComponent(orderId)
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Show success message and reload the page
                        alert('Order has been cancelled successfully');
                        window.location.reload();
                    } else {
                        throw new Error(data.message || 'Failed to cancel order');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error: ' + error.message);
                    button.disabled = false;
                    button.innerHTML = '<i class="fa fa-times"></i> Cancel Order';
                });
        }

        // Initialize when DOM is loaded
        document.addEventListener('DOMContentLoaded', function() {
            // Update countdown timers every second
            setInterval(updateCountdowns, 1000);

            // Initial update
            updateCountdowns();

            // Add event listeners to cancel buttons
            document.addEventListener('click', function(e) {
                if (e.target.closest('.cancel-order-btn')) {
                    e.preventDefault();
                    handleCancelOrder(e.target.closest('.cancel-order-btn'));
                }
            });
        });
    </script>

</body>

</html>