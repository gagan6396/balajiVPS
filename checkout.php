<?php 
session_start(); 
include 'connect.php'; 

// Create tables if they don't exist
$table = "CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id VARCHAR(50) NOT NULL UNIQUE,
    user_id INT NOT NULL,
    address_line VARCHAR(255) NOT NULL,
    city VARCHAR(100) NOT NULL,
    state VARCHAR(100) NOT NULL,
    zipcode VARCHAR(20) NOT NULL,
    contact_no VARCHAR(15) NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    discount INT NOT NULL,
    coin INT NOT NULL,
    status VARCHAR(20) DEFAULT 'pending',
    payment_status VARCHAR(255) DEFAULT 'Un paid',
    payment_method VARCHAR(255),
    payment_id VARCHAR(100) DEFAULT NULL,
    razor_pay_orderId VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES signup(id) ON DELETE CASCADE
)";

$table2 = "CREATE TABLE IF NOT EXISTS order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id VARCHAR(50) NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(order_id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
)";

mysqli_query($conn, $table);
mysqli_query($conn, $table2);

$user_id = $_SESSION['user_id'] ?? 0;
if ($user_id <= 0) {
    header("Location: login.php");
    exit();
}

// Get cart items for display
$sql = "
    SELECT c.quantity, p.id, p.product_name, p.price, 
           COALESCE(p.discount,0) AS discount, 
           COALESCE(p.corporate_discount,0) AS corporate_discount,
           p.images, 'products' AS source
    FROM cart c
    JOIN products p ON c.product_id = p.id
    WHERE c.user_id = ?
    UNION ALL
    SELECT c.quantity, h.id, h.product_name, h.price, 
           0 AS discount, 0 AS corporate_discount,
           h.images, 'home_daily_deal' AS source
    FROM cart c
    JOIN home_daily_deal h ON c.product_id = h.id
    WHERE c.user_id = ?
";

$cart_stmt = $conn->prepare($sql);
$cart_stmt->bind_param("ii", $user_id, $user_id);
$cart_stmt->execute();
$cart_result = $cart_stmt->get_result();

$cart_itemss = [];
$order_total = 0;
$user_account_type = $_SESSION['account_type'] ?? '';
$is_commercial = strtolower(trim($user_account_type)) === 'commercial';

while ($cart_row = $cart_result->fetch_assoc()) {
    $unit_price = floatval($cart_row['price']);
    $discount = floatval($cart_row['discount'] ?? 0);
    $corporate_discount = floatval($cart_row['corporate_discount'] ?? 0);
    
    // apply discounts
    $final_price = $unit_price - $discount;
    if ($is_commercial && $corporate_discount > 0) {
        $final_price -= $corporate_discount;
    }
    if ($final_price < 0) $final_price = 0;
    
    $subtotal = $final_price * intval($cart_row['quantity']);
    $order_total += $subtotal;
    
    // handle images
    $image = 'default.jpg';
    if (!empty($cart_row['images'])) {
        $images = json_decode($cart_row['images'], true);
        $image = !empty($images[0]) ? $images[0] : 'default.jpg';
    }
    
    $cart_itemss[] = [
        'id' => $cart_row['id'],
        'name' => $cart_row['product_name'] ?? 'Unknown Product',
        'quantity' => $cart_row['quantity'],
        'price' => $unit_price,
        'final_price' => $final_price,
        'subtotal' => $subtotal,
        'image' => $image
    ];
}

// Accept coins/coupon from POST or SESSION
$coins_applied = isset($_POST['coins_applied']) ? floatval($_POST['coins_applied']) : floatval($_SESSION['coins_applied'] ?? 0);
$coupon_discount = isset($_POST['coupon_discount']) ? floatval($_POST['coupon_discount']) : floatval($_SESSION['coupon_discount'] ?? 0);

// Get user addresses
$addresses = [];
$error = '';
try {
    $address_stmt = $conn->prepare("SELECT * FROM addresses WHERE user_id = ?");
    $address_stmt->bind_param("i", $user_id);
    $address_stmt->execute();
    $address_result = $address_stmt->get_result();
    while ($address_row = $address_result->fetch_assoc()) {
        $addresses[] = $address_row;
    }
} catch (Exception $e) {
    $error = "Error fetching addresses: " . $e->getMessage();
}

