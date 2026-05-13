<?php
session_start();
include 'connect.php';
require('vendor/autoload.php'); // Load Razorpay SDK
require __DIR__ . '/PHPMailer/src/Exception.php';
require __DIR__ . '/PHPMailer/src/PHPMailer.php';
require __DIR__ . '/PHPMailer/src/SMTP.php';


use Razorpay\Api\Api;
use Razorpay\Api\Errors\SignatureVerificationError;
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$order_success = false;
$error_message = "";
$order_id = $_GET['order_id'] ?? '';
$user_id = $_SESSION['user_id'] ?? 0;

if (!isset($_GET['razorpay_payment_id'], $_GET['razorpay_order_id'], $_GET['razorpay_signature'], $_GET['order_id'], $_SESSION['user_id'])) {
    $error_message = "Invalid payment data.";
} else {
    $razorpay_payment_id = $_GET['razorpay_payment_id'];
    $razorpay_order_id = $_GET['razorpay_order_id'];
    $razorpay_signature = $_GET['razorpay_signature'];

    // Razorpay credentials
    $keyId = 'rzp_test_mcwl3oaRQerrOW';
    $keySecret = 'N3hp4Pr3imA502zymNNyIYGI';

    $api = new Api($keyId, $keySecret);

    // Verify payment signature
    $attributes = [
        'razorpay_order_id' => $razorpay_order_id,
        'razorpay_payment_id' => $razorpay_payment_id,
        'razorpay_signature' => $razorpay_signature
    ];

    try {
        $api->utility->verifyPaymentSignature($attributes);

        // Update order status
        $update_stmt = $conn->prepare("UPDATE orders SET payment_id = ?, payment_status = 'PAID', created_at = NOW() WHERE order_id = ? AND user_id = ?");
        $update_stmt->bind_param("ssi", $razorpay_payment_id, $order_id, $user_id);
        $update_stmt->execute();

        // Fetch order and user details for email
        $order_stmt = $conn->prepare("
            SELECT o.*, u.name as user_name, u.email as user_email, u.phone 
            FROM orders o 
            JOIN signup u ON o.user_id = u.id 
            WHERE o.order_id = ? AND o.user_id = ?
        ");
        $order_stmt->bind_param("si", $order_id, $user_id);
        $order_stmt->execute();
        $order_result = $order_stmt->get_result();
        $order_data = $order_result->fetch_assoc();

        // Fetch order items
        $items_stmt = $conn->prepare("
            SELECT oi.*, p.product_name as product_name 
            FROM order_items oi 
            JOIN products p ON oi.product_id = p.id 
            WHERE oi.order_id = ?
        ");
        $items_stmt->bind_param("s", $order_id);
        $items_stmt->execute();
        $items_result = $items_stmt->get_result();
        $order_items = $items_result->fetch_all(MYSQLI_ASSOC);

        $order_success = true;

        // Send emails
        sendOrderEmails($order_data, $order_items, $razorpay_payment_id);

    } catch (SignatureVerificationError $e) {
        // Update as failed
        $fail_stmt = $conn->prepare("UPDATE orders SET payment_status = 'failed', updated_at = NOW() WHERE order_id = ? AND user_id = ?");
        $fail_stmt->bind_param("si", $order_id, $user_id);
        $fail_stmt->execute();

        $error_message = "Payment verification failed: " . $e->getMessage();
    }
}

function sendOrderEmails($order_data, $order_items, $payment_id) {
    // Admin email configuration
    $admin_email = "decorwithbalaji@gmail.com"; // Change this to your admin email
    
    // Create email body
    $items_html = "";
    foreach ($order_items as $item) {
        $items_html .= "
        <tr>
            <td style='padding: 10px; border-bottom: 1px solid #ddd;'>{$item['product_name']}</td>
            <td style='padding: 10px; border-bottom: 1px solid #ddd;'>{$item['quantity']}</td>
            <td style='padding: 10px; border-bottom: 1px solid #ddd;'>₹" . number_format($item['price'], 2) . "</td>
            <td style='padding: 10px; border-bottom: 1px solid #ddd;'>₹" . number_format($item['quantity'] * $item['price'], 2) . "</td>
        </tr>";
    }

    $email_body = "
    <!DOCTYPE html>
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: #007bff; color: #fff; padding: 20px; text-align: center; }
            .content { padding: 20px; background: #f9f9f9; }
            .order-details { background: #fff; padding: 15px; margin: 15px 0; border-radius: 5px; }
            table { width: 100%; border-collapse: collapse; margin: 15px 0; }
            th { background: #f0f0f0; padding: 10px; text-align: left; }
            .footer { text-align: center; padding: 20px; color: #666; font-size: 12px; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1>Order Confirmation</h1>
            </div>
            <div class='content'>
                <h2>Thank you for your order!</h2>
                <div class='order-details'>
                    <p><strong>Order ID:</strong> {$order_data['order_id']}</p>
                    <p><strong>Payment ID:</strong> {$payment_id}</p>
                    <p><strong>Order Date:</strong> " . date('F j, Y, g:i a') . "</p>
                    <p><strong>Customer Name:</strong> {$order_data['user_name']}</p>
                    <p><strong>Email:</strong> {$order_data['user_email']}</p>
                    <p><strong>Phone:</strong> {$order_data['phone']}</p>
                </div>
                
                <h3>Shipping Address:</h3>
                <div class='order-details'>
                    <p>{$order_data['address_line']}</p>
                </div>
                
                <h3>Order Items:</h3>
                <table>
                    <tr>
                        <th>Product</th>
                        <th>Quantity</th>
                        <th>Price</th>
                        <th>Total</th>
                    </tr>
                    {$items_html}
                    <tr>
                        <td colspan='3' style='text-align: right; padding: 10px; font-weight: bold;'>Total Amount:</td>
                        <td style='padding: 10px; font-weight: bold;'>₹" . number_format($order_data['amount'], 2) . "</td>
                    </tr>
                </table>
                
                <p>Your order has been successfully placed and payment confirmed. We'll notify you once your order is shipped.</p>
            </div>
            <div class='footer'>
                <p>This is an automated email. Please do not reply to this message.</p>
            </div>
        </div>
    </body>
    </html>
    ";

    // Send email to customer
    sendEmail(
        $order_data['user_email'],
        $order_data['user_name'],
        "Order Confirmation - Order #{$order_data['order_id']}",
        $email_body
    );

    // Send email to admin
    $admin_body = str_replace(
        "Thank you for your order!",
        "New Order Received - Order #{$order_data['order_id']}",
        $email_body
    );
    
    sendEmail(
        $admin_email,
        "Admin",
        "New Order Received - Order #{$order_data['order_id']}",
        $admin_body
    );
}

function sendEmail($to, $name, $subject, $body) {
    $mail = new PHPMailer(true);
    
    try {
        // SMTP Configuration
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com'; // Change to your SMTP host
        $mail->SMTPAuth = true;
        $mail->Username = 'decorwithbalaji@gmail.com'; // Change to your email
        $mail->Password = 'bocl cmmb zyqy zpfj'; // Change to your email password or app password
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;

        // Recipients
        $mail->setFrom('decorwithbalaji@gmail.com', 'Balaji Furniture');
        $mail->addAddress($to, $name);

        // Content
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $body;

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Email could not be sent. Mailer Error: {$mail->ErrorInfo}");
        return false;
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Payment Status</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f6f7fb;
            padding: 30px;
        }
        .status-container {
            max-width: 600px;
            margin: auto;
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            padding: 40px;
            text-align: center;
        }
        .status-success {
            color: green;
        }
        .status-failed {
            color: red;
        }
        .btn {
            margin-top: 20px;
            display: inline-block;
            padding: 12px 24px;
            background: #007bff;
            color: #fff;
            text-decoration: none;
            border-radius: 5px;
        }
        .btn:hover {
            background: #0056b3;
        }
    </style>
</head>
<body>

<div class="status-container">
    <?php if ($order_success): ?>
        <h2 class="status-success">✅ Payment Successful!</h2>
        <p>Your payment for Order ID <strong><?php echo htmlspecialchars($order_id); ?></strong> has been successfully processed.</p>
        <p>Payment ID: <strong><?php echo htmlspecialchars($razorpay_payment_id); ?></strong></p>
        <p>A confirmation email has been sent to your registered email address.</p>
        <a class="btn" href="my-account.php">View My Orders</a>
    <?php else: ?>
        <h2 class="status-failed">❌ Payment Failed</h2>
        <p><?php echo htmlspecialchars($error_message); ?></p>
        <a class="btn" href="checkout.php">Try Again</a>
    <?php endif; ?>
</div>

</body>
</html>