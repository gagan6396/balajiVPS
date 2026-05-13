<?php
session_start();
include 'db_connect.php';
if (!isset($_SESSION['admin_id'])) {
    header("Location: auth-signin.php");
    exit;
} // Database connection

// Get order ID from POST - this comes as the order_id string, not the id integer
$order_id = isset($_POST['id']) ? trim($_POST['id']) : "";

if (empty($order_id)) {
    die("Invalid Order ID.");
}

// Fetch order details and items with customer information
$sql = "SELECT 
            o.id AS internal_id,
            o.order_id, 
            o.user_id,  
            o.status, 
            o.payment_status,  
            o.status AS order_status, 
            o.created_at,
            o.discount,
            o.amount,
            o.address_line,
            o.city,
            o.state,
            o.zipcode,
            o.contact_no,
            o.payment_method,
            s.name as customer_name,
            s.email as customer_email,
            s.phone as customer_phone,
            s.company_name as customer_company,
            oi.product_id, 
            oi.quantity, 
            oi.price,
            p.product_name
        FROM orders o
        LEFT JOIN signup s ON o.user_id = s.id
        LEFT JOIN order_items oi ON o.order_id = oi.order_id
        LEFT JOIN products p ON oi.product_id = p.id
        WHERE o.order_id = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $order_id);
$stmt->execute();
$result = $stmt->get_result();

$order = null;
$items = [];

while ($row = $result->fetch_assoc()) {
    if (!$order) {
        $order = [
            "internal_id" => $row["internal_id"],
            "order_id" => $row["order_id"],
            "customer_name" => $row["customer_name"] ?? 'N/A',
            "customer_email" => $row["customer_email"] ?? 'N/A',
            "customer_phone" => $row["customer_phone"] ?? 'N/A',
            "customer_company" => $row["customer_company"] ?? 'N/A',
            "address_line" => $row["address_line"] ?? 'N/A',
            "city" => $row["city"] ?? 'N/A',
            "state" => $row["state"] ?? 'N/A',
            "zipcode" => $row["zipcode"] ?? 'N/A',
            "contact_no" => $row["contact_no"] ?? 'N/A',
            "payment_method" => $row["payment_method"] ?? 'N/A',
            "user_id" => $row["user_id"],
            "total_price" => $row["amount"],
            "payment_status" => $row["payment_status"],
            "order_status" => $row["status"],
            "created_at" => $row["created_at"],
            "discount" => $row["discount"],

            "items" => []
        ];
    }

    if (!empty($row["product_id"])) {
        $items[] = [
            "product_id" => $row["product_id"],
            "product_name" => $row["product_name"] ?? 'Product Not Found',
            "quantity" => $row["quantity"],
            "price" => $row["price"]
        ];
    }
}

$stmt->close();
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <title>Order Details</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <link href="assets/css/vendor.min.css" rel="stylesheet" type="text/css" />
    <link href="assets/css/icons.min.css" rel="stylesheet" type="text/css" />
    <link href="assets/css/app.min.css" rel="stylesheet" type="text/css" />
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://code.iconify.design/2/2.2.1/iconify.min.js"></script>
</head>