// Handle form submission for placing order
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {
    $user_id = intval($_POST['user_id'] ?? 0);
    
    // Get address details
    if (isset($_POST['selected_address_id']) && !empty($_POST['selected_address_id'])) {
        $address_id = intval($_POST['selected_address_id']);
        $address_stmt = $conn->prepare("SELECT * FROM addresses WHERE id = ? AND user_id = ?");
        $address_stmt->bind_param("ii", $address_id, $user_id);
        $address_stmt->execute();
        $address_result = $address_stmt->get_result();
        
        if ($address_result->num_rows > 0) {
            $address = $address_result->fetch_assoc();
            $address_line = $address['address_line'];
            $city = $address['city'];
            $state = $address['state'];
            $zipcode = $address['zipcode'];
            $contact_no = $address['contact_no'];
            
            if (strtolower($state) !== "uttarakhand") {
                die("⚠️ Sorry! We only deliver within Uttarakhand.");
            }
        } else {
            die("Invalid address selected.");
        }
    } else {
        $address_line = mysqli_real_escape_string($conn, $_POST['address_line'] ?? '');
        $city = mysqli_real_escape_string($conn, $_POST['city'] ?? '');
        $state = mysqli_real_escape_string($conn, $_POST['state'] ?? '');
        $zipcode = mysqli_real_escape_string($conn, $_POST['zipcode'] ?? '');
        $contact_no = mysqli_real_escape_string($conn, $_POST['contact_no'] ?? '');
        
        if (empty($address_line) || empty($city) || empty($state) || empty($zipcode) || empty($contact_no)) {
            die("Please fill all address fields.");
        }
        
        if (strtolower($state) !== "uttarakhand") {
            die("⚠️ Sorry! We only deliver within Uttarakhand.");
        }
    }
    
    $payment_method = $_POST['payment_method'] ?? 'cod';
    $order_id = "JSB/002526" . uniqid();
    
    $conn->begin_transaction();
    
    $amount = floatval($_POST['payable_amount'] ?? 0);
    
    try {
        $order_stmt = $conn->prepare("INSERT INTO orders (order_id, user_id, address_line, city, state, zipcode, contact_no, amount, discount, coin, status, payment_method) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?)");
        $order_stmt->bind_param("sisssssddds", $order_id, $user_id, $address_line, $city, $state, $zipcode, $contact_no, $amount, $coupon_discount, $coins_applied, $payment_method);
        $order_stmt->execute();
        
        $item_stmt = $conn->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
        
        foreach ($cart_itemss as $items) {
            $item_stmt->bind_param("siid", $order_id, $items['id'], $items['quantity'], $items['final_price']);
            $item_stmt->execute();
        }
        
        $conn->commit();
        
        unset($_SESSION['coins_applied'], $_SESSION['coupon_discount'], $_SESSION['coupon_code']);
        
        $_SESSION['razorpay_order_id'] = $order_id;
        $_SESSION['razorpay_amount'] = $amount;
        
        if ($payment_method === 'razorpay') {
            header("Location: razorpay_payment.php?order_id=" . $order_id);
            exit();
        } else {
            header("Location: order_success.php?order_id=" . $order_id);
            exit();
        }
    } catch (Exception $e) {
        $conn->rollback();
        die("Error processing order: " . $e->getMessage());
    }
}
?>
<!doctype html>
<html class="no-js" lang="">
<head>
    <meta charset="utf-8">
    <meta http-equiv="x-ua-compatible" content="ie=edge">
    <title>Balaji Furniture - Checkout</title>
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
        .address-card {
            cursor: pointer;
            border: 2px solid #ddd;
            border-radius: 8px;
            transition: all 0.3s ease;
            margin-bottom: 15px;
        }
        .address-card:hover {
            border-color: #007bff;
            background: #f8f9fa;
        }
        .address-card.selected {
            border-color: #007bff;
            background-color: #e7f1ff;
            box-shadow: 0 0 8px rgba(0, 0, 0, 0.1);
        }
        .hidden {
            display: none;
        }
        .card .card-header {
            background: #845848 !important;
            color: #fff;
            border-bottom: none;
            border-top-left-radius: 12px;
            border-top-right-radius: 12px;
        }
         .card .cardAddress {
            background: #845848 !important;
            color: #fff;
            border-bottom: none;
            border-top-left-radius: 12px;
            border-top-right-radius: 12px;
            width: 48%;
        }
        .shoppingHead {
            color: #fff;
        }
        .shoppingHead a {
            text-decoration: none;
            color: #fff;
            display: flex;
            gap: 10px;
        }
    </style>
</head>
<body>
    <?php include 'header.php'; ?>
    
    <div class="checkout-top-area">
        <div class="container">
            <div class="row">
                <div class="col-md-12">
                    <div class="entry-header">
                        <h1 class="entry-title">Checkout</h1>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="checkout-area py-5">
        <div class="container">
            <form method="POST" id="checkout-form">
                <input type="hidden" name="user_id" value="<?php echo $user_id; ?>">
                <input type="hidden" name="coins_applied" value="<?php echo $coins_applied; ?>">
                <input type="hidden" name="coupon_discount" value="<?php echo $coupon_discount; ?>">
                
                <div class="row">
                    <!-- Billing Details -->
                    <div class="col-lg-6 mb-4">
                        <div class="card shadow-sm border-0">
                            <div class="card-header">
                                <h4 class="mb-0 shoppingHead"><i class="fa fa-map-marker"></i> 1. Billing Details</h4>
                            </div>
                            <div class="card-body">
                                <?php if (!empty($error)): ?>
                                    <div class="alert alert-danger"><?php echo $error; ?></div>
                                <?php endif; ?>
                                
                                <?php if (!empty($addresses)): ?>
                                    <h5 class="mb-3">Select a Saved Address:</h5>
                                    <div class="row">
                                        <?php foreach ($addresses as $address): ?>
                                            <div class="col-md-6 mb-3">
                                                <div class="address-card p-3 h-100" onclick="selectAddress(this, <?php echo htmlspecialchars(json_encode($address)); ?>)">
                                                    <input type="radio" name="selected_address_id" value="<?php echo $address['id']; ?>" hidden>
                                                    <p class="mb-1">
                                                        <strong><?php echo htmlspecialchars($address['address_line']); ?></strong>
                                                    </p>
                                                    <p class="mb-1"><?php echo htmlspecialchars($address['city']); ?>, <?php echo htmlspecialchars($address['state']); ?> - <?php echo htmlspecialchars($address['zipcode']); ?></p>
                                                    <small class="text-muted">Phone: <?php echo htmlspecialchars($address['contact_no']); ?></small>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                                
                                <div class=""><a href="my-account.php#address" title="Log out of your customer account"
                        class=" d-flex align-items-center header-Side text-black">
                       <i class="fa-solid fa-location-dot"></i>Add to New Address</a>
                       </div>
                            <div class="card-header">
                                <h4 class="mb-0 shoppingHead" >
                                    <a href="my-account.php#address" title="Log out of your customer account" class="ShoppingCardA">
                                        <i class="fa-solid fa-location-dot"></i>Add to New Address
                                    </a>
                                </h4>
                            </div>
             
                                
                                <div class="form-check mt-3">
                                    <input class="form-check-input" type="checkbox" id="ship-box" onclick="toggleNewAddress()">
                                    <label class="form-check-label" for="ship-box">
                                        Ship to a different address?
                                    </label>
                                </div>
                                
                                <div id="new-address-fields" class="hidden mt-3">
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Pincode*</label>
                                            <input type="text" id="zipcode" name="zipcode" class="form-control" maxlength="6">
                                            <small id="pincode-msg" class="text-danger"></small>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">City*</label>
                                            <input type="text" id="city" name="city" class="form-control">
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">State*</label>
                                            <input type="text" id="state" name="state" class="form-control">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Phone*</label>
                                            <input type="text" name="contact_no" class="form-control">
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Address Line*</label>
                                        <input type="text" name="address_line" class="form-control">
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Order Notes (optional)</label>
                                    <textarea name="order_notes" id="order_notes" class="form-control" rows="3" maxlength="250" placeholder="Any delivery instructions (e.g., landmark, call before delivery)"></textarea>
                                    <small class="text-muted"><span id="notes-count">0</span>/250</small>
                                </div>
                                 <!-- Delivery Information Notice -->
                                <div class="alert alert-info mb-3" style="border-left: 4px solid #17a2b8;">
                                    <i class="fa fa-truck"></i> <strong>Delivery Information:</strong> Your order will be delivered within 7 days
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Order Summary -->
                    <div class="col-lg-6 mb-4">
                        <div class="card shadow-sm border-0 mb-4">
                            <div class="card-header">
                                <h4 class="mb-0 shoppingHead"><i class="fa fa-shopping-cart"></i> 2. Your Order</h4>
                            </div>
                            <div class="card-body p-0">
                                <table class="table table-striped mb-0">
                                    <thead class="bg-light">
                                        <tr>
                                            <th>Product</th>
                                            <th>Total</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($cart_itemss as $item): ?>
                                            <tr>
                                                <td>
                                                    <img src="admin/<?= htmlspecialchars($item['image']) ?>" alt="<?= htmlspecialchars($item['name']) ?>" class="me-2" style="width:50px;">
                                                    <?= htmlspecialchars($item['name']) ?> × <?= intval($item['quantity']) ?>
                                                </td>
                                                <td>
                                                    <?php if ($item['price'] > $item['final_price']): ?>
                                                        <del>₹<?= number_format($item['price'] * $item['quantity'], 2) ?></del>
                                                        <span class="text-success ms-1">
                                                            ₹<?= number_format($item['final_price'] * $item['quantity'], 2) ?>
                                                        </span>
                                                    <?php else: ?>
                                                        ₹<?= number_format($item['subtotal'], 2) ?>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                    <tfoot>
                                        <tr>
                                            <th>Order Subtotal</th>
                                            <th>₹<?= number_format($order_total, 2) ?></th>
                                        </tr>
                                        
                                        <?php
                                        // Step 1: Start with order total
                                        $subtotal_after_discounts = $order_total;
                                        ?>
                                        
                                        <!-- Step 2: Subtract Coins -->
                                        <?php if ($coins_applied > 0): ?>
                                        <tr>
                                            <th>Applied Coin</th>
                                            <th>- ₹<?= number_format($coins_applied, 2) ?></th>
                                        </tr>
                                        <?php 
                                        $subtotal_after_discounts -= $coins_applied;
                                        endif; 
                                        ?>
                                        
                                        <!-- Step 3: Subtract Coupon Discount -->
                                        <?php if ($coupon_discount > 0): ?>
                                        <tr>
                                            <th>Applied Coupon Discount</th>
                                            <th>- ₹<?= number_format($coupon_discount, 2) ?></th>
                                        </tr>
                                        <?php 
                                        $subtotal_after_discounts -= $coupon_discount;
                                        endif; 
                                        ?>
                                        
                                        <?php
                                        // Step 4: Calculate CGST and SGST on discounted amount
                                        $cgst = $subtotal_after_discounts * 0.09;
                                        $sgst = $subtotal_after_discounts * 0.09;
                                        ?>
                                        
                                        <!--<tr>-->
                                        <!--    <th>CGST (9%)</th>-->
                                        <!--    <th class="text-success">+ ₹<?= number_format($cgst, 2) ?></th>-->
                                        <!--</tr>-->
                                        <!--<tr>-->
                                        <!--    <th>SGST (9%)</th>-->
                                        <!--    <th class="text-success">+ ₹<?= number_format($sgst, 2) ?></th>-->
                                        <!--</tr>-->
                                        
                                        <?php
                                        // Step 5: Calculate Shipping based on ORIGINAL order_total (before discounts)
                                        switch (true) {
                                            case ($order_total < 1000):
                                                // $shipping = 50;
                                                $shipping = 0;
                                                break;
                                            case ($order_total >= 1000 && $order_total < 2000):
                                                // $shipping = 100;
                                                 $shipping = 0;
                                                break;
                                            case ($order_total >= 2000 && $order_total < 3000):
                                                // $shipping = 200;
                                                 $shipping = 0;
                                                break;
                                            case ($order_total >= 3000 && $order_total < 4000):
                                                // $shipping = 250;
                                                 $shipping = 0;
                                                break;
                                            case ($order_total >= 4000):
                                                // $shipping = 300;
                                                 $shipping = 0;
                                                break;
                                        }
                                        $_SESSION['shipping'] = $shipping;
                                        ?>
                                        
                                        <tr>
                                            <th>Shipping Charges</th>
                                            <th>+ ₹<?= number_format($shipping, 2) ?></th>
                                        </tr>
                                        
                                        <?php
                                        // Step 6: Calculate Final Payable Amount
                                        // = (Order Total - Coins - Coupon) + CGST + SGST + Shipping
                                        $payable_amount = $subtotal_after_discounts ;
                                        ?>
                                        
                                        <tr class="table-active">
                                            <th>Total Payable Amount</th>
                                            <input type="hidden" name="payable_amount" value="<?= htmlspecialchars($payable_amount, ENT_QUOTES) ?>">
                                            <th class="fs-5">₹<?= number_format($payable_amount, 2) ?></th>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                        
                        <!-- Payment -->
                        <div class="card shadow-sm border-0">
                            <div class="card-header">
                                <h4 class="mb-0 shoppingHead"><i class="fa fa-credit-card"></i> 3. Payment Method</h4>
                            </div>
                            <div class="card-body">
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="radio" name="payment_method" value="cod" id="cod" checked>
                                    <label class="form-check-label" for="cod">
                                        Cash On Delivery
                                        <span class="badge bg-danger ms-2 p-2">Currently Unavailable</span>
                                    </label>
                                </div>
                                <div class="form-check mb-4">
                                    <input class="form-check-input" type="radio" name="payment_method" value="razorpay" id="razorpay">
                                    <label class="form-check-label" for="razorpay">
                                        Razorpay (Online Payment)
                                        <span class="badge bg-success ms-2 p-2">Available</span>
                                    </label>
                                </div>
                                <button type="submit" name="place_order" class="btn btn-dark btn-lg w-100 py-3">
                                    <i class="fa fa-check"></i> Place Order
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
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
        function selectAddress(cardElement, address) {
            document.querySelectorAll('.address-card').forEach(c => c.classList.remove('selected'));
            cardElement.classList.add('selected');
            
            document.querySelector('input[name="address_line"]').value = address.address_line;
            document.querySelector('input[name="city"]').value = address.city;
            document.querySelector('input[name="state"]').value = address.state;
            document.querySelector('input[name="zipcode"]').value = address.zipcode;
            document.querySelector('input[name="contact_no"]').value = address.contact_no;
            
            document.getElementById('new-address-fields').classList.add('hidden');
            document.getElementById('ship-box').checked = false;
        }
        
        function toggleNewAddress() {
            const newAddressFields = document.getElementById('new-address-fields');
            if (document.getElementById('ship-box').checked) {
                newAddressFields.classList.remove('hidden');
                document.querySelectorAll('.address-card').forEach(c => c.classList.remove('selected'));
            } else {
                newAddressFields.classList.add('hidden');
            }
        }
        
        document.getElementById('checkout-form').addEventListener('submit', function(e) {
            const selectedAddress = document.querySelector('.address-card.selected');
            const newAddressChecked = document.getElementById('ship-box').checked;
            const paymentMethod = document.querySelector('input[name="payment_method"]:checked').value;
            
            // Check if address is selected or entered
            if (!selectedAddress && !newAddressChecked) {
                e.preventDefault();
                alert('⚠️ Please enter the address details before placing the order');
                return false;
            }
            
            // Validate new address fields if "ship to different address" is checked
            if (newAddressChecked) {
                const requiredFields = ['address_line', 'city', 'state', 'zipcode', 'contact_no'];
                for (const field of requiredFields) {
                    const el = document.querySelector(`input[name="${field}"]`);
                    if (!el || !el.value.trim()) {
                        e.preventDefault();
                        alert(`⚠️ Please fill the ${field.replace("_", " ")} field before placing the order`);
                        el?.focus();
                        return false;
                    }
                }
            }
            
            // Check if COD is selected and show error
            if (paymentMethod === 'cod') {
                e.preventDefault();
                alert('⚠️ Cash On Delivery is currently not available. Please select Razorpay (Online Payment) to proceed.');
                document.getElementById('razorpay').focus();
                return false;
            }
            
            return true;
        });
        
        document.getElementById('zipcode')?.addEventListener('input', function() {
            const pincode = this.value.trim();
            const msg = document.getElementById('pincode-msg');
            const city = document.getElementById('city');
            const state = document.getElementById('state');
            
            if (pincode.length === 6) {
                msg.textContent = "Searching...";
                fetch(`https://api.postalpincode.in/pincode/${pincode}`)
                    .then(res => res.json())
                    .then(data => {
                        if (data[0].Status === "Success") {
                            const postOffice = data[0].PostOffice[0];
                            city.value = postOffice.District;
                            state.value = postOffice.State;
                            
                            if (postOffice.State.toLowerCase() === "uttarakhand") {
                                msg.textContent = "✅ Pincode available for delivery";
                                msg.classList.remove("text-danger");
                                msg.classList.add("text-success");
                            } else {
                                msg.textContent = "❌ Sorry, delivery available only in Uttarakhand";
                                msg.classList.remove("text-success");
                                msg.classList.add("text-danger");
                            }
                        } else {
                            msg.textContent = "❌ Invalid Pincode";
                            city.value = "";
                            state.value = "";
                        }
                    })
                    .catch(() => {
                        msg.textContent = "❌ Error fetching pincode info";
                    });
            } else {
                msg.textContent = "";
                city.value = "";
                state.value = "";
            }
        });
        
        const notes = document.getElementById('order_notes');
        const notesCount = document.getElementById('notes-count');
        if (notes && notesCount) {
            notes.addEventListener('input', () => {
                notesCount.textContent = notes.value.length;
            });
        }
    </script>
</body>
</html>