<body>
    <div class="wrapper">
        <div class="container-xxl">
            <div class="row">
                <div class="col-xl-12">
                    <div class="card">
                        <div class="card-header">
                            <h4 class="card-title">Order Details - #<?= htmlspecialchars($order['order_id'] ?? 'N/A') ?>
                            </h4>
                        </div>
                        <div class="card-body">
                            <?php if ($order): ?>
                                <!-- Customer Information -->
                                <div class="row mb-4">
                                    <div class="col-md-6">
                                        <h5 class="text-primary">Customer Information</h5>
                                        <table class="table table-borderless">
                                            <tr>
                                                <th width="40%">Name:</th>
                                                <td><?= htmlspecialchars($order['customer_name']) ?></td>
                                            </tr>
                                            <tr>
                                                <th>Email:</th>
                                                <td><?= htmlspecialchars($order['customer_email']) ?></td>
                                            </tr>
                                            <tr>
                                                <th>Phone:</th>
                                                <td><?= htmlspecialchars($order['customer_phone']) ?></td>
                                            </tr>
                                            <tr>
                                                <th>Company:</th>
                                                <td><?= htmlspecialchars($order['customer_company']) ?></td>
                                            </tr>
                                        </table>
                                    </div>
                                    <div class="col-md-6">
                                        <h5 class="text-primary">Delivery Address</h5>
                                        <table class="table table-borderless">
                                            <tr>
                                                <th width="40%">Address:</th>
                                                <td><?= htmlspecialchars($order['address_line']) ?></td>
                                            </tr>
                                            <tr>
                                                <th>City:</th>
                                                <td><?= htmlspecialchars($order['city']) ?></td>
                                            </tr>
                                            <tr>
                                                <th>State:</th>
                                                <td><?= htmlspecialchars($order['state']) ?></td>
                                            </tr>
                                            <tr>
                                                <th>Zipcode:</th>
                                                <td><?= htmlspecialchars($order['zipcode']) ?></td>
                                            </tr>
                                            <tr>
                                                <th>Contact No:</th>
                                                <td><?= htmlspecialchars($order['contact_no']) ?></td>
                                            </tr>
                                        </table>
                                    </div>
                                </div>

                                <!-- Order Information -->
                                <div class="row mb-4">
                                    <div class="col-md-6">
                                        <h5 class="text-primary">Order Information</h5>
                                        <table class="table table-borderless">
                                            <tr>
                                                <th width="40%">Order ID:</th>
                                                <td>#<?= htmlspecialchars($order['order_id']) ?></td>
                                            </tr>
                                            <tr>
                                                <th>Order Date:</th>
                                                <td><?= date('d M Y, h:i A', strtotime($order['created_at'])) ?></td>
                                            </tr>
                                            <tr>
                                                <th>Payment Method:</th>
                                                <td><?= htmlspecialchars($order['payment_method']) ?></td>
                                            </tr>
                                            <tr>
                                                <th>Payment Status:</th>
                                                <td>
                                                    <span
                                                        class="badge <?= ($order['payment_status'] == 'Paid') ? 'bg-success text-light' : 'bg-danger text-light' ?>">
                                                        <?= htmlspecialchars($order['payment_status']) ?>
                                                    </span>
                                                </td>
                                            </tr>
                                        </table>
                                    </div>
                                    <div class="col-md-6">
                                        <h5 class="text-primary">Order Summary</h5>
                                        <table class="table table-borderless">
                                            <tr>
                                                <th width="40%">Total Price:</th>
                                                <td>₹<?= htmlspecialchars(number_format($order['total_price'], 2)) ?></td>
                                            </tr>
                                            <tr>
                                                <th>Discount:</th>
                                                <td>₹<?= htmlspecialchars(number_format($order['discount'], 2)) ?></td>
                                            </tr>
                                            <tr class="table-success">
                                                <th>Final Price:</th>
                                                <td><strong>₹<?= htmlspecialchars(number_format($order['total_price'] + $order['discount'], 2)) ?></strong>
                                                </td>
                                            </tr>
                                        </table>
                                    </div>
                                </div>

                                <!-- Order Status Update -->
                                <div class="row mb-4">
                                    <div class="col-12">
                                        <h5 class="text-primary">Update Order Status</h5>
                                        <div class="d-flex align-items-center gap-3">
                                            <label class="form-label mb-0">Current Status:</label>
                                            <select class="form-select order-status-select"
                                                data-order-id="<?= $order['internal_id'] ?>" style="width: auto;">
                                                <option value="Pending" <?= ($order['order_status'] == 'Pending') ? 'selected' : '' ?>>Pending</option>
                                                <option value="Confirmed" <?= ($order['order_status'] == 'Confirmed') ? 'selected' : '' ?>>Confirmed</option>
                                                <option value="Shipped" <?= ($order['order_status'] == 'Shipped') ? 'selected' : '' ?>>Shipped</option>
                                                <option value="Delivered" <?= ($order['order_status'] == 'Delivered') ? 'selected' : '' ?>>Delivered</option>
                                                <option value="Amount Refunded" <?= ($order['order_status'] == 'Amount Refunded') ? 'selected' : '' ?>>Amount Refunded</option>
                                                <option value="Cancelled" <?= ($order['order_status'] == 'Cancelled') ? 'selected' : '' ?>>Cancelled</option>

                                            </select>
                                            <span id="status-message-<?= $order['internal_id'] ?>"
                                                class="text-success"></span>
                                        </div>
                                    </div>
                                </div>

                                <h5 class="mt-4 text-primary">Products in this Order:</h5>
                                <?php if (!empty($items)): ?>
                                    <table class="table table-hover">
                                        <thead class="bg-light-subtle">
                                            <tr>
                                                <th>Product ID</th>
                                                <th>Product Name</th>
                                                <th>Quantity</th>
                                                <th>Unit Price</th>
                                                <th>Total Price</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($items as $item): ?>
                                                <tr>
                                                    <td><?= htmlspecialchars($item['product_id']) ?></td>
                                                    <td><?= htmlspecialchars($item['product_name']) ?></td>
                                                    <td><?= htmlspecialchars($item['quantity']) ?></td>
                                                    <td>₹<?= htmlspecialchars(number_format($item['price'], 2)) ?></td>
                                                    <td>₹<?= htmlspecialchars(number_format($item['price'] * $item['quantity'], 2)) ?>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                <?php else: ?>
                                    <div class="alert alert-warning">
                                        <i class="iconify" data-icon="mdi:alert-circle-outline"></i>
                                        No products found for this order.
                                    </div>
                                <?php endif; ?>
                            <?php else: ?>
                                <div class="alert alert-danger">
                                    <i class="iconify" data-icon="mdi:alert-circle-outline"></i>
                                    Order not found. Order ID: <?= htmlspecialchars($order_id) ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>


    <script>
        $(document).ready(function () {
            $(".order-status-select").on("change", function () {
                var newStatus = $(this).val();
                var orderId = $(this).data("order-id");

                console.log("Updating Order ID:", orderId, "New Status:", newStatus);

                $.post("update_status.php", { id: orderId, status: newStatus }, function (data) {
                    console.log("Server Response:", data);
                    if (data.trim() === "success") {
                        Swal.fire("Success!", "Order status updated successfully!", "success")
                            .then(function () {
                                location.reload();
                            });
                    } else {
                        Swal.fire("Error!", "Failed to update order status.", "error");
                    }
                })
                    .fail(function (error) {
                        console.error("Error updating status:", error);
                        Swal.fire("Error!", "Something went wrong.", "error");
                    });
            });
        });
    </script>


</body>

</html